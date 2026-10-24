<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigCacheSmokeTest extends TestCase
{
    public function test_legacy_hash_gate_stays_off_under_config_cache(): void
    {
        $cacheFile = base_path('bootstrap/cache/config.php');

        try {
            $this->artisan('config:cache')->assertExitCode(0);

            $this->assertFileExists($cacheFile);
            $cached = require $cacheFile;

            $this->assertFalse((bool) ($cached['auth']['legacy_hash_migration'] ?? false));
            $this->assertNull($cached['auth']['legacy_hash_migration_until'] ?? null);
        } finally {
            $this->artisan('config:clear');
        }
    }

    public function test_production_env_template_disables_debug_and_legacy_migration(): void
    {
        $contents = file_get_contents(base_path('.env.production'));

        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $contents);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $contents);
        $this->assertMatchesRegularExpression('/^LEGACY_HASH_MIGRATION=false$/m', $contents);
        $this->assertMatchesRegularExpression('/^LEGACY_HASH_MIGRATION_UNTIL=$/m', $contents);
    }
}
