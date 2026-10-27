<?php

namespace Tests\Feature;

use App\Support\CspNonce;
use Tests\TestCase;

/**
 * B-04b: per-request CSP nonce.
 *
 * The policy must carry a nonce, must not allow script 'unsafe-inline', and the
 * nonce in the header must be the same value rendered into the inline blocks.
 */
class CspNonceTest extends TestCase
{
    private function cspHeader(string $name = 'Content-Security-Policy-Report-Only'): string
    {
        return (string) $this->get('/')->headers->get($name, '');
    }

    /**
     * Pull every `nonce="…"` value out of the rendered HTML.
     *
     * @return array<int, string>
     */
    private function htmlNonces(string $html): array
    {
        preg_match_all('/<script\b[^>]*\bnonce="([^"]+)"/i', $html, $matches);

        return array_values(array_unique($matches[1]));
    }

    public function test_report_only_is_the_default_mode(): void
    {
        $this->assertTrue(
            (bool) config('security.csp.report_only'),
            'B-04b must ship report-only until browser QA is clean.'
        );

        $response = $this->get('/');

        $response->assertOk();
        $this->assertTrue($response->headers->has('Content-Security-Policy-Report-Only'));
        $this->assertFalse($response->headers->has('Content-Security-Policy'));
    }

    public function test_report_only_false_switches_to_the_enforcing_header(): void
    {
        config(['security.csp.report_only' => false]);

        $response = $this->get('/');

        $response->assertOk();
        $this->assertTrue($response->headers->has('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
    }

    public function test_policy_contains_a_nonce_and_no_script_unsafe_inline(): void
    {
        $csp = $this->cspHeader();

        $this->assertNotSame('', $csp, 'CSP header was not sent.');
        $this->assertMatchesRegularExpression("/script-src[^;]*'nonce-[A-Za-z0-9+\/_-]{16,128}={0,2}'/", $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-eval'/", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
    }

    public function test_policy_keeps_the_expected_origins_and_style_residual(): void
    {
        $csp = $this->cspHeader();

        $this->assertMatchesRegularExpression("/script-src[^;]*'self'/", $csp);
        $this->assertStringContainsString('https://www.googletagmanager.com', $csp);
        $this->assertStringNotContainsString('https://unpkg.com', $csp);
        $this->assertMatchesRegularExpression("/frame-src[^;]*https:\/\/www\.google\.com/", $csp);
        $this->assertMatchesRegularExpression("/frame-src[^;]*https:\/\/maps\.google\.com/", $csp);
        $this->assertMatchesRegularExpression("/frame-ancestors 'self'/", $csp);
        $this->assertMatchesRegularExpression("/base-uri 'self'/", $csp);
        $this->assertMatchesRegularExpression("/form-action 'self'/", $csp);

        // Documented residual: inline style="" attributes in Blade.
        $this->assertTrue((bool) config('security.csp.style_unsafe_inline'));
        $this->assertMatchesRegularExpression("/style-src[^;]*'unsafe-inline'/", $csp);
    }

    public function test_swagger_cdn_is_scoped_to_the_api_docs_request(): void
    {
        $home = $this->cspHeader();
        $this->assertStringNotContainsString(
            'https://unpkg.com',
            $home,
            'The Swagger CDN must not be allowlisted site-wide.'
        );

        $docs = $this->get('/api/docs');
        $docs->assertOk();

        $docsCsp = (string) $docs->headers->get('Content-Security-Policy-Report-Only', '');
        $this->assertStringContainsString('https://unpkg.com', $docsCsp);
        $this->assertMatchesRegularExpression("/script-src[^;]*'nonce-[^']+'/", $docsCsp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $docsCsp);
    }

    public function test_header_nonce_matches_the_rendered_inline_scripts(): void
    {
        $response = $this->get('/');
        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only', '');

        preg_match("/script-src[^;]*'nonce-([A-Za-z0-9+\/_-]{16,128}={0,2})'/", $csp, $m);
        $this->assertArrayHasKey(1, $m, 'No nonce found in script-src.');

        $nonces = $this->htmlNonces($response->getContent());
        $this->assertNotEmpty($nonces, 'No nonced inline script was rendered.');
        $this->assertContains($m[1], $nonces, 'Header nonce does not match any inline script nonce.');

        // The JSON-LD structured-data block is always rendered on the frontend.
        $this->assertStringContainsString(
            '<script type="application/ld+json" nonce="' . $m[1] . '">',
            $response->getContent()
        );
    }

    public function test_nonce_is_regenerated_for_each_request(): void
    {
        $first = (string) $this->get('/')->headers->get('Content-Security-Policy-Report-Only', '');
        $second = (string) $this->get('/')->headers->get('Content-Security-Policy-Report-Only', '');

        preg_match("/'nonce-([^']+)'/", $first, $a);
        preg_match("/'nonce-([^']+)'/", $second, $b);

        $this->assertArrayHasKey(1, $a);
        $this->assertArrayHasKey(1, $b);
        $this->assertNotSame($a[1], $b[1], 'The CSP nonce must not be reused across requests.');
    }

    public function test_nonce_value_is_a_valid_csp_base64_value(): void
    {
        $nonce = app(CspNonce::class);

        $this->assertTrue(CspNonce::isValid($nonce->value()));
        $this->assertGreaterThanOrEqual(16, strlen($nonce->value()));
        $this->assertSame('nonce="' . $nonce->value() . '"', $nonce->attribute());

        $regenerated = $nonce->regenerate();
        $this->assertTrue(CspNonce::isValid($regenerated));
        $this->assertSame($regenerated, $nonce->value());
        $this->assertNotSame($nonce->attribute(), '');
    }

    public function test_helper_returns_the_shared_nonce(): void
    {
        $this->get('/');

        $this->assertSame(app(CspNonce::class)->value(), csp_nonce());
        $this->assertTrue(CspNonce::isValid(csp_nonce()));
    }
}
