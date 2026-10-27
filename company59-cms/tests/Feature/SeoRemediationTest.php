<?php

namespace Tests\Feature;

use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\Congtythanhvien;
use App\Models\Duandautu;
use App\Models\News;
use App\Models\NewsDescription;
use App\Models\Setting;
use App\Models\User;
use App\Services\NewsService;
use App\Services\ProjectService;
use App\Services\SlugService;
use App\Support\PublicCache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * B-13 crawl-like regression suite for the 18 SEO defects.
 *
 * These are deliberately rendered-HTML assertions, not presenter unit tests:
 * a future view/layout change must still produce one canonical, one H1, a
 * unique description and a truthful OG/JSON-LD block on the real response.
 */
class SeoRemediationTest extends TestCase
{
    /** @return array<int, string> */
    private function crawlablePublicPaths(): array
    {
        $project = Congtrinhxaydung::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();
        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();
        $investment = Duandautu::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();
        $subsidiary = Congtythanhvien::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();

        return [
            '/',
            '/gioi-thieu',
            '/lich-su-truyen-thong',
            '/ban-lanh-dao',
            '/bao-cao-nang-luc',
            '/nang-luc-thiet-bi',
            '/cong-trinh',
            '/du-an-dau-tu',
            '/cong-ty-thanh-vien',
            '/tin-tuc',
            '/tuyen-dung',
            '/lien-he',
            '/cong-trinh/'.$project->slug,
            '/tin-tuc/'.$news->slug,
            '/du-an-dau-tu/'.$investment->slug,
            '/cong-ty-thanh-vien/'.$subsidiary->slug,
        ];
    }

    public function test_homepage_and_news_detail_render_exactly_one_h1(): void
    {
        $home = $this->get('/')->assertOk();
        $this->assertSame(1, preg_match_all('/<h1\b/i', $home->getContent()));

        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();
        $detail = $this->get('/tin-tuc/'.$news->slug)->assertOk();
        $this->assertSame(1, preg_match_all('/<h1\b/i', $detail->getContent()));
        $this->assertStringContainsString('article-heading', $detail->getContent());
        $this->assertStringNotContainsString('<h1>CHI TIẾT TIN TỨC', $detail->getContent());
    }

    public function test_every_indexable_page_has_one_canonical_unique_description_and_a_short_title(): void
    {
        $descriptions = [];

        foreach ($this->crawlablePublicPaths() as $path) {
            $response = $this->get($path)->assertOk();
            $html = $response->getContent();

            $this->assertSame(1, substr_count($html, '<link rel="canonical"'), $path.' must expose exactly one canonical');
            $this->assertSame(1, preg_match_all('/<h1\b/i', $html), $path.' must expose exactly one H1');

            $title = $this->matchOne('#<title>(.*?)</title>#s', $html);
            $this->assertNotSame('', $title, $path.' must have a title');
            $this->assertLessThanOrEqual(60, mb_strlen($title), $path.' title is longer than 60 characters: '.$title);

            $description = $this->matchOne('#<meta name="description" content="([^"]*)"#s', $html);
            $this->assertNotSame('', $description, $path.' must have a meta description');
            $this->assertLessThanOrEqual(160, mb_strlen($description), $path.' description is too long');

            $key = mb_strtolower($description);
            $this->assertArrayNotHasKey($key, $descriptions, $path.' reuses the description from '.($descriptions[$key] ?? 'another page'));
            $descriptions[$key] = $path;

            $this->assertStringNotContainsString('meta name="keywords"', $html, $path.' still emits obsolete meta keywords');
        }
    }

    public function test_search_is_noindex_and_canonical_is_the_clean_endpoint(): void
    {
        $response = $this->get('/tim-kiem?q=BQP')->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/tim-kiem').'">', $html);
        $this->assertSame(1, substr_count($html, '<link rel="canonical"'));
    }

    public function test_filter_pages_are_noindex_and_preserve_category_in_canonical(): void
    {
        $response = $this->get('/cong-trinh?cat=dan-dung')->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/cong-trinh?cat=dan-dung').'">', $html);
    }

    public function test_pagination_is_self_canonical_instead_of_pointing_at_page_one(): void
    {
        $response = $this->get('/tin-tuc?page=2')->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="'.url('/tin-tuc?page=2').'">', $html);
        $this->assertStringContainsString('hreflang="en" href="'.url('/en/tin-tuc?page=2').'"', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $html);
    }

