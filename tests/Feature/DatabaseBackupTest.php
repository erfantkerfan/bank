<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;
    private string $backup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir().'/ghaem-backup-'.Str::uuid();
        $this->app->useStoragePath($this->storage);
        $this->backup = storage_path('app/public/Mysql_Backup_Ghaem.sql');
        File::ensureDirectoryExists(dirname($this->backup));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    public function test_super_admin_receives_the_complete_file_even_if_the_backup_is_replaced(): void
    {
        $this->signInAsAdmin(true);
        $contents = str_repeat('synthetic backup'.PHP_EOL, 10000);
        file_put_contents($this->backup, $contents);

        $download = $this->get('/database')->assertOk()->assertDownload('Mysql_Backup_Ghaem.sql');
        $download->assertHeader('Content-Length', (string) strlen($contents));

        Process::fake(function (PendingProcess $process) {
            foreach ($process->command as $argument) {
                if (str_starts_with($argument, '--result-file=')) {
                    file_put_contents(substr($argument, strlen('--result-file=')), 'new backup');
                }
            }
            return Process::result();
        });
        $this->artisan('database:backup')->assertSuccessful();
        $this->assertSame($contents, $download->streamedContent());
        $this->assertSame('new backup', file_get_contents($this->backup));
    }

    public function test_failed_or_empty_dump_preserves_the_last_backup(): void
    {
        file_put_contents($this->backup, 'previous backup');
        foreach ([1, 0] as $exitCode) {
            Process::fake(fn () => Process::result(exitCode: $exitCode));
            $this->artisan('database:backup')->assertFailed();
            $this->assertSame('previous backup', file_get_contents($this->backup));
        }
    }

    public function test_empty_backup_is_unavailable(): void
    {
        $this->signInAsAdmin(true);
        touch($this->backup);
        $this->get('/database')->assertServiceUnavailable()->assertHeaderMissing('Content-Disposition');
    }

    public function test_regular_admin_cannot_download_the_backup(): void
    {
        $this->signInAsAdmin(false);
        file_put_contents($this->backup, 'private backup');
        $this->get('/database')->assertForbidden();
    }

    private function signInAsAdmin(bool $superAdmin): void
    {
        $this->actingAs(User::create([
            'username' => 'admin-test',
            'acc_id' => 1,
            'f_name' => 'Test',
            'l_name' => 'Admin',
            'phone_number' => '00000000000',
            'password' => bcrypt('test-only'),
            'is_admin' => true,
            'is_super_admin' => $superAdmin,
        ]));
    }
}
