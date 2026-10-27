<?php

namespace Database\Seeders;

/**
 * Single source of truth for the seeder inventory (B-03).
 *
 * The manifest classifies every seeder as "real baseline", "demo" or
 * "unverified". Demo and unverified seeders are only allowed in local/testing;
 * DatabaseSeeder and every individual seeder read the same manifest so a direct
 * invocation cannot bypass the gate.
 */
final class SeederInventory
{
    /** @var array<string, mixed>|null */
    private static ?array $manifest = null;

    /**
     * @return array<string, mixed>
     */
    public static function manifest(): array
    {
        if (self::$manifest === null) {
            /** @var array<string, mixed> $manifest */
            $manifest = require __DIR__ . '/demo-content-manifest.php';
            self::$manifest = $manifest;
        }

        return self::$manifest;
    }

    /**
     * Inventory entry for a seeder class. Unknown classes fail closed as
     * unverified so a newly added seeder cannot silently reach production.
     *
     * @return array<string, mixed>
     */
    public static function entry(string $class): array
    {
        $seeders = self::manifest()['seeders'] ?? [];

        if (isset($seeders[$class]) && is_array($seeders[$class])) {
            return $seeders[$class];
        }

        return [
            'classification' => 'unverified',
            'order' => PHP_INT_MAX,
            'allowed_environments' => self::demoEnvironments(),
            'owner_signoff' => 'not_approved',
            'reason' => 'Seeder is not present in database/seeders/demo-content-manifest.php.',
            'markers' => [],
        ];
    }

    public static function classification(string $class): string
    {
        return (string) (self::entry($class)['classification'] ?? 'unverified');
    }

    /**
     * @return list<string>
     */
    public static function demoEnvironments(): array
    {
        $environments = self::manifest()['environments']['demo_allowed'] ?? ['local', 'testing'];

        return array_values(array_map('strval', (array) $environments));
    }

    /**
     * Ordered seeders allowed in the given environment.
     *
     * @return list<class-string>
     */
    public static function forEnvironment(string $environment): array
    {
        $seeders = self::manifest()['seeders'] ?? [];
        $allowed = [];

        foreach ($seeders as $class => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $environments = array_map('strval', (array) ($entry['allowed_environments'] ?? self::demoEnvironments()));

            if (in_array($environment, $environments, true)) {
                $allowed[$class] = (int) ($entry['order'] ?? PHP_INT_MAX);
            }
        }

        asort($allowed, SORT_NUMERIC);

        return array_keys($allowed);
    }

    /**
     * Structural seeders that ProductionSeeder may run before OD-14 content.
     *
     * @return list<class-string>
     */
    public static function productionSeeders(): array
    {
        $configured = self::manifest()['production_seeders'] ?? [];

        if (! is_array($configured)) {
            return [];
        }

        return array_values(array_filter(
            $configured,
            static fn ($class): bool => is_string($class) && self::classification($class) === 'real baseline'
        ));
    }

    /**
     * Owner-approved content seeders for production (empty until OD-14).
     *
     * @return list<class-string>
     */
    public static function productionContentSeeders(): array
    {
        $configured = self::manifest()['production_content_seeders'] ?? [];

        if (! is_array($configured)) {
            return [];
        }

        return array_values(array_filter($configured, 'is_string'));
    }

    /**
     * Demo and unverified seeders, used by the audit report.
     *
     * @return list<class-string>
     */
    public static function gatedSeeders(): array
    {
        $seeders = self::manifest()['seeders'] ?? [];
        $gated = [];

        foreach ($seeders as $class => $entry) {
            if (is_array($entry) && in_array(self::classification($class), ['demo', 'unverified'], true)) {
                $gated[] = $class;
            }
        }

        return $gated;
    }

    /**
     * @return list<class-string>
     */
    public static function classes(): array
    {
        return array_keys(self::manifest()['seeders'] ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function ownerDecision(): array
    {
        $decision = self::manifest()['owner_decision'] ?? [];

        return is_array($decision) ? $decision : [];
    }
}
