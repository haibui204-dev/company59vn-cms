<?php

namespace Tests\Feature;

use App\Services\HtmlSanitizerService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HtmlSanitizerPurifierTest extends TestCase
{
    #[DataProvider('xssPayloads')]
    public function test_sanitizer_strips_xss_payloads(string $payload, string $mustNotContain): void
    {
        $clean = HtmlSanitizerService::clean($payload);
        $this->assertStringNotContainsStringIgnoringCase($mustNotContain, $clean);
    }

    public static function xssPayloads(): array
    {
        return [
            'script tag' => ['<script>alert(1)</script>', '<script'],
            'script uppercase' => ['<SCRIPT>alert(1)</SCRIPT>', '<script'],
            'img onerror' => ['<img src=x onerror=alert(1)>', 'onerror'],
            'svg onload' => ['<svg onload=alert(1)>', 'onload'],
            'iframe' => ['<iframe src="javascript:alert(1)"></iframe>', '<iframe'],
            'javascript href' => ['<a href="javascript:alert(1)">x</a>', 'javascript:'],
            'data uri' => ['<a href="data:text/html;base64,AAAA">x</a>', 'data:text/html'],
            'event handler' => ['<div onclick="alert(1)">x</div>', 'onclick'],
            'style expression' => ['<div style="background:url(javascript:alert(1))">x</div>', 'javascript:'],
            'nested script' => ['<div><script>alert(1)</script></div>', '<script'],
            'object tag' => ['<object data="x.swf"></object>', '<object'],
            'embed tag' => ['<embed src="x.swf">', '<embed'],
            'meta refresh' => ['<meta http-equiv="refresh" content="0;url=javascript:alert(1)">', '<meta'],
            'body onload' => ['<body onload="alert(1)">x</body>', 'onload'],
            'form action js' => ['<form action="javascript:alert(1)"><input></form>', 'javascript:'],
        ];
    }

    public function test_sanitizer_preserves_safe_formatting(): void
    {
        $html = '<p><strong>Hello</strong> <a href="https://example.com" title="t">link</a></p><ul><li>item</li></ul>';
        $clean = HtmlSanitizerService::clean($html);
        $this->assertStringContainsString('<strong>', $clean);
        $this->assertStringContainsString('https://example.com', $clean);
        $this->assertStringContainsString('<li>', $clean);
    }
}