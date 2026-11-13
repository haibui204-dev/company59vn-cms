<?php

namespace App\Services\Uploads;

use App\Contracts\VirusScannerDriver;
use App\Services\Operations\OperationsAlertHook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Upload malware-scanning hook.
 *
 * Disabled by default for local/dev (config/uploads.php). When enabled, every
 * document whose server-detected MIME type is in uploads.av.scan_mimes is
 * scanned before it is persisted. Failure behaviour:
 *
 *   - infected file            -> always rejected (no scanner setting can allow it)
 *   - scanner error/timeout/unavailable -> rejected when uploads.av.fail_closed=true (default)
 *   - scanner disabled         -> no-op, upload accepted, warning logged
 *
 * Rejections and scanner errors raise a PII-free operations alert (through the
 * existing OperationsAlertHook) and never log a candidate email, IP or file
 * name. The user-facing message is generic; the signature goes to the log only.
 */
class VirusScanner
{
    public const REJECTION_MESSAGE = 'Tệp tin không vượt qua kiểm tra an ninh. Vui lòng thử lại hoặc liên hệ bộ phận hỗ trợ.';

    private bool $warnedDisabled = false;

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
            // Fail-safe, not fail-closed: local/dev and tests may run without a
            // scanner, but the skip is visible in the log (and in production
            // monitoring) instead of being silent.
            if (! $this->warnedDisabled) {
                $this->warnedDisabled = true;

                Log::warning('Antivirus scanning is disabled; upload accepted without a malware scan', [
                    'environment' => config('app.env'),
                ]);
            }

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
        } catch (Throwable $e) {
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
        $mime = (string) $file->getMimeType();
        $threat = $result->threat === null ? null : Str::limit($result->threat, 160);

        if ($result->isInfected()) {
            Log::warning('Upload rejected by antivirus scanner', [
                'field' => $field,
                'status' => $result->status,
                'threat' => $threat,
                'mime' => $mime,
            ]);

            $this->alert('upload.av.infected', 'warning', [
                'field' => $field,
                'status' => $result->status,
                'threat' => $threat,
                'mime' => $mime,
            ]);

            throw ValidationException::withMessages([$field => self::REJECTION_MESSAGE]);
        }

        if ($result->isError()) {
            $failClosed = (bool) config('uploads.av.fail_closed', true);

            Log::critical('Antivirus scanner error during upload', [
                'field' => $field,
                'fail_closed' => $failClosed,
                'error' => $this->redact((string) $result->message),
                'mime' => $mime,
            ]);

            $this->alert('upload.av.error', $failClosed ? 'critical' : 'warning', [
                'field' => $field,
                'fail_closed' => $failClosed,
                'error' => $this->redact((string) $result->message),
                'mime' => $mime,
            ]);

            if ($failClosed) {
                throw ValidationException::withMessages([$field => self::REJECTION_MESSAGE]);
            }
        }

        return $result;
    }

    /**
     * Deliver a PII-free operations alert. The alert transport must never mask
     * the upload result, so every failure is swallowed here.
     *
     * @param array<string, mixed> $context
     */
    private function alert(string $event, string $severity, array $context): void
    {
        $webhookConfigured = false;

        try {
            $hook = app(OperationsAlertHook::class);
            $webhookConfigured = $hook->enabled();

            $hook->dispatch(array_merge([
                'event' => $event,
                'severity' => $severity,
                'application' => config('app.name'),
                'environment' => config('app.env'),
            ], $context));
        } catch (Throwable $e) {
            Log::warning('Upload antivirus alert could not be dispatched', [
                'event' => $event,
                'exception' => get_class($e),
                'webhook_configured' => $webhookConfigured,
            ]);
        }
    }

    private function redact(string $value): string
    {
        try {
            $value = app(OperationsAlertHook::class)->redactString($value);
        } catch (Throwable) {
            // Never fail the upload path on redaction.
        }

        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $value)), 300);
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
