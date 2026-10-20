<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\Duandautu;
use App\Models\News;
use App\Models\UrlAliasDescription;
use Illuminate\Support\Str;

class SeoSlugService
{
    /**
     * Scan and batch regenerate missing or empty SEO slugs across all modules.
     */
    public function regenerateAllSlugs(): array
    {
        $stats = [
            'news'        => $this->regenerateNewsSlugs(),
            'projects'    => $this->regenerateProjectSlugs(),
            'investments' => $this->regenerateInvestmentSlugs(),
            'categories'  => $this->regenerateCategorySlugs(),
        ];

        $totalGenerated = array_sum($stats);

        AuditLogService::log('batch_seo_slug_regenerate', 'system', null, [
            'stats' => $stats,
            'total' => $totalGenerated,
        ]);

        return [
            'success' => true,
            'stats'   => $stats,
            'total'   => $totalGenerated,
            'message' => "Đã đồng bộ và tạo mới thành công {$totalGenerated} SEO Slugs trên toàn hệ thống.",
        ];
    }

    public function regenerateNewsSlugs(): int
    {
        $count = 0;
        $articles = News::with('descriptions')->get();

        foreach ($articles as $article) {
            $viDesc = $article->descriptions->firstWhere('language_id', 1);
            if (!$viDesc || empty($viDesc->name)) continue;

            $queryStr = "news_id={$article->news_id}";
            $existing = UrlAliasDescription::where('query', $queryStr)->first();

            if (!$existing || empty($existing->link_than_thien)) {
                $slug = $this->generateUniqueSlug($viDesc->name, $queryStr);
                UrlAliasDescription::updateOrCreate(
                    ['query' => $queryStr],
                    [
                        'link_than_thien' => $slug,
                        'language_id'     => 1,
                    ]
                );
                $count++;
            }
        }

        return $count;
    }

    public function regenerateProjectSlugs(): int
    {
        $count = 0;
        $projects = Congtrinhxaydung::with('descriptions')->get();

        foreach ($projects as $project) {
            $viDesc = $project->descriptions->firstWhere('language_id', 1);
            if (!$viDesc || empty($viDesc->name)) continue;

            $queryStr = "congtrinhxaydung_id={$project->congtrinhxaydung_id}";
            $existing = UrlAliasDescription::where('query', $queryStr)->first();

            if (!$existing || empty($existing->link_than_thien)) {
                $slug = $this->generateUniqueSlug($viDesc->name, $queryStr);
                UrlAliasDescription::updateOrCreate(
                    ['query' => $queryStr],
                    [
                        'link_than_thien' => $slug,
                        'language_id'     => 1,
                    ]
                );
                $count++;
            }
        }

        return $count;
    }

    public function regenerateInvestmentSlugs(): int
    {
        $count = 0;
        $investments = Duandautu::with('descriptions')->get();

        foreach ($investments as $inv) {
            $viDesc = $inv->descriptions->firstWhere('language_id', 1);
            if (!$viDesc || empty($viDesc->name)) continue;

            $queryStr = "duandautu_id={$inv->duandautu_id}";
            $existing = UrlAliasDescription::where('query', $queryStr)->first();

            if (!$existing || empty($existing->link_than_thien)) {
                $slug = $this->generateUniqueSlug($viDesc->name, $queryStr);
                UrlAliasDescription::updateOrCreate(
                    ['query' => $queryStr],
                    [
                        'link_than_thien' => $slug,
                        'language_id'     => 1,
                    ]
                );
                $count++;
            }
        }

        return $count;
    }

    public function regenerateCategorySlugs(): int
    {
        $count = 0;
        $categories = Category::with('descriptions')->get();

        foreach ($categories as $cat) {
            if (empty($cat->slug)) {
                $viDesc = $cat->descriptions->firstWhere('language_id', 1);
                $rawTitle = $viDesc?->name ?? 'danh-muc-' . $cat->category_id;
                $slug = Str::slug($rawTitle);

                $baseSlug = $slug;
                $counter = 1;
                while (Category::where('slug', $slug)->where('category_id', '!=', $cat->category_id)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }

                $cat->update(['slug' => $slug]);
                $count++;
            }
        }

        return $count;
    }

    protected function generateUniqueSlug(string $title, string $query): string
    {
        $baseSlug = Str::slug($title);
        if (empty($baseSlug)) {
            $baseSlug = 'bai-viet-' . md5($query);
        }

        $slug = $baseSlug;
        $counter = 1;

        while (UrlAliasDescription::where('link_than_thien', $slug)->where('query', '!=', $query)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

}
