<?php

namespace Tests\Feature;

use App\Services\Backup\BackupAlerter;
use App\Services\Operations\HealthChecker;
use App\Services\Operations\OperationsAlertHook;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OperationsReadinessTest extends TestCase
{
    public function test_operations_config_defaults_are_disabled_and_safe(): void
    {
        $this->assertFalse((bool) config('operations.alerts.enabled'));
        $this->assertEmpty(config('operations.alerts.webhook_url'));
        $this->assertNull(config('operations.provider.label'));
        $this->assertFalse((bool) config('operations.provider.waf_enabled'));
        $this->assertFalse((bool) config('operations.provider.cdn_enabled'));
        $this->assertFalse((bool) config('operations.provider.origin_lockdown'));
        $this->assertFalse((bool) config('operations.monitoring.uptime_enabled'));
        $this->assertContains('/health', (array) config('operations.monitoring.endpoints'));
        $this->assertFalse((bool) config('operations.log_shipping.enabled'));
        $this->assertNull(config('operations.log_shipping.destination'));
        $this->assertFalse((bool) config('operations.audit.offsite'));
        $this->assertGreaterThan(0, (int) config('operations.audit.retention_days'));
        $this->assertTrue((bool) config('operations.database.least_privilege.require_separate_users'));
        $this->assertFalse((bool) config('operations.database.least_privilege.shared_admin_account_allowed'));
        $this->assertNotEmpty((array) config('operations.database.least_privilege.notes'));
        $this->assertNull(config('operations.incident.contact'));
    }

    public function test_health_endpoint_returns_200_with_all_dependency_checks(): void
    {
        $response = $this->get('/health');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.app', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.cache', 'ok')
            ->assertJsonPath('checks.queue', 'ok')
            ->assertJsonPath('checks.storage', 'ok')
            ->assertJsonStructure(['status', 'checks', 'checked_at']);

        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control')
        );

        $body = (string) $response->getContent();
        $this->assertStringNotContainsString((string) config('app.key'), $body);
        $this->assertStringNotContainsStringIgnoringCase('password', $body);
        $this->assertStringNotContainsStringIgnoringCase('secret', $body);
    }

    public function test_health_liveness_endpoint_is_dependency_free(): void
    {
        $this->get('/health/live')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['status', 'checked_at']);
    }

    public function test_health_endpoint_returns_503_when_the_database_check_fails(): void
    {
        $this->app->instance(HealthChecker::class, new class extends HealthChecker {
            public function checkDatabase(): array
            {
                return ['status' => HealthChecker::STATUS_FAILED, 'detail' => 'connection_failed'];
            }
        });

        $response = $this->get('/health');

        $response->assertStatus(503)
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('checks.database', 'failed')
            ->assertJsonPath('checks.app', 'ok');

        // The public response must not leak exception messages or DSN details.
        $this->assertStringNotContainsString('connection_failed', (string) $response->getContent());
    }

    public function test_health_endpoint_returns_503_when_a_storage_path_is_unavailable(): void
    {
        config([
            'operations.health.storage_paths' => [
                storage_path('app'),
                storage_path('app/__b17_missing_health_probe__'),
            ],
        ]);

        $this->get('/health')
            ->assertStatus(503)
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('checks.storage', 'failed')
            ->assertJsonPath('checks.database', 'ok');
    }

    public function test_ops_check_command_passes_and_lists_the_runtime_checks(): void
    {
        $this->artisan('ops:check')
            ->expectsOutputToContain('database')
            ->expectsOutputToContain('cache')
            ->expectsOutputToContain('storage')
            ->expectsOutputToContain('OPS CHECK PASSED')
            ->assertExitCode(0);
    }

    public function test_ops_check_command_fails_when_a_check_fails(): void
    {
        $this->app->instance(HealthChecker::class, new class extends HealthChecker {
            public function checkCache(): array
            {
                return ['status' => HealthChecker::STATUS_FAILED, 'detail' => 'unreachable'];
            }
        });

        $this->artisan('ops:check')
            ->expectsOutputToContain('OPS CHECK FAILED')
            ->assertExitCode(1);
    }

    public function test_ops_check_json_output_is_machine_readable(): void
    {
        $exitCode = \Illuminate\Support\Facades\Artisan::call('ops:check', ['--json' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('"health"', $output);
        $this->assertStringContainsString('"status": "ok"', $output);
        $this->assertStringContainsString('"operations"', $output);
    }

    public function test_backup_failure_uses_the_operations_webhook_and_redacts_secrets(): void
    {
        config([
            'operations.alerts.enabled' => true,
            'operations.alerts.webhook_url' => 'https://ops.test/hook',
            'backup.alerts.webhook_url' => 'https://backup.test/hook',
        ]);

        Http::fake();

        // Assembled at runtime so the source tree does not contain a literal
        // private-key block; the redactor still sees the full value.
        $privateKeyFixture = '-----BEGIN' . ' RSA PRIVATE KEY----- MIIEvQIBADANBg -----END RSA PRIVATE KEY-----';

        $sent = app(BackupAlerter::class)->failure(
            'backup',
            'Import failed password=supersecret token=abc123 DB_PASSWORD=topsecretkey',
            [
                'type' => 'database',
                'database' => 'password=hunter2 ' . $privateKeyFixture,
                'password' => 'never-send',
                'api_key' => 'never-send',
                'authorization' => 'Bearer never-send',
            ]
        );

        $this->assertTrue($sent);

        Http::assertSent(static function ($request) {
            $payload = $request->data();
            $json = (string) json_encode($payload);

            return $request->url() === 'https://ops.test/hook'
                && ($payload['event'] ?? null) === 'backup.failed'
                && ($payload['severity'] ?? null) === 'critical'
                && ($payload['stage'] ?? null) === 'backup'
                && ($payload['context']['type'] ?? null) === 'database'
                && !array_key_exists('password', (array) ($payload['context'] ?? []))
                && !array_key_exists('api_key', (array) ($payload['context'] ?? []))
                && !array_key_exists('authorization', (array) ($payload['context'] ?? []))
                && !str_contains($json, 'supersecret')
                && !str_contains($json, 'abc123')
                && !str_contains($json, 'hunter2')
                && !str_contains($json, 'topsecretkey')
                && !str_contains($json, 'MIIEvQIBADANBg')
                && !str_contains($json, 'never-send');
        });
    }

    public function test_backup_failure_falls_back_to_the_backup_webhook_while_operations_alerts_are_disabled(): void
    {
        config([
            'operations.alerts.enabled' => false,
            'operations.alerts.webhook_url' => 'https://ops.test/hook',
            'backup.alerts.webhook_url' => 'https://backup.test/hook',
        ]);

        Http::fake();

        $this->assertTrue(app(BackupAlerter::class)->failure('backup', 'disk full'));

        Http::assertSent(static fn ($request) => $request->url() === 'https://backup.test/hook');
    }

    public function test_backup_failure_is_log_only_when_no_webhook_is_configured(): void
    {
        config([
            'operations.alerts.enabled' => false,
            'operations.alerts.webhook_url' => null,
            'backup.alerts.webhook_url' => null,
        ]);

        Http::fake();

        $this->assertFalse(app(BackupAlerter::class)->failure('backup', 'disk full'));
        Http::assertNothingSent();
    }

    public function test_production_rejects_a_plain_http_webhook(): void
    {
        config([
            'app.env' => 'production',
            'operations.alerts.enabled' => true,
            'operations.alerts.webhook_url' => 'http://insecure.test/hook',
            'backup.alerts.webhook_url' => null,
        ]);

        Http::fake();

        $this->assertFalse(app(OperationsAlertHook::class)->dispatch(['event' => 'test.event']));
        Http::assertNothingSent();
    }
}
