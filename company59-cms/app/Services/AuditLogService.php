<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class AuditLogService
{
    /**
     * Record an administrative audit log event.
     *
     * Pass $actor for events where there is no authenticated user (for
     * example a completed password reset); otherwise the current admin is
     * used. The actor's password/MFA material is never recorded.
     */
    public static function log(
        string $action,
        string $module,
        ?string $entityId = null,
        array $details = [],
        ?User $actor = null
    ): ?AuditLog {
        try {
            $user = $actor ?? auth()->user();

            return AuditLog::create([
                'user_id'    => $user?->user_id ?? $user?->id ?? null,
                'username'   => $user?->username ?? 'system',
                'action'     => $action,
                'module'     => $module,
                'entity_id'  => (string)$entityId,
                'details'    => $details,
                'ip_address' => request()?->ip() ?? '127.0.0.1',
                'user_agent' => substr((string)request()?->userAgent(), 0, 255),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record audit log', [
                'action' => $action,
                'module' => $module,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }
}
