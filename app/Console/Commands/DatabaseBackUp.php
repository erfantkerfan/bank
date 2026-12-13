<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class DatabaseBackUp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'database:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $destination = storage_path('app/public/Mysql_Backup_Ghaem.sql');
        File::ensureDirectoryExists(dirname($destination));
        $temporary = tempnam(storage_path('app'), 'db-backup-');
        if ($temporary === false) {
            $this->error('Could not create the temporary backup file.');
            return self::FAILURE;
        }
        $database = config('database.connections.mysql');

        try {
            $result = Process::forever()->env(['MYSQL_PWD' => (string) $database['password']])->run([
                'mariadb-dump', '-C', '--ssl-verify-server-cert=false', '--single-transaction',
                '--skip-lock-tables', '--no-tablespaces', '--user='.$database['username'],
                '--host='.$database['host'], '--port='.$database['port'],
                '--result-file='.$temporary, '--', $database['database'],
            ]);

            clearstatcache(true, $temporary);
            if ($result->failed() || filesize($temporary) === 0) {
                $this->error('Database backup failed. '.$result->errorOutput());
                return self::FAILURE;
            }

            if (is_file($destination)) {
                chmod($temporary, fileperms($destination) & 0777);
            }
            if (!rename($temporary, $destination)) {
                $this->error('Could not publish the database backup.');
                return self::FAILURE;
            }
            return self::SUCCESS;
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