    public function test_tracking_parameters_are_dropped_from_canonical_urls(): void
    {
        $response = $this->get('/tin-tuc?utm_source=newsletter&fbclid=abc')->assertOk();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/tin-tuc').'">', $response->getContent());

        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();
        $detail = $this->get('/tin-tuc/'.$news->slug.'?utm_campaign=spring')->assertOk();
        $this->assertStringContainsString(
            '<link rel="canonical" href="'.url('/tin-tuc/'.$news->slug).'">',
            $detail->getContent()
        );
    }

    public function test_english_tree_is_a_real_crawlable_locale_with_valid_hreflang_context(): void
    {
        $response = $this->get('/en/tin-tuc')->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/en/tin-tuc').'">', $html);
        $this->assertStringContainsString('hreflang="vi" href="'.url('/tin-tuc').'"', $html);
        $this->assertStringContainsString('hreflang="en" href="'.url('/en/tin-tuc').'"', $html);
        $this->assertStringContainsString('hreflang="x-default" href="'.url('/tin-tuc').'"', $html);

        $filtered = $this->get('/en/cong-trinh?cat=dan-dung')->assertOk();
        $this->assertStringContainsString(
            'hreflang="vi" href="'.url('/cong-trinh?cat=dan-dung').'"',
            $filtered->getContent()
        );
        $this->assertStringContainsString(
            'hreflang="en" href="'.url('/en/cong-trinh?cat=dan-dung').'"',
            $filtered->getContent()
        );
    }

    public function test_sitemap_uses_canonical_slugs_https_and_only_real_alternates(): void
    {
        $project = $this->makeProject('B13 Sitemap Project '.uniqid(), false);

        try {
            config(['seo.sitemap_base_url' => 'https://example.test']);
            PublicCache::flushContent();

            $response = $this->get('/sitemap.xml')->assertOk();
            $xml = $response->getContent();

            $this->assertStringContainsString('<loc>https://example.test/cong-trinh/'.$project->slug.'</loc>', $xml);
            $this->assertStringNotContainsString('<loc>https://example.test/cong-trinh/'.$project->congtrinhxaydung_id.'</loc>', $xml);
            $this->assertStringNotContainsString(
                '<xhtml:link rel="alternate" hreflang="en" href="https://example.test/en/cong-trinh/'.$project->slug.'"',
                $xml,
                'A project without an English description must not advertise an en alternate.'
            );
            $this->assertStringContainsString('hreflang="en" href="https://example.test/en/tin-tuc"', $xml);
        } finally {
            config(['seo.sitemap_base_url' => null]);
            PublicCache::flushContent();
            $this->deleteProject($project);
        }
    }

    public function test_robots_txt_advertises_the_https_sitemap(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Sitemap: https://company59.vn/sitemap.xml', $robots);
        $this->assertStringNotContainsString('Sitemap: http://', $robots);
        $this->assertStringContainsString('Disallow: /tim-kiem', $robots);
    }

    public function test_legacy_index_php_query_string_301s_directly_to_the_canonical_slug(): void
    {
        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();

        $response = $this->get('/index.php?route=news/article&news_id='.$news->news_id)
            ->assertStatus(301);

        $this->assertSame(url('/tin-tuc/'.$news->slug), $response->headers->get('Location'));
    }

    public function test_legacy_index_php_path_info_301s_to_the_canonical_slug(): void
    {
        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();

        $response = $this->get('/index.php/tin-tuc/'.$news->news_id)->assertStatus(301);
        $this->assertSame(url('/tin-tuc/'.$news->slug), $response->headers->get('Location'));

        $this->get('/index.php')->assertStatus(301)->assertRedirect('/');
    }

    public function test_numeric_duplicates_301_inside_the_english_tree_too(): void
    {
        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();

        $this->get('/en/tin-tuc/'.$news->news_id)
            ->assertStatus(301)
            ->assertRedirect('/en/tin-tuc/'.$news->slug);
    }

    public function test_organization_jsonld_uses_the_contact_settings_nap(): void
    {
        $graph = $this->jsonLdGraph($this->get('/')->assertOk());
        $organization = $this->findNode($graph, 'GovernmentOrganization');

        $this->assertNotNull($organization);
        $this->assertSame('(024) 3845 5959', $organization['telephone']);
        $this->assertSame(Setting::getByKey('config_email'), $organization['email']);
        $this->assertSame(Setting::getByKey('config_address'), $organization['address']['streetAddress']);
        $this->assertSame('VN', $organization['address']['addressCountry']);
    }

