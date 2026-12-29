<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/planning-sauvegarde-'.uniqid();
        File::makeDirectory("{$this->folder}/copie", recursive: true);
        config(['planning.backup.path' => $this->folder, 'planning.backup.copy_path' => "{$this->folder}/copie"]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_the_backup_is_complete_copied_and_old_ones_are_removed(): void
    {
        $old = 'planning-'.now()->subDays(15)->format('Y-m-d-His').'.sql.gz';
        $recent = 'planning-'.now()->subDays(13)->format('Y-m-d-His').'.sql.gz';
        foreach (['', '/copie'] as $place) {
            touch("{$this->folder}{$place}/{$old}");
            touch("{$this->folder}{$place}/{$recent}");
        }

        $this->artisan('db:backup')->assertSuccessful();

        foreach (['', '/copie'] as $place) {
            $files = glob("{$this->folder}{$place}/planning-*.gz");
            $this->assertCount(2, $files);
            $this->assertFileDoesNotExist("{$this->folder}{$place}/{$old}");
            $sql = implode('', gzfile(end($files)));
            $this->assertStringContainsString('CREATE TABLE `shifts`', $sql);
            $this->assertStringContainsString('Dump completed', $sql);
        }
    }

    public function test_a_failure_is_reported_and_leaves_no_half_file(): void
    {
        config(['planning.backup.mysqldump' => '/introuvable/mysqldump']);
        $this->artisan('db:backup')->assertFailed();
        $this->assertSame([], glob("{$this->folder}/planning-*"));

        config(['planning.backup.mysqldump' => 'mysqldump', 'planning.backup.copy_path' => "{$this->folder}/non-monte"]);
        $this->artisan('db:backup')->assertFailed();
    }
}
