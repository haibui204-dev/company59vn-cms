<?php

namespace Tests\Feature;

use App\Services\ProductionDataCheck;
use Database\Seeders\SeederInventory;
use Illuminate\Support\Facades\DB;
use Tests\Support\CleanDatabaseFixture;
use Tests\TestCase;

/**
 * B-03 regression tests for the production demo-content check.
 *
 * Each test that needs a clean database migrates a throwaway SQLite file. The
 * shared testing.sqlite intentionally contains demo rows from `migrate --seed`
 * and is not a valid "clean production" fixture.
 */
class ProductionDataCheckTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryDatabases = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryDatabases as $path) {
            try {
                DB::purge('b03_clean');
            } catch (\Throwable $exception) {
                // ignore
            }

            if (is_file($path)) {
                CleanDatabaseFixture::delete($path);
            }
        }

        $this->temporaryDatabases = [];

        parent::tearDown();
    }

    public function test_clean_fixture_passes_and_the_audit_command_is_read_only(): void
    {
        $this->useCleanDatabase();

        $report = app(ProductionDataCheck::class)->check();

        $this->assertTrue($report['ok']);
        $this->assertSame([], $report['findings']);
        $this->assertSame(0, $report['summary']['findings']);
        $this->assertSame('pending', $report['od14_status']);

        $settingCount = DB::table('setting')->count();

        $this->artisan('cms:demo-content-audit')
            ->expectsOutputToContain('PASS')
            ->assertExitCode(0);

        $this->assertSame($settingCount, DB::table('setting')->count(), 'The audit must not write to the database.');
    }

    public function test_planted_fake_analytics_and_legacy_picture_markers_fail(): void
    {
        $this->useCleanDatabase();

        $this->insertSetting('config_google_analytics', '<script>gtag("config", "G-COMPANY59")</script>');
        $this->insertSetting('config_logo', 'https://company59.vn/pictures/logo/logo-vi.png');

        $report = app(ProductionDataCheck::class)->check();

        $this->assertFalse($report['ok']);
        $this->assertContains('setting', array_column($report['findings'], 'table'));
        $this->assertContains('G-COMPANY59', array_column($report['findings'], 'marker'));
        $this->assertContains('company59.vn/pictures', array_column($report['findings'], 'marker'));

        $this->artisan('cms:demo-content-audit')
            ->expectsOutputToContain('FAIL')
            ->assertExitCode(1);

        $this->artisan('cms:demo-content-audit', ['--json' => true])
            ->expectsOutputToContain('"ok": false')
            ->assertExitCode(1);
    }

    public function test_legacy_picture_urls_and_seeded_demo_news_ids_are_flagged(): void
    {
        $this->useCleanDatabase();

        DB::table('news')->insert([
            'news_id' => 1,
            'category_id' => 1,
            'image' => 'https://company59.vn/pictures/news/company/2026/KTDL1.jpg',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('news_description')->insert([
            'news_id' => 1,
            'language_id' => 1,
            'name' => 'Demo article',
            'intro' => 'Legacy image https://company59.vn/pictures/news/company/pick2026.jpg',
            'description' => 'Demo body',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $report = app(ProductionDataCheck::class)->check();

        $codes = array_column($report['findings'], 'code');
        $tables = array_column($report['findings'], 'table');

        $this->assertFalse($report['ok']);
        $this->assertContains('demo_marker', $codes);
        $this->assertContains('demo_record', $codes);
        $this->assertContains('news', $tables);
        $this->assertContains('news_description', $tables);
    }

    public function test_real_content_that_reuses_a_demo_id_is_not_flagged(): void
    {
        $this->useCleanDatabase();

        DB::table('news')->insert([
            'news_id' => 1,
            'category_id' => 1,
            'image' => 'uploads/news/real-2026-photo.jpg',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('news_description')->insert([
            'news_id' => 1,
            'language_id' => 1,
            'name' => 'CÃƒÂ´ng ty 59 hoÃƒÂ n thÃƒÂ nh bÃƒÂ n giao cÃƒÂ´ng trÃƒÂ¬nh',
            'intro' => 'NÃ¡Â»â„¢i dung Ã„â€˜ÃƒÂ£ Ã„â€˜Ã†Â°Ã¡Â»Â£c chÃ¡Â»Â§ sÃ¡Â»Å¸ hÃ¡Â»Â¯u xÃƒÂ¡c minh.',
            'description' => 'NÃ¡Â»â„¢i dung Ã„â€˜ÃƒÂ£ Ã„â€˜Ã†Â°Ã¡Â»Â£c chÃ¡Â»Â§ sÃ¡Â»Å¸ hÃ¡Â»Â¯u xÃƒÂ¡c minh.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $report = app(ProductionDataCheck::class)->check();

        $this->assertTrue($report['ok'], json_encode($report['findings'], JSON_UNESCAPED_UNICODE));
    }

    public function test_demo_and_fixture_accounts_are_flagged(): void
    {
        $this->useCleanDatabase();

        DB::table('user')->insert([
            [
                'username' => 'editor',
                'password' => bcrypt('synthetic-test-password'),
                'email' => 'editor@company59.vn',
                'fullname' => 'Demo editor',
                'role' => 'editor',
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'username' => 'bulk_probe_test',
                'password' => bcrypt('synthetic-test-password'),
                'email' => 'bulk-probe@example.test',
                'fullname' => 'Fixture probe',
                'role' => 'admin',
                'status' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $report = app(ProductionDataCheck::class)->check();
        $userFindings = array_values(array_filter(
            $report['findings'],
            static fn (array $finding): bool => ($finding['code'] ?? '') === 'demo_user'
        ));

        $this->assertFalse($report['ok']);
        $this->assertCount(1, $userFindings);
        $this->assertSame(2, $userFindings[0]['count']);
        $this->assertContains('editor', $userFindings[0]['sample']);
        $this->assertContains('bulk_probe_test', $userFindings[0]['sample']);
    }

    public function test_pii_tables_are_excluded_from_the_scan(): void
    {
        $this->useCleanDatabase();

        $scanTables = array_keys(SeederInventory::manifest()['scan']['tables']);
        $excluded = SeederInventory::manifest()['scan']['excluded_tables'];

        $this->assertSame([], array_values(array_intersect($scanTables, $excluded)));
        $this->assertContains('contact', $excluded);
        $this->assertContains('job_applications', $excluded);

        DB::table('contact')->insert([
            'fullname' => 'Synthetic Probe',
            'email' => 'probe@example.test',
            'message' => 'This synthetic row contains G-COMPANY59 and must never be read.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $report = app(ProductionDataCheck::class)->check();

        $this->assertTrue($report['ok'], 'The check must not read contact/PII tables.');
    }

    public function test_deploy_verify_full_fails_on_demo_content(): void
    {
        $this->useCleanDatabase();
        $this->configureProductionShape();

        $this->insertSetting('config_google_analytics', 'G-COMPANY59');

        $this->artisan('deploy:verify', ['--full' => true])
            ->expectsOutputToContain('Demo Content Markers')
            ->assertExitCode(1);

        $this->artisan('deploy:verify', ['--full' => true, '--strict' => true])
            ->assertExitCode(1);
    }

    public function test_deploy_verify_full_passes_but_strict_fails_while_report_only_on_a_clean_fixture(): void
    {
        $this->useCleanDatabase();
        $this->configureProductionShape();
        config(['security.csp.report_only' => true]);

        $this->artisan('deploy:verify', ['--full' => true])
            ->expectsOutputToContain('Demo Content Markers')
            ->expectsOutputToContain('CSP is report-only')
            ->expectsOutputToContain('ALL PRODUCTION READINESS CHECKS PASSED')
            ->assertExitCode(0);

        // B-04c: the report-only policy is a WARN, so --strict cannot pass
        // until CSP_REPORT_ONLY=false is set after browser QA.
        $this->artisan('deploy:verify', ['--full' => true, '--strict' => true])
            ->expectsOutputToContain('CSP is report-only')
            ->expectsOutputToContain('STRICT MODE: 1 warning')
            ->assertExitCode(1);
    }

    public function test_deploy_verify_strict_passes_with_enforcing_csp_on_a_clean_fixture(): void
    {
        $this->useCleanDatabase();
        $this->configureProductionShape();
        config(['security.csp.report_only' => false]);

        $this->artisan('deploy:verify', ['--full' => true, '--strict' => true])
            ->expectsOutputToContain('Content Security Policy')
            ->expectsOutputToContain('ALL PRODUCTION READINESS CHECKS PASSED')
            ->assertExitCode(0);
    }

    private function useCleanDatabase(): void
    {
        $path = CleanDatabaseFixture::make();
        $this->temporaryDatabases[] = $path;

        config([
            'database.connections.b03_clean' => [
                'driver' => 'sqlite',
                'database' => $path,
                'prefix' => 'oc_',
                'foreign_key_constraints' => true,
            ],
        ]);
        config(['database.default' => 'b03_clean']);

        DB::purge('b03_clean');
    }

    private function insertSetting(string $key, string $value): void
    {
        DB::table('setting')->insert([
            'group' => 'probe',
            'key' => $key,
            'value' => $value,
            'serialized' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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
}