    public function test_news_detail_emits_article_and_breadcrumb_jsonld(): void
    {
        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();
        $graph = $this->jsonLdGraph($this->get('/tin-tuc/'.$news->slug)->assertOk());

        $article = $this->findNode($graph, 'Article');
        $this->assertNotNull($article);
        $this->assertArrayHasKey('datePublished', $article);
        $this->assertArrayHasKey('dateModified', $article);
        $this->assertSame(url('/tin-tuc/'.$news->slug), $article['mainEntityOfPage']['@id']);

        $this->assertNotNull($this->findNode($graph, 'BreadcrumbList'));
    }

    public function test_careers_page_emits_jobposting_structured_data(): void
    {
        $graph = $this->jsonLdGraph($this->get('/tuyen-dung')->assertOk());
        $job = $this->findNode($graph, 'JobPosting');

        $this->assertNotNull($job, 'Careers must emit at least one JobPosting when jobs exist.');
        $this->assertArrayHasKey('hiringOrganization', $job);
        $this->assertArrayHasKey('jobLocation', $job);
        $this->assertArrayHasKey('datePosted', $job);
    }

    public function test_og_image_is_a_real_1200x630_file_and_news_uses_article_og_type(): void
    {
        $size = getimagesize(public_path('images/og/company59-og-1200x630.jpg'));
        $this->assertNotFalse($size);
        $this->assertSame(1200, $size[0]);
        $this->assertSame(630, $size[1]);

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('company59-og-1200x630.jpg', $home);
        $this->assertStringContainsString('<meta property="og:image:width" content="1200">', $home);
        $this->assertStringContainsString('<meta property="og:image:height" content="630">', $home);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $home);

        $news = News::where('status', 1)->whereNotNull('slug')->where('slug', '!=', '')->firstOrFail();
        $detail = $this->get('/tin-tuc/'.$news->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<meta property="og:type" content="article">', $detail);
        $this->assertStringContainsString('article:published_time', $detail);
    }

    public function test_owner_meta_title_and_description_override_generated_values(): void
    {
        $project = $this->makeProject('B13 owner meta '.uniqid(), true, [
            'meta_title' => 'Tiêu đề chủ sở hữu B13',
            'meta_description' => 'Mô tả chủ sở hữu B13 cho trang công trình.',
            'meta_title_og' => 'OG title chủ sở hữu B13',
            'meta_description_og' => 'OG description chủ sở hữu B13.',
        ]);

        try {
            $html = $this->get('/cong-trinh/'.$project->slug)->assertOk()->getContent();

            $this->assertStringContainsString('<title>Tiêu đề chủ sở hữu B13 | Công ty 59</title>', $html);
            $this->assertStringContainsString(
                'Mô tả chủ sở hữu B13 cho trang công trình.',
                $html
            );
            $this->assertStringContainsString('<meta property="og:title" content="OG title chủ sở hữu B13">', $html);
            $this->assertStringContainsString('<meta property="og:description" content="OG description chủ sở hữu B13.">', $html);
        } finally {
            $this->deleteProject($project);
        }
    }

    public function test_legacy_lang_query_points_to_the_real_locale_canonical(): void
    {
        $response = $this->get('/tin-tuc?lang=en')->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/en/tin-tuc').'">', $html);
    }

    public function test_404_admin_login_and_api_docs_are_noindex(): void
    {
        $notFound = $this->get('/b13-page-that-does-not-exist')->assertStatus(404);
        $this->assertStringContainsString('noindex', $notFound->getContent());

        $login = $this->get('/cpanellogin/login')->assertOk();
        $this->assertStringContainsString('noindex', $login->getContent());

        $docs = $this->get('/api/docs')->assertOk();
        $this->assertStringContainsString('noindex', $docs->getContent());
    }

