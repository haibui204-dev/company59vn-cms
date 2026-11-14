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
    | style-src keeps 'unsafe-inline' as a documented residual: after the
    | Sprint 5 slice the Blade templates carry ~899 inline style=""
    | attributes (from 1,758; 1,620 after Sprint 3, 1,176 after Sprint 4) and
    | a few <style> blocks. Sprint 4 removed the admin topbar and the five
    | highest-volume admin views plus the frontend page banners and bespoke
    | grids; Sprint 5 removed the drone-video/hero-banner partials and the
    | equipment/projects/news index views. The remaining work is the rest of
    | the admin views and vendor pagination; until it is done the style
    | directive must stay permissive or the layout breaks.
    |
    */

    'csp' => [
        // true  => send Content-Security-Policy-Report-Only (B-04b default)
        // false => send the enforcing Content-Security-Policy header.
        //
        // ENFORCEMENT CHECKLIST — do not flip this until every item is true:
        //  1. CspStaticGuardTest reports 0 inline style="" in resources/views,
        //     or the remaining styles are covered by a nonce/hash.
        //  2. The inline <style> blocks (preloader noscript, email preview,
        //     etc.) are moved to classes or nonced.
        //  3. The style_unsafe_inline flag below is false in staging and a
        //     full crawl of frontend + admin pages shows no style-src
        //     violation in the report-only stream.
        //  4. Staging QA signs off every migrated template (frontend home,
        //     inner pages, admin CRUD, modals) with no visual diff.
        //  5. Rollback is rehearsed: CSP_REPORT_ONLY=true and
        //     CSP_STYLE_UNSAFE_INLINE=true restore the current behaviour.
        'report_only' => (bool) env('CSP_REPORT_ONLY', true),

        // Optional endpoint for violation reports. Empty disables report-uri.
        'report_uri' => env('CSP_REPORT_URI'),

        // Documented residual: ~899 inline style="" attributes in Blade
        // (1,758 before Sprint 3, 1,620 after it, 1,176 after Sprint 4,
        // 899 after Sprint 5).
        // Set CSP_STYLE_UNSAFE_INLINE=false only after the checklist above.
        'style_unsafe_inline' => (bool) env('CSP_STYLE_UNSAFE_INLINE', true),

        // Extra script origins that are appended to the base allowlist. The
        // Swagger CDN (https://unpkg.com) is deliberately absent: it is scoped
        // to /api/docs in SecurityHeaders so the rest of the site stays narrow.
        'script_src_extra' => [
            'https://www.googletagmanager.com',
        ],
    ],

];
