<?php

namespace Tests\Feature;

use Database\Seeders\AwardSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataEnrichmentSeeder;
use Database\Seeders\LeadershipSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\ProductionSeeder;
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
