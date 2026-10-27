<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The only supported production seeding path (B-03).
 *
 * Structural/reference data is safe to seed in any environment. Company content
 * is owner-supplied (OD-14): it is deliberately not invented here. Until the
 * manifest records an approved baseline, this seeder seeds the structural rows
 * and then fails with an explicit message so a deployment cannot silently
 * publish demo or unverified content.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $structural = SeederInventory::productionSeeders();

        if ($structural === []) {
            throw new RuntimeException(
                'ProductionSeeder has no structural seeders in database/seeders/demo-content-manifest.php. '
                . 'Refusing to continue: production would be seeded with unclassified content.'
            );
        }

        $this->call($structural);

        $decision = SeederInventory::ownerDecision();
        $contentSeeders = SeederInventory::productionContentSeeders();

        if (($decision['status'] ?? 'pending') !== 'approved' || $contentSeeders === []) {
            throw new RuntimeException(
                'OD-14 is not approved: structural data was seeded, but no company content was written. '
                . 'The owner must supply the truthful production baseline, then list only approved seeders in '
                . '"production_content_seeders" and set "owner_decision.status" to "approved" in '
                . 'database/seeders/demo-content-manifest.php. Do not run DatabaseSeeder or a demo seeder in production.'
            );
        }

        $rejected = array_values(array_filter(
            $contentSeeders,
            static fn ($class): bool => SeederInventory::classification((string) $class) !== 'real baseline'
        ));

        if ($rejected !== []) {
            throw new RuntimeException(
                'ProductionSeeder refuses unapproved content seeders: ' . implode(', ', $rejected)
                . '. Only real-baseline seeders approved under OD-14 may run in production.'
            );
        }

        $this->call($contentSeeders);
    }
}
