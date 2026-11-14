<?php

namespace App\Services;

use App\Helpers\BannerHelper;
use App\Models\Setting;
use App\Support\SeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * B-13: one presenter for every public page's title, description, canonical,
 * robots policy, Open Graph image and JSON-LD graph.
 *
 * Locale architecture (documented in docs/seo/locale-and-canonical-policy.md):
 * Vietnamese URLs stay at the root, English URLs live under /en. The presenter
 * is the only place that builds a canonical URL, so a tracking parameter,
 * session cookie or legacy ?lang= switch can never leak into it.
 * The public API is preserved as a facade; metadata, schema and alternate
 * builders live in SeoMetaBuilder, SeoSchemaBuilder and SeoAlternateBuilder.
 */
class SeoPresenter
{
    public const TITLE_LIMIT = SeoMetaBuilder::TITLE_LIMIT;
    public const DESCRIPTION_LIMIT = SeoMetaBuilder::DESCRIPTION_LIMIT;
    public const OG_WIDTH = SeoMetaBuilder::OG_WIDTH;
    public const OG_HEIGHT = SeoMetaBuilder::OG_HEIGHT;
    public const OG_IMAGE = SeoMetaBuilder::OG_IMAGE;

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

    private SeoMetaBuilder $meta;

    private SeoSchemaBuilder $schema;

    private SeoAlternateBuilder $alternates;

    /**
     * Sprint 2 review: the builders are optional so `new SeoPresenter()` also
     * works outside the container (scripts, ad-hoc tests). The container still
     * injects its instances, so DI behaviour is unchanged.
     */
    public function __construct(
        ?SeoMetaBuilder $meta = null,
        ?SeoSchemaBuilder $schema = null,
        ?SeoAlternateBuilder $alternates = null
    ) {
        $this->alternates = $alternates ?? new SeoAlternateBuilder();
        $this->meta = $meta ?? new SeoMetaBuilder($this->alternates);
        $this->schema = $schema ?? new SeoSchemaBuilder($this->meta, $this->alternates);
    }

    public function forHome(int $langId): SeoMeta
    {
        $title = $this->meta->siteName($langId);
        $description = $this->meta->describe(
            Setting::getByKey(
                LanguageService::isEnglish($langId) ? 'seo_description_home_en' : 'seo_description_home',
                LanguageService::isEnglish($langId)
                    ? 'Company 59 - Ministry of National Defence delivers defence, civil, industrial and infrastructure construction with safety, efficiency and sustainable development.'
                    : 'Công ty TNHH MTV 59 - Bộ Quốc Phòng thi công công trình quốc phòng, dân dụng, công nghiệp và hạ tầng kỹ thuật; an toàn, hiệu quả, phát triển vững chắc.'
            ),
            $title,
            $langId
        );

        $canonical = $this->alternates->absolute('/', $langId);
        $webPage = $this->schema->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'WebPage';
        $webPage['isHomePage'] = true;

        return $this->meta->make(
            $langId,
            $title,
            $description,
            $canonical,
            'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1',
            'website',
            array_merge($this->schema->baseSchema($langId), [$webPage]),
            []
        );
    }

