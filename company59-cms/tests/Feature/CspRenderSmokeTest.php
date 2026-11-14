<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * B-04b render smoke: every page touched by the handler/script migration must
 * still render, must send a nonce-based policy, and must not emit any inline
 * event handler.
 *
 * This is not a replacement for browser QA: it proves the server renders and
 * the markup carries the nonce; it does not prove the JavaScript behaves.
 */
class CspRenderSmokeTest extends TestCase
{
    // Keep the shared testing.sqlite free of the smoke superadmin.
    use DatabaseTransactions;

    /** @return array<int, array{0: string}> */
    public static function frontendRoutes(): array
    {
        return [
            ['/'],
            ['/lien-he'],
            ['/tin-tuc'],
            ['/cong-trinh'],
            ['/tuyen-dung'],
            ['/tim-kiem?q=59'],
        ];
    }

    #[DataProvider('frontendRoutes')]
    public function test_frontend_page_renders_without_inline_handlers(string $path): void
    {
        $this->assertPageIsCspClean($path);
    }

    /** @return array<int, array{0: string}> */
    public static function adminRoutes(): array
    {
        return [
            ['/cpanellogin'],
            ['/cpanellogin/news'],
            ['/cpanellogin/projects'],
            ['/cpanellogin/contact'],
            ['/cpanellogin/formtuyendung'],
            ['/cpanellogin/media'],
            ['/cpanellogin/equipment'],
            ['/cpanellogin/awards'],
            ['/cpanellogin/awards/create'],
            ['/cpanellogin/audit-logs'],
            ['/cpanellogin/banners'],
            ['/cpanellogin/redirects'],
            ['/cpanellogin/categories'],
            ['/cpanellogin/lang'],
            ['/cpanellogin/hero-slides'],
            ['/cpanellogin/settings'],
            ['/cpanellogin/homepage-sections'],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_admin_page_renders_without_inline_handlers(string $path): void
    {
        $admin = $this->superadmin();
        $this->assertPageIsCspClean($path, $admin);
    }

    public function test_api_docs_page_renders_without_inline_handlers(): void
    {
        // The docs route is open in local/testing.
        $this->assertPageIsCspClean('/api/docs');
    }

    public function test_swagger_cdn_origin_is_only_allowlisted_on_api_docs(): void
    {
        $homeCsp = (string) $this->get('/')->headers->get('Content-Security-Policy-Report-Only', '');
        $this->assertStringNotContainsString('https://unpkg.com', $homeCsp);

        $docs = $this->get('/api/docs');
        $docs->assertOk();

        $docsCsp = (string) $docs->headers->get('Content-Security-Policy-Report-Only', '');
        $this->assertStringContainsString('https://unpkg.com', $docsCsp);
    }

    private function superadmin(): User
    {
        return User::firstOrCreate(
            ['username' => 'csp_smoke_superadmin'],
            [
                'password' => Hash::make('SmokeTestPassword123!'),
                'email'    => 'csp-smoke@test.vn',
                'fullname' => 'CSP Smoke Superadmin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    private function assertPageIsCspClean(string $path, ?User $user = null): void
    {
        $response = $user ? $this->actingAs($user)->get($path) : $this->get($path);

        $response->assertOk();
        $this->assertTrue(
            $response->headers->has('Content-Security-Policy-Report-Only'),
            "$path did not send the report-only CSP header."
        );

        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only', '');
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp, "$path still allows script unsafe-inline.");
        $this->assertMatchesRegularExpression("/script-src[^;]*'nonce-[^']+'/", $csp, "$path has no script nonce.");

        $html = $response->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/\son(click|submit|change|error|load|mouseover|mouseout|focus|blur|keyup|keydown|input)\s*=/i',
            $html,
            "$path rendered an inline event handler."
        );

        preg_match("/script-src[^;]*'nonce-([A-Za-z0-9+\/_-]+)'/", $csp, $m);
        $headerNonce = $m[1] ?? '';

        preg_match_all('/<script\b[^>]*>/i', $html, $tags);
        foreach ($tags[0] as $tag) {
            if (preg_match('/\bsrc\s*=/i', $tag)) {
                continue;
            }

            $this->assertStringContainsString(
                'nonce="' . $headerNonce . '"',
                $tag,
                "$path rendered an inline <script> without the header nonce: $tag"
            );
        }

        preg_match_all('/<script\b[^>]*\bnonce="([^"]+)"/i', $html, $htmlNonces);
        foreach (array_unique($htmlNonces[1]) as $nonce) {
            $this->assertSame($headerNonce, $nonce, "$path rendered a nonce that does not match the header.");
        }
    }
}
