<?php

namespace App\Http\Controllers;

use App\Services\Operations\HealthChecker;
use Illuminate\Http\JsonResponse;

/**
 * Public health endpoints for uptime monitors and load balancers (B-17).
 *
 * The response is deliberately small and secret-free: only a status per
 * dependency plus a timestamp. Detailed reason codes are available to operators
 * through `php artisan ops:check`.
 */
class HealthController extends Controller
{
    public function readiness(HealthChecker $checker): JsonResponse
    {
        $result = $checker->run();

        $checks = [];

        foreach ($result['checks'] as $name => $check) {
            $checks[$name] = $check['status'];
        }

        $status = $result['status'] === HealthChecker::STATUS_OK ? 200 : 503;

        return response()->json([
            'status' => $result['status'],
            'checks' => $checks,
            'checked_at' => $result['checked_at'],
        ], $status, [
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    public function liveness(): JsonResponse
    {
        return response()->json([
            'status' => HealthChecker::STATUS_OK,
            'checked_at' => now()->toIso8601String(),
        ], 200, [
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }
}