    public function forPage(string $routeName, int $langId): SeoMeta
    {
        $page = self::PAGES[$routeName] ?? ['gioi_thieu', '/gioi-thieu'];
        [$key, $path] = $page;

        $heading = $this->meta->plain(BannerHelper::getTitle($key, $langId));
        $title = $this->meta->titleWithBrand($heading, $langId);
        $description = $this->meta->describe(
            BannerHelper::getSectionSubtitle($key, $langId),
            $heading,
            $langId
        );

        $canonical = $this->alternates->absolute($path, $langId);
        $crumbs = $this->alternates->breadcrumbs(
            [
                [$heading !== '' ? $heading : $this->meta->siteName($langId), $canonical],
            ],
            $langId
        );

        $schema = array_merge(
            $this->schema->baseSchema($langId),
            [
                $this->schema->webPageNode($title, $description, $canonical, $langId),
                $this->schema->breadcrumbSchema($crumbs),
            ]
        );

        return $this->meta->make($langId, $title, $description, $canonical, 'index, follow', 'website', $schema, $crumbs);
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

        $heading = $this->meta->plain(BannerHelper::getTitle($key, $langId));
        $title = $heading;
        if ($page > 1) {
            $title .= LanguageService::isEnglish($langId) ? ' - Page '.$page : ' - Trang '.$page;
        }
        $title = $this->meta->titleWithBrand($title, $langId);

        $description = BannerHelper::getSectionSubtitle($key, $langId);
        if ($cat !== null) {
            $description .= LanguageService::isEnglish($langId) ? ' Filtered results.' : ' Kết quả đã lọc.';
        }
        if ($page > 1) {
            $description .= LanguageService::isEnglish($langId) ? ' Page '.$page.'.' : ' Trang '.$page.'.';
        }
        $description = $this->meta->describe($description, $heading, $langId);

        $query = $this->listingQuery($cat, $page);
        $canonical = $this->alternates->canonicalWithQuery($path, $query, $langId);
        $robots = $cat !== null ? 'noindex, follow' : 'index, follow';

        $crumbs = $this->alternates->breadcrumbs(
            [[$heading !== '' ? $heading : $this->meta->siteName($langId), $this->alternates->absolute($path, $langId)]],
            $langId
        );

        $webPage = $this->schema->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'CollectionPage';
        $schema = array_merge($this->schema->baseSchema($langId), [$webPage, $this->schema->breadcrumbSchema($crumbs)]);

        return $this->meta->make($langId, $title, $description, $canonical, $robots, 'website', $schema, $crumbs);
    }

    public function forSearch(string $query, int $langId): SeoMeta
    {
        $query = $this->meta->plain($query);
        $base = LanguageService::isEnglish($langId) ? 'Search results' : 'Kết quả tìm kiếm';
        $title = $this->meta->titleWithBrand($query !== '' ? $base.': '.$query : $base, $langId);
        $description = $this->meta->describe(
            $query !== ''
                ? (LanguageService::isEnglish($langId)
                    ? 'Search results for "'.$query.'" on the official Company 59 website.'
                    : 'Kết quả tra cứu cho "'.$query.'" trên website chính thức của Công ty 59.')
                : (LanguageService::isEnglish($langId)
                    ? 'Search Company 59 projects, news, capacity reports and member companies.'
                    : 'Tra cứu công trình, tin tức, báo cáo năng lực và đơn vị thành viên của Công ty 59.'),
            $base,
            $langId
        );

        // Search result pages are never indexable; canonical is the clean
        // search endpoint, never the q= permutation.
        $canonical = $this->alternates->absolute('/tim-kiem', $langId);
        $crumbs = $this->alternates->breadcrumbs([[$base, $canonical]], $langId);
        $webPage = $this->schema->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'SearchResultsPage';
        $schema = array_merge($this->schema->baseSchema($langId), [$webPage, $this->schema->breadcrumbSchema($crumbs)]);

        return $this->meta->make($langId, $title, $description, $canonical, 'noindex, follow', 'website', $schema, $crumbs);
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
        $title = LanguageService::isEnglish($langId) ? 'Privacy Policy' : 'Chính sách bảo mật';
        $description = LanguageService::isEnglish($langId)
            ? 'How Company 59 collects, uses, stores and deletes personal data submitted through its contact and recruitment forms.'
            : 'Cách Công ty 59 thu thập, sử dụng, lưu trữ và xóa dữ liệu cá nhân gửi qua biểu mẫu liên hệ và tuyển dụng.';
        $canonical = $this->alternates->absolute('/chinh-sach-bao-mat', $langId);
        $approved = strtolower((string) config('privacy.policy.status', 'draft')) === 'approved';
        $robots = $approved ? 'index, follow' : 'noindex, follow';

        $crumbs = $this->alternates->breadcrumbs([[$title, $canonical]], $langId);
        $webPage = $this->schema->webPageNode($title, $description, $canonical, $langId);
        $schema = array_merge($this->schema->baseSchema($langId), [$webPage, $this->schema->breadcrumbSchema($crumbs)]);

        return $this->meta->make($langId, $title, $description, $canonical, $robots, 'website', $schema, $crumbs);
    }

