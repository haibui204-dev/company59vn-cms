<?php

namespace App\Console\Commands;

use App\Services\AuditLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupApplicationCommand extends Command
{
    protected $signature = 'app:backup {--include-uploads : Also archive the public uploads directory}';

    protected $description = 'Create an automated, timestamped disaster recovery backup of the database, configuration, and assets.';

    public function handle(): int
    {
        $this->info('===============================================================');
        $this->info('  COMPANY 59 - AUTOMATED DISASTER RECOVERY BACKUP GENERATOR    ');
        $this->info('===============================================================');
        $this->newLine();

        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true, true);
        }

        $timestamp = date('Y-m-d_His');
        $hasZip = class_exists('ZipArchive');
        $filesArchived = 0;
        $dbDriver = DB::connection()->getDriverName();

        if ($hasZip) {
            $zipFilename = "company59_backup_{$timestamp}.zip";
            $targetPath = $backupDir . DIRECTORY_SEPARATOR . $zipFilename;
            $zip = new \ZipArchive();

            if ($zip->open($targetPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                $this->error("Failed to create ZIP archive at: {$targetPath}");
                return Command::FAILURE;
            }

            $this->info("Archiving database (Driver: {$dbDriver})...");

            if ($dbDriver === 'sqlite') {
                $sqlitePath = config('database.connections.sqlite.database');
                if (File::exists($sqlitePath)) {
                    $zip->addFile($sqlitePath, 'database/database.sqlite');
                    $filesArchived++;
                    $this->line("  ✔ Database snapshot included: {$sqlitePath}");
                }
            } else {
                $tables = DB::select('SHOW TABLES');
                $dbDump = [];
                foreach ($tables as $tableObj) {
                    $tableName = array_values((array)$tableObj)[0];
                    $dbDump[$tableName] = DB::table($tableName)->get()->toArray();
                }
                $zip->addFromString('database/mysql_dump.json', json_encode($dbDump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $filesArchived++;
                $this->line("  ✔ MySQL data tables dump included (" . count($tables) . " tables)");
            }

            $this->info("Archiving configuration metadata...");
            $envPath = base_path('.env');
            if (File::exists($envPath)) {
                $zip->addFile($envPath, 'config/.env.backup');
                $filesArchived++;
                $this->line("  ✔ Environment configuration included (.env)");
            }

            $manifest = [
                'application' => config('app.name'),
                'environment' => config('app.env'),
                'backup_time' => date('c'),
                'php_version' => PHP_VERSION,
                'laravel_ver' => app()->version(),
                'db_driver'   => $dbDriver,
                'archive_mode'=> 'zip',
            ];
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
            $filesArchived++;

            if ($this->option('include-uploads')) {
                $uploadsPath = public_path('uploads');
                if (File::isDirectory($uploadsPath)) {
                    $this->info("Archiving public uploads directory...");
                    $uploadFiles = File::allFiles($uploadsPath);
                    foreach ($uploadFiles as $file) {
                        $relativePath = 'uploads/' . $file->getRelativePathname();
                        $zip->addFile($file->getRealPath(), $relativePath);
                        $filesArchived++;
                    }
                    $this->line("  ✔ Public uploads included (" . count($uploadFiles) . " files)");
                }
            }

            $zip->close();
            $fileSizeBytes = File::size($targetPath);
            $backupType = 'ZIP Archive';
        } else {
            // Standalone Directory Snapshot Mode (Pure PHP Fallback)
            $snapshotFolder = "company59_backup_{$timestamp}";
            $targetPath = $backupDir . DIRECTORY_SEPARATOR . $snapshotFolder;
            File::makeDirectory($targetPath . '/database', 0755, true, true);
            File::makeDirectory($targetPath . '/config', 0755, true, true);

            $this->info("Archiving database (Driver: {$dbDriver}, Snapshot mode)...");

            if ($dbDriver === 'sqlite') {
                $sqlitePath = config('database.connections.sqlite.database');
                if (File::exists($sqlitePath)) {
                    File::copy($sqlitePath, $targetPath . '/database/database.sqlite');
                    $filesArchived++;
                    $this->line("  ✔ Database snapshot included: {$sqlitePath}");
                }
            } else {
                $tables = DB::select('SHOW TABLES');
                $dbDump = [];
                foreach ($tables as $tableObj) {
                    $tableName = array_values((array)$tableObj)[0];
                    $dbDump[$tableName] = DB::table($tableName)->get()->toArray();
                }
                File::put($targetPath . '/database/mysql_dump.json', json_encode($dbDump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $filesArchived++;
                $this->line("  ✔ MySQL data tables dump included (" . count($tables) . " tables)");
            }

            $this->info("Archiving configuration metadata...");
            $envPath = base_path('.env');
            if (File::exists($envPath)) {
                File::copy($envPath, $targetPath . '/config/.env.backup');
                $filesArchived++;
                $this->line("  ✔ Environment configuration included (.env)");
            }

            $manifest = [
                'application' => config('app.name'),
                'environment' => config('app.env'),
                'backup_time' => date('c'),
                'php_version' => PHP_VERSION,
                'laravel_ver' => app()->version(),
                'db_driver'   => $dbDriver,
                'archive_mode'=> 'directory_snapshot',
            ];
            File::put($targetPath . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
            $filesArchived++;

            if ($this->option('include-uploads')) {
                $uploadsPath = public_path('uploads');
                if (File::isDirectory($uploadsPath)) {
                    $this->info("Archiving public uploads directory...");
                    File::copyDirectory($uploadsPath, $targetPath . '/uploads');
                    $uploadFiles = File::allFiles($uploadsPath);
                    $filesArchived += count($uploadFiles);
                    $this->line("  ✔ Public uploads included (" . count($uploadFiles) . " files)");
                }
            }

            $fileSizeBytes = 0;
            foreach (File::allFiles($targetPath) as $f) {
                $fileSizeBytes += $f->getSize();
            }
            $backupType = 'Directory Snapshot';
        }

        $fileSizeFormatted = round($fileSizeBytes / (1024 * 1024), 2) . ' MB';
        if ($fileSizeBytes < 1024 * 1024) {
            $fileSizeFormatted = round($fileSizeBytes / 1024, 2) . ' KB';
        }

        // Audit Trail Logging
        AuditLogService::log('backup_created', 'system', null, [
            'type'           => $backupType,
            'path'           => $targetPath,
            'size'           => $fileSizeFormatted,
            'files_archived' => $filesArchived,
        ]);

        $this->newLine();
        $this->info("✔ BACKUP COMPLETED SUCCESSFULLY!");
        $this->table(['Parameter', 'Details'], [
            ['Backup Mode',      $backupType],
            ['Destination Path', $targetPath],
            ['Archive Size',     $fileSizeFormatted],
            ['Files Included',   $filesArchived],
            ['Audit Log Status', 'Recorded in database audit trail'],
        ]);

        return Command::SUCCESS;
    }
}
