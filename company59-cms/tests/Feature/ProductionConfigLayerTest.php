<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustHosts;
use App\Models\User;
use App\Services\ProductionDataCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Tests\TestCase;

class ProductionConfigLayerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep the test self-contained on a freshly created testing.sqlite.
        // CI runs migrate:fresh before the suite; local runs may not.
        if (! Schema::hasTable('jobs')) {
            $this->artisan('migrate', [
                '--path' => base_path('database/migrations/2026_10_27_000001_create_queue_tables.php'),
                '--realpath' => true,
            ])->assertExitCode(0);
        }
    }

    public function test_mail_config_loads_and_array_mailer_does_not_use_a_real_transport(): void
    {
        $this->assertNotNull(config('mail.default'));
        $this->assertSame('smtp', config('mail.mailers.smtp.transport'));
        $this->assertSame('array', config('mail.mailers.array.transport'));
        $this->assertSame('log', config('mail.mailers.log.transport'));

        $transport = Mail::mailer('array')->getSymfonyTransport();

        Mail::mailer('array')->raw('B-02 mail probe', function ($message) {
            $message->to('probe@example.test')->subject('B-02 mail probe');
        });

        $this->assertCount(1, $transport->messages());
    }

    public function test_queue_config_defines_sync_database_and_queue_tables(): void
    {
        $this->assertSame('sync', config('queue.connections.sync.driver'));
        $this->assertSame('database', config('queue.connections.database.driver'));
        $this->assertSame('jobs', config('queue.connections.database.table'));
        $this->assertSame('failed_jobs', config('queue.failed.table'));
        $this->assertSame('job_batches', config('queue.batching.table'));

        $this->assertTrue(Schema::hasTable('jobs'));
        $this->assertTrue(Schema::hasTable('job_batches'));
        $this->assertTrue(Schema::hasTable('failed_jobs'));
    }

    public function test_logging_defines_a_daily_channel_with_retention(): void
    {
        $this->assertSame('daily', config('logging.channels.daily.driver'));
        $this->assertGreaterThanOrEqual(1, (int) config('logging.channels.daily.days'));
    }

    public function test_session_config_has_safe_defaults_and_env_overrides(): void
    {
        $defaults = require config_path('session.php');

        $this->assertFalse($defaults['encrypt']);
        $this->assertTrue($defaults['http_only']);
        $this->assertSame('lax', $defaults['same_site']);

        $original = [];
        $overrides = [
            'SESSION_ENCRYPT'   => 'true',
            'SESSION_HTTP_ONLY' => 'false',
            'SESSION_SAME_SITE' => 'strict',
        ];

        try {
            foreach ($overrides as $key => $value) {
                $original[$key] = $_ENV[$key] ?? null;
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }

            $overridden = require config_path('session.php');

            $this->assertTrue($overridden['encrypt']);
            $this->assertFalse($overridden['http_only']);
            $this->assertSame('strict', $overridden['same_site']);
        } finally {
            foreach ($original as $key => $value) {
                if ($value === null) {
                    unset($_ENV[$key], $_SERVER[$key]);
                } else {
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
    }

    public function test_session_encryption_wraps_the_session_store(): void
    {
        config(['session.encrypt' => true, 'session.driver' => 'array']);

        $manager = new \Illuminate\Session\SessionManager($this->app);
        $store = $manager->driver('array');

        $this->assertInstanceOf(\Illuminate\Session\EncryptedStore::class, $store);
    }

    public function test_trusted_hosts_reject_a_forged_host_and_accept_configured_hosts(): void
    {
        config([
            'app.url' => 'https://cms.company59.test',
            'app.trusted_hosts' => 'portal.company59.test,*.company59.test',
        ]);

        $hosts = app(TrustHosts::class)->hosts();

        $this->assertNotEmpty($hosts);

        try {
            Request::setTrustedHosts($hosts);

            $this->assertSame('cms.company59.test', Request::create('https://cms.company59.test/')->getHost());
            $this->assertSame('portal.company59.test', Request::create('https://portal.company59.test/')->getHost());
            $this->assertSame('sub.company59.test', Request::create('https://sub.company59.test/')->getHost());

            $this->expectException(SuspiciousOperationException::class);
            Request::create('https://evil.example/')->getHost();
        } finally {
            Request::setTrustedHosts([]);
        }
    }

    public function test_password_reset_urls_ignore_the_request_host(): void
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $this->assertNotSame('', $appUrl);

        $this->withHeader('Host', 'evil.example')->get('/');

        $resetUrl = route('admin.password.reset', [
            'token' => 'host-poisoning-probe',
            'email' => 'probe@example.test',
        ]);

        $this->assertStringStartsWith($appUrl, $resetUrl);
        $this->assertStringNotContainsString('evil.example', $resetUrl);
        $this->assertStringNotContainsString('evil.example', url('/'));
    }

    public function test_full_deploy_verify_reports_config_checks_and_warns_on_report_only_csp(): void
    {
        $this->bindCleanDemoContentCheck();
        $this->configureProductionShape();
        $this->disableFixtureAccounts();

        $this->artisan('deploy:verify', ['--full' => true])
            ->expectsOutputToContain('Mail Transport')
            ->expectsOutputToContain('Queue Connection')
            ->expectsOutputToContain('Daily Logging Channel')
            ->expectsOutputToContain('Session Encryption')
            ->expectsOutputToContain('Trusted Proxies')
            ->expectsOutputToContain('Trusted Hosts Middleware')
            ->expectsOutputToContain('HTTPS Application URL')
            ->expectsOutputToContain('CSP is report-only')
            ->expectsOutputToContain('1 warning(s) detected')
            ->expectsOutputToContain('Demo Content Markers')
            ->expectsOutputToContain('ALL PRODUCTION READINESS CHECKS PASSED')
            ->assertExitCode(0);
    }

    public function test_strict_mode_fails_while_csp_is_report_only(): void
    {
        $this->bindCleanDemoContentCheck();
        $this->configureProductionShape();
        $this->disableFixtureAccounts();

        config(['security.csp.report_only' => true]);

        // B-04c: report-only is a WARN, so the strict gate cannot pass before
        // the policy is enforced. This is the owner gate for browser QA.
        $this->artisan('deploy:verify', ['--strict' => true])
            ->expectsOutputToContain('CSP is report-only')
            ->expectsOutputToContain('STRICT MODE: 1 warning')
            ->assertExitCode(1);
    }

    public function test_strict_mode_passes_with_an_enforcing_csp(): void
    {
        $this->bindCleanDemoContentCheck();
        $this->configureProductionShape();
        $this->disableFixtureAccounts();

        config(['security.csp.report_only' => false]);

        $this->artisan('deploy:verify', ['--strict' => true])
            ->expectsOutputToContain('Content Security Policy')
            ->expectsOutputToContain('ALL PRODUCTION READINESS CHECKS PASSED')
            ->assertExitCode(0);
    }

    public function test_csp_script_unsafe_inline_is_a_hard_failure(): void
    {
        $this->bindCleanDemoContentCheck();
        $this->configureProductionShape();
        $this->disableFixtureAccounts();

        // Simulate a policy that regressed to script-src 'unsafe-inline'. This
        // is a FAIL, not a WARN: strict mode is not required to reject it.
        $this->app->bind(SecurityHeaders::class, static fn () => new class extends SecurityHeaders {
            public function handle(
                \Illuminate\Http\Request $request,
                \Closure $next
            ): \Symfony\Component\HttpFoundation\Response {
                $response = $next($request);
                $response->headers->remove('Content-Security-Policy');
                $response->headers->set('Content-Security-Policy-Report-Only', "default-src 'self'; script-src 'self' 'unsafe-inline';");

                return $response;
            }
        });

        $this->artisan('deploy:verify', ['--full' => true])
            ->expectsOutputToContain("script-src still allows 'unsafe-inline'")
            ->assertExitCode(1);
    }

    public function test_csp_missing_nonce_is_a_hard_failure(): void
    {
        $this->bindCleanDemoContentCheck();
        $this->configureProductionShape();
        $this->disableFixtureAccounts();

        $this->app->bind(SecurityHeaders::class, static fn () => new class extends SecurityHeaders {
            public function handle(
                \Illuminate\Http\Request $request,
                \Closure $next
            ): \Symfony\Component\HttpFoundation\Response {
                $response = $next($request);
                $response->headers->remove('Content-Security-Policy');
                $response->headers->set('Content-Security-Policy-Report-Only', "default-src 'self'; script-src 'self' https://example.test;");

                return $response;
            }
        });

        $this->artisan('deploy:verify', ['--full' => true])
            ->expectsOutputToContain('script-src does not use a per-request nonce')
            ->assertExitCode(1);
    }

    /**
     * The config-layer test must be hermetic: it proves the config checks, not
     * the contents of the shared testing.sqlite (which contains demo rows from
     * migrate --seed). The real demo gate is covered by ProductionDataCheckTest.
     */
    private function bindCleanDemoContentCheck(): void
    {
        $this->app->instance(ProductionDataCheck::class, new class extends ProductionDataCheck {
            public function __construct()
            {
            }

            public function check(): array
            {
                return [
                    'ok' => true,
                    'findings' => [],
                    'summary' => ['tables_scanned' => 0, 'markers_checked' => 0, 'findings' => 0],
                    'od14_status' => 'pending',
                ];
            }
        });
    }

    private function configureProductionShape(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://cms.company59.test',
            'app.trusted_proxies' => '127.0.0.1',
            'app.trusted_hosts' => 'cms.company59.test',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 2525,
            'mail.from.address' => 'no-reply@company59.test',
            'queue.default' => 'database',
            'queue.connections.database.driver' => 'database',
            'queue.connections.database.table' => 'jobs',
            'logging.default' => 'daily',
            'logging.channels.daily.driver' => 'daily',
            'logging.channels.daily.days' => 14,
            'session.encrypt' => true,
        ]);
    }

    private function disableFixtureAccounts(): void
    {
        User::where('status', 1)
            ->where(function ($query) {
                $query->where('username', 'like', '%test%')
                    ->orWhere('username', 'like', 'bulk_%')
                    ->orWhere('username', 'like', '%_ui_%');
            })
            ->update(['status' => 0]);
    }
}
