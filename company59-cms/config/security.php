<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | B-04b ships the policy in report-only mode first: the browser reports
    | violations but does not block anything, so a broken page cannot take the
    | site down while the inline handlers are being migrated.
    |
    | Staged enforcement plan (Sprint 3): (1) migrate the remaining inline
    | style="" attributes and <style> blocks to classes, (2) set
    | CSP_STYLE_UNSAFE_INLINE=false, (3) repeat browser QA on staging with
    | CSP_REPORT_ONLY=false, (4) flip production last. Rollback is the same
    | one-line flip back to true. Until all four gates pass, keep report-only.
    |
    | script-src:
    |   - 'self'                 local bundles (public/js/*.js)
    |   - 'nonce-…'              per-request nonce for the two inline blocks that
    |                            stay inline: the gtag bootstrap and the JSON-LD
    |                            structured-data block (see main.blade.php)
    |   - googletagmanager.com   gtag.js loader
    |
    | The Swagger UI CDN (https://unpkg.com) is NOT in script_src_extra: it is
    | appended by SecurityHeaders only for the gated /api/docs request (B-04c).
    |
    | There is no 'unsafe-inline' and no 'unsafe-eval' in script-src.
    |
    | style-src keeps 'unsafe-inline' as a documented residual: the Blade
    | templates carry ~1,758 inline style="" attributes and a few <style>
    | blocks. Migrating those to classes is Sprint 3; until then the style
    | directive must stay permissive or the layout breaks.
    |
    */

    'csp' => [
        // true  => send Content-Security-Policy-Report-Only (B-04b default)
        // false => send the enforcing Content-Security-Policy header.
        // Do not flip here: enforcement happens only after the Sprint 3
        // style migration and staging QA described above.
        'report_only' => (bool) env('CSP_REPORT_ONLY', true),

        // Optional endpoint for violation reports. Empty disables report-uri.
        'report_uri' => env('CSP_REPORT_URI'),

        // Documented residual: ~1,758 inline style="" attributes in Blade.
        // Set CSP_STYLE_UNSAFE_INLINE=false only after the Sprint 3 migration.
        'style_unsafe_inline' => (bool) env('CSP_STYLE_UNSAFE_INLINE', true),

        // Extra script origins that are appended to the base allowlist. The
        // Swagger CDN (https://unpkg.com) is deliberately absent: it is scoped
        // to /api/docs in SecurityHeaders so the rest of the site stays narrow.
        'script_src_extra' => [
            'https://www.googletagmanager.com',
        ],
    ],

];
