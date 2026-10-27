<?php

namespace Database\Seeders\Concerns;

use Database\Seeders\SeederInventory;
use RuntimeException;

/**
 * Blocks demo/unverified seeders outside the environments allowed by the
 * manifest (local/testing). This is defence in depth for direct
 * `db:seed --class=...` invocation; DatabaseSeeder also filters by inventory.
 */
trait GuardsDemoContent
{
    protected function guardDemoContent(): void
    {
        $environment = app()->environment();
        $entry = SeederInventory::entry(static::class);
        $allowed = array_map('strval', (array) ($entry['allowed_environments'] ?? SeederInventory::demoEnvironments()));

        if (in_array($environment, $allowed, true)) {
            return;
        }

        throw new RuntimeException(sprintf(
            '%s is classified as "%s" content and must not run in the "%s" environment. Allowed environments: %s. '
            . 'Production content requires owner approval under OD-14 and must be seeded through ProductionSeeder.',
            static::class,
            (string) ($entry['classification'] ?? 'unverified'),
            $environment,
            implode(', ', $allowed)
        ));
    }
}