    public function forEntity(string $type, Model $entity, int $langId): SeoMeta
    {
        $meta = self::TYPE_META[$type] ?? self::TYPE_META[SlugService::NEWS];
        $desc = $entity->description($langId);
        $name = $this->meta->plain($desc->name ?? '') ?: $this->meta->plain($meta['name_'.$this->meta->langCode($langId)] ?? '');

        $path = SlugService::canonicalPath($entity) ?? $meta['path'];
        $canonical = $this->alternates->absolute($path, $langId);
        $title = $this->meta->titleWithBrand($this->meta->plain($desc?->meta_title ?? '') ?: $name, $langId);

        $description = $this->meta->describe(
            $desc?->meta_description ?? $desc?->intro ?? $desc?->description ?? '',
            $name.' - '.$meta['name_'.$this->meta->langCode($langId)],
            $langId
        );

        $hasEnglish = $this->meta->hasEnglish($entity);
        $robots = (LanguageService::isEnglish($langId) && ! $hasEnglish) ? 'noindex, follow' : 'index, follow';
        if ($type === SlugService::NEWS) {
            $robots = $robots === 'index, follow'
                ? 'index, follow, max-image-preview:large'
                : $robots;
        }

        [$ogImage, $ogWidth, $ogHeight] = $this->meta->ogImageFor($entity);
        // Static section label: the detail page must not add a settings query
        // to the B-08 bounded budget (60).
        $sectionName = $meta['name_'.$this->meta->langCode($langId)];
        $crumbs = $this->alternates->breadcrumbs(
            [
                [$sectionName, $this->alternates->absolute($meta['path'], $langId)],
                [$name !== '' ? $name : $this->meta->siteName($langId), $canonical],
            ],
            $langId
        );

        $webPage = $this->schema->webPageNode($title, $description, $canonical, $langId);
        $webPage['@type'] = 'ItemPage';
        $schema = array_merge($this->schema->baseSchema($langId), [$webPage, $this->schema->breadcrumbSchema($crumbs)]);

        if ($type === SlugService::NEWS) {
            $schema[] = $this->schema->articleSchema($entity, $name, $description, $canonical, $ogImage, $langId);
        }

        return $this->meta->make(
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
            $this->meta->limit($this->meta->plain($desc?->meta_title_og ?? ''), 95) ?: null,
            $this->meta->limit($this->meta->plain($desc?->meta_description_og ?? ''), 200) ?: null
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

        foreach ($this->schema->jobPostingNodes($jobs, $meta->canonical, $langId) as $node) {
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
        $canonical = $this->alternates->absolute($requestPath, $langId);
        $title = LanguageService::isEnglish($langId) ? 'Page not found | Company 59' : 'Không tìm thấy trang | Công ty 59';
        $description = LanguageService::isEnglish($langId)
            ? 'The requested page does not exist on the Company 59 website.'
            : 'Trang bạn yêu cầu không tồn tại trên website Công ty 59.';

        return $this->meta->make(
            $langId,
            $title,
            $description,
            $canonical,
            'noindex, nofollow',
            'website',
            $this->schema->baseSchema($langId),
            []
        );
    }

    public function siteName(int $langId): string
    {
        return $this->meta->siteName($langId);
    }

    public function siteRoot(): string
    {
        return $this->alternates->siteRoot();
    }

    /**
     * Absolute URL for a root-relative path in the requested locale.
     */
    public function absolute(string $path, int $langId): string
    {
        return $this->alternates->absolute($path, $langId);
    }

    /**
     * @param  array<string, scalar>  $query
     */
    public function canonicalWithQuery(string $path, array $query, int $langId): string
    {
        return $this->alternates->canonicalWithQuery($path, $query, $langId);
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
}
