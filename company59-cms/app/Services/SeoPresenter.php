<?php

namespace App\Services;

use App\Helpers\BannerHelper;
use App\Models\Congtrinhxaydung;
use App\Models\Congtythanhvien;
use App\Models\Duandautu;
use App\Models\News;
use App\Models\Setting;
use App\Support\SeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * B-13: one presenter for every public page's title, description, canonical,
 * robots policy, Open Graph image and JSON-LD graph.
 *
 * Locale architecture (documented in docs/seo/locale-and-canonical-policy.md):
 * Vietnamese URLs stay at the root, English URLs live under /en. The presenter
 * is the only place that builds a canonical URL, so a tracking parameter,
 * session cookie or legacy ?lang= switch can never leak into it.
 */
class SeoPresenter
{
    public const TITLE_LIMIT = 60;

    public const DESCRIPTION_LIMIT = 160;

    public const OG_WIDTH = 1200;

    public const OG_HEIGHT = 630;

    public const OG_IMAGE = 'images/og/company59-og-1200x630.jpg';

    /** Static pages: route name => [banner settings key, canonical path]. */
    private const PAGES = [
        'about' => ['gioi_thieu', '/gioi-thieu'],
        'about.history' => ['lich_su', '/lich-su-truyen-thong'],
        'about.leadership' => ['ban_lanh_dao', '/ban-lanh-dao'],
        'about.capacity' => ['bao_cao_nang_luc', '/bao-cao-nang-luc'],
        'about.equipment' => ['nang_luc_thiet_bi', '/nang-luc-thiet-bi'],
        'projects.index' => ['cong_trinh', '/cong-trinh'],
        'investments.index' => ['du_an_dau_tu', '/du-an-dau-tu'],
        'subsidiaries.index' => ['cong_ty_thanh_vien', '/cong-ty-thanh-vien'],
        'news.index' => ['tin_tuc', '/tin-tuc'],
        'careers.index' => ['tuyen_dung', '/tuyen-dung'],
        'contact.index' => ['lien_he', '/lien-he'],
    ];

    /** Listing pages that accept ?cat= and ?page=. */
    private const LISTINGS = [
        'projects.index',
        'investments.index',
        'subsidiaries.index',
        'news.index',
    ];

    private const TYPE_META = [
        SlugService::PROJECT => [
            'path' => '/cong-trinh',
            'section' => 'cong_trinh',
            'name_vi' => 'Công trình xây dựng',
            'name_en' => 'Construction projects',
        ],
        SlugService::NEWS => [
            'path' => '/tin-tuc',
            'section' => 'tin_tuc',
            'name_vi' => 'Tin tức',
            'name_en' => 'News',
        ],
        SlugService::INVESTMENT => [
            'path' => '/du-an-dau-tu',
            'section' => 'du_an_dau_tu',
            'name_vi' => 'Dự án đầu tư',
            'name_en' => 'Investment projects',
        ],
        SlugService::SUBSIDIARY => [
            'path' => '/cong-ty-thanh-vien',
            'section' => 'cong_ty_thanh_vien',
            'name_vi' => 'Đơn vị thành viên',
            'name_en' => 'Subsidiaries',
        ],
    ];

    public function forHome(int $langId): SeoMeta
    {
        $title = $this->siteName($langId);
        $description = $this->describe(
            Setting::getByKey(
                $langId === 2 ? 'seo_description_home_en' : 'seo_description_home',
                $langId === 2
                    ? 'Company 59 - Ministry of National Defence delivers defence, civil, industrial and infrastructure construction with safety, efficiency and sustainable development.'
                    : 'Công ty TNHH MTV 59 - Bộ Quốc Phòng thi công công trình quốc phòng, dân dụng, công nghiệp và hạ tầng kỹ thuật; an toàn, hiệu quả, phát triển vững chắc.'
            ),
            $title,
            $langId
        );

        $canonical = $this->absolute('/', $langId);
        $webPage = $this->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'WebPage';
        $webPage['isHomePage'] = true;

        return $this->make(
            $langId,
            $title,
            $description,
            $canonical,
            'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1',
            'website',
            array_merge($this->baseSchema($langId), [$webPage]),
            []
        );
    }

