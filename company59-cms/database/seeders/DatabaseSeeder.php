<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Environment-aware entry point.
 *
 * In local/testing every classified seeder runs, in the historical order, so
 * `migrate:fresh --seed` still provides demo data. In production the demo and
 * unverified seeders are never called; production goes through ProductionSeeder,
 * which refuses to write content until OD-14 is approved.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->call(ProductionSeeder::class);

            return;
        }

        $this->call(SeederInventory::forEnvironment(app()->environment()));
    }
}
