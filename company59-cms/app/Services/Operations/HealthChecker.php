<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Cheap, read-only readiness probes for the public /health endpoint and the
 * `ops:check` command.
 *
 * The probe never writes application data. It does a single cache put/get/
 * forget with a random key, opens the database connection, inspects the queue
 * configuration and checks storage writability. Failures return a stable,
 * secret-free reason code; exception messages are never exposed or logged
 * here because they can contain credentials or DSN details.
 */
class HealthChecker
{
    public const STATUS_OK = 'ok';
    public const STATUS_FAILED = 'failed';

    /**
     * @return array{status: string, checks: array<string, array{status: string, detail: string}>, checked_at: string}
     */
    public function run(): array
    {
        $checks = [
            'app' => $this->checkApp(),
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'queue' => $this->checkQueue(),
            'storage' => $this->checkStorage(),
        ];

        $healthy = true;

        foreach ($checks as $check) {
            if (($check['status'] ?? self::STATUS_FAILED) !== self::STATUS_OK) {
                $healthy = false;
                break;
            }
        }

        return [
            'status' => $healthy ? self::STATUS_OK : self::STATUS_FAILED,
            'checks' => $checks,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{status: string, detail: string}
     */
    public function checkApp(): array
    {
        $key = (string) config('app.key');

        return $key !== ''
            ? $this->ok('application key configured')
            : $this->failed('application_key_missing');
    }

    /**
     * @return array{status: string, detail: string}
     */
    public function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            DB::connection()->select('select 1');

            return $this->ok('connected');
        } catch (Throwable $e) {
            return $this->failed('connection_failed');
        }
    }

    /**
     * @return array{status: string, detail: string}
     */
    public function checkCache(): array
    {
        $key = 'ops-health-' . Str::random(16);

        try {
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            return $value === 'ok'
                ? $this->ok('read/write reachable')
                : $this->failed('read_after_write_failed');
        } catch (Throwable $e) {
            return $this->failed('unreachable');
        }
    }

    /**
     * @return array{status: string, detail: string}
     */
    public function checkQueue(): array
    {
        $name = (string) config('queue.default');
        $connections = (array) config('queue.connections', []);
        $connection = $connections[$name] ?? null;

        if (!is_array($connection)) {
            return $this->failed('unknown_connection');
        }

        $driver = (string) ($connection['driver'] ?? '');

        if ($driver === 'sync') {
            return $this->ok('sync (inline)');
        }

        if ($driver === 'database') {
            $table = (string) ($connection['table'] ?? 'jobs');

            try {
                return Schema::hasTable($table)
                    ? $this->ok('database table present')
                    : $this->failed('queue_table_missing');
            } catch (Throwable $e) {
                return $this->failed('queue_table_unavailable');
            }
        }

        // Remote queue drivers are checked for configuration only; probing them
        // on every uptime request would create load and false failures.
        if (in_array($driver, ['redis', 'sqs', 'beanstalkd'], true)) {
            return $this->ok($driver . ' configured');
        }

        return $this->failed('unsupported_driver');
    }

    /**
     * @return array{status: string, detail: string}
     */
    public function checkStorage(): array
    {
        $paths = array_values(array_filter(
            (array) config('operations.health.storage_paths', []),
            static fn ($path) => is_string($path) && $path !== ''
        ));

        if ($paths === []) {
            return $this->failed('no_storage_paths_configured');
        }

        $unavailable = 0;

        foreach ($paths as $path) {
            if (!is_dir($path) || !is_writable($path)) {
                $unavailable++;
            }
        }

        return $unavailable === 0
            ? $this->ok(count($paths) . ' paths writable')
            : $this->failed($unavailable . ' of ' . count($paths) . ' paths unavailable');
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function ok(string $detail): array
    {
        return ['status' => self::STATUS_OK, 'detail' => $detail];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function failed(string $detail): array
    {
        return ['status' => self::STATUS_FAILED, 'detail' => $detail];
    }
}
