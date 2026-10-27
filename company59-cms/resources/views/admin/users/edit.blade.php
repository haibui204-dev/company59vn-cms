@extends('admin.layouts.admin')

@section('title', 'Sửa tài khoản quản trị')
@section('page_title', 'Sửa tài khoản quản trị viên')

@section('content')
<div class="card" style="max-width: 760px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-user-pen"></i> {{ $target->username }}</h3>
    </div>
    <div class="card-body">
        @if ($isLastSuperadmin)
            <div style="background:#fef3c7; color:#92400e; padding:.8rem 1rem; border-radius:6px; margin-bottom:1rem; font-size:.85rem;">
                Đây là quản trị viên tối cao cuối cùng. Không thể hạ quyền hoặc vô hiệu hóa tài khoản này.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.users.update', $target->user_id) }}">
            @csrf
            @method('PUT')

            <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:1rem;">
                <div class="form-group">
                    <label class="form-label">Tên đăng nhập</label>
                    <input type="text" class="form-control" value="{{ $target->username }}" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label" for="fullname">Họ và tên</label>
                    <input type="text" id="fullname" name="fullname" class="form-control"
                           value="{{ old('fullname', $target->fullname) }}" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email khôi phục</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="{{ old('email', $target->email) }}" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="role">Vai trò</label>
                    <select id="role" name="role" class="form-control" {{ $isSelf ? 'disabled' : '' }}>
                        <option value="editor" @selected(old('role', $target->role) === 'editor')>Biên tập viên (Editor)</option>
                        <option value="admin" @selected(old('role', $target->role) === 'admin')>Quản trị viên (Admin)</option>
                        <option value="superadmin" @selected(old('role', $target->role) === 'superadmin')>Quản trị tối cao (Superadmin)</option>
                    </select>
                    @if ($isSelf)
                        <input type="hidden" name="role" value="{{ $target->role }}">
                        <small style="color:#64748b;">Bạn không thể tự thay đổi vai trò của mình.</small>
                    @endif
                </div>
                <div class="form-group">
                    <label class="form-label" for="status">Trạng thái</label>
                    <select id="status" name="status" class="form-control" {{ $isSelf ? 'disabled' : '' }}>
                        <option value="1" @selected((string) old('status', $target->status) === '1')>Đang hoạt động</option>
                        <option value="0" @selected((string) old('status', $target->status) === '0')>Vô hiệu hóa</option>
                    </select>
                    @if ($isSelf)
                        <input type="hidden" name="status" value="1">
                        <small style="color:#64748b;">Bạn không thể tự vô hiệu hóa tài khoản của mình.</small>
                    @endif
                </div>
                <div class="form-group">
                    <label class="form-label">MFA</label>
                    <div class="form-control" style="background:#f8fafc;">
                        @if ($target->mfa_enabled_at)
                            Đã bật ({{ $target->mfa_enabled_at->format('d/m/Y H:i') }})
                        @else
                            Chưa bật
                        @endif
                    </div>
                </div>
            </div>

            <div style="margin-top:1rem;">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Lưu thay đổi</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary" style="margin-left:.5rem;">Quay lại</a>
            </div>
        </form>

        @if (! $isSelf)
            <hr style="margin:1.5rem 0; border:none; border-top:1px solid #e2e8f0;">

            <h4 style="margin-bottom:.75rem; color:#0b2545; font-size:.95rem;">Thao tác bảo mật</h4>
            <div style="display:flex; flex-wrap:wrap; gap:.5rem;">
                <form method="POST" action="{{ route('admin.users.force-password-reset', $target->user_id) }}" data-confirm="Bắt buộc tài khoản này đổi mật khẩu?">
                    @csrf
                    <button type="submit" class="btn btn-warning" style="background:#f59e0b; color:#fff;">
                        <i class="fa-solid fa-key"></i> Bắt buộc đổi mật khẩu
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.users.logout-all', $target->user_id) }}" data-confirm="Đăng xuất tài khoản này khỏi mọi thiết bị?">
                    @csrf
                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất mọi phiên
                    </button>
                </form>

                @if ($mfaEnabled && $target->mfa_enabled_at)
                    <form method="POST" action="{{ route('admin.users.reset-mfa', $target->user_id) }}" data-confirm="Đặt lại MFA của tài khoản này? Họ sẽ phải thiết lập lại.">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <i class="fa-solid fa-shield-halved"></i> Đặt lại MFA
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
