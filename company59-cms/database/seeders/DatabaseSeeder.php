<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Environment-aware entry point.
 *
 * - production: ProductionSeeder, which refuses to write content until OD-14 is
 *   approved.
 * - testing: the historical demo/fixture set, because CI builds the shared
 *   database/testing.sqlite once with `migrate:fresh --seed` and the suite
 *   depends on that fixture.
 * - local: the real baseline only (structural rows plus the production_sync
 *   content snapshot). Demo and unverified content is written only when the
 *   owner opts in with DEMO_SEED=true, or when OD-14 is approved.
 * - staging: the structural baseline; demo content is never seeded there.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->call(ProductionSeeder::class);

            return;
        }

        if (SeederInventory::demoSeedingEnabled()) {
            $this->call(SeederInventory::demoSeeders());

            return;
        }

        $this->call(SeederInventory::baselineSeeders());
    }
}
