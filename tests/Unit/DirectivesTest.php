<?php

namespace Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Directives Laravel du projet (cahier, section 3) vérifiées sur le code source.
 */
class DirectivesTest extends TestCase
{
    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function rules(): array
    {
        return [
            'clés étrangères explicites' => ['database/migrations', '/foreignId\w*\(|constrained\(|cascade|nullOnDelete/i', []],
            'Eloquent uniquement' => ['app', '/DB::(table|raw|select|statement|insert|update|delete)\(|(where|select|order|having|group)\w*Raw\(/i', []],
            'Eloquent uniquement (seeders)' => ['database/seeders', '/DB::(table|raw|select|statement|insert|update|delete)\(/', []],
            'seul SQL permis : le CHECK de shifts' => ['database/migrations', '/DB::/', ['create_shifts_table.php']],
            'aucun $guarded vide' => ['app/Models', '/\$guarded\s*=\s*\[\s*\]/', []],
            'Blade échappé, sans script ni style en ligne' => ['resources/views', '/\{!!|@vite|<script(?![^>]*\ssrc=)|\son\w+=|\sstyle=/', []],
        ];
    }

    /**
     * @param  list<string>  $exceptions
     */
    #[DataProvider('rules')]
    public function test_directive(string $directory, string $forbidden, array $exceptions): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../'.$directory, FilesystemIterator::SKIP_DOTS));
        $checked = 0;

        foreach ($files as $file) {
            foreach ($exceptions as $exception) {
                if (str_ends_with($file->getFilename(), $exception)) {
                    continue 2;
                }
            }

            $this->assertDoesNotMatchRegularExpression($forbidden, file_get_contents($file->getPathname()), $file->getFilename());
            $checked++;
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_every_model_declares_fillable(): void
    {
        foreach (glob(__DIR__.'/../../app/Models/*.php') as $file) {
            $this->assertMatchesRegularExpression('/\$fillable = /', file_get_contents($file), basename($file));
        }
    }
}
