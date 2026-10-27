<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * B-12: friendly error pages that satisfy the current CSP.
 *
 * No CDN stylesheet, no external webfont, no javascript: link and no inline
 * script. The pages must render for 403/404/419/500/503.
 */
class ErrorPageRenderTest extends TestCase
{
    /** @var int[] */
    private array $statuses = [403, 404, 419, 500, 503];

    public function test_every_error_view_renders_with_self_hosted_assets(): void
    {
        foreach ($this->statuses as $status) {
            $view = 'errors.' . $status;
            $this->assertTrue(view()->exists($view), "Missing view {$view}");

            $html = view($view)->render();

            $this->assertStringContainsString('class="error-code">' . $status . '<', $html);
            $this->assertStringContainsString('css/error.css?v=', $html);
            $this->assertStringContainsString('noindex, nofollow', $html);
            $this->assertStringContainsString('<svg', $html);

            $this->assertStringNotContainsString('javascript:', strtolower($html));
            $this->assertStringNotContainsString('cdnjs', strtolower($html));
            $this->assertStringNotContainsString('fonts.googleapis.com', strtolower($html));
            $this->assertStringNotContainsString('fontawesome', strtolower($html));
            $this->assertStringNotContainsString('<script', strtolower($html));
            $this->assertStringNotContainsString('onclick=', strtolower($html));
        }
    }

    public function test_layout_is_shared_by_all_error_views(): void
    {
        foreach ($this->statuses as $status) {
            $contents = (string) file_get_contents(resource_path('views/errors/' . $status . '.blade.php'));
            $this->assertStringContainsString("@extends('errors.layout')", $contents, "errors/{$status}");
        }
    }

    public function test_status_responses_render_the_matching_view_under_csp(): void
    {
        config(['app.debug' => false]);

        foreach ($this->statuses as $status) {
            Route::get('/__b12_error_' . $status, static function () use ($status) {
                abort($status);
            });

            $response = $this->get('/__b12_error_' . $status);
            $response->assertStatus($status);

            $this->assertTrue(
                $response->headers->has('Content-Security-Policy-Report-Only'),
                'Error responses must still carry the CSP header.'
            );

            $body = strtolower((string) $response->getContent());
            $this->assertStringContainsString('class="error-code">' . $status . '<', $body);
            $this->assertStringNotContainsString('javascript:', $body);
            $this->assertStringNotContainsString('cdnjs', $body);
            $this->assertStringNotContainsString('fonts.googleapis.com', $body);
        }

        // A real unknown route uses the same 404 page.
        $notFound = $this->get('/__b12_definitely_missing_' . uniqid());
        $notFound->assertNotFound();
        $this->assertStringContainsString('class="error-code">404<', strtolower((string) $notFound->getContent()));
    }

    public function test_error_css_is_local_and_contains_no_external_url(): void
    {
        $css = (string) file_get_contents(public_path('css/error.css'));

        $this->assertStringContainsString('system-ui', $css);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('http://', $css);
        $this->assertStringNotContainsString('https://', $css);
        $this->assertStringNotContainsString('cdnjs', $css);
    }
}