    public function forPage(string $routeName, int $langId): SeoMeta
    {
        $page = self::PAGES[$routeName] ?? ['gioi_thieu', '/gioi-thieu'];
        [$key, $path] = $page;

        $heading = $this->plain(BannerHelper::getTitle($key, $langId));
        $title = $this->titleWithBrand($heading, $langId);
        $description = $this->describe(
            BannerHelper::getSectionSubtitle($key, $langId),
            $heading,
            $langId
        );

        $canonical = $this->absolute($path, $langId);
        $crumbs = $this->breadcrumbs(
            [
                [$heading !== '' ? $heading : $this->siteName($langId), $canonical],
            ],
            $langId
        );

        $schema = array_merge(
            $this->baseSchema($langId),
            [
                $this->webPageNode($title, $description, $canonical, $langId),
                $this->breadcrumbSchema($crumbs),
            ]
        );

        return $this->make($langId, $title, $description, $canonical, 'index, follow', 'website', $schema, $crumbs);
    }

    public function forListing(
        string $routeName,
        int $langId,
        ?string $cat = null,
        int $page = 1,
        string $path = ''
    ): SeoMeta {
        $key = self::PAGES[$routeName][0] ?? 'cong_trinh';
        $path = $path !== '' ? $path : (self::PAGES[$routeName][1] ?? '/cong-trinh');
        $page = max(1, $page);
        $cat = $this->cleanCategory($cat);

        $heading = $this->plain(BannerHelper::getTitle($key, $langId));
        $title = $heading;
        if ($page > 1) {
            $title .= $langId === 2 ? ' - Page '.$page : ' - Trang '.$page;
        }
        $title = $this->titleWithBrand($title, $langId);

        $description = BannerHelper::getSectionSubtitle($key, $langId);
        if ($cat !== null) {
            $description .= $langId === 2 ? ' Filtered results.' : ' Kết quả đã lọc.';
        }
        if ($page > 1) {
            $description .= $langId === 2 ? ' Page '.$page.'.' : ' Trang '.$page.'.';
        }
        $description = $this->describe($description, $heading, $langId);

        $query = $this->listingQuery($cat, $page);
        $canonical = $this->canonicalWithQuery($path, $query, $langId);
        $robots = $cat !== null ? 'noindex, follow' : 'index, follow';

        $crumbs = $this->breadcrumbs(
            [[$heading !== '' ? $heading : $this->siteName($langId), $this->absolute($path, $langId)]],
            $langId
        );

        $webPage = $this->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'CollectionPage';
        $schema = array_merge($this->baseSchema($langId), [$webPage, $this->breadcrumbSchema($crumbs)]);

        return $this->make($langId, $title, $description, $canonical, $robots, 'website', $schema, $crumbs);
    }

    public function forSearch(string $query, int $langId): SeoMeta
    {
        $query = $this->plain($query);
        $base = $langId === 2 ? 'Search results' : 'Kết quả tìm kiếm';
        $title = $this->titleWithBrand($query !== '' ? $base.': '.$query : $base, $langId);
        $description = $this->describe(
            $query !== ''
                ? ($langId === 2
                    ? 'Search results for "'.$query.'" on the official Company 59 website.'
                    : 'Kết quả tra cứu cho "'.$query.'" trên website chính thức của Công ty 59.')
                : ($langId === 2
                    ? 'Search Company 59 projects, news, capacity reports and member companies.'
                    : 'Tra cứu công trình, tin tức, báo cáo năng lực và đơn vị thành viên của Công ty 59.'),
            $base,
            $langId
        );

        // Search result pages are never indexable; canonical is the clean
        // search endpoint, never the q= permutation.
        $canonical = $this->absolute('/tim-kiem', $langId);
        $crumbs = $this->breadcrumbs([[$base, $canonical]], $langId);
        $webPage = $this->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'SearchResultsPage';
        $schema = array_merge($this->baseSchema($langId), [$webPage, $this->breadcrumbSchema($crumbs)]);

        return $this->make($langId, $title, $description, $canonical, 'noindex, follow', 'website', $schema, $crumbs);
    }

