<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đổi mật khẩu | Company 59 CMS</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Roboto', sans-serif; }
        body { background: #f1f5f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { background: #fff; width: 420px; padding: 2rem; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .title { font-size: 1.2rem; font-weight: 700; color: #0b2545; margin-bottom: 1.25rem; text-align: center; }
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; font-size: 0.85rem; font-weight: 700; color: #1e293b; margin-bottom: 0.4rem; }
        .form-control { width: 100%; padding: 0.7rem 0.9rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; }
        .btn { width: 100%; padding: 0.8rem; background: #0b2545; color: #fff; border: none; border-radius: 6px; font-weight: 700; cursor: pointer; }
        .alert { padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.85rem; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert-success { background: #dcfce7; color: #166534; }
        .errors { color: #991b1b; font-size: 0.8rem; margin-top: 0.3rem; }
        a { color: #0b2545; text-decoration: none; display: inline-block; margin-top: 1rem; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="card">
        <div class="title">Đổi mật khẩu</div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('admin.change-password.submit') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">Mật khẩu hiện tại</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Mật khẩu mới</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Xác nhận mật khẩu mới</label>
                <input type="password" name="password_confirmation" class="form-control" required>
            </div>
            <button type="submit" class="btn">Đổi mật khẩu</button>
        </form>
        <a href="{{ route('admin.dashboard') }}">← Quay lại Dashboard</a>
    </div>
</body>
</html>