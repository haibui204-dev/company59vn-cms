<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\HtmlSanitizerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    public function test_security_headers_are_present_on_all_responses(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Verify enterprise security headers
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        // B-04b: the policy ships report-only until browser QA is clean.
        $this->assertTrue(
            $response->headers->has('Content-Security-Policy')
            || $response->headers->has('Content-Security-Policy-Report-Only'),
            'Expected a CSP header (enforcing or report-only).'
        );
        $this->assertTrue($response->headers->has('Permissions-Policy'));
    }

    public function test_login_rate_limiter_locks_out_after_five_failed_attempts(): void
    {
        $testUser = 'locked_user_' . uniqid();
        $throttleKey = Str::transliterate(Str::lower($testUser) . '|127.0.0.1');
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/cpanellogin/login', [
                'username' => $testUser,
                'password' => 'wrong-password',
            ]);
        }

        // 6th attempt should be locked out
        $lockedResponse = $this->post('/cpanellogin/login', [
            'username' => $testUser,
            'password' => 'wrong-password',
        ]);

        $this->assertTrue(in_array($lockedResponse->status(), [429, 302]));
        $this->assertTrue(RateLimiter::tooManyAttempts($throttleKey, 5));

        RateLimiter::clear($throttleKey);
    }

    public function test_legacy_md5_hash_is_transparently_upgraded_to_bcrypt_on_login(): void
    {
        config([
            'auth.legacy_hash_migration' => true,
            'auth.legacy_hash_migration_until' => now()->addDay()->toDateString(),
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);

        $legacyUsername = 'legacy_user_' . uniqid();
        $plainPassword = 'CorrectPassword123!';

        // Seed a legacy user with raw MD5 password
        $user = User::create([
            'username' => $legacyUsername,
            'password' => md5($plainPassword),
            'fullname' => 'Legacy User Test',
            'email'    => $legacyUsername . '@test.vn',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $response = $this->post('/cpanellogin/login', [
            'username' => $legacyUsername,
            'password' => $plainPassword,
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        // Verify the password in DB is now a valid Bcrypt hash
        $user->refresh();
        $this->assertTrue(Hash::check($plainPassword, $user->password));
        $this->assertNotEquals(md5($plainPassword), $user->password);
    }

    public function test_html_sanitizer_removes_xss_vectors_and_unsafe_tags(): void
    {
        $dirtyHtml = '<p>Normal text</p><script>alert("XSS Attack")</script><a href="javascript:alert(1)" onclick="stealCookies()">Click me</a><img src="valid.jpg" onerror="alert(2)">';
        $clean = HtmlSanitizerService::clean($dirtyHtml);

        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('alert("XSS Attack")', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('onclick=', $clean);
        $this->assertStringNotContainsString('onerror=', $clean);
        $this->assertStringContainsString('Normal text', $clean);
    }

    public function test_html_sanitizer_allows_google_maps_iframe_and_blocks_malicious_iframes(): void
    {
        $validGoogleMap = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3723!2d105.84!3d21.03!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMjHCsDAy!5e0!3m2!1svi!2svn!4v1" width="600" height="450"></iframe>';
        $sanitizedValid = HtmlSanitizerService::sanitizeIframe($validGoogleMap);
        $this->assertStringContainsString('google.com/maps', $sanitizedValid);
        $this->assertStringContainsString('loading="lazy"', $sanitizedValid);

        // Test raw Google Maps URL
        $rawMapUrl = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3723.86385588142!2d105.843152!3d21.038133!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135aba64931a74d%3A0x6b97666d92582bf4!2zNTkgTMO9IE5hbSDEkOG6vywgQ-G7rWEgxJDDtG5nLCBIb8OgbiBLaeG6v20sIEjDoCBO4buZaQ!5e0!3m2!1svi!2svn!4v1700000000000!5m2!1svi!2svn';
        $sanitizedRaw = HtmlSanitizerService::sanitizeIframe($rawMapUrl);
        $this->assertStringContainsString('<iframe src="', $sanitizedRaw);
        $this->assertStringContainsString('google.com/maps', $sanitizedRaw);

        // Test query-based embed URL
        $queryMapUrl = 'https://maps.google.com/maps?q=59+Ly+Nam+De&output=embed';
        $sanitizedQuery = HtmlSanitizerService::sanitizeIframe($queryMapUrl);
        $this->assertStringContainsString('<iframe src="', $sanitizedQuery);
        $this->assertStringContainsString('maps.google.com', $sanitizedQuery);

        $maliciousIframe = '<iframe src="https://evil-hacker-site.com/steal-data"></iframe>';
        $sanitizedMalicious = HtmlSanitizerService::sanitizeIframe($maliciousIframe);
        $this->assertEmpty($sanitizedMalicious);

        $maliciousScript = '<script>alert("XSS")</script>';
        $sanitizedScript = HtmlSanitizerService::sanitizeIframe($maliciousScript);
        $this->assertEmpty($sanitizedScript);
    }

    public function test_editor_cannot_modify_system_settings(): void
    {
        $editor = User::firstOrCreate(
            ['username' => 'editor_settings_test'],
            [
                'password' => Hash::make('password123'),
                'email'    => 'editor_set@test.vn',
                'fullname' => 'Editor Settings Test',
                'role'     => 'editor',
                'status'   => 1,
            ]
        );

        $response = $this->actingAs($editor)->post('/cpanellogin/settings', [
            'config_hotline' => '0999 999 999',
        ]);

        $response->assertStatus(403);
    }
}
