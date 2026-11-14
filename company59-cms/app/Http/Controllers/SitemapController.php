<?php

namespace App\Http\Controllers;

use App\Models\Congtrinhxaydung;
use App\Models\Congtythanhvien;
use App\Models\Duandautu;
use App\Models\News;
use App\Services\LanguageService;
use App\Support\PublicCache;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * One canonical URL set: preferred slug paths, absolute HTTPS in
     * production, and hreflang only where a real English page exists.
     */
    public function index(): Response
    {
        $baseUrl = $this->baseUrl();
        $ttl = max(1, (int) config('public_cache.sitemap.ttl', 900));

        $content = PublicCache::remember(
            PublicCache::CONTENT,
            'sitemap:'.sha1($baseUrl),
            $ttl,
            function () use ($baseUrl) {
                $urls = [];

                $staticPages = [
                    ['/', 'daily', '1.0'],
                    ['/gioi-thieu', 'monthly', '0.8'],
                    ['/lich-su-truyen-thong', 'monthly', '0.7'],
                    ['/ban-lanh-dao', 'monthly', '0.7'],
                    ['/bao-cao-nang-luc', 'monthly', '0.7'],
                    ['/nang-luc-thiet-bi', 'monthly', '0.7'],
                    ['/cong-trinh', 'weekly', '0.9'],
                    ['/du-an-dau-tu', 'weekly', '0.8'],
                    ['/cong-ty-thanh-vien', 'monthly', '0.8'],
                    ['/tin-tuc', 'daily', '0.9'],
                    ['/tuyen-dung', 'weekly', '0.8'],
                    ['/lien-he', 'monthly', '0.8'],
                ];

                foreach ($staticPages as [$path, $frequency, $priority]) {
                    $this->appendUrl($urls, $baseUrl, $path, null, $frequency, $priority, true);
                }

                $projects = Congtrinhxaydung::where('status', 1)
                    ->whereNotNull('slug')->where('slug', '!=', '')
                    ->select('congtrinhxaydung_id', 'slug', 'updated_at')
                    ->withExists(['descriptions as has_en' => function ($query) {
                        $query->where('language_id', LanguageService::EN_ID)->whereNotNull('name')->where('name', '!=', '');
                    }])
                    ->orderBy('updated_at', 'desc')
                    ->get();

                $investments = Duandautu::where('status', 1)
                    ->whereNotNull('slug')->where('slug', '!=', '')
                    ->select('duandautu_id', 'slug', 'updated_at')
                    ->withExists(['descriptions as has_en' => function ($query) {
                        $query->where('language_id', LanguageService::EN_ID)->whereNotNull('name')->where('name', '!=', '');
                    }])
                    ->orderBy('updated_at', 'desc')
                    ->get();

                $newsList = News::where('status', 1)
                    ->whereNotNull('slug')->where('slug', '!=', '')
                    ->select('news_id', 'slug', 'updated_at')
                    ->withExists(['descriptions as has_en' => function ($query) {
                        $query->where('language_id', LanguageService::EN_ID)->whereNotNull('name')->where('name', '!=', '');
                    }])
                    ->orderBy('updated_at', 'desc')
                    ->get();

                $subsidiaries = Congtythanhvien::where('status', 1)
                    ->whereNotNull('slug')->where('slug', '!=', '')
                    ->select('congtythanhvien_id', 'slug', 'updated_at')
                    ->withExists(['descriptions as has_en' => function ($query) {
                        $query->where('language_id', LanguageService::EN_ID)->whereNotNull('name')->where('name', '!=', '');
                    }])
                    ->orderBy('updated_at', 'desc')
                    ->get();

                foreach ([
                    ['/cong-trinh', $projects, 'weekly', '0.8'],
                    ['/du-an-dau-tu', $investments, 'monthly', '0.7'],
                    ['/tin-tuc', $newsList, 'monthly', '0.7'],
                    ['/cong-ty-thanh-vien', $subsidiaries, 'monthly', '0.6'],
                ] as [$prefix, $entities, $frequency, $priority]) {
                    foreach ($entities as $entity) {
                        $this->appendUrl(
                            $urls,
                            $baseUrl,
                            $prefix.'/'.rawurlencode((string) $entity->slug),
                            $entity->updated_at?->toAtomString(),
                            $frequency,
                            $priority,
                            (bool) ($entity->has_en ?? false)
                        );
                    }
                }

                return view('frontend.sitemap', compact('urls'))->render();
            }
        );

        return response($content, 200, [
            'Content-Type'  => 'text/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age='.$ttl,
        ]);
    }

    /**
     * B-13: APP_URL is the source of truth; production must be HTTPS.
     * SEO_SITEMAP_BASE_URL exists for a separate sitemap host only.
     */
    private function baseUrl(): string
    {
        $configured = trim((string) config('seo.sitemap_base_url', ''));

        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        return rtrim(app()->environment('production') ? secure_url('/') : url('/'), '/');
    }

    /**
     * @param  array<int, array<string, mixed>>  $urls
     */
    private function appendUrl(
        array &$urls,
        string $baseUrl,
        string $path,
        ?string $lastmod,
        string $frequency,
        string $priority,
        bool $hasEnglish
    ): void {
        $vi = $baseUrl.($path === '/' ? '/' : $path);
        $en = $baseUrl.'/en'.($path === '/' ? '' : $path);

        $alternates = ['vi' => $vi];
        if ($hasEnglish) {
            $alternates['en'] = $en;
        }
        $alternates['x-default'] = $vi;

        $urls[] = [
            'loc' => $vi,
            'lastmod' => $lastmod,
            'changefreq' => $frequency,
            'priority' => $priority,
            'alternates' => $alternates,
        ];

        if ($hasEnglish) {
            $urls[] = [
                'loc' => $en,
                'lastmod' => $lastmod,
                'changefreq' => $frequency,
                'priority' => $priority,
                'alternates' => $alternates,
            ];
        }
    }
}
