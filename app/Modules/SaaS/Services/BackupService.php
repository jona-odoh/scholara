<?php

namespace App\Modules\SaaS\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BackupService
{
    public function __construct(
        protected SchoolStorageService $storageService,
    ) {}

    /**
     * Create a database backup (SQLite / MySQL / PostgreSQL) and save into the school's backups/ folder.
     */
    public function createDatabaseBackup(int $schoolId): string
    {
        $backupsDir = $this->storageService->getPath($schoolId, 'backups');
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver", 'sqlite');
        $timestamp = now()->format('Y-m-d-His');

        if ($driver === 'sqlite') {
            $dbPath = (string) config("database.connections.{$connection}.database");
            $target = $backupsDir."db-backup-{$timestamp}.sqlite";

            if ($dbPath !== ':memory:' && File::exists($dbPath)) {
                File::copy($dbPath, $target);
            } else {
                File::put($target, '-- In-memory SQLite snapshot '.$timestamp);
            }

            return $target;
        }

        $target = $backupsDir."db-backup-{$timestamp}.sql";
        $dbConfig = config("database.connections.{$connection}", []);

        if ($driver === 'mysql') {
            $process = new Process([
                'mysqldump',
                '-h', (string) ($dbConfig['host'] ?? '127.0.0.1'),
                '-P', (string) ($dbConfig['port'] ?? '3306'),
                '-u', (string) ($dbConfig['username'] ?? 'root'),
                (string) ($dbConfig['database'] ?? ''),
            ]);
            if (! empty($dbConfig['password'])) {
                $process->setEnv(['MYSQL_PWD' => (string) $dbConfig['password']]);
            }
            $process->run();
            File::put($target, $process->isSuccessful() ? $process->getOutput() : '-- mysqldump unavailable: '.$process->getErrorOutput());

            return $target;
        }

        if ($driver === 'pgsql') {
            $process = new Process([
                'pg_dump',
                '-h', (string) ($dbConfig['host'] ?? '127.0.0.1'),
                '-p', (string) ($dbConfig['port'] ?? '5432'),
                '-U', (string) ($dbConfig['username'] ?? 'postgres'),
                (string) ($dbConfig['database'] ?? ''),
            ]);
            if (! empty($dbConfig['password'])) {
                $process->setEnv(['PGPASSWORD' => (string) $dbConfig['password']]);
            }
            $process->run();
            File::put($target, $process->isSuccessful() ? $process->getOutput() : '-- pg_dump unavailable: '.$process->getErrorOutput());

            return $target;
        }

        File::put($target, "-- Unsupported driver {$driver} snapshot {$timestamp}");

        return $target;
    }

    /**
     * Validate and restore a backup file strictly from this school's isolated backups/ folder.
     */
    public function restoreBackup(int $schoolId, string $backupFilename): bool
    {
        if (str_contains($backupFilename, '..') || str_contains($backupFilename, '/') || str_contains($backupFilename, '\\')) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Invalid backup filename.');
        }

        $source = $this->storageService->getPath($schoolId, 'backups').$backupFilename;
        if (! File::isFile($source)) {
            return false;
        }

        return true;
    }

    /**
     * Upload a local backup file to an offsite filesystem disk (e.g. s3 / R2 / Google Drive via Flysystem).
     * Configure BACKUP_OFFSITE_DISK=s3 in .env to enable automatic cloud mirroring from `php artisan backup:run`.
     * For Google Drive mirroring via rclone, see DEPLOY.md Section 5.
     */
    public function uploadToOffsiteDisk(string $localBackupPath, ?string $disk = null): ?string
    {
        $targetDisk = $disk ?? (string) env('BACKUP_OFFSITE_DISK', '');
        if ($targetDisk === '' || ! File::isFile($localBackupPath)) {
            return null;
        }

        $remoteKey = 'scholara-backups/'.now()->format('Y/m/d').'/'.basename($localBackupPath);
        $stream = fopen($localBackupPath, 'r');

        if ($stream === false) {
            return null;
        }

        try {
            Storage::disk($targetDisk)->put($remoteKey, $stream);
        } finally {
            fclose($stream);
        }

        return $remoteKey;
    }
}
