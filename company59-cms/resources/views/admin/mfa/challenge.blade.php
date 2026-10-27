<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác thực hai lớp | Company 59 CMS</title>
    <link rel="shortcut icon" href="{{ asset_versioned('uploads/migration_company59/0073_logo-vi.png') }}" type="image/png">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Roboto', sans-serif; }
        body { background: linear-gradient(135deg, #0a192f 0%, #0b2545 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .card { background: #fff; width: 100%; max-width: 460px; padding: 2.25rem; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0,0,0,.3); border-top: 4px solid #e65100; }
        .title { font-size: 1.1rem; font-weight: 700; color: #0b2545; text-align: center; margin-bottom: .35rem; }
        .sub { font-size: .85rem; color: #64748b; text-align: center; margin-bottom: 1.5rem; line-height: 1.5; }
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; font-size: .85rem; font-weight: 700; color: #1e293b; margin-bottom: .4rem; }
        .form-control { width: 100%; padding: .8rem 1rem; font-size: 1.1rem; letter-spacing: .15em; text-align: center; border: 1px solid #cbd5e1; border-radius: 6px; }
        .btn { width: 100%; padding: .85rem; background: #0b2545; color: #fff; border: none; border-radius: 6px; font-weight: 700; font-size: 1rem; cursor: pointer; }
        .btn:hover { background: #134074; }
        .alert { padding: .7rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: .85rem; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert-info { background: #e0f2fe; color: #075985; }
        .hint { font-size: .78rem; color: #64748b; line-height: 1.5; margin-top: .75rem; }
        a { color: #0b2545; }
    </style>
</head>
<body>
    <div class="card">
        <div class="title">Xác thực hai lớp (MFA)</div>
        <p class="sub">
            Nhập mã 6 chữ số từ ứng dụng xác thực cho tài khoản
            <strong>{{ $username }}</strong>, hoặc dùng một mã khôi phục.
        </p>

        @if (session('info'))
            <div class="alert alert-info">{{ session('info') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.mfa.challenge.submit') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="code">Mã xác thực</label>
                <input type="text" id="code" name="code" class="form-control"
                       inputmode="text" autocomplete="one-time-code"
                       placeholder="123456 hoặc ABCDE-FGHIJ" maxlength="32" required autofocus>
            </div>
            <button type="submit" class="btn">Xác thực</button>
        </form>

        <p class="hint">
            Mất thiết bị? Dùng mã khôi phục đã lưu khi bật MFA.
            Nếu không còn mã, liên hệ quản trị viên tối cao để đặt lại MFA.
        </p>
        <p style="text-align:center; margin-top:1rem; font-size:.85rem;">
            <a href="{{ route('admin.login') }}">← Quay lại đăng nhập</a>
        </p>
    </div>
</body>
</html>
