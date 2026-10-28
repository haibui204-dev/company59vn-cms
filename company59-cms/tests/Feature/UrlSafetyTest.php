<?php

namespace Tests\Feature;

use App\Models\CapacityReport;
use App\Models\Congtythanhvien;
use App\Models\News;
use App\Models\NewsImage;
use App\Models\Setting;
use Tests\TestCase;

class UrlSafetyTest extends TestCase
{
    public function test_safe_url_rejects_active_schemes_and_protocol_relative_urls(): void
    {
        $payloads = [
            'javascript://x/%0aalert(1)',
            "java\nscript:alert(1)",
            'data:text/html,<script>alert(1)</script>',
            'vbscript:msgbox(1)',
            '//evil.example/x',
            '/\\evil.example/x',
            '\\\\evil.example/x',
            'file:///etc/passwd',
        ];

        foreach ($payloads as $payload) {
            $this->assertSame('#', safe_url($payload), $payload);
            $this->assertSame('#', locale_url($payload), $payload);
        }

        $this->assertSame('https://example.test/a', safe_url('https://example.test/a'));
        $this->assertSame('/lien-he', safe_url('/lien-he'));
        $this->assertSame('mailto:a@b.test', safe_url('mailto:a@b.test'));
        $this->assertSame('#', safe_media_url('javascript:alert(1)', '#'));
        $this->assertStringContainsString('images/logo-vi.png', safe_media_url('images/logo-vi.png'));
        $this->assertSame('#', safe_image_url('images/definitely-missing-qa.jpg', '#'));
        $this->assertStringContainsString('images/logo-vi.png', safe_image_url('images/logo-vi.png'));

        $this->assertSame('', safe_youtube_embed('javascript:alert(1)'));
        $this->assertSame('', safe_youtube_embed('https://evil.example/embed/x'));
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/ScMzIvxBSi4',
            safe_youtube_embed('https://www.youtube-nocookie.com/embed/ScMzIvxBSi4')
        );
    }

    public function test_video_embed_payload_is_not_rendered(): void
    {
        $video = \App\Models\Video::query()->where('video_type', 'youtube')->first();
        $this->assertNotNull($video, 'seed data must contain a YouTube video');

        $original = $video->youtube_script;
        $video->youtube_script = 'javascript://x/%0aalert(1)';
        $video->save();

        try {
            $html = $this->get('/')->assertOk()->getContent();
            $this->assertStringNotContainsString('javascript:', $html);
        } finally {
            $video->youtube_script = $original;
            $video->save();
        }
    }

    public function test_subsidiary_website_payload_is_not_rendered_as_a_link(): void
    {
        $subsidiary = Congtythanhvien::query()->whereNotNull('slug')->first();
        $this->assertNotNull($subsidiary, 'seed data must contain a subsidiary with a slug');

        $original = $subsidiary->website;
        $subsidiary->website = 'javascript://x/%0aalert(document.domain)';
        $subsidiary->save();

        try {
            $html = $this->get('/cong-ty-thanh-vien/'.$subsidiary->slug)->assertOk()->getContent();

            $this->assertStringNotContainsString('javascript:', $html);
        } finally {
            $subsidiary->website = $original;
            $subsidiary->save();
        }
    }

    public function test_footer_social_links_reject_active_schemes(): void
    {
        $original = Setting::getByKey('config_link_facebook');
        Setting::setKey('config_link_facebook', 'javascript://x/%0aalert(1)', 'config');

        try {
            $html = $this->get('/')->assertOk()->getContent();

            $this->assertStringNotContainsString('javascript:', $html);
        } finally {
            Setting::setKey('config_link_facebook', (string) ($original ?? ''), 'config');
        }
    }

    public function test_banner_setting_rejects_active_schemes(): void
    {
        $original = Setting::getByKey('banner_cong_trinh_img');
        Setting::setKey('banner_cong_trinh_img', 'javascript://x/%0aalert(1)', 'banners');

        try {
            $html = $this->get('/cong-trinh')->assertOk()->getContent();

            $this->assertStringNotContainsString('javascript:', $html);
        } finally {
            Setting::setKey('banner_cong_trinh_img', (string) ($original ?? ''), 'banners');
        }
    }

    public function test_news_gallery_and_capacity_pdf_reject_active_schemes(): void
    {
        $news = News::query()->where('status', 1)->whereNotNull('slug')->first();
        $this->assertNotNull($news, 'seed data must contain active news with a slug');

        $image = NewsImage::create([
            'news_id'          => $news->news_id,
            'image'            => 'javascript://x/%0aalert(1)',
            'caption'          => 'URL safety fixture',
            'image_sort_order' => 99,
        ]);

        $report = CapacityReport::query()->where('status', 1)->first();
        $this->assertNotNull($report, 'seed data must contain an active capacity report');
        $originalPdf = $report->file_pdf;
        $report->file_pdf = 'javascript://x/%0aalert(1)';
        $report->save();

        try {
            $newsHtml = $this->get('/tin-tuc/'.$news->slug)->assertOk()->getContent();
            $this->assertStringNotContainsString('javascript:', $newsHtml);

            $capacityHtml = $this->get('/bao-cao-nang-luc')->assertOk()->getContent();
            $this->assertStringNotContainsString('javascript:', $capacityHtml);
        } finally {
            $image->delete();
            $report->file_pdf = $originalPdf;
            $report->save();
        }
    }
}
