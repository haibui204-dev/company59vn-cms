<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Transport for operations alerts.
 *
 * B-17 wires the B-06 backup failure alert through this hook so one receiver
 * and one payload shape can be used for all operations events. The hook is
 * disabled unless a webhook is configured; it never throws and never sends
 * credentials, PII or raw exception messages.
 *
 * Precedence:
 *   1. OPS_ALERT_WEBHOOK_URL when OPS_ALERTS_ENABLED=true
 *   2. BACKUP_ALERT_WEBHOOK_URL (B-06 fallback while OD-21 is open)
 *   3. no delivery (log-only)
 */
class OperationsAlertHook
{
    private const MAX_STRING_LENGTH = 1000;
    private const MAX_ITEMS = 50;
    private const MAX_DEPTH = 4;

    private const SENSITIVE_KEY_PATTERN = '/(password|passwd|secret|token|authorization|cookie|credential|private[_-]?key|api[_-]?key|dsn)/i';

    public function enabled(): bool
    {
        return $this->webhookUrl() !== null;
    }

    /**
     * Resolve the receiver without ever printing it.
     */
    public function webhookUrl(): ?string
    {
        $operationsUrl = trim((string) config('operations.alerts.webhook_url'));

        if (
            $operationsUrl !== ''
            && (bool) config('operations.alerts.enabled', false)
            && $this->isAllowedUrl($operationsUrl)
        ) {
            return $operationsUrl;
        }

        $backupUrl = trim((string) config('backup.alerts.webhook_url'));

        if ($backupUrl !== '' && $this->isAllowedUrl($backupUrl)) {
            return $backupUrl;
        }

        return null;
    }

    /**
     * Deliver a sanitized event payload. Returns true only on a 2xx response.
     *
     * @param array<string, mixed> $event
     */
    public function dispatch(array $event): bool
    {
        $url = $this->webhookUrl();

        if ($url === null) {
            return false;
        }

        $payload = $this->sanitize($event);

        if (!isset($payload['event']) || !is_string($payload['event']) || $payload['event'] === '') {
            $payload['event'] = 'operations.unknown';
        }

        $payload['occurred_at'] = is_string($payload['occurred_at'] ?? null)
            ? $payload['occurred_at']
            : now()->toIso8601String();

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);

            if (!$response->successful()) {
                Log::warning('Operations alert webhook returned a non-success response', [
                    'event' => $payload['event'],
                    'status' => $response->status(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            // The message may contain the webhook URL or credentials; only the
            // exception class is safe to log.
            Log::warning('Operations alert webhook failed', [
                'event' => $payload['event'],
                'exception' => get_class($e),
            ]);

            return false;
        }
    }

    /**
     * Remove secret-looking keys and redact secret-looking values recursively.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function sanitize(array $data): array
    {
        return $this->sanitizeArray($data, 1);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function sanitizeArray(array $data, int $depth): array
    {
        if ($depth > self::MAX_DEPTH) {
            return ['truncated' => true];
        }

        $clean = [];
        $count = 0;

        foreach ($data as $key => $value) {
            $key = (string) $key;

            if ($count >= self::MAX_ITEMS) {
                $clean['truncated'] = true;
                break;
            }

            $count++;

            if ($this->isSensitiveKey($key)) {
                continue;
            }

            $clean[Str::limit($key, 64, '')] = $this->sanitizeValue($value, $depth);
        }

        return $clean;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private function sanitizeValue($value, int $depth)
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_array($value)) {
            return $this->sanitizeArray($value, $depth + 1);
        }

        if (is_object($value)) {
            return '[object]';
        }

        $string = $this->redactString((string) $value);

        return Str::limit($string, self::MAX_STRING_LENGTH);
    }

    public function redactString(string $value): string
    {
        // Full private-key blocks first (header + body).
        $value = (string) preg_replace(
            '/-----BEGIN [A-Z ]*PRIVATE KEY-----.*?-----END [A-Z ]*PRIVATE KEY-----/s',
            '[redacted-private-key]',
            $value
        );

        // scheme://user:password@host -> scheme://[redacted]@host
        $value = (string) preg_replace('#(https?://)[^/@\s]+@#i', '$1[redacted]@', $value);

        // key=value / key: value pairs, including DB_PASSWORD=... and
        // X-Api-Key: ... forms.
        $value = (string) preg_replace(
            '/((?<![A-Za-z0-9])(?:password|passwd|pwd|secret|token|api[_-]?key|authorization))(\s*[=:]\s*)([^\s,;&\'"]+)/i',
            '$1$2[redacted]',
            $value
        );

        // Bearer tokens and private-key headers that did not have an end marker.
        $value = (string) preg_replace('/\b(Bearer\s+)[A-Za-z0-9._~+\/-]+/i', '$1[redacted]', $value);
        $value = (string) preg_replace('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', '[redacted-private-key]', $value);

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        return (bool) preg_match(self::SENSITIVE_KEY_PATTERN, $key);
    }

    private function timeoutSeconds(): int
    {
        $timeout = (int) config('operations.alerts.timeout_seconds', 0);

        if ($timeout <= 0) {
            $timeout = (int) config('backup.alerts.timeout_seconds', 10);
        }

        return max(1, min(60, $timeout));
    }

    private function isAllowedUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        // Production receivers must be HTTPS; a plain-HTTP webhook would leak
        // the event payload (and any redaction mistakes) on the wire.
        if (config('app.env') === 'production' && $scheme !== 'https') {
            return false;
        }

        return true;
    }
}
