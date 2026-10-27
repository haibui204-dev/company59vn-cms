<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Orchestrates a backup: consistent DB dump, manifest + checksums, private CVs,
 * public uploads, authenticated encryption, local storage, optional offsite
 * upload hook and retention pruning.
 */
class BackupManager
{
    public function __construct(
        private DatabaseDumper $dumper,
        private BackupEncryptor $encryptor,
        private OffsiteUploader $offsite
    ) {
    }

    /**
     * @param callable(string):void|null $progress
     */
    public function create(string $type = 'full', array $options = [], ?callable $progress = null): array
    {
        $type = strtolower($type);
        if (!in_array($type, ['full', 'database'], true)) {
            throw new RuntimeException("Unknown backup type [{$type}]; use full or database.");
        }

        if (!(bool) config('backup.enabled', true)) {
            throw new RuntimeException('Backups are disabled by BACKUP_ENABLED=false.');
        }

        $this->assertEncryptionPolicy();

        $progress ??= static function (string $message): void {
        };

        $allowJsonFallback = (bool) ($options['json_fallback'] ?? false);
        $includeOffsite = (bool) ($options['offsite'] ?? true);
        $prune = (bool) ($options['prune'] ?? true);
        $stamp = now()->format('Y-m-d_His');
        $workDirectory = $this->workRoot() . DIRECTORY_SEPARATOR . 'backup-work-' . $stamp . '-' . Str::lower(Str::random(6));

        if (!is_dir($workDirectory) && !@mkdir($workDirectory, 0750, true) && !is_dir($workDirectory)) {
            throw new RuntimeException("Unable to create backup work directory: {$workDirectory}");
        }

        try {
            $progress("Database dump ({$type})...");
            $database = $this->dumper->dump($workDirectory, $allowJsonFallback);
            $progress(sprintf(
                '  database: %s, %d tables, %s',
                $database['format'],
                $database['table_count'],
                $this->formatBytes((int) $database['bytes'])
            ));

            $archiveBase = $workDirectory . DIRECTORY_SEPARATOR . 'company59_backup_' . $type . '_' . $stamp . '_' . Str::lower(Str::random(4));
            $progress('Building archive and manifest...');
            $archive = $this->buildArchive($archiveBase . '.zip', $type, $database, $progress);

            $plainArchive = $archive['path'];
            $artifact = $plainArchive;

            if ($this->encryptor->isEnabled()) {
                $progress('Encrypting archive (' . $this->encryptor->method() . ')...');
                $artifact = $this->encryptor->encryptFile($plainArchive);
                @unlink($plainArchive);
            } else {
                $progress('WARNING: encryption is disabled; this archive contains production data in plaintext.');
            }

            $localDirectory = $this->localDirectory();
            if (!is_dir($localDirectory) && !@mkdir($localDirectory, 0750, true) && !is_dir($localDirectory)) {
                throw new RuntimeException("Unable to create local backup directory: {$localDirectory}");
            }

            $finalPath = $localDirectory . DIRECTORY_SEPARATOR . basename($artifact);
            $this->moveFile($artifact, $finalPath);

            clearstatcache(true, $finalPath);
            $size = filesize($finalPath);
            if ($size === false) {
                throw new RuntimeException('Unable to stat the completed backup archive.');
            }
            $sha256 = hash_file('sha256', $finalPath);

            $checksumPath = $finalPath . '.sha256';
            if (file_put_contents($checksumPath, $sha256 . '  ' . basename($finalPath) . PHP_EOL, LOCK_EX) === false) {
                throw new RuntimeException('Unable to write the backup checksum sidecar.');
            }

            $offsiteResult = $includeOffsite
                ? $this->offsite->upload($finalPath, $checksumPath)
                : ['status' => 'skipped', 'reason' => 'Disabled for this run (--no-offsite).'];

            if ($offsiteResult['status'] === 'uploaded') {
                $progress('Offsite copy uploaded to ' . $offsiteResult['disk'] . ':' . $offsiteResult['path']);
            } else {
                $progress('Offsite copy SKIPPED (OD-11 pending).');
            }

            $pruned = $prune ? $this->prune($localDirectory) : 0;
            if ($pruned > 0) {
                $progress("Retention pruned {$pruned} old archive(s).");
            }

            return [
                'type' => $type,
                'archive' => $finalPath,
                'checksum_file' => $checksumPath,
                'size_bytes' => $size,
                'size_human' => $this->formatBytes($size),
                'sha256' => $sha256,
                'encrypted' => $this->encryptor->isEnabled(),
                'encryption_method' => $this->encryptor->method(),
                'key_fingerprint' => $this->encryptor->isEnabled() ? $this->encryptor->keyFingerprint() : null,
                'database' => [
                    'driver' => $database['driver'],
                    'format' => $database['format'],
                    'file' => $database['file'],
                    'table_count' => $database['table_count'],
                    'bytes' => $database['bytes'],
                    'sha256' => $database['sha256'],
                    'restorable' => $database['restorable'],
                ],
                'groups' => $archive['groups'],
                'files' => $archive['files'],
                'bytes' => $archive['bytes'],
                'checksums_sha256' => $archive['checksums_sha256'],
                'offsite' => $offsiteResult,
                'pruned' => $pruned,
            ];
        } finally {
            if (is_dir($workDirectory)) {
                File::deleteDirectory($workDirectory);
            }
        }
    }

