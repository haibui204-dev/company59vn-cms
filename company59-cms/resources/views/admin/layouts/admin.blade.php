<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- B-13: the CMS is never a search result. --}}
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Bảng Điều Khiển CMS') | CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG</title>
    <link rel="shortcut icon" href="{{ asset_versioned('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset_versioned('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/admin.css') }}">
    @yield('styles')
    @stack('styles')
    {{-- Sprint 4: shared utilities + admin component classes. Loaded last so
         they keep the precedence the inline style attributes had. --}}
    <link rel="stylesheet" href="{{ asset_versioned('css/modules/utilities.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/admin/components.css') }}">
    {{-- Declarative action dispatcher: must load before page-level scripts. --}}
    <script src="{{ asset_versioned('js/csp-actions.js') }}"></script>
</head>
<body>
    <a href="#admin-main" class="skip-link">Bỏ qua điều hướng, tới nội dung chính</a>

    @include('admin.partials.sidebar')

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper">
        @include('admin.partials.topbar')

        <main class="content-body" id="admin-main" tabindex="-1">
            @include('admin.partials.alerts')
            @yield('content')
        </main>
    </div>

    @include('admin.partials.modals')

    <script src="{{ asset_versioned('js/image-uploader.js') }}"></script>
    <script src="{{ asset_versioned('js/media-picker.js') }}"></script>
    <script src="{{ asset_versioned('js/admin-command-palette.js') }}"></script>
    <script src="{{ asset_versioned('js/admin-table-filter.js') }}"></script>
    <script src="{{ asset_versioned('js/admin.js') }}"></script>
    <script src="{{ asset_versioned('js/admin-seo-preview.js') }}"></script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