    /**
     * B-14 privacy notice inside the B-13 locale/SEO architecture.
     *
     * The page is a draft until OD-13 approves the text, so it stays out of
     * the index while it is marked draft. It is still crawlable (follow) and
     * canonical in both trees so the language switch cannot create a 404.
     */
    public function forPrivacy(int $langId): SeoMeta
    {
        $title = $langId === 2 ? 'Privacy Policy' : 'Chính sách bảo mật';
        $description = $langId === 2
            ? 'How Company 59 collects, uses, stores and deletes personal data submitted through its contact and recruitment forms.'
            : 'Cách Công ty 59 thu thập, sử dụng, lưu trữ và xóa dữ liệu cá nhân gửi qua biểu mẫu liên hệ và tuyển dụng.';
        $canonical = $this->absolute('/chinh-sach-bao-mat', $langId);
        $approved = strtolower((string) config('privacy.policy.status', 'draft')) === 'approved';
        $robots = $approved ? 'index, follow' : 'noindex, follow';

        $crumbs = $this->breadcrumbs([[$title, $canonical]], $langId);
        $webPage = $this->webPageNode($title, $description, $canonical, $langId);
        $schema = array_merge($this->baseSchema($langId), [$webPage, $this->breadcrumbSchema($crumbs)]);

        return $this->make($langId, $title, $description, $canonical, $robots, 'website', $schema, $crumbs);
    }

    public function forEntity(string $type, Model $entity, int $langId): SeoMeta    {
        $meta = self::TYPE_META[$type] ?? self::TYPE_META[SlugService::NEWS];
        $desc = $entity->description($langId);
        $name = $this->plain($desc->name ?? '') ?: $this->plain($meta['name_'.$this->langCode($langId)] ?? '');

        $path = SlugService::canonicalPath($entity) ?? $meta['path'];
        $canonical = $this->absolute($path, $langId);
        $title = $this->titleWithBrand($this->plain($desc?->meta_title ?? '') ?: $name, $langId);

        $description = $this->describe(
            $desc?->meta_description ?? $desc?->intro ?? $desc?->description ?? '',
            $name.' - '.$meta['name_'.$this->langCode($langId)],
            $langId
        );

        $hasEnglish = $this->hasEnglish($entity);
        $robots = ($langId === 2 && ! $hasEnglish) ? 'noindex, follow' : 'index, follow';
        if ($type === SlugService::NEWS) {
            $robots = $robots === 'index, follow'
                ? 'index, follow, max-image-preview:large'
                : $robots;
        }

        [$ogImage, $ogWidth, $ogHeight] = $this->ogImageFor($entity);
        // Static section label: the detail page must not add a settings query
        // to the B-08 bounded budget (60).
        $sectionName = $meta['name_'.$this->langCode($langId)];
        $crumbs = $this->breadcrumbs(
            [
                [$sectionName, $this->absolute($meta['path'], $langId)],
                [$name !== '' ? $name : $this->siteName($langId), $canonical],
            ],
            $langId
        );

        $webPage = $this->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'ItemPage';
        $schema = array_merge($this->baseSchema($langId), [$webPage, $this->breadcrumbSchema($crumbs)]);

        if ($type === SlugService::NEWS) {
            $schema[] = $this->articleSchema($entity, $name, $description, $canonical, $ogImage, $langId);
        }

        return $this->make(
            $langId,
            $title,
            $description,
            $canonical,
            $robots,
            $type === SlugService::NEWS ? 'article' : 'website',
            $schema,
            $crumbs,
            $ogImage,
            $ogWidth,
            $ogHeight,
            $entity->created_at?->toIso8601String(),
            $entity->updated_at?->toIso8601String(),
            $hasEnglish,
            $this->limit($this->plain($desc?->meta_title_og ?? ''), 95) ?: null,
            $this->limit($this->plain($desc?->meta_description_og ?? ''), 200) ?: null
        );
    }

    /**
     * B-16: draft preview metadata.
     *
     * The preview keeps the public page's title, description and social cards
     * (so the editor sees exactly what will be published) but is always
     * noindex,nofollow, advertises no hreflang alternates and is never cached.
     * Its canonical is the authenticated preview URL: pointing a canonical at
     * an unpublished public URL would target a 404, and the noindex tag is
     * what keeps the draft out of search indexes in either case.
     */
    public function forPreview(string $type, Model $entity, int $langId, ?string $canonical = null): SeoMeta
    {
        $meta = $this->forEntity($type, $entity, $langId);

        return new SeoMeta(
            title: $meta->title,
            description: $meta->description,
            canonical: $canonical ?? $meta->canonical,
            robots: 'noindex, nofollow',
            ogType: $meta->ogType,
            ogImage: $meta->ogImage,
            ogImageWidth: $meta->ogImageWidth,
            ogImageHeight: $meta->ogImageHeight,
            alternates: [],
            locale: $meta->locale,
            localeAlternate: $meta->localeAlternate,
            schema: $meta->schema,
            breadcrumbs: $meta->breadcrumbs,
            publishedTime: $meta->publishedTime,
            modifiedTime: $meta->modifiedTime,
            ogTitle: $meta->ogTitle,
            ogDescription: $meta->ogDescription,
        );
    }

