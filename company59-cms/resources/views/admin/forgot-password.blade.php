<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu | Company 59 CMS</title>
    <link rel="shortcut icon" href="{{ asset_versioned('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset_versioned('css/auth.css') }}">
</head>
<body class="auth-body">
    <main class="auth-card" aria-labelledby="forgot-title">
        <h1 class="auth-title" id="forgot-title">Quên mật khẩu quản trị</h1>
        <p class="auth-sub">Nhập email tài khoản để nhận liên kết đặt lại mật khẩu.</p>

        @if (session('success'))
            <div class="auth-alert auth-alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="auth-alert auth-alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.password.email') }}" method="POST">
            @csrf
            <div class="auth-form-group">
                <label class="auth-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="auth-control" value="{{ old('email') }}" autocomplete="email" inputmode="email" required autofocus @error('email') aria-invalid="true" @enderror>
            </div>
            <button type="submit" class="auth-btn">Gửi liên kết đặt lại</button>
        </form>

        <p class="auth-links"><a href="{{ route('admin.login') }}">Quay lại đăng nhập</a></p>
    </main>
</body>
</html>
