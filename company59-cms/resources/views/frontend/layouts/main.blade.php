@php
    use App\Models\Setting;
    use App\Services\HtmlSanitizerService;
    use App\Services\SeoPresenter;

    // B-13: every controller passes $seo. The fallback keeps legacy views safe.
    $seo = $seo ?? app(SeoPresenter::class)->forRequest(request());
    $currLang = $seo->locale;
    $gaMeasurementId = HtmlSanitizerService::googleAnalyticsId(Setting::getByKey('config_google_analytics'));
    $heroDefault = 'images/hero/hero_banner_defense_hq.jpg';
    $heroDefaultSrcset = asset_srcset($heroDefault);
    $jsonLd = json_encode(
        ['@context' => 'https://schema.org', '@graph' => $seo->schema],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp
<!DOCTYPE html>
<html lang="{{ $currLang }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- PRIMARY SEO (B-13 presenter: one title, one description, one canonical) -->
    <title>{{ $seo->title }}</title>
    <meta name="description" content="{{ $seo->description }}">
    <meta name="robots" content="{{ $seo->robots }}">

    <!-- CANONICAL & HREFLANG: real /en URLs, valid query context, no tracking -->
    <link rel="canonical" href="{{ $seo->canonical }}">
    @foreach($seo->alternates as $hreflang => $href)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
    @endforeach

    <!-- OPEN GRAPH / FACEBOOK / ZALO -->
    <meta property="og:locale" content="{{ $seo->locale === 'en' ? 'en_US' : 'vi_VN' }}">
    <meta property="og:locale:alternate" content="{{ $seo->localeAlternate === 'en' ? 'en_US' : 'vi_VN' }}">
    <meta property="og:type" content="{{ $seo->ogType }}">
    <meta property="og:title" content="{{ $seo->ogTitle ?: $seo->title }}">
    <meta property="og:description" content="{{ $seo->ogDescription ?: $seo->description }}">
    <meta property="og:url" content="{{ $seo->canonical }}">
    <meta property="og:site_name" content="Tổng Công ty 59 - Bộ Quốc Phòng">
    <meta property="og:image" content="{{ $seo->ogImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="{{ $seo->ogImageWidth }}">
    <meta property="og:image:height" content="{{ $seo->ogImageHeight }}">
    @if($seo->publishedTime)
        <meta property="article:published_time" content="{{ $seo->publishedTime }}">
    @endif
    @if($seo->modifiedTime)
        <meta property="article:modified_time" content="{{ $seo->modifiedTime }}">
    @endif

    <!-- TWITTER CARDS -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo->ogTitle ?: $seo->title }}">
    <meta name="twitter:description" content="{{ $seo->ogDescription ?: $seo->description }}">
    <meta name="twitter:image" content="{{ $seo->ogImage }}">

    <!-- FAVICON -->
    <link rel="shortcut icon" href="{{ asset_versioned('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">

    <!-- PERFORMANCE: self-hosted fonts (B-15) and above-the-fold hero.
         The hero <img> is first-slide/eager with fetchpriority="high" and is
         discovered by the preload scanner; a separate image preload is omitted
         so the browser is not forced to download the JPEG when <picture> picks AVIF. -->
    <link rel="preload" href="{{ asset('fonts/be-vietnam-pro-400-vietnamese.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/be-vietnam-pro-400-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset_versioned('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('vendor/fontawesome/css/all.min.css') }}" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <!-- PERFORMANCE (Sprint 2): the design-system modules are linked directly
         instead of @import-ed from style.css. @import is discovered only after
         style.css has downloaded (serial waterfall); <link> tags are found by
         the preload scanner and fetched in parallel. Order matches the old
         manifest, and each file keeps its own filemtime cache-buster, so a
         module edit invalidates just that file. -->
    <!-- 1. Base variables, tokens & resets -->
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/base.css') }}">
    <!-- 2. Navigation & header elements -->
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/header.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/drawer.css') }}">
    <!-- 3. Hero showcase & floating KPI panels -->
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/hero.css') }}">
    <!-- 4. Showcase & content sections -->
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/visual-showcase.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/projects-metrics.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/trust-news-careers.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/contact-footer.css') }}">
    <!-- 5. Shared reusable components & modals -->
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/components.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/cards.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/inner-pages.css') }}">
    <!-- 6. Responsive breakpoints & mobile rules -->
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/responsive.css') }}">
    <!-- 7. Sprint 3 utility classes (CSP inline-style migration). Loaded after
         responsive.css so equal-specificity utilities win by source order,
         matching the inline style="" each class replaced. -->
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/utilities.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('vendor/aos/aos.css') }}" integrity="sha384-/rJKQnzOkEo+daG0jMjU1IwwY9unxt1NBw3Ef2fmOJ3PW/TfAg2KXVoWwMZQZtw9" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset_versioned('vendor/glightbox/glightbox.min.css') }}" integrity="sha384-GPAzSuZc0kFvdIev6wm9zg8gnafE8tLso7rsAYQfc9hAdWCpOcpcNI5W9lWkYcsd" crossorigin="anonymous">

    <!-- SCHEMA.ORG STRUCTURED DATA (JSON-LD, B-13 presenter/NAP from settings) -->
    <script type="application/ld+json" nonce="{{ csp_nonce() }}">
    {!! $jsonLd !!}
    </script>

    @yield('styles')

    @if($gaMeasurementId)
        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaMeasurementId }}"></script>
        <script nonce="{{ csp_nonce() }}">
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $gaMeasurementId }}');
        </script>
    @endif
