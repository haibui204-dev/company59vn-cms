<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bảng Điều Khiển CMS') | CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG</title>
    <link rel="shortcut icon" href="https://company59.vn/catalog/view/theme/default/images/favicon_1.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @yield('styles')
    @stack('styles')
</head>
<body>
    @include('admin.partials.sidebar')

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper">
        @include('admin.partials.topbar')

        <main class="content-body">
            @include('admin.partials.alerts')
            @yield('content')
        </main>
    </div>

    @include('admin.partials.modals')

    <script src="{{ asset('js/image-uploader.js') }}"></script>
    <script src="{{ asset('js/media-picker.js') }}"></script>
    <script src="{{ asset('js/admin-command-palette.js') }}"></script>
    <script src="{{ asset('js/admin.js') }}"></script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