    /**
     * @param callable(string):void $progress
     */
    private function buildArchive(string $archivePath, string $type, array $database, callable $progress): array
    {
        $zip = new ZipArchive();
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Unable to create backup archive: {$archivePath}");
        }

        $checksums = [];
        $groups = [];
        $totalBytes = 0;

        try {
            $this->addFileToArchive($zip, $database['path'], $database['file'], $checksums);
            $totalBytes += (int) $database['bytes'];

            if ($type === 'full') {
                $fileGroups = [
                    'private_cv' => [
                        'source' => (string) config('backup.paths.private.cv'),
                        'prefix' => 'private/cv',
                    ],
                    'public_uploads' => [
                        'source' => (string) config('backup.paths.public.uploads'),
                        'prefix' => 'uploads',
                    ],
                    'public_storage' => [
                        'source' => (string) config('backup.paths.public.storage'),
                        'prefix' => 'storage/public',
                    ],
                ];

                foreach ($fileGroups as $label => $group) {
                    $groupResult = $this->addDirectory($zip, $group['source'], $group['prefix'], $checksums);
                    $groups[$label] = $groupResult;
                    $totalBytes += $groupResult['bytes'];

                    $progress(sprintf(
                        '  %s: %d files, %s',
                        $label,
                        $groupResult['files'],
                        $this->formatBytes($groupResult['bytes'])
                    ));
                }
            }

            $runtime = $this->runtimeConfig();
            $this->addStringToArchive($zip, 'config/runtime.json', $runtime, $checksums);

            ksort($checksums);
            $checksumLines = '';
            foreach ($checksums as $path => $hash) {
                $checksumLines .= $hash . '  ' . $path . PHP_EOL;
            }

            $zip->addFromString('checksums.sha256', $checksumLines);
            $checksumsSha256 = hash('sha256', $checksumLines);

            $manifest = [
                'schema' => 'c59-backup/1',
                'application' => config('app.name'),
                'environment' => config('app.env'),
                'type' => $type,
                'created_at' => now()->toIso8601String(),
                'timezone' => config('app.timezone'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'database' => [
                    'driver' => $database['driver'],
                    'format' => $database['format'],
                    'file' => $database['file'],
                    'table_count' => $database['table_count'],
                    'bytes' => $database['bytes'],
                    'sha256' => $database['sha256'],
                    'restorable' => $database['restorable'],
                ],
                'groups' => $groups,
                'totals' => [
                    'files' => count($checksums),
                    'bytes' => $totalBytes,
                ],
                'checksums' => [
                    'file' => 'checksums.sha256',
                    'entries' => count($checksums),
                    'sha256' => $checksumsSha256,
                ],
                'encryption' => [
                    'method' => $this->encryptor->method(),
                    'enabled' => $this->encryptor->isEnabled(),
                    'key_id' => $this->encryptor->keyId(),
                    // Ciphertext is produced after the manifest; the sidecar is authoritative.
                ],
                'offsite' => [
                    'enabled' => $this->offsite->enabled(),
                    'object_lock_days' => (int) config('backup.offsite.object_lock_days', 0),
                ],
                'objectives' => [
                    'rpo_hours' => (int) config('backup.rpo_hours', 24),
                    'rto_hours' => (int) config('backup.rto_hours', 8),
                ],
                'environment_files' => [
                    'included' => false,
                    'note' => 'Environment files are never archived. Secrets are not copied into backups.',
                ],
            ];

            $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($manifestJson === false) {
                throw new RuntimeException('Unable to encode the backup manifest.');
            }

            $zip->addFromString('manifest.json', $manifestJson);

            if ($zip->close() !== true) {
                throw new RuntimeException('Unable to finalise the backup archive.');
            }

            return [
                'path' => $archivePath,
                'files' => count($checksums),
                'bytes' => $totalBytes,
                'groups' => $groups,
                'checksums_sha256' => $checksumsSha256,
            ];
        } catch (\Throwable $e) {
            $zip->close();
            @unlink($archivePath);
            throw $e;
        }
    }