    public function test_project_update_does_not_null_existing_meta_fields(): void
    {
        $project = $this->makeProject('B13 Meta Project '.uniqid(), true, [
            'meta_title' => 'B13 preserved project title',
            'meta_description' => 'B13 preserved project description.',
        ]);

        try {
            app(ProjectService::class)->updateProject($project->congtrinhxaydung_id, [
                'vi_name' => $project->description(1)->name.' updated',
                'en_name' => $project->description(2)->name.' updated',
            ]);

            $vi = CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)
                ->where('language_id', 1)->firstOrFail();

            $this->assertSame('B13 preserved project title', $vi->meta_title);
            $this->assertSame('B13 preserved project description.', $vi->meta_description);
        } finally {
            $this->deleteProject($project);
        }
    }

    public function test_news_update_does_not_null_existing_meta_fields(): void
    {
        $news = $this->makeNews('B13 Meta News '.uniqid(), [
            'meta_title' => 'B13 preserved news title',
            'meta_description' => 'B13 preserved news description.',
        ]);

        try {
            app(NewsService::class)->updateNews($news->news_id, [
                'vi_name' => $news->description(1)->name.' updated',
                'en_name' => $news->description(2)->name.' updated',
            ]);

            $vi = NewsDescription::where('news_id', $news->news_id)->where('language_id', 1)->firstOrFail();
            $this->assertSame('B13 preserved news title', $vi->meta_title);
            $this->assertSame('B13 preserved news description.', $vi->meta_description);
        } finally {
            $this->deleteNews($news);
        }
    }

    public function test_admin_edit_form_exposes_the_seo_fields_and_preview(): void
    {
        $project = Congtrinhxaydung::where('status', 1)->firstOrFail();
        $user = User::firstOrCreate(
            ['username' => 'b13_seo_admin'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email' => 'b13_seo_admin@test.vn',
                'fullname' => 'B13 SEO Admin',
                'role' => 'superadmin',
                'status' => 1,
            ]
        );
        $user->update(['role' => 'superadmin', 'status' => 1]);

        try {
            $response = $this->actingAs($user)
                ->get(route('admin.projects.edit', $project->congtrinhxaydung_id))
                ->assertOk();

            $response->assertSee('name="vi_meta_title"', false);
            $response->assertSee('name="vi_meta_description"', false);
            $response->assertSee('name="image_og"', false);
            $response->assertSee('data-seo-preview', false);
        } finally {
            $user->delete();
        }
    }

    // ------------------------------------------------------------------ helpers

    private function makeProject(string $name, bool $withEnglish = true, array $meta = []): Congtrinhxaydung
    {
        $project = Congtrinhxaydung::create([
            'category_id' => 0,
            'sort_order' => 9999,
            'status' => 1,
        ]);

        CongtrinhxaydungDescription::create(array_merge([
            'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
            'language_id' => 1,
            'name' => $name,
            'intro' => $name.' intro',
        ], $meta));

        if ($withEnglish) {
            CongtrinhxaydungDescription::create([
                'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                'language_id' => 2,
                'name' => $name.' EN',
                'intro' => $name.' EN intro',
            ]);
        }

        return $project->refresh();
    }

    private function deleteProject(Congtrinhxaydung $project): void
    {
        CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
        Congtrinhxaydung::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
    }

    private function makeNews(string $name, array $meta = []): News
    {
        $news = News::create([
            'category_id' => 0,
            'sort_order' => 9999,
            'status' => 1,
            'viewed' => 0,
        ]);

        NewsDescription::create(array_merge([
            'news_id' => $news->news_id,
            'language_id' => 1,
            'name' => $name,
            'intro' => $name.' intro',
        ], $meta));

        NewsDescription::create([
            'news_id' => $news->news_id,
            'language_id' => 2,
            'name' => $name.' EN',
            'intro' => $name.' EN intro',
        ]);

        return $news->refresh();
    }

    private function deleteNews(News $news): void
    {
        NewsDescription::where('news_id', $news->news_id)->delete();
        News::where('news_id', $news->news_id)->delete();
    }

    private function matchOne(string $pattern, string $html): string
    {
        return preg_match($pattern, $html, $matches) === 1
            ? html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : '';
    }

    /** @return array<int, array<string, mixed>> */
    private function jsonLdGraph(\Illuminate\Testing\TestResponse $response): array
    {
        preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1], 'Page must contain a JSON-LD block.');

        $data = json_decode($matches[1][0], true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('@graph', $data);

        return $data['@graph'];
    }

    /** @param array<int, array<string, mixed>> $graph */
    private function findNode(array $graph, string $type): ?array
    {
        foreach ($graph as $node) {
            if (($node['@type'] ?? null) === $type) {
                return $node;
            }
        }

        return null;
    }
}
