<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigCacheSmokeTest extends TestCase
{
    public function test_legacy_hash_gate_stays_off_under_config_cache(): void
    {
        // Sprint 3: cache into the system temp directory instead of
        // bootstrap/cache so a killed run or a parallel suite cannot leave a
        // stale config.php behind in the working tree.
        $cacheDir = sys_get_temp_dir() . '/cfg-cache-test';

        if (! is_dir($cacheDir) && ! mkdir($cacheDir, 0777, true) && ! is_dir($cacheDir)) {
            $this->fail('Could not create the temporary config cache directory: ' . $cacheDir);
        }

        $cacheFile = $cacheDir . '/config.php';
        $previousEnv = $_ENV['APP_CONFIG_CACHE'] ?? null;
        $previousServer = $_SERVER['APP_CONFIG_CACHE'] ?? null;

        // Laravel treats a cache path as absolute only when it starts with
        // '/' or '\'; on Windows a "C:\..." temp path would be rebased onto
        // the project. Register the temp root, then point the cache at it.
        $this->app->addAbsoluteCachePathPrefix($cacheDir);
        $_ENV['APP_CONFIG_CACHE'] = $cacheFile;
        $_SERVER['APP_CONFIG_CACHE'] = $cacheFile;

        try {
            $this->artisan('config:cache')->assertExitCode(0);

            $this->assertFileExists($cacheFile);
            $cached = require $cacheFile;

            $this->assertFalse((bool) ($cached['auth']['legacy_hash_migration'] ?? false));
            $this->assertNull($cached['auth']['legacy_hash_migration_until'] ?? null);
        } finally {
            $this->artisan('config:clear');

            if ($previousEnv === null) {
                unset($_ENV['APP_CONFIG_CACHE']);
            } else {
                $_ENV['APP_CONFIG_CACHE'] = $previousEnv;
            }

            if ($previousServer === null) {
                unset($_SERVER['APP_CONFIG_CACHE']);
            } else {
                $_SERVER['APP_CONFIG_CACHE'] = $previousServer;
            }

            @unlink($cacheFile);
            @rmdir($cacheDir);
        }
    }

    public function test_production_env_template_disables_debug_and_legacy_migration(): void
    {
        // B-02 hermeticity fix: the committed template replaces the gitignored
        // .env.production that CI can never create. Normalise CRLF so the test
        // is not line-ending dependent on Windows checkouts.
        $template = base_path('.env.production.example');

        $this->assertFileExists(
            $template,
            'The committed production environment template (.env.production.example) is missing. '
            . 'It is a non-secret fixture and must be tracked in git.'
        );

        $contents = str_replace("\r\n", "\n", (string) file_get_contents($template));

        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $contents);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $contents);
        $this->assertMatchesRegularExpression('/^LEGACY_HASH_MIGRATION=false$/m', $contents);
        $this->assertMatchesRegularExpression('/^LEGACY_HASH_MIGRATION_UNTIL=$/m', $contents);
    }
}
