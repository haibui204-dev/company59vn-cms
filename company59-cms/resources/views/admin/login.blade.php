<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Đăng nhập hệ thống quản trị CMS Công ty TNHH MTV 59 - Bộ Quốc Phòng.">
    <title>Đăng Nhập CMS | CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG</title>
    <link rel="shortcut icon" href="{{ asset_versioned('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset_versioned('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset_versioned('css/auth.css') }}">
</head>
<body class="auth-body">
    <main class="auth-card" aria-labelledby="login-title">
        <div class="auth-logo">
            <img src="{{ asset('uploads/migration_company59/0073_logo-vi.png') }}" alt="Company 59 Logo">
        </div>
        <h1 class="auth-title" id="login-title">HỆ THỐNG QUẢN TRỊ CMS 59</h1>
        <p class="auth-sub">Đăng nhập tài khoản quản trị viên</p>

        @if($errors->any())
            <div class="auth-alert auth-alert-error" role="alert">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST">
            @csrf
            <div class="auth-form-group">
                <label class="auth-label" for="username"><i class="fa-solid fa-user" aria-hidden="true"></i> Tên đăng nhập</label>
                <input type="text" id="username" name="username" class="auth-control" placeholder="Nhập tên đăng nhập (ví dụ: admin)" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" inputmode="text" required autofocus @error('username') aria-invalid="true" @enderror>
            </div>
            <div class="auth-form-group">
                <label class="auth-label" for="password"><i class="fa-solid fa-lock" aria-hidden="true"></i> Mật khẩu</label>
                <input type="password" id="password" name="password" class="auth-control" placeholder="Nhập mật khẩu" autocomplete="current-password" required @error('password') aria-invalid="true" @enderror>
            </div>
            <button type="submit" class="auth-btn">Đăng Nhập CMS <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i></button>
        </form>
        <p class="auth-links">
            <a href="{{ route('admin.password.request') }}">Quên mật khẩu?</a>
        </p>
    </main>
</body>
</html>
