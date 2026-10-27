<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use App\Models\HeroSlideDescription;
use App\Models\Setting;
use App\Models\User;
use App\Services\HtmlSanitizerService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Regression coverage for the B-04a stored-XSS sinks:
 * admin hero list, homepage section titles, GA/map settings and the
 * command-palette/media-picker DOM sinks (see JavaScriptDomSinkTest).
 */
class StoredXssSinkTest extends TestCase
{
    private const SETTING_KEYS = [
        'config_google_analytics',
        'config_map_iframe',
        'video_section_title_vi',
        'evidence_section_title_vi',
        'compliance_title_vi',
    ];

    /** @var array<string, string|null> */
    private array $originalSettings = [];

    /** @var array<int, int> */
    private array $createdSlideIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::SETTING_KEYS as $key) {
            $this->originalSettings[$key] = Setting::where('key', $key)->value('value');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalSettings as $key => $value) {
            if ($value === null) {
                Setting::where('key', $key)->delete();
                Cache::forget("setting_{$key}");
            } else {
                Setting::setKey($key, $value);
            }
        }

        foreach ($this->createdSlideIds as $slideId) {
            HeroSlideDescription::where('hero_slide_id', $slideId)->delete();
            HeroSlide::where('hero_slide_id', $slideId)->delete();
        }

        parent::tearDown();
    }

    public function test_admin_hero_slide_list_escapes_hostile_title(): void
    {
        $payload = 'Slide an toàn <img src=x onerror=alert(1)>';

        $slide = HeroSlide::create([
            'background_image' => 'images/demo.png',
            'sort_order'       => 999,
            'status'           => 1,
        ]);
        $this->createdSlideIds[] = $slide->hero_slide_id;

        HeroSlideDescription::create([
            'hero_slide_id' => $slide->hero_slide_id,
            'language_id'   => 1,
            'title'         => $payload,
        ]);
        HeroSlideDescription::create([
            'hero_slide_id' => $slide->hero_slide_id,
            'language_id'   => 2,
            'title'         => 'Safe slide',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.hero-slides.index'));

        $response->assertOk();
        $response->assertDontSee($payload, false);
        $response->assertDontSee('<img src=x', false);
        $response->assertDontSee('onerror=alert(1)', false);
        $response->assertSee('Slide an toàn');
    }

    public function test_homepage_section_titles_are_escaped_and_keep_only_bare_span_highlight(): void
    {
        Setting::setKey('video_section_title_vi', 'VIDEO <img src=x onerror=alert(1)> <span>HIGHLIGHT</span>');
        Setting::setKey('evidence_section_title_vi', 'SAFE EVIDENCE <svg onload=alert(1)></svg>');
        Setting::setKey('compliance_title_vi', 'COMPLIANCE <span onclick="alert(1)">ISO</span>');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('<img src=x', false);
        $response->assertDontSee('onerror=alert(1)', false);
        $response->assertDontSee('<svg', false);
        $response->assertDontSee('onload=alert(1)', false);
        $response->assertDontSee('onclick="alert(1)"', false);

        $response->assertSee('<span>HIGHLIGHT</span>', false);
        $response->assertSee('<span>ISO</span>', false);
        $response->assertSee('SAFE EVIDENCE');
        $response->assertSee('VIDEO');
    }

    public function test_homepage_never_renders_hostile_analytics_markup(): void
    {
        Setting::setKey('config_google_analytics', '<script>alert("ga-xss")</script>');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('ga-xss', false);
        $response->assertDontSee('<script>alert', false);
        $response->assertDontSee('googletagmanager.com/gtag/js', false);
    }

    public function test_homepage_renders_only_the_controlled_gtag_snippet(): void
    {
        Setting::setKey(
            'config_google_analytics',
            '<script>alert("ga-xss")</script><script async src="https://www.googletagmanager.com/gtag/js?id=G-TEST12345"></script>'
        );

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST12345', false);
        $response->assertSee("gtag('config', 'G-TEST12345');", false);
        $response->assertDontSee('ga-xss', false);
        $response->assertDontSee('<script>alert', false);
    }

    public function test_contact_page_rejects_hostile_map_markup_and_falls_back_to_approved_map(): void
    {
        Setting::setKey(
            'config_map_iframe',
            '<iframe src="javascript:alert(1)"></iframe><script>alert("map-xss")</script>'
        );

        $response = $this->get('/lien-he');

        $response->assertOk();
        $response->assertDontSee('javascript:alert', false);
        $response->assertDontSee('map-xss', false);
        $response->assertDontSee('<iframe src="javascript', false);
        $response->assertSee('google.com/maps', false);
        $response->assertSee('<iframe', false);
    }

    public function test_contact_page_rejects_non_google_map_hosts(): void
    {
        Setting::setKey(
            'config_map_iframe',
            '<iframe src="https://evil.invalid/maps/embed?pb=1"></iframe>'
        );

        $response = $this->get('/lien-he');

        $response->assertOk();
        $response->assertDontSee('evil.invalid', false);
        $response->assertSee('google.com/maps', false);
    }

    public function test_contact_page_rejects_attribute_breaking_map_urls(): void
    {
        Setting::setKey(
            'config_map_iframe',
            'https://www.google.com/maps/embed?pb=1" onload="alert(1)'
        );

        $response = $this->get('/lien-he');

        $response->assertOk();
        $response->assertDontSee('onload=', false);
        $response->assertDontSee('alert(1)', false);
        $response->assertSee('google.com/maps', false);
    }

    public function test_settings_reject_hostile_analytics_and_map_values(): void
    {
        $admin = $this->admin();
        $originalAnalytics = Setting::where('key', 'config_google_analytics')->value('value');
        $originalMap = Setting::where('key', 'config_map_iframe')->value('value');

        $analyticsResponse = $this->actingAs($admin)->post(route('admin.settings.update'), [
            'config_google_analytics' => '<script>alert(1)</script>',
        ]);

        $analyticsResponse->assertSessionHasErrors('config_google_analytics');
        $this->assertSame(
            $originalAnalytics,
            Setting::where('key', 'config_google_analytics')->value('value')
        );

        // A valid ID embedded in arbitrary HTML is still rejected on write.
        $snippetResponse = $this->actingAs($admin)->post(route('admin.settings.update'), [
            'config_google_analytics' => '<script>alert(1)</script>G-ABC12345',
        ]);

        $snippetResponse->assertSessionHasErrors('config_google_analytics');
        $this->assertSame(
            $originalAnalytics,
            Setting::where('key', 'config_google_analytics')->value('value')
        );

        $mapResponse = $this->actingAs($admin)->post(route('admin.settings.update'), [
            'config_map_iframe' => '<iframe src="https://evil.invalid/maps"></iframe>',
        ]);

        $mapResponse->assertSessionHasErrors('config_map_iframe');
        $this->assertSame(
            $originalMap,
            Setting::where('key', 'config_map_iframe')->value('value')
        );
    }

    public function test_settings_store_only_normalized_analytics_id_and_map_url(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.settings.update'), [
            'config_google_analytics' => 'g-test12345',
            'config_map_iframe'        => '<iframe src="https://www.google.com/maps/embed?pb=1" width="600" height="450"></iframe>',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertSame('G-TEST12345', Setting::where('key', 'config_google_analytics')->value('value'));
        $this->assertSame(
            'https://www.google.com/maps/embed?pb=1',
            Setting::where('key', 'config_map_iframe')->value('value')
        );
    }

    public function test_legacy_stored_analytics_snippet_is_normalized_on_read(): void
    {
        Setting::setKey(
            'config_google_analytics',
            "<!-- Global site tag (gtag.js) -->\n<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-LEGACY123\"></script>\n<script>gtag('config', 'G-LEGACY123');</script>"
        );

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('https://www.googletagmanager.com/gtag/js?id=G-LEGACY123', false);
        $response->assertDontSee('<!-- Global site tag', false);
    }

    public function test_homepage_section_titles_are_normalized_on_write(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.homepage-sections.update'), [
            'video_section_title_vi' => 'KHỐI <span onclick="alert(1)">AN TOÀN & BỀN VỮNG</span><img src=x onerror=alert(1)>',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $stored = Setting::where('key', 'video_section_title_vi')->value('value');

        $this->assertSame('KHỐI <span>AN TOÀN &amp; BỀN VỮNG</span>', $stored);

        // The admin form shows the decoded value once, not a double-escaped &amp;amp;.
        $formResponse = $this->actingAs($this->admin())->get(route('admin.homepage-sections.index'));
        $formResponse->assertOk();
        $formResponse->assertSee('AN TOÀN &amp; BỀN VỮNG', false);
        $formResponse->assertDontSee('&amp;amp;', false);
    }

    public function test_section_title_sanitizer_allows_only_bare_span(): void
    {
        $parts = HtmlSanitizerService::sectionTitleParts(
            'A <b onclick="x">B</b> <span class="x" onmouseover="y">C</span><script>alert(1)</script>'
        );

        $rendered = '';
        foreach ($parts as $part) {
            $rendered .= $part['highlight'] ? '<span>' . $part['text'] . '</span>' : $part['text'];
        }

        $this->assertSame('A B <span>C</span>', $rendered);
    }

    public function test_analytics_and_map_normalizers_reject_hostile_values(): void
    {
        $this->assertNull(HtmlSanitizerService::googleAnalyticsId('<script>alert(1)</script>'));
        $this->assertSame('G-ABC123', HtmlSanitizerService::googleAnalyticsId('gtag("config", "G-ABC123")'));

        $this->assertNull(HtmlSanitizerService::mapEmbedUrl('javascript:alert(1)'));
        $this->assertNull(HtmlSanitizerService::mapEmbedUrl('data:text/html,<script>alert(1)</script>'));
        $this->assertNull(HtmlSanitizerService::mapEmbedUrl('https://evil.invalid/maps/embed?pb=1'));
        $this->assertNull(HtmlSanitizerService::mapEmbedUrl('https://www.google.com/maps/embed?pb=1" onload="alert(1)'));
        $this->assertNull(HtmlSanitizerService::mapEmbedUrl('http://www.google.com/maps/embed?pb=1'));

        $this->assertSame(
            'https://www.google.com/maps/embed?pb=1',
            HtmlSanitizerService::mapEmbedUrl('<iframe src="https://www.google.com/maps/embed?pb=1"></iframe>')
        );
    }

    private function admin(): User
    {
        return User::where('username', 'admin')->firstOrFail();
    }
}
