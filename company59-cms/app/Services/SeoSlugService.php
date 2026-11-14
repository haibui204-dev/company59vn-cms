<?php

namespace App\Services;

/**
 * @deprecated B-08: canonical slugs live on the content tables and are owned
 *             by SlugService. This class is kept as a delegating shim for
 *             callers of the old SEO-slug API; it no longer writes
 *             url_alias_description rows. The table and its data stay in
 *             place because legacy aliases are still resolved for 301s.
 */
class SeoSlugService
{
    /**
     * Scan and batch regenerate missing or empty slugs across all modules.
     *
     * @deprecated Use SlugService::backfill() and
     *             SlugService::backfillCategories() directly.
     */
    public function regenerateAllSlugs(): array
    {
        $stats = SlugService::backfill();
        $stats['categories'] = [
            'filled' => SlugService::backfillCategories(),
            'collisions' => 0,
            'alias' => 0,
            'kept' => 0,
        ];

        $total = array_sum(array_column($stats, 'filled'));

        AuditLogService::log('batch_seo_slug_regenerate', 'system', null, [
            'stats' => $stats,
            'total' => $total,
        ]);

        return [
            'success' => true,
            'stats' => $stats,
            'total' => $total,
            'message' => "Đã đồng bộ và tạo mới thành công {$total} SEO Slugs trên toàn hệ thống.",
        ];
    }

    /**
     * @deprecated Use SlugService::backfill(SlugService::NEWS).
     */
    public function regenerateNewsSlugs(): int
    {
        return SlugService::backfill(SlugService::NEWS)[SlugService::NEWS]['filled'] ?? 0;
    }

    /**
     * @deprecated Use SlugService::backfill(SlugService::PROJECT).
     */
    public function regenerateProjectSlugs(): int
    {
        return SlugService::backfill(SlugService::PROJECT)[SlugService::PROJECT]['filled'] ?? 0;
    }

    /**
     * @deprecated Use SlugService::backfill(SlugService::INVESTMENT).
     */
    public function regenerateInvestmentSlugs(): int
    {
        return SlugService::backfill(SlugService::INVESTMENT)[SlugService::INVESTMENT]['filled'] ?? 0;
    }

    /**
     * @deprecated Use SlugService::backfillCategories().
     */
    public function regenerateCategorySlugs(): int
    {
        return SlugService::backfillCategories();
    }
}
