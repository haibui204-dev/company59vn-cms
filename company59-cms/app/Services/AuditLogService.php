<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;

class AuditLogService
{
    /**
     * Record an administrative audit log event.
     */
    public static function log(
        string $action,
        string $module,
        ?string $entityId = null,
        array $details = []
    ): ?AuditLog {
        try {
            $user = auth()->user();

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
