<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đổi mật khẩu | Company 59 CMS</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Roboto', sans-serif; }
        body { background: #f1f5f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 1rem; }
        .card { background: #fff; width: 100%; max-width: 520px; padding: 2rem; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .title { font-size: 1.2rem; font-weight: 700; color: #0b2545; margin-bottom: 1.25rem; text-align: center; }
        .section-title { font-size: .95rem; font-weight: 700; color: #0b2545; margin: 1.5rem 0 .75rem; padding-top: 1rem; border-top: 1px solid #e2e8f0; }
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; font-size: 0.85rem; font-weight: 700; color: #1e293b; margin-bottom: 0.4rem; }
        .form-control { width: 100%; padding: 0.7rem 0.9rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; }
        .btn { width: 100%; padding: 0.8rem; background: #0b2545; color: #fff; border: none; border-radius: 6px; font-weight: 700; cursor: pointer; }
        .btn-secondary { background: #475569; }
        .btn-danger { background: #b91c1c; }
        .alert { padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.85rem; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-info { background: #e0f2fe; color: #075985; }
        .errors { color: #991b1b; font-size: 0.8rem; margin-top: 0.3rem; }
        .badge { display: inline-block; padding: .2rem .5rem; border-radius: 4px; font-size: .75rem; font-weight: 700; }
        .badge-on { background: #dcfce7; color: #166534; }
        .badge-off { background: #f1f5f9; color: #475569; }
        .hint { font-size: .8rem; color: #64748b; line-height: 1.5; margin-top: .5rem; }
        a { color: #0b2545; text-decoration: none; display: inline-block; margin-top: 1rem; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="card">
        <div class="title">Đổi mật khẩu &amp; Bảo mật tài khoản</div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('info'))
            <div class="alert alert-info">{{ session('info') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.change-password.submit') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="current_password">Mật khẩu hiện tại</label>
                <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Mật khẩu mới (12–72 ký tự)</label>
                <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="password_confirmation">Xác nhận mật khẩu mới</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn">Đổi mật khẩu</button>
            <p class="hint">Đổi mật khẩu sẽ đăng xuất mọi thiết bị khác đang đăng nhập tài khoản này.</p>
        </form>

        <div class="section-title">Xác thực hai lớp (MFA)</div>
        @if (! $mfaAvailable)
            <p class="hint">
                MFA đang tắt trên hệ thống (<code>MFA_ENABLED=false</code>). Chính sách MFA bắt buộc
                đang chờ quyết định OD-12 của chủ sở hữu.
            </p>
        @elseif ($mfaEnabled)
            <p style="margin-bottom:.75rem;">
                Trạng thái: <span class="badge badge-on">Đã bật</span>
            </p>
            <form method="POST" action="{{ route('admin.mfa.recovery-codes.regenerate') }}" style="margin-bottom:.75rem;">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="regen_password">Mật khẩu hiện tại</label>
                    <input type="password" id="regen_password" name="current_password" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="regen_code">Mã xác thực hoặc mã khôi phục</label>
                    <input type="text" id="regen_code" name="code" class="form-control" inputmode="text" autocomplete="one-time-code" maxlength="32" required>
                </div>
                <button type="submit" class="btn btn-secondary">Tạo bộ mã khôi phục mới</button>
            </form>

            <form method="POST" action="{{ route('admin.mfa.disable') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="disable_password">Mật khẩu hiện tại</label>
                    <input type="password" id="disable_password" name="current_password" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="disable_code">Mã xác thực hoặc mã khôi phục</label>
                    <input type="text" id="disable_code" name="code" class="form-control" inputmode="text" autocomplete="one-time-code" maxlength="32" required>
                </div>
                <button type="submit" class="btn btn-danger">Tắt MFA</button>
            </form>
        @else
            <p style="margin-bottom:.5rem;">Trạng thái: <span class="badge badge-off">Chưa bật</span></p>
            <p class="hint">Bật MFA để bảo vệ tài khoản bằng mã 6 chữ số từ ứng dụng xác thực.</p>
            <p><a href="{{ route('admin.mfa.setup') }}">→ Thiết lập xác thực hai lớp</a></p>
        @endif

        <div class="section-title">Phiên đăng nhập</div>
        <form method="POST" action="{{ route('admin.logout-other-sessions') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="logout_password">Mật khẩu hiện tại</label>
                <input type="password" id="logout_password" name="current_password" class="form-control" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-secondary">Đăng xuất các thiết bị khác</button>
            <p class="hint">Phiên hiện tại vẫn được giữ lại.</p>
        </form>

        <a href="{{ route('admin.dashboard') }}">← Quay lại Dashboard</a>
    </div>
</body>
</html>
