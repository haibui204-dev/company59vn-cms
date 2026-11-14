<?php

namespace App\Http\Middleware;

use App\Support\CspNonce;
use App\Services\Challenge\ChallengeManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and attach enterprise security headers to the response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // MIME sniffing protection
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Clickjacking protection (disallow framing except same origin)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Legacy XSS filter. Modern browsers ignore it; 0 disables the
        // deprecated auditor, which can itself introduce XSS in old engines.
        $response->headers->set('X-XSS-Protection', '0');

        // Referrer policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions Policy (restrict sensitive hardware features)
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Content Security Policy (nonce-based; no script unsafe-inline).
        // The allowlist must match the origins the templates actually load.
        //
        // PDF downloads carry their own restrictive, script-free policy from
        // MediaDownloadController (and public/.htaccess). Replacing it with the
        // site policy would widen it, so leave that response untouched.
        $isPdfResponse = str_starts_with(
            (string) $response->headers->get('Content-Type', ''),
            'application/pdf'
        );

        if (! $isPdfResponse) {
            $headerName = (bool) config('security.csp.report_only', true)
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            // Never leave a stale policy from an earlier middleware/response.
            $response->headers->remove('Content-Security-Policy');
            $response->headers->remove('Content-Security-Policy-Report-Only');
            $response->headers->set($headerName, $this->policy($request));
        } else {
            // A PDF must never receive a site policy that permits scripts.
            $response->headers->remove('Content-Security-Policy-Report-Only');
            if (! $response->headers->has('Content-Security-Policy')) {
                $response->headers->set('Content-Security-Policy', "default-src 'none'; sandbox");
            }
        }

        // HSTS when the configured APP_URL is HTTPS or the request is secure.
        // ForceHttps performs the http->https redirect in the web group; behind
        // a TLS-terminating proxy, TRUSTED_PROXIES makes X-Forwarded-Proto
        // trustworthy (or APP_URL alone triggers HSTS).
        $appUrl = (string) config('app.url', '');
        $httpsConfigured = str_starts_with($appUrl, 'https://');
        if ($httpsConfigured || $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Build the policy string for the current request.
     *
     * The Swagger UI CDN (unpkg.com) is only allowlisted on the gated
     * /api/docs page; every other response keeps the narrower origin list.
     */
    public function policy(?Request $request = null): string
    {
        $nonce = app(CspNonce::class)->value();

        $scriptSources = array_merge(
            ["'self'", "'nonce-" . $nonce . "'"],
            array_values((array) config('security.csp.script_src_extra', [
                'https://www.googletagmanager.com',
            ]))
        );

        if ($request !== null && $request->is('api/docs')) {
            $scriptSources[] = 'https://unpkg.com';
        }

        // B-14/OD-22: allow the challenge widget only when a provider is
        // enabled *and* fully configured. The default (`enabled=false`) emits
        // exactly the pre-B-14 policy.
        $challengeFrameSources = [];
        $challengeWidget = ChallengeManager::widget();
        if ($challengeWidget !== null) {
            $driverConfig = (array) config('challenge.' . $challengeWidget['driver'], []);
            if (! empty($driverConfig['script_origin'])) {
                $scriptSources[] = (string) $driverConfig['script_origin'];
            }
            if (! empty($driverConfig['frame_origin'])) {
                $challengeFrameSources[] = (string) $driverConfig['frame_origin'];
            }
        }

        $scriptSources = array_values(array_unique($scriptSources));

        $styleSources = ["'self'"];
        if ((bool) config('security.csp.style_unsafe_inline', true)) {
            // Documented residual: ~1,620 inline style="" attributes in Blade
            // (1,758 before the Sprint 3 frontend slice). The guard test
            // CspStaticGuardTest::test_inline_style_attribute_count_does_not_regress
            // keeps this number from growing. Until the admin views are
            // migrated the style directive must stay permissive or the layout
            // breaks. Enforcement checklist: config/security.php.
            $styleSources[] = "'unsafe-inline'";
        }
        // B-15: Google Fonts is self-hosted; no external font origin is
        // needed. Styles stay local except the Swagger CDN on /api/docs so the
        // docs page keeps its stylesheet once the inline-style residual is removed.
        if ($request !== null && $request->is('api/docs')) {
            $styleSources[] = 'https://unpkg.com';
        }

        $directives = [
            "default-src 'self'",
            'script-src ' . implode(' ', $scriptSources),
            'style-src ' . implode(' ', $styleSources),
            "font-src 'self' data:",
            "img-src 'self' data: https: blob:",
            "connect-src 'self' https://www.google-analytics.com https://www.googletagmanager.com https://region1.google-analytics.com",
            "frame-src 'self' https://www.google.com https://maps.google.com https://www.youtube.com https://www.youtube-nocookie.com" . ($challengeFrameSources ? ' ' . implode(' ', array_unique($challengeFrameSources)) : ''),
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        $reportUri = config('security.csp.report_uri');
        if (is_string($reportUri) && filter_var($reportUri, FILTER_VALIDATE_URL) !== false) {
            // Validated URL so a stray ';' cannot inject extra directives.
            $directives[] = 'report-uri ' . $reportUri;
        }

        return implode('; ', $directives) . ';';
    }
}