    /**
     * @param array<string,string> $checksums
     */
    private function addDirectory(ZipArchive $zip, string $source, string $prefix, array &$checksums): array
    {
        $source = $this->resolvePath($source);
        if (!is_dir($source)) {
            return ['files' => 0, 'bytes' => 0, 'missing' => true];
        }

        $files = 0;
        $bytes = 0;
        $sourceReal = realpath($source);

        foreach (File::allFiles($source, true) as $file) {
            $realPath = $file->getRealPath();
            if ($realPath === false || !is_file($realPath)) {
                continue;
            }

            if ($sourceReal !== false && !$this->isPathInside($realPath, $sourceReal)) {
                throw new RuntimeException("Refusing to archive a file outside {$source}: {$realPath}");
            }

            $relative = str_replace('\\', '/', $file->getRelativePathname());
            if ($this->isEnvironmentFile($relative)) {
                continue;
            }

            $entry = trim($prefix, '/') . '/' . ltrim($relative, '/');
            $size = (int) $file->getSize();
            $this->addFileToArchive($zip, $realPath, $entry, $checksums);
            $bytes += $size;
            $files++;
        }

        return ['files' => $files, 'bytes' => $bytes, 'missing' => false];
    }

    /**
     * @param array<string,string> $checksums
     */
    private function addFileToArchive(ZipArchive $zip, string $source, string $archivePath, array &$checksums): void
    {
        if ($this->isEnvironmentFile($archivePath)) {
            return;
        }

        if (isset($checksums[$archivePath])) {
            throw new RuntimeException("Duplicate backup archive path: {$archivePath}");
        }

        $hash = hash_file('sha256', $source);
        if ($hash === false) {
            throw new RuntimeException("Unable to hash backup source: {$source}");
        }

        if (!$zip->addFile($source, $archivePath)) {
            throw new RuntimeException("Unable to add {$archivePath} to the backup archive.");
        }

        $checksums[$archivePath] = $hash;
    }

    /**
     * @param array<string,string> $checksums
     */
    private function addStringToArchive(ZipArchive $zip, string $archivePath, string $contents, array &$checksums): void
    {
        $hash = hash('sha256', $contents);
        if (!$zip->addFromString($archivePath, $contents)) {
            throw new RuntimeException("Unable to add {$archivePath} to the backup archive.");
        }
        $checksums[$archivePath] = $hash;
    }

