<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu | Company 59 CMS</title>
    <link rel="shortcut icon" href="{{ asset_versioned('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset_versioned('css/auth.css') }}">
</head>
<body class="auth-body">
    <main class="auth-card" aria-labelledby="reset-title">
        <h1 class="auth-title" id="reset-title">Đặt lại mật khẩu</h1>

        @if ($errors->any())
            <div class="auth-alert auth-alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.password.store') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="auth-form-group">
                <label class="auth-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="auth-control" value="{{ old('email', $email) }}" autocomplete="email" inputmode="email" required @error('email') aria-invalid="true" @enderror>
            </div>
            <div class="auth-form-group">
                <label class="auth-label" for="password">Mật khẩu mới</label>
                <input type="password" id="password" name="password" class="auth-control" autocomplete="new-password" aria-describedby="password-hint" required @error('password') aria-invalid="true" @enderror>
                <p class="auth-hint" id="password-hint">Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
            </div>
            <div class="auth-form-group">
                <label class="auth-label" for="password_confirmation">Xác nhận mật khẩu</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="auth-control" autocomplete="new-password" required>
            </div>
            <button type="submit" class="auth-btn">Đặt lại mật khẩu</button>
        </form>

        <p class="auth-links"><a href="{{ route('admin.login') }}">Quay lại đăng nhập</a></p>
    </main>
</body>
</html>
