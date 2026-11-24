<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'market:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a timestamped automated backup of Nuredin Mini Market database';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info("Initiating database backup for Nuredin Mini Market...");

        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $timestamp = date('Y-m-d_His');
        $connection = config('database.default');

        if ($connection === 'sqlite') {
            $sourceDb = database_path('database.sqlite');
            if (!File::exists($sourceDb)) {
                $this->error("SQLite database file not found at: {$sourceDb}");
                return 1;
            }

            $targetFile = "{$backupDir}/nuredin_backup_{$timestamp}.sqlite";
            File::copy($sourceDb, $targetFile);

            $fileSizeKb = round(File::size($targetFile) / 1024, 2);
            $this->info("✅ SQLite backup created successfully!");
            $this->line("   Path: {$targetFile}");
            $this->line("   Size: {$fileSizeKb} KB");
        } elseif ($connection === 'mysql') {
            $host = config('database.connections.mysql.host');
            $database = config('database.connections.mysql.database');
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');
            $port = config('database.connections.mysql.port', '3306');

            $targetFile = "{$backupDir}/nuredin_backup_{$timestamp}.sql";
            $cmd = sprintf(
                'mysqldump -h %s -P %s -u %s %s %s > %s',
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username),
                $password ? '-p' . escapeshellarg($password) : '',
                escapeshellarg($database),
                escapeshellarg($targetFile)
            );

            exec($cmd, $output, $returnVar);

            if ($returnVar !== 0) {
                $this->error("mysqldump failed with return code {$returnVar}");
                return 1;
            }

            $this->info("✅ MySQL dump created successfully: {$targetFile}");
        }

        // Rotate old backups (keep last 14 backups)
        $files = File::files($backupDir);
        usort($files, fn($a, $b) => $b->getMTime() <=> $a->getMTime());

        if (count($files) > 14) {
            $toDelete = array_slice($files, 14);
            foreach ($toDelete as $oldFile) {
                File::delete($oldFile->getPathname());
                $this->line("   Pruned older backup: " . $oldFile->getFilename());
            }
        }

        // Record audit log
        try {
            AuditLog::log('automated_backup', "Created automated database backup: nuredin_backup_{$timestamp}");
        } catch (\Exception $e) {
            // Ignore if running outside HTTP request
        }

        $this->info("Backup process complete.");
        return 0;
    }
}
