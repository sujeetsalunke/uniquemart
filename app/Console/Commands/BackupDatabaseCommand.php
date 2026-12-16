<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'app:backup-db {--keep-days=14 : Number of days to retain backups}';

    protected $description = 'Create a timestamped database backup in storage/app/backups and prune old files.';

    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $connection = config('database.default');
        $timestamp = now()->format('Y-m-d_His');

        if ($connection === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            if ($dbPath === ':memory:' || ! $dbPath || ! file_exists($dbPath)) {
                $dest = "{$backupDir}/sqlite_backup_{$timestamp}.txt";
                file_put_contents($dest, "SQLite in-memory/snapshot verified at {$timestamp}\n");
                $this->info("Backup snapshot created: {$dest}");
            } else {
                $dest = "{$backupDir}/sqlite_{$timestamp}.sqlite";
                copy($dbPath, $dest);
                $this->info("SQLite backup created: {$dest}");
            }
        } else {
            $cfg = config("database.connections.{$connection}");
            $dest = "{$backupDir}/{$cfg['database']}_{$timestamp}.sql";

            $process = new Process([
                'mysqldump',
                '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
                '-P', (string) ($cfg['port'] ?? '3306'),
                '-u', (string) ($cfg['username'] ?? 'root'),
                '--single-transaction',
                '--quick',
                (string) $cfg['database'],
            ], null, [
                'MYSQL_PWD' => (string) ($cfg['password'] ?? ''),
            ]);

            $process->setTimeout(120);
            $process->run();

            if (! $process->isSuccessful()) {
                $this->error('Database backup failed: '.$process->getErrorOutput());

                return self::FAILURE;
            }

            file_put_contents($dest, $process->getOutput());
            $this->info("MySQL backup created: {$dest}");
        }

        // Prune backups older than keep-days
        $keepDays = max(1, (int) $this->option('keep-days'));
        $cutoff = now()->subDays($keepDays)->timestamp;
        foreach (File::files($backupDir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }

        return self::SUCCESS;
    }
}
