<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu | Company 59 CMS</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Roboto', sans-serif; }
        body { background: linear-gradient(135deg, #0a192f 0%, #0b2545 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card { background: #fff; width: 420px; padding: 2.5rem; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0,0,0,.3); border-top: 4px solid #e65100; }
        h1 { font-size: 1.1rem; color: #0b2545; text-align: center; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        label { display: block; font-size: .85rem; font-weight: 700; color: #1e293b; margin-bottom: .4rem; }
        input { width: 100%; padding: .75rem 1rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: .95rem; }
        button { width: 100%; padding: .85rem; background: #0b2545; color: #fff; border: none; border-radius: 6px; font-weight: 700; cursor: pointer; }
        .alert { padding: .75rem 1rem; border-radius: 6px; margin-bottom: 1.25rem; font-size: .85rem; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .hint { color: #64748b; font-size: .75rem; margin-top: .25rem; }
        a { color: #0b2545; text-decoration: none; display: block; text-align: center; margin-top: 1rem; font-size: .85rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Đặt lại mật khẩu</h1>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.password.store') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" required>
            </div>
            <div class="form-group">
                <label>Mật khẩu mới</label>
                <input type="password" name="password" required>
                <div class="hint">Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</div>
            </div>
            <div class="form-group">
                <label>Xác nhận mật khẩu</label>
                <input type="password" name="password_confirmation" required>
            </div>
            <button type="submit">Đặt lại mật khẩu</button>
        </form>

        <a href="{{ route('admin.login') }}">Quay lại đăng nhập</a>
    </div>
</body>
</html>
