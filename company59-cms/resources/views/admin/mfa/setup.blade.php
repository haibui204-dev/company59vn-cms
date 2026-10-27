@extends('admin.layouts.admin')

@section('title', 'Thiết lập xác thực hai lớp')
@section('page_title', 'Thiết lập xác thực hai lớp (MFA)')

@section('content')
<div class="card" style="max-width: 820px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-shield-halved"></i> Xác thực hai lớp (TOTP)</h3>
    </div>
    <div class="card-body">
        @if (! $secret)
            <p style="line-height:1.6; margin-bottom:1rem;">
                Xác thực hai lớp thêm một mã 6 chữ số từ ứng dụng di động
                (Google Authenticator, Microsoft Authenticator, Authy…) sau khi nhập mật khẩu.
                Để bắt đầu, hãy xác nhận mật khẩu hiện tại.
            </p>

            <form method="POST" action="{{ route('admin.mfa.setup.begin') }}" style="max-width: 420px;">
                @csrf
                <div class="form-group" style="margin-bottom:1rem;">
                    <label class="form-label" for="current_password">Mật khẩu hiện tại</label>
                    <input type="password" id="current_password" name="current_password" class="form-control"
                           autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-qrcode"></i> Bắt đầu thiết lập
                </button>
                <a href="{{ route('admin.change-password') }}" class="btn btn-secondary" style="margin-left:.5rem;">Hủy</a>
            </form>
        @else
            <p style="line-height:1.6; margin-bottom:1rem;">
                Mở ứng dụng xác thực, chọn <strong>Thêm tài khoản → Nhập khoá thiết lập</strong>,
                rồi nhập khoá bên dưới (hoặc dán URI otpauth nếu ứng dụng hỗ trợ).
            </p>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:1rem; margin-bottom:1rem;">
                <div style="font-size:.8rem; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:.4rem;">Khoá thiết lập</div>
                <code style="font-size:1.1rem; letter-spacing:.12em; word-break:break-all; user-select:all;">{{ $formatted }}</code>
                <div style="font-size:.8rem; font-weight:700; color:#475569; text-transform:uppercase; margin:.9rem 0 .4rem;">URI otpauth</div>
                <code style="font-size:.8rem; word-break:break-all; user-select:all;">{{ $uri }}</code>
            </div>

            <form method="POST" action="{{ route('admin.mfa.enable') }}" style="max-width: 420px;">
                @csrf
                <div class="form-group" style="margin-bottom:1rem;">
                    <label class="form-label" for="code">Mã 6 chữ số từ ứng dụng</label>
                    <input type="text" id="code" name="code" class="form-control"
                           inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                           placeholder="123456" required autofocus>
                </div>
                <button type="submit" class="btn btn-success">
                    <i class="fa-solid fa-check"></i> Xác nhận và bật MFA
                </button>
                <a href="{{ route('admin.change-password') }}" class="btn btn-secondary" style="margin-left:.5rem;">Hủy</a>
            </form>
            <p style="font-size:.8rem; color:#64748b; margin-top:.8rem;">
                Mã sẽ thay đổi mỗi 30 giây. Hãy đảm bảo đồng hồ thiết bị được đồng bộ tự động.
            </p>
        @endif
    </div>
</div>
@endsection
