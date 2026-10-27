<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') — @yield('title') | Công Ty 59</title>
    {{-- B-12: self-hosted CSS only. No CDN stylesheet or webfont may be blocked by the CSP. --}}
    <link rel="stylesheet" href="{{ asset_versioned('css/error.css') }}">
</head>
<body class="@yield('body_class', 'error-generic')">
    <div class="bg-pattern" aria-hidden="true"></div>
    <main class="error-container" role="main">
        <div class="error-badge">
            <span class="error-icon" aria-hidden="true">@yield('icon')</span>
            @yield('badge', 'Lỗi')
        </div>
        <div class="error-code">@yield('code')</div>
        <div class="divider" aria-hidden="true"></div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="btn-group">
            <a href="{{ url('/') }}" class="btn btn-primary">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V21h13V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
                Về Trang Chủ
            </a>
            @hasSection('secondary')
                @yield('secondary')
            @else
                <a href="{{ url('/lien-he') }}" class="btn btn-secondary">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V6a3 3 0 0 1 3-3h11a4 4 0 0 1 4 4z"/><path d="M8 9h8"/><path d="M8 13h5"/></svg>
                    Liên hệ hỗ trợ
                </a>
            @endif
        </div>
    </main>
</body>
</html>
