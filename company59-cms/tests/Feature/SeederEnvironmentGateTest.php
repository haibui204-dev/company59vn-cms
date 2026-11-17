<?php

namespace Tests\Feature;

use App\Services\ProductionDataCheck;
use Database\Seeders\AwardSeeder;
use Database\Seeders\BaselineSettingSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataEnrichmentSeeder;
use Database\Seeders\LeadershipSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\ProductionSyncContentSeeder;
use Database\Seeders\SeederInventory;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\CleanDatabaseFixture;
use Tests\TestCase;

/**
 * B-03: every seeder is inventoried, demo/unverified seeders are gated to
 * local/testing, and production seeding is structural-only until OD-14.
 */
class SeederEnvironmentGateTest extends TestCase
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

    public function test_the_manifest_covers_every_data_seeder(): void
    {
        $expected = [];

        foreach (glob(database_path('seeders/*Seeder.php')) ?: [] as $file) {
            $name = basename($file, '.php');

            if (in_array($name, ['DatabaseSeeder', 'ProductionSeeder'], true)) {
                continue;
            }

            $expected[] = 'Database\\Seeders\\' . $name;
        }

        sort($expected);
        $inventory = SeederInventory::classes();
        sort($inventory);

        $this->assertSame($expected, $inventory);

        foreach ($inventory as $class) {
            $this->assertTrue(class_exists($class), $class . ' must exist.');
            $this->assertContains(
                SeederInventory::classification($class),
                ['real baseline', 'demo', 'unverified'],
                $class . ' has an invalid classification.'
            );
        }
    }

    public function test_demo_and_unverified_seeders_are_gated_to_local_and_testing(): void
    {
        $gated = SeederInventory::gatedSeeders();

        $this->assertNotEmpty($gated);
        $this->assertContains(SettingSeeder::class, $gated);
        $this->assertContains(DemoDataEnrichmentSeeder::class, $gated);
        $this->assertContains(NewsSeeder::class, $gated);
        $this->assertContains(AwardSeeder::class, $gated);
        $this->assertContains(LeadershipSeeder::class, $gated);

        foreach ($gated as $class) {
            $entry = SeederInventory::entry($class);

            $this->assertSame(
                ['local', 'testing'],
                array_values(array_map('strval', $entry['allowed_environments'] ?? [])),
                $class . ' must only be allowed in local/testing.'
            );
            $this->assertContains($class, SeederInventory::forEnvironment('testing'));
            $this->assertNotContains($class, SeederInventory::forEnvironment('production'));
        }
    }

    public function test_production_inventory_contains_only_real_baseline_seeders(): void
    {
        $production = SeederInventory::forEnvironment('production');

        $this->assertNotEmpty($production);

        foreach ($production as $class) {
            $this->assertSame('real baseline', SeederInventory::classification($class), $class);
        }

        $this->assertNotContains(SettingSeeder::class, $production);
        $this->assertNotContains(DemoDataEnrichmentSeeder::class, $production);
        $this->assertContains('Database\\Seeders\\LanguageSeeder', $production);
        $this->assertContains('Database\\Seeders\\UserSeeder', $production);
    }

    public function test_direct_demo_or_unverified_seeding_fails_in_production(): void
    {
        $this->useCleanDatabase();
        $this->app['env'] = 'production';
        config(['app.env' => 'production']);

        foreach ([SettingSeeder::class, LeadershipSeeder::class, DemoDataEnrichmentSeeder::class] as $class) {
            $thrown = null;

            try {
                app($class)->run();
            } catch (RuntimeException $exception) {
                $thrown = $exception;
            }

            $this->assertNotNull($thrown, $class . ' must refuse to run in production.');
            $this->assertStringContainsString('must not run', $thrown->getMessage());
            $this->assertStringContainsString('OD-14', $thrown->getMessage());
        }

        $this->assertSame(0, DB::table('setting')->count());
        $this->assertSame(0, DB::table('news')->count());
    }

    public function test_demo_seeding_is_allowed_in_testing(): void
    {
        $this->useCleanDatabase();

        app(SettingSeeder::class)->run();

        $this->assertTrue(DB::table('setting')->where('key', 'config_google_analytics')->exists());
        $this->assertTrue(DB::table('setting')->where('key', 'config_logo')->exists());
    }

    public function test_demo_seeding_decision_matrix(): void
    {
        config(['app.demo_seed' => false]);

        $this->assertTrue(
            SeederInventory::demoSeedingEnabled('testing'),
            'The shared CI fixture always needs demo data.'
        );
        $this->assertFalse(SeederInventory::demoSeedingEnabled('local'));
        $this->assertFalse(SeederInventory::demoSeedingEnabled('staging'));
        $this->assertFalse(SeederInventory::demoSeedingEnabled('production'));

        config(['app.demo_seed' => true]);

        $this->assertTrue(SeederInventory::demoSeedingEnabled('local'));
        $this->assertFalse(SeederInventory::demoSeedingEnabled('staging'));
        $this->assertFalse(SeederInventory::demoSeedingEnabled('production'));
    }

    public function test_baseline_and_demo_sets_never_mix_demo_and_real_content(): void
    {
        $baseline = SeederInventory::baselineSeeders('local');
        $demo = SeederInventory::demoSeeders('testing');

        $this->assertContains(BaselineSettingSeeder::class, $baseline);
        $this->assertContains(ProductionSyncContentSeeder::class, $baseline);
        $this->assertContains('Database\\Seeders\\LanguageSeeder', $baseline);
        $this->assertContains('Database\\Seeders\\CategorySeeder', $baseline);
        $this->assertNotContains(DemoDataEnrichmentSeeder::class, $baseline);
        $this->assertNotContains(SettingSeeder::class, $baseline);

        $this->assertContains(DemoDataEnrichmentSeeder::class, $demo);
        $this->assertContains(SettingSeeder::class, $demo);
        $this->assertNotContains(ProductionSyncContentSeeder::class, $demo);

        $staging = SeederInventory::baselineSeeders('staging');
        $this->assertContains('Database\\Seeders\\LanguageSeeder', $staging);
        $this->assertNotContains(ProductionSyncContentSeeder::class, $staging);
        $this->assertNotContains(SettingSeeder::class, $staging);
    }

    public function test_local_fresh_seed_writes_the_real_baseline_without_demo_content(): void
    {
        $this->useCleanDatabase();
        $this->app['env'] = 'local';
        config([
            'app.env' => 'local',
            'app.demo_seed' => false,
            'app.production_sync_path' => base_path('tests/Fixtures/production_sync'),
        ]);

        (new DatabaseSeeder())->run();

        $this->assertSame(0, DB::table('user')->where('username', 'editor')->count(), 'Demo editor must not be seeded.');
        $this->assertSame(0, DB::table('news')->where('image', 'like', '%company59.vn/pictures%')->count());
        $this->assertSame(2, DB::table('news')->count(), 'The production_sync news snapshot should be imported.');
        $this->assertSame(2, DB::table('congtrinhxaydung')->count());
        $this->assertSame(1, DB::table('duandautu')->count());
        $this->assertSame(4, DB::table('news_description')->count());
        $this->assertSame(4, DB::table('congtrinhxaydung_description')->count());
        $this->assertSame(2, DB::table('duandautu_description')->count());
        $this->assertSame(3, DB::table('congtrinhxaydung_image')->count());
        $this->assertSame(2, DB::table('congtrinhxaydung_image')->where('congtrinhxaydung_id', 2)->count());
        $this->assertSame(1, DB::table('duandautu_image')->count());
        $this->assertSame(1, DB::table('news')->where('slug', 'tin-that-so-mot')->where('tinhot', 1)->count());
        $this->assertTrue(DB::table('setting')->where('key', 'config_name')->exists());
        $this->assertFalse(
            DB::table('setting')->where('key', 'config_google_analytics')->where('value', 'like', '%G-COMPANY59%')->exists(),
            'The fake analytics property must never be part of the baseline.'
        );

        $report = app(ProductionDataCheck::class)->check();

        $this->assertTrue($report['ok'], json_encode($report['findings'], JSON_UNESCAPED_UNICODE));
    }

    public function test_local_demo_seeding_requires_the_explicit_opt_in(): void
    {
        $this->useCleanDatabase();
        $this->app['env'] = 'local';
        config(['app.env' => 'local', 'app.demo_seed' => true]);

        // Run through the console command so child seeders receive $this->command.
        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertTrue(DB::table('user')->where('username', 'editor')->exists());
        $this->assertTrue(DB::table('news')->where('image', 'like', '%company59.vn/pictures%')->exists());
    }

    public function test_production_seeder_seeds_structural_rows_then_fails_until_od14(): void
    {
        $this->useCleanDatabase();

        $this->app['env'] = 'production';
        config([
            'app.env' => 'production',
            'app.bootstrap_admin_password' => 'synthetic-test-password',
        ]);

        $thrown = null;

        try {
            app(ProductionSeeder::class)->run();
        } catch (RuntimeException $exception) {
            $thrown = $exception;
        }

        $this->assertNotNull($thrown, 'ProductionSeeder must fail until OD-14 is approved.');
        $this->assertStringContainsString('OD-14', $thrown->getMessage());

        $this->assertSame(2, DB::table('language')->count(), 'Structural language rows should be seeded.');
        $this->assertSame(1, DB::table('user')->where('username', 'admin')->count());
        $this->assertSame(0, DB::table('news')->count(), 'No demo content may be written in production.');
        $this->assertSame(0, DB::table('setting')->count(), 'SettingSeeder is demo content and must not run.');
    }

    public function test_database_seeder_delegates_to_the_od14_gate_in_production(): void
    {
        $this->useCleanDatabase();

        $this->app['env'] = 'production';
        config([
            'app.env' => 'production',
            'app.bootstrap_admin_password' => 'synthetic-test-password',
        ]);

        $thrown = null;

        try {
            (new DatabaseSeeder())->run();
        } catch (RuntimeException $exception) {
            $thrown = $exception;
        }

        $this->assertNotNull($thrown, 'DatabaseSeeder must delegate to ProductionSeeder in production.');
        $this->assertStringContainsString('OD-14', $thrown->getMessage());

        $this->assertSame(2, DB::table('language')->count());
        $this->assertSame(1, DB::table('user')->where('username', 'admin')->count());
        $this->assertSame(0, DB::table('news')->count());
        $this->assertSame(0, DB::table('setting')->count());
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
}
