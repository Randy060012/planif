<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup';

    protected $description = 'Sauvegarde compressée de la base, copie hors du serveur et suppression des sauvegardes trop anciennes';

    public function handle(): int
    {
        $folder = config('planning.backup.path');
        $file = $folder.DIRECTORY_SEPARATOR.'planning-'.now()->format('Y-m-d-His').'.sql.gz';

        try {
            File::ensureDirectoryExists($folder, 0700);
            $this->dump($file);
            $this->copy($file);
            $this->prune($folder);
        } catch (Throwable $exception) {
            // Une sauvegarde manquée doit se voir dans les journaux et dans le cron.
            Log::error('Sauvegarde de la base impossible.', ['exception' => $exception]);
            $this->error('Sauvegarde impossible. Le détail est dans storage/logs.');

            return self::FAILURE;
        }

        $this->info('Sauvegarde créée : '.basename($file).' ('.round(filesize($file) / 1024).' Ko).');

        return self::SUCCESS;
    }

    private function dump(string $file): void
    {
        $connection = config('database.connections.'.config('database.default'));
        // Le mot de passe passe par un fichier privé : une option serait visible dans la liste des processus.
        $options = tempnam(sys_get_temp_dir(), 'dump');
        chmod($options, 0600);
        file_put_contents($options, "[client]\n".implode("\n", array_map(
            fn (string $key, string $value) => $key.'="'.addcslashes($value, '\\"').'"',
            ['host', 'port', 'user', 'password'],
            array_map('strval', [$connection['host'], $connection['port'], $connection['username'], $connection['password']]),
        ))."\n");

        $partial = "{$file}.part";
        $output = gzopen($partial, 'wb6');
        $tail = '';
        $errors = '';

        try {
            $process = new Process([
                config('planning.backup.mysqldump'),
                "--defaults-extra-file={$options}",
                '--single-transaction',
                '--no-tablespaces',
                '--skip-lock-tables',
                '--default-character-set=utf8mb4',
                $connection['database'],
            ], timeout: 1800);
            $process->run(function (string $type, string $data) use ($output, &$tail, &$errors): void {
                if ($type === Process::ERR) {
                    $errors .= $data;

                    return;
                }

                if (gzwrite($output, $data) !== strlen($data)) {
                    throw new RuntimeException('Écriture impossible : disque plein ?');
                }

                $tail = substr($tail.$data, -200);
            });
            gzclose($output);

            if (! $process->isSuccessful() || ! str_contains($tail, 'Dump completed')) {
                throw new RuntimeException('mysqldump : '.trim($errors));
            }

            chmod($partial, 0600);
            rename($partial, $file);
        } finally {
            unlink($options);

            if (is_file($partial)) {
                unlink($partial);
            }
        }
    }

    private function copy(string $file): void
    {
        $folder = config('planning.backup.copy_path');

        if (! $folder) {
            $this->warn('BACKUP_COPY_PATH est vide : cette sauvegarde reste sur le serveur.');

            return;
        }

        // Le dossier n'est pas créé : absent, c'est que le disque distant n'est pas monté.
        if (! is_dir($folder) || ! copy($file, $folder.DIRECTORY_SEPARATOR.basename($file))) {
            throw new RuntimeException('Copie impossible vers BACKUP_COPY_PATH.');
        }

        $this->prune($folder);
    }

    private function prune(string $folder): void
    {
        $limit = now()->subDays(config('planning.backup.keep_days'))->format('Y-m-d-His');

        foreach (glob($folder.DIRECTORY_SEPARATOR.'planning-*.sql.gz') ?: [] as $file) {
            // La date du nom : une copie peut changer celle du fichier.
            if (preg_match('/^planning-(\d{4}-\d\d-\d\d-\d{6})\.sql\.gz$/', basename($file), $match) === 1 && $match[1] < $limit) {
                unlink($file);
            }
        }
    }
}