    /**
     * @param  iterable<int, \App\Models\Recruitment>  $jobs
     */
    public function forCareers(iterable $jobs, int $langId): SeoMeta
    {
        $meta = $this->forPage('careers.index', $langId);
        $schema = $meta->schema;

        $address = (string) Setting::getByKey(
            $langId === 2 ? 'config_address_en' : 'config_address',
            'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'
        );

        foreach ($jobs as $job) {
            $jobDesc = $job->description($langId);
            $jobTitle = $this->plain($jobDesc?->title ?? '');

            if ($jobTitle === '') {
                continue;
            }

            $node = [
                '@type' => 'JobPosting',
                '@id' => $meta->canonical.'#job-'.$job->recruitment_id,
                'title' => $jobTitle,
                'description' => $this->describe(
                    $jobDesc?->description ?? $jobDesc?->requirements ?? $jobDesc?->benefits ?? '',
                    $jobTitle,
                    $langId
                ),
                'datePosted' => $job->created_at?->toIso8601String() ?? now()->toIso8601String(),
                'employmentType' => 'FULL_TIME',
                'identifier' => [
                    '@type' => 'PropertyValue',
                    'name' => $this->siteName($langId),
                    'value' => (string) $job->recruitment_id,
                ],
                'hiringOrganization' => [
                    '@type' => 'Organization',
                    'name' => $this->siteName($langId),
                    'sameAs' => $this->siteRoot(),
                ],
                'jobLocation' => [
                    '@type' => 'Place',
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $address,
                        'addressCountry' => 'VN',
                    ],
                ],
                'url' => $meta->canonical,
            ];

            if ($job->deadline !== null) {
                try {
                    $node['validThrough'] = \Carbon\Carbon::parse($job->deadline)->endOfDay()->toIso8601String();
                } catch (\Throwable $e) {
                    // A malformed legacy deadline must not break the page.
                }
            }

            $schema[] = $node;
        }

