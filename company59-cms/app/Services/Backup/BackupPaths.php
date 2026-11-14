<?php

namespace App\Services\Backup;

use RuntimeException;

/**
 * Shared path handling for the backup writer and the restore drill.
 *
 * Extracted so BackupManager and RestoreDrill keep identical containment
 * rules without duplicating resolve/local-directory code.
 */
class BackupPaths
{
    public function resolve(string $path, string $emptyMessage = 'A required path is empty.'): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new RuntimeException($emptyMessage);
        }

        if (preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    public function localDirectory(string $emptyMessage = 'A required path is empty.'): string
    {
        return $this->resolve((string) config('backup.local.path', storage_path('app/backups')), $emptyMessage);
    }

    public function workRoot(string $emptyMessage = 'A required path is empty.'): string
    {
        return $this->resolve((string) config('backup.restore.temp_path', storage_path('app/temp')), $emptyMessage);
    }

    public function same(string $a, string $b): bool
    {
        $normalise = static function (string $path): string {
            $real = realpath($path);

            return strtolower(str_replace('\\', '/', $real !== false ? $real : $path));
        };

        return $normalise($a) === $normalise($b);
    }

    public function isUnsafeRelativePath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0") || str_starts_with($path, '/') || preg_match('#^[A-Za-z]:#', $path) === 1) {
            return true;
        }

        return in_array('..', explode('/', str_replace('\\', '/', $path)), true);
    }
}
