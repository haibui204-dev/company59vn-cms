<?php

namespace App\Services\Backup;

use App\Services\Operations\OperationsAlertHook;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Backup failure hook. Always writes a critical log entry; optionally POSTs a
 * small, secret-free payload through the B-17 operations alert hook.
 *
 * The transport lives in OperationsAlertHook so backup failures and future
 * operations events share one receiver, one timeout and one redaction path.
 * This class must never throw: an alert transport failure must not mask the
 * original backup error.
 */
class BackupAlerter
{
    public function failure(string $stage, Throwable|string $error, array $context = []): bool
    {
        $message = $error instanceof Throwable ? $error->getMessage() : $error;
        $message = Str::limit(trim(preg_replace('/\s+/', ' ', $message) ?? $message), 1000);

        $hook = app(OperationsAlertHook::class);

        // Redact before logging as well as before delivery: an exception
        // message can contain a DSN, SMTP password or webhook token.
        $message = $hook->redactString($message);

        Log::critical('Backup failure', array_merge([
            'stage' => $stage,
            'error' => $message,
            'environment' => config('app.env'),
        ], $this->safeContext($context)));

        return $hook->dispatch([
            'event' => 'backup.failed',
            'severity' => 'critical',
            'application' => config('app.name'),
            'environment' => config('app.env'),
            'stage' => $stage,
            'error' => $message,
            'context' => $this->safeContext($context),
        ]);
    }

    private function safeContext(array $context): array
    {
        $allowed = ['type', 'driver', 'stage', 'archive', 'database'];
        $safe = [];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $context) && is_scalar($context[$key])) {
                $safe[$key] = $context[$key];
            }
        }

        return $safe;
    }
}
