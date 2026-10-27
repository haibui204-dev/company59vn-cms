<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Offsite upload hook for the encrypted archive + SHA-256 sidecar.
 *
 * Disabled by default until OD-11 names the provider, bucket, key custody and
 * object-lock retention. When enabled, the destination is a Laravel filesystem
 * disk (S3-compatible or equivalent). Object lock/immutability is enforced by
 * the provider bucket policy; this hook records the requested retention in the
 * result and manifest.
 */
class OffsiteUploader
{
    public function enabled(): bool
    {
        return (bool) config('backup.offsite.enabled', false);
    }

    /**
     * @return array{status:string,reason?:string,disk?:string,path?:string,files?:int,object_lock_days?:int}
     */
    public function upload(string $archivePath, string $checksumPath): array
    {
        if (!$this->enabled()) {
            return [
                'status' => 'skipped',
                'reason' => 'OD-11 pending: offsite provider, bucket, key custody and retention are not configured.',
            ];
        }

        $diskName = (string) config('backup.offsite.disk', 's3');
        $prefix = trim((string) config('backup.offsite.path', 'company59/backups'), '/');
        $objectLockDays = (int) config('backup.offsite.object_lock_days', 0);

        $disk = Storage::disk($diskName);
        $uploaded = 0;

        foreach ([$archivePath, $checksumPath] as $file) {
            if (!is_file($file)) {
                throw new RuntimeException("Offsite backup source is missing: {$file}");
            }

            $remotePath = ($prefix !== '' ? $prefix . '/' : '') . basename($file);
            $stream = fopen($file, 'rb');
            if ($stream === false) {
                throw new RuntimeException("Unable to open backup for offsite upload: {$file}");
            }

            try {
                $ok = $disk->put($remotePath, $stream, ['visibility' => 'private']);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if ($ok === false) {
                throw new RuntimeException("Offsite upload failed for {$remotePath}");
            }

            if (!$disk->exists($remotePath)) {
                throw new RuntimeException("Offsite object missing after upload: {$remotePath}");
            }

            $remoteSize = $disk->size($remotePath);
            if ($remoteSize !== false && (int) $remoteSize !== (int) filesize($file)) {
                throw new RuntimeException("Offsite object size mismatch for {$remotePath}");
            }

            $uploaded++;
        }

        return [
            'status' => 'uploaded',
            'disk' => $diskName,
            'path' => $prefix,
            'files' => $uploaded,
            'object_lock_days' => $objectLockDays,
            'immutability' => $objectLockDays > 0
                ? 'Provider bucket object-lock policy required for ' . $objectLockDays . ' days.'
                : 'Not configured; OD-11 must set object-lock retention.',
        ];
    }
}