    private function runtimeConfig(): string
    {
        $runtime = [
            'app_name' => config('app.name'),
            'app_env' => config('app.env'),
            'app_debug' => (bool) config('app.debug'),
            'app_timezone' => config('app.timezone'),
            'db_driver' => config('database.default'),
            'queue_connection' => config('queue.default'),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'session_encrypt' => (bool) config('session.encrypt'),
            'filesystem_default' => config('filesystems.default'),
            'backup_rpo_hours' => (int) config('backup.rpo_hours', 24),
            'backup_rto_hours' => (int) config('backup.rto_hours', 8),
            'generated_at' => now()->toIso8601String(),
            'note' => 'Non-secret runtime settings only. Environment values and credentials are excluded.',
        ];

        $json = json_encode($runtime, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Unable to encode sanitized runtime configuration.');
        }

        return $json;
    }

    private function prune(string $directory): int
    {
        $days = (int) config('backup.local.retention_days', 0);
        if ($days <= 0) {
            return 0;
        }

        $keepMinimum = max(0, (int) config('backup.local.keep_minimum', 0));
        $cutoff = now()->subDays($days)->getTimestamp();
        $archives = [];

        foreach (glob($directory . DIRECTORY_SEPARATOR . 'company59_backup_*') ?: [] as $file) {
            if (!preg_match('/\.zip(\.enc)?$/', $file) || !is_file($file)) {
                continue;
            }
            $archives[] = $file;
        }

        usort($archives, static fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        $deleted = 0;
        foreach ($archives as $index => $file) {
            if ($index < $keepMinimum) {
                continue;
            }

            $mtime = filemtime($file);
            if ($mtime === false || $mtime >= $cutoff) {
                continue;
            }

            if (@unlink($file)) {
                @unlink($file . '.sha256');
                $deleted++;
            }
        }

        return $deleted;
    }

    private function assertEncryptionPolicy(): void
    {
        $method = $this->encryptor->method();

        if ($method === BackupEncryptor::METHOD_NONE) {
            $allowed = app()->environment(['local', 'testing'])
                || (bool) config('backup.encryption.allow_unencrypted', false);

            if (!$allowed) {
                throw new RuntimeException(
                    'Backup encryption is disabled. Set a supported BACKUP_ENCRYPTION_METHOD and key, '
                    . 'or explicitly set BACKUP_ALLOW_UNENCRYPTED=true for a documented exception.'
                );
            }

            return;
        }

        if ($method !== BackupEncryptor::METHOD) {
            throw new RuntimeException("Unsupported backup encryption method [{$method}].");
        }
    }

    private function localDirectory(): string
    {
        return $this->resolvePath((string) config('backup.local.path', storage_path('app/backups')));
    }

    private function workRoot(): string
    {
        return $this->resolvePath((string) config('backup.restore.temp_path', storage_path('app/temp')));
    }

    private function resolvePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new RuntimeException('A backup path is configured as empty.');
        }

        if (preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function isEnvironmentFile(string $path): bool
    {
        $basename = strtolower(basename(str_replace('\\', '/', $path)));

        return str_starts_with($basename, '.env');
    }

    private function isPathInside(string $candidate, string $root): bool
    {
        $candidate = str_replace('\\', '/', realpath($candidate) ?: $candidate);
        $root = rtrim(str_replace('\\', '/', realpath($root) ?: $root), '/');

        return $candidate === $root || str_starts_with($candidate, $root . '/');
    }

    private function moveFile(string $source, string $destination): void
    {
        if (@rename($source, $destination)) {
            return;
        }

        if (!@copy($source, $destination)) {
            throw new RuntimeException("Unable to move the backup archive to {$destination}");
        }

        @unlink($source);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}
