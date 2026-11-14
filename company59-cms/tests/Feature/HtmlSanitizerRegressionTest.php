<?php

namespace Tests\Feature;

use App\Services\HtmlSanitizerService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HtmlSanitizerRegressionTest extends TestCase
{
    /**
     * 15+ payload dataset covering tag, attribute, scheme, entity-encoding,
     * SVG/MathML, and form/base sinks.
     */
    #[DataProvider('xssPayloads')]
    public function test_primary_sanitizer_removes_payload(string $payload, string $forbidden): void
    {
        $clean = HtmlSanitizerService::clean($payload);

        $this->assertStringNotContainsStringIgnoringCase($forbidden, $clean);
    }

    #[DataProvider('xssPayloads')]
    public function test_fail_closed_fallback_removes_payload(string $payload, string $forbidden): void
    {
        $clean = HtmlSanitizerService::cleanFallback($payload);

        $this->assertStringNotContainsStringIgnoringCase($forbidden, $clean);
    }

    public static function xssPayloads(): array
    {
        return [
            'script tag'             => ['<script>alert(1)</script>', '<script'],
            'script uppercase src'   => ['<SCRIPT SRC=//evil/x.js></SCRIPT>', '<script'],
            'img onerror'            => ['<img src=x onerror=alert(1)>', 'onerror'],
            'svg onload'             => ['<svg onload=alert(1)><circle/></svg>', '<svg'],
            'iframe javascript'      => ['<iframe src="javascript:alert(1)"></iframe>', '<iframe'],
            'iframe srcdoc'          => ['<iframe srcdoc="<script>alert(1)</script>"></iframe>', '<iframe'],
            'unquoted javascript'    => ['<a href=javascript:alert(1)>x</a>', 'javascript:'],
            'entity encoded scheme'  => ['<a href="java&#115;cript:alert(1)">x</a>', 'javascript:'],
            'entity encoded first'   => ['<a href="&#106;avascript:alert(1)">x</a>', 'javascript:'],
            'form action'            => ['<form action="//evil.example"><input></form>', '<form'],
            'base href'              => ['<base href="//evil.example/">', '<base'],
            'meta refresh'           => ['<meta http-equiv="refresh" content="0;url=javascript:alert(1)">', '<meta'],
            'table background'       => ['<table background="javascript:alert(1)"><tr><td>x</td></tr></table>', 'javascript:'],
            'math href'              => ['<math><mi href="javascript:alert(1)">x</mi></math>', '<math'],
            'details ontoggle'       => ['<details open ontoggle=alert(1)>x</details>', 'ontoggle'],
            'style expression'       => ['<div style="background:url(javascript:alert(1))">x</div>', 'javascript:'],
            'object data'            => ['<object data="x.swf"></object>', '<object'],
            'embed src'              => ['<embed src="x.swf">', '<embed'],
            'style import'           => ["<style>@import '//evil/x.css';</style>", '<style'],
            'data uri image'         => ['<img src="data:text/html;base64,AAAA">', 'data:text/html'],
        ];
    }

    public function test_fallback_rejects_protocol_relative_and_absolute_file_links(): void
    {
        foreach ([
            '<a href="//evil.example">x</a>' => '//evil.example',
            '<a href="file:///etc/passwd">x</a>' => 'file:',
            '<img src="/etc/passwd">' => '/etc/passwd',
            '<img src="C:\\Windows\\win.ini">' => 'C:\\Windows',
        ] as $payload => $forbidden) {
            $clean = HtmlSanitizerService::cleanFallback($payload);
            $this->assertStringNotContainsStringIgnoringCase($forbidden, $clean, $payload);
        }
    }

    public function test_fallback_preserves_safe_formatting(): void
    {
        $html = '<p><strong>Hello</strong> <a href="https://example.com" title="t" target="_blank">link</a></p>'
            . '<ul><li>item</li></ul><img src="uploads/photo.jpg" alt="photo">';

        $clean = HtmlSanitizerService::cleanFallback($html);

        $this->assertStringContainsString('<p>', $clean);
        $this->assertStringContainsString('<strong>', $clean);
        $this->assertStringContainsString('https://example.com', $clean);
        $this->assertStringContainsString('target="_blank"', $clean);
        $this->assertStringContainsString('<li>', $clean);
        $this->assertStringContainsString('uploads/photo.jpg', $clean);
    }

    public function test_map_iframe_rejects_lookalike_and_entity_encoded_hosts(): void
    {
        $lookalikes = [
            'https://maps.google.com.evil.invalid/maps/embed?pb=1',
            'https://maps.google.com@evil.invalid/maps/embed?pb=1',
            'https://maps.google.com&#46;evil.invalid/maps/embed?pb=1',
            'https://maps.google.comevil.invalid/maps/embed?pb=1',
            'https://evil.invalid/maps?next=maps.google.com',
            '//maps.google.com/maps/embed?pb=1',
            'javascript:alert(1)',
        ];

        foreach ($lookalikes as $lookalike) {
            $this->assertSame('', HtmlSanitizerService::sanitizeIframe($lookalike), $lookalike);
        }
    }

    public function test_map_iframe_still_accepts_exact_google_hosts(): void
    {
        foreach ([
            'https://www.google.com/maps/embed?pb=1',
            'https://maps.google.com/maps?q=59+Ly+Nam+De&output=embed',
        ] as $valid) {
            $clean = HtmlSanitizerService::sanitizeIframe($valid);
            $this->assertStringContainsString('<iframe src="', $clean);
            $this->assertStringContainsString('google.com/maps', $clean);
        }
    }
}