        return new SeoMeta(
            title: $meta->title,
            description: $meta->description,
            canonical: $meta->canonical,
            robots: $meta->robots,
            ogType: $meta->ogType,
            ogImage: $meta->ogImage,
            ogImageWidth: $meta->ogImageWidth,
            ogImageHeight: $meta->ogImageHeight,
            alternates: $meta->alternates,
            locale: $meta->locale,
            localeAlternate: $meta->localeAlternate,
            schema: $schema,
            breadcrumbs: $meta->breadcrumbs,
            publishedTime: $meta->publishedTime,
            modifiedTime: $meta->modifiedTime,
            ogTitle: $meta->ogTitle,
            ogDescription: $meta->ogDescription,
        );
    }

    /**
     * Fallback used by the layout when a controller did not pass $seo.
     */
    public function forRequest(Request $request): SeoMeta
    {
        $langId = LanguageService::getLanguageId();
        $route = $request->route();
        $name = is_object($route) ? $route->getName() : null;
        $page = $request->query('page');
        $page = is_numeric($page) ? max(1, (int) $page) : 1;
        $cat = $request->query('cat');

        if ($name === 'home') {
            return $this->forHome($langId);
        }

        if ($name === 'search') {
            return $this->forSearch((string) $request->query('q', ''), $langId);
        }

        if ($name === 'privacy') {
            return $this->forPrivacy($langId);
        }

        if (in_array($name, self::LISTINGS, true)) {
            return $this->forListing($name, $langId, is_string($cat) ? $cat : null, $page);
        }

        if ($name !== null && isset(self::PAGES[$name])) {
            return $this->forPage($name, $langId);
        }

        $detailTypes = [
            'projects.show' => SlugService::PROJECT,
            'news.show' => SlugService::NEWS,
            'investments.show' => SlugService::INVESTMENT,
            'subsidiaries.show' => SlugService::SUBSIDIARY,
        ];

        if (isset($detailTypes[$name])) {
            $slug = (string) $request->route('slug');
            $entity = SlugService::findBySlug($detailTypes[$name], $slug, ['descriptions']);

            if ($entity !== null) {
                return $this->forEntity($detailTypes[$name], $entity, $langId);
            }
        }

        $requestPath = (string) ($request->attributes->get('seo_original_path') ?: '/'.ltrim($request->path(), '/'));
        $canonical = $this->absolute($requestPath, $langId);
        $title = $langId === 2 ? 'Page not found | Company 59' : 'Không tìm thấy trang | Công ty 59';
        $description = $langId === 2
            ? 'The requested page does not exist on the Company 59 website.'
            : 'Trang bạn yêu cầu không tồn tại trên website Công ty 59.';

        return $this->make(
            $langId,
            $title,
            $description,
            $canonical,
            'noindex, nofollow',
            'website',
            $this->baseSchema($langId),
            []
        );
    }

    public function siteName(int $langId): string
    {
        return $langId === 2
            ? 'Company 59 - Ministry of National Defence'
            : 'Công ty TNHH MTV 59 - Bộ Quốc Phòng';
    }

    public function siteRoot(): string
    {
        return rtrim(url('/'), '/');
    }

    /**
     * Absolute URL for a root-relative path in the requested locale.
     */
    public function absolute(string $path, int $langId): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = '/'.ltrim($path, '/');

        if ($langId === 2) {
            return $path === '/' ? url('/en') : url('/en/'.ltrim($path, '/'));
        }

        // Keep the home canonical identical to the sitemap's `<loc>` form
        // (trailing slash); Laravel's url('/') otherwise trims it.
        return $path === '/' ? rtrim(url('/'), '/').'/' : url($path);
    }

    /**
     * @param  array<string, scalar>  $query
     */
    public function canonicalWithQuery(string $path, array $query, int $langId): string
    {
        $url = $this->absolute($path, $langId);

        if ($query !== []) {
            $url .= '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $url;
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $crumbs
     * @return array<int, array{name: string, url: string}>
     */
    private function breadcrumbs(array $crumbs, int $langId): array
    {
        $home = $langId === 2 ? 'Home' : 'Trang chủ';
        $normalised = [];

        foreach ($crumbs as $crumb) {
            $name = (string) ($crumb[0] ?? '');
            $url = (string) ($crumb[1] ?? '');

            if ($name !== '' && $url !== '') {
                $normalised[] = ['name' => $name, 'url' => $url];
            }
        }

        return array_merge(
            [['name' => $home, 'url' => $this->absolute('/', $langId)]],
            $normalised
        );
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $crumbs
     */
    private function breadcrumbSchema(array $crumbs): array
    {
        $items = [];

        foreach (array_values($crumbs) as $position => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ];
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => ($crumbs[count($crumbs) - 1]['url'] ?? $this->siteRoot()).'#breadcrumb',
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $schema
     * @param  array<int, array{name: string, url: string}>  $breadcrumbs
     */
    private function make(
        int $langId,
        string $title,
        string $description,
        string $canonical,
        string $robots,
        string $ogType,
        array $schema,
        array $breadcrumbs,
        ?string $ogImage = null,
        int $ogWidth = self::OG_WIDTH,
        int $ogHeight = self::OG_HEIGHT,
        ?string $publishedTime = null,
        ?string $modifiedTime = null,
        bool $enAlternate = true,
        ?string $ogTitle = null,
        ?string $ogDescription = null
    ): SeoMeta {
        $ogImage ??= asset_versioned(self::OG_IMAGE);

        return new SeoMeta(
            title: $this->limit($this->plain($title), self::TITLE_LIMIT),
            description: $this->limit($this->plain($description), self::DESCRIPTION_LIMIT),
            canonical: $canonical,
            robots: $robots,
            ogType: $ogType,
            ogImage: $ogImage,
            ogImageWidth: $ogWidth,
            ogImageHeight: $ogHeight,
            alternates: $this->alternates($canonical, $langId, $enAlternate),
            locale: $this->langCode($langId),
            localeAlternate: $langId === 2 ? 'vi' : 'en',
            schema: $schema,
            breadcrumbs: $breadcrumbs,
            publishedTime: $publishedTime,
            modifiedTime: $modifiedTime,
            ogTitle: $ogTitle,
            ogDescription: $ogDescription,
        );
    }

    /**
     * Build hreflang alternates from the canonical URL.
     *
     * The vi and en trees always exist for static/listing pages. For an entity
     * with no English description the presenter suppresses the en alternate,
     * so the sitemap and head never advertise an empty translation.
     *
     * @return array<string, string>
     */
    private function alternates(string $canonical, int $langId, bool $enExists = true): array
    {
        $parts = parse_url($canonical) ?: [];
        $path = $parts['path'] ?? '/';
        $query = $parts['query'] ?? '';

        // Strip a locale prefix, then rebuild both locale URLs from the same
        // canonical path/query. Tracking parameters never reach this method.
        $basePath = preg_replace('#^/en(?=/|$)#', '', $path) ?: '/';
        if ($basePath === '') {
            $basePath = '/';
        }

        $vi = $this->absolute($basePath, 1);
        $en = $this->absolute($basePath, 2);

        if ($query !== '') {
            $vi .= '?'.$query;
            $en .= '?'.$query;
        }

        // An entity page only advertises en when an English description is
        // present; the sitemap applies the same rule.
        if (! $enExists) {
            return ['vi' => $vi, 'x-default' => $vi];
        }

        return [
            'vi' => $vi,
            'en' => $en,
            'x-default' => $vi,
        ];
    }

    private function hasEnglish(Model $entity): bool
    {
        try {
            if ($entity->relationLoaded('descriptions')) {
                return $entity->descriptions->contains(
                    static fn ($description): bool => (int) ($description->language_id ?? 0) === 2
                        && trim((string) ($description->name ?? '')) !== ''
                );
            }

            return $entity->descriptions()
                ->where('language_id', 2)
                ->whereNotNull('name')
                ->where('name', '!=', '')
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function ogImageFor(Model $entity): array
    {
        $candidates = array_filter([
            (string) ($entity->image_og ?? ''),
            (string) ($entity->image ?? ''),
        ]);

        foreach ($candidates as $candidate) {
            // og:image:type is emitted as image/jpeg, so only a local JPEG
            // can be accepted as an entity social card.
            if (preg_match('#^https?://#i', $candidate) || ! preg_match('/\.jpe?g$/i', $candidate)) {
                continue;
            }

            $full = public_path(ltrim($candidate, '/'));

            if (! is_file($full)) {
                continue;
            }

            $size = @getimagesize($full);

            if ($size !== false && (int) $size[0] === self::OG_WIDTH && (int) $size[1] === self::OG_HEIGHT) {
                return [asset_versioned($candidate), self::OG_WIDTH, self::OG_HEIGHT];
            }
        }

        return [asset_versioned(self::OG_IMAGE), self::OG_WIDTH, self::OG_HEIGHT];
    }

    private function webPageNode(string $name, string $description, string $canonical, int $langId): array
    {
        return [
            '@type' => 'WebPage',
            '@id' => $canonical.'#webpage',
            'url' => $canonical,
            'name' => $this->limit($this->plain($name), 110),
            'description' => $description,
            'inLanguage' => $this->inLanguage($langId),
            'isPartOf' => ['@id' => $this->siteRoot().'#website'],
        ];
    }

    private function articleSchema(
        Model $entity,
        string $name,
        string $description,
        string $canonical,
        string $ogImage,
        int $langId
    ): array {
        $orgId = $this->siteRoot().'#organization';
        $published = $entity->created_at?->toIso8601String() ?? now()->toIso8601String();
        $modified = $entity->updated_at?->toIso8601String() ?? $published;

        return [
            '@type' => 'Article',
            '@id' => $canonical.'#article',
            'headline' => $this->limit($this->plain($name), 110),
            'description' => $description,
            'image' => [$ogImage],
            'datePublished' => $published,
            'dateModified' => $modified,
            'inLanguage' => $this->inLanguage($langId),
            'author' => ['@id' => $orgId],
            'publisher' => ['@id' => $orgId],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function baseSchema(int $langId): array
    {
        return [
            $this->organizationSchema($langId),
            $this->websiteSchema($langId),
        ];
    }

    private function organizationSchema(int $langId): array
    {
        $root = $this->siteRoot();
        $hotline = (string) Setting::getByKey('config_hotline', '(024) 3845 5959');
        $phone = $this->firstPhone($hotline);
        $email = (string) Setting::getByKey('config_email', 'info@company59.vn');
        $address = (string) Setting::getByKey(
            $langId === 2 ? 'config_address_en' : 'config_address',
            'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'
        );
        // Use the committed mark, not a settings lookup: the contact page and
        // footer already own the visual logo, and JSON-LD must stay one query
        // cheaper than the B-08 bounded detail budget allows.
        $logo = asset_versioned('uploads/migration_company59/0073_logo-vi.png');

        $node = [
            '@type' => 'GovernmentOrganization',
            '@id' => $root.'#organization',
            'name' => $this->siteName(1),
            'alternateName' => 'Company 59 - Ministry of National Defence',
            'url' => $root,
            'logo' => $logo,
            'image' => asset_versioned(self::OG_IMAGE),
            'description' => 'Tổng Công ty 59 - Bộ Quốc Phòng là doanh nghiệp quân đội chuyên thi công công trình quốc phòng, dân dụng, công nghiệp và hạ tầng kỹ thuật.',
            'telephone' => $phone,
            'email' => $email,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $address,
                'addressCountry' => 'VN',
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => $phone,
                'email' => $email,
                'contactType' => 'customer service',
                'areaServed' => 'VN',
                'availableLanguage' => ['Vietnamese', 'English'],
            ],
        ];

        return $node;
    }

    private function websiteSchema(int $langId): array
    {
        $root = $this->siteRoot();

        return [
            '@type' => 'WebSite',
            '@id' => $root.'#website',
            'url' => $root,
            'name' => $this->siteName(1),
            'inLanguage' => $this->inLanguage($langId),
            'publisher' => ['@id' => $root.'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => url('/tim-kiem').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    private function firstPhone(string $value): string
    {
        $parts = preg_split('/\s*[-–—,;]\s*/u', trim($value));

        return trim((string) ($parts[0] ?? $value)) ?: $value;
    }

    /**
     * @return array<string, int|string>
     */
    private function listingQuery(?string $cat, int $page): array
    {
        $query = [];

        if ($cat !== null) {
            $query['cat'] = $cat;
        }

        if ($page > 1) {
            $query['page'] = $page;
        }

        return $query;
    }

    private function cleanCategory(?string $cat): ?string
    {
        if ($cat === null) {
            return null;
        }

        $cat = trim($cat);

        return $cat !== '' && preg_match('/^[a-z0-9-]{1,100}$/i', $cat) === 1 ? $cat : null;
    }

    private function titleWithBrand(string $title, int $langId): string
    {
        $title = $this->plain($title);

        if ($title === '') {
            $title = $this->siteName($langId);
        }

        $brand = $langId === 2 ? 'Company 59' : 'Công ty 59';

        if (mb_stripos($title, $brand) !== false || mb_stripos($title, 'Company 59') !== false || mb_stripos($title, 'Công ty TNHH MTV 59') !== false) {
            return $this->limit($title, self::TITLE_LIMIT);
        }

        $candidate = $title.' | '.$brand;

        return mb_strlen($candidate) <= self::TITLE_LIMIT
            ? $candidate
            : $this->limit($title, self::TITLE_LIMIT);
    }

    private function describe(string $primary, string $secondary, int $langId): string
    {
        $text = $this->plain($primary);

        if (mb_strlen($text) < 60) {
            $text = trim($text.' '.$this->plain($secondary));
        }

        if (mb_strlen($text) < 60) {
            $text = trim($text.' '.($langId === 2
                ? 'Official information from Company 59 - Ministry of National Defence.'
                : 'Thông tin chính thức từ Công ty TNHH MTV 59 - Bộ Quốc Phòng.'));
        }

        return $this->limit($text, self::DESCRIPTION_LIMIT);
    }

    private function plain(?string $value): string
    {
        $value = (string) $value;
        $value = str_replace(["\xc2\xa0", '&nbsp;'], ' ', $value);
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+([,.;:!?])/u', '$1', $value) ?? '';

        return trim($value);
    }

    private function limit(string $value, int $limit): string
    {
        $value = trim($value);

        if ($limit <= 0 || mb_strlen($value) <= $limit) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, $limit - 1)).'…';
    }

    private function inLanguage(int $langId): string
    {
        return $langId === 2 ? 'en-US' : 'vi-VN';
    }

    private function langCode(int $langId): string
    {
        return $langId === 2 ? 'en' : 'vi';
    }
}