</head>
<body>

    <a href="#site-main" class="skip-link">{{ $currLang === 'en' ? 'Skip to main content' : 'Bỏ qua điều hướng, tới nội dung chính' }}</a>

    {{-- B-16: only the authenticated admin preview controller sets this. --}}
    @if(!empty($previewNotice))
        <div role="status" style="background:#0b2545; color:#ffffff; padding:0.65rem 1rem; text-align:center; font-size:0.9rem; font-weight:600;">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
            {{ $previewNotice }}
        </div>
    @endif

    <!-- PRELOADER (B-14: CSS/no-JS failsafe + JS timeout; never a permanent overlay) -->
    <div id="preloader" aria-hidden="true">
        <div class="loader">
            <div class="loader-circle"></div>
            <div class="loader-text">59</div>
        </div>
    </div>
    <noscript>
        <style nonce="{{ csp_nonce() }}">#preloader{display:none!important}</style>
    </noscript>

    <!-- TOPBAR -->
    @include('frontend.partials.topbar')

    <!-- HEADER & MAIN NAV -->
    @include('frontend.partials.header')

    <!-- TRUST BAR: homepage-only (included from frontend/home.blade.php).
         Inner pages intentionally render no trust block here. If certification
         proof is needed later, add a compact one-line ticker inside the page
         instead of restoring this 450px block above <main>. -->

    <!-- MAIN SSR CONTENT -->
    <main class="site-main" id="site-main" tabindex="-1">
        @yield('content')
    </main>

    <!-- FOOTER -->
    @include('frontend.partials.footer')

    <!-- OFFCANVAS DRAWER PANEL -->
    @include('frontend.partials.sidemenu-drawer')

    <!-- BACK TO TOP BUTTON -->
    <button class="back-to-top" id="back-to-top" title="Về đầu trang" aria-label="Về đầu trang">
        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </button>

    <!-- INTERACTIVE MODAL POPUP -->
    <div class="modal-overlay" id="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-hidden="true">
        <div class="modal-box">
            <button class="modal-close-btn" data-csp-action="project-modal-close" aria-label="Đóng cửa sổ dự án"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <img class="w-100 rounded-sm mb-1 border-blue" id="modal-img" alt="Project modal" loading="lazy" decoding="async">
            <h3 class="font-heading text-blue fs-14 mb-05" id="modal-title"></h3>
            <p class="text-muted leading-16" id="modal-desc"></p>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="{{ asset_versioned('vendor/glightbox/glightbox.min.js') }}" integrity="sha384-MZZbZ6RXJudK43v1qY1zOWKOU2yfeBPatuFoKyHAaAgHTUZhwblRTc9CphTt4IGQ" crossorigin="anonymous" defer></script>
    <script src="{{ asset_versioned('js/main.js') }}" defer></script>
    <script src="{{ asset_versioned('vendor/aos/aos.js') }}" integrity="sha384-wziAfh6b/qT+3LrqebF9WeK4+J5sehS6FA10J1t3a866kJ/fvU5UwofWnQyzLtwu" crossorigin="anonymous" defer></script>
    <script src="{{ asset_versioned('js/frontend-init.js') }}" defer></script>
    @yield('scripts')
</body>
</html>
