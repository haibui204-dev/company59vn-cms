@php
    use App\Models\Setting;
    use App\Services\LanguageService;

    $currLang = LanguageService::getLanguageCode();
    $trackingCode = Setting::getByKey('config_google_analytics');
    $currentUrl = url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ $currLang }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- PRIMARY SEO -->
    <title>@yield('title', 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG')</title>
    <meta name="description" content="@yield('meta_description', 'Tổng Công ty 59 - Bộ Quốc Phòng. An toàn - Hiệu quả - Từng bước phát triển vững chắc. Đơn vị thi công công trình Quốc phòng & Dân dụng hàng đầu Việt Nam.')">
    <meta name="keywords" content="@yield('meta_keywords', 'Tổng Công ty 59, Bộ Quốc phòng, thi công xây dựng, công trình quốc phòng, sở chỉ huy, hạ tầng KCN, ISO 9001, ISO 45001')">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">

    <!-- CANONICAL & HREFLANG -->
    <link rel="canonical" href="@yield('canonical_url', $currentUrl)">
    <link rel="alternate" hreflang="vi" href="{{ $currentUrl }}?lang=vi">
    <link rel="alternate" hreflang="en" href="{{ $currentUrl }}?lang=en">
    <link rel="alternate" hreflang="x-default" href="{{ $currentUrl }}">

    <!-- OPEN GRAPH / FACEBOOK / ZALO -->
    <meta property="og:locale" content="{{ $currLang == 'en' ? 'en_US' : 'vi_VN' }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG')">
    <meta property="og:description" content="@yield('meta_description', 'Tổng Công ty 59 - Bộ Quốc Phòng. An toàn - Hiệu quả - Từng bước phát triển vững chắc.')">
    <meta property="og:url" content="{{ $currentUrl }}">
    <meta property="og:site_name" content="Tổng Công ty 59 - Bộ Quốc Phòng">
    <meta property="og:image" content="@yield('og_image', asset('images/hero/hero_banner_defense_hq.jpg'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">

    <!-- TWITTER CARDS -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG')">
    <meta name="twitter:description" content="@yield('meta_description', 'Tổng Công ty 59 - Bộ Quốc Phòng. An toàn - Hiệu quả - Từng bước phát triển vững chắc.')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/hero/hero_banner_defense_hq.jpg'))">

    <!-- FAVICON -->
    <link rel="shortcut icon" href="{{ asset('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">

    <!-- PERFORMANCE PRECONNECTS & FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" crossorigin="anonymous">
    <link rel="preload" as="image" href="{{ asset('images/hero/hero_banner_defense_hq.jpg') }}" fetchpriority="high">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/aos/aos.css') }}" integrity="sha384-/rJKQnzOkEo+daG0jMjU1IwwY9unxt1NBw3Ef2fmOJ3PW/TfAg2KXVoWwMZQZtw9" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('vendor/glightbox/glightbox.min.css') }}" integrity="sha384-GPAzSuZc0kFvdIev6wm9zg8gnafE8tLso7rsAYQfc9hAdWCpOcpcNI5W9lWkYcsd" crossorigin="anonymous">

    <!-- SCHEMA.ORG STRUCTURED DATA (JSON-LD) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "GovernmentOrganization",
          "@id": "{{ url('/') }}#organization",
          "name": "Tổng Công ty 59 - Bộ Quốc Phòng",
          "alternateName": "Company 59 - Ministry of National Defence",
          "url": "{{ url('/') }}",
          "logo": "{{ asset('images/logo-vi.png') }}",
          "image": "{{ asset('images/hero/hero_banner_defense_hq.jpg') }}",
          "description": "Tổng Công ty 59 - Bộ Quốc Phòng là doanh nghiệp quân đội hàng đầu chuyên thi công công trình quốc phòng, dân dụng, công nghiệp và hạ tầng kỹ thuật.",
          "telephone": "+84-24-3756-5959",
          "email": "contact@company59.vn",
          "address": {
            "@type": "PostalAddress",
            "streetAddress": "Số 59, Đường Hoàng Hoa Thám",
            "addressLocality": "Ba Đình",
            "addressRegion": "Hà Nội",
            "postalCode": "100000",
            "addressCountry": "VN"
          }
        },
        {
          "@type": "WebSite",
          "@id": "{{ url('/') }}#website",
          "url": "{{ url('/') }}",
          "name": "Tổng Công ty 59 - Bộ Quốc Phòng",
          "publisher": {
            "@id": "{{ url('/') }}#organization"
          },
          "potentialAction": {
            "@type": "SearchAction",
            "target": "{{ url('/tim-kiem') }}?q={search_term_string}",
            "query-input": "required name=search_term_string"
          }
        }
      ]
    }
    </script>

    @yield('styles')

    @if($trackingCode)
        {!! $trackingCode !!}
    @endif
</head>
<body>

    <!-- PRELOADER -->
    <div id="preloader">
        <div class="loader">
            <div class="loader-circle"></div>
            <div class="loader-text">59</div>
        </div>
    </div>

    <!-- TOPBAR -->
    @include('frontend.partials.topbar')

    <!-- HEADER & MAIN NAV -->
    @include('frontend.partials.header')

    <!-- TRUST BAR -->
    @include('frontend.partials.trust-bar')

    <!-- MAIN SSR CONTENT -->
    <main class="site-main" id="site-main">
        @yield('content')
    </main>

    <!-- FOOTER -->
    @include('frontend.partials.footer')

    <!-- OFFCANVAS DRAWER PANEL -->
    @include('frontend.partials.sidemenu-drawer')

    <!-- BACK TO TOP BUTTON -->
    <button class="back-to-top" id="back-to-top" title="Về đầu trang">
        <i class="fa-solid fa-arrow-up"></i>
    </button>

    <!-- INTERACTIVE MODAL POPUP -->
    <div class="modal-overlay" id="modal-overlay">
        <div class="modal-box">
            <button class="modal-close-btn" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></button>
            <img id="modal-img" src="" alt="Project modal" loading="lazy" decoding="async" style="width: 100%; border-radius: var(--radius-sm); margin-bottom: 1rem; border: 1px solid var(--border-blue);">
            <h3 id="modal-title" style="font-family: var(--font-heading); color: var(--blue-primary); font-size: 1.4rem; margin-bottom: 0.5rem;"></h3>
            <p id="modal-desc" style="color: var(--text-muted); line-height: 1.6;"></p>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="{{ asset('vendor/glightbox/glightbox.min.js') }}" integrity="sha384-MZZbZ6RXJudK43v1qY1zOWKOU2yfeBPatuFoKyHAaAgHTUZhwblRTc9CphTt4IGQ" crossorigin="anonymous" defer></script>
    <script src="{{ asset('js/main.js') }}" defer></script>
    <script src="{{ asset('vendor/aos/aos.js') }}" integrity="sha384-wziAfh6b/qT+3LrqebF9WeK4+J5sehS6FA10J1t3a866kJ/fvU5UwofWnQyzLtwu" crossorigin="anonymous" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof AOS !== 'undefined') {
                AOS.init({
                    duration: 800,
                    easing: 'ease-in-out',
                    once: true,
                    offset: 50
                });
            }
        });

        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            if (preloader) {
                preloader.style.opacity = '0';
                setTimeout(() => {
                    preloader.style.display = 'none';
                }, 400);
            }
        });
    </script>
    @yield('scripts')
</body>
</html>
