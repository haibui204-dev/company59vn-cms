<?php

namespace App\Services\Uploads;

use App\Contracts\VirusScannerDriver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Upload malware-scanning hook.
 *
 * Disabled by default (config/uploads.php). When enabled, documents whose
 * server-detected MIME type is in uploads.av.scan_mimes are scanned before
 * they are persisted. Failure behaviour:
 *
 *   - infected file            -> always rejected (no scanner setting can allow it)
 *   - scanner error/timeout    -> rejected when uploads.av.fail_closed=true (default)
 *   - scanner disabled         -> no-op, upload accepted (documented default)
 *
 * The user-facing message is generic; the signature/path goes to the log only.
 */
class VirusScanner
{
    public const REJECTION_MESSAGE = 'Tệp tin không vượt qua kiểm tra an ninh. Vui lòng thử lại hoặc liên hệ bộ phận hỗ trợ.';

    public function __construct(private VirusScannerDriver $driver)
    {
    }

    public function enabled(): bool
    {
        return (bool) config('uploads.av.enabled', false);
    }

    /**
     * Scan an uploaded file. Never throws for an infected file; callers use
     * assertClean() when they want a validation exception.
     */
    public function scan(UploadedFile $file): VirusScanResult
    {
        if (! $this->enabled()) {
            return VirusScanResult::disabled();
        }

        $path = $file->getRealPath();
        if (! is_string($path) || $path === '' || ! is_file($path)) {
            return VirusScanResult::error('Uploaded file has no readable temporary path.');
        }

        $mime = $this->detectMime($path);
        $allowed = array_map('strval', (array) config('uploads.av.scan_mimes', ['application/pdf']));
        if (! in_array($mime, $allowed, true)) {
            return VirusScanResult::skipped($mime === '' ? 'mime-unknown' : $mime);
        }

        try {
            return $this->driver->scan($path);
        } catch (\Throwable $e) {
            // An adapter bug must not fail open silently.
            return VirusScanResult::error('Antivirus adapter exception: ' . $e->getMessage());
        }
    }

    /**
     * Scan and throw a ValidationException when the file must be rejected.
     */
    public function assertClean(UploadedFile $file, string $field = 'file'): VirusScanResult
    {
        $result = $this->scan($file);

        if ($result->isInfected()) {
            Log::warning('Upload rejected by antivirus scanner', [
                'field' => $field,
                'status' => $result->status,
                'threat' => $result->threat,
                'mime' => $file->getMimeType(),
            ]);

            throw ValidationException::withMessages([$field => self::REJECTION_MESSAGE]);
        }

        if ($result->isError()) {
            $failClosed = (bool) config('uploads.av.fail_closed', true);

            Log::critical('Antivirus scanner error during upload', [
                'field' => $field,
                'fail_closed' => $failClosed,
                'error' => $result->message,
                'mime' => $file->getMimeType(),
            ]);

            if ($failClosed) {
                throw ValidationException::withMessages([$field => self::REJECTION_MESSAGE]);
            }
        }

        return $result;
    }

    private function detectMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (! $finfo) {
            return '';
        }

        $mime = finfo_file($finfo, $path) ?: '';
        finfo_close($finfo);

        return is_string($mime) ? $mime : '';
    }
}
