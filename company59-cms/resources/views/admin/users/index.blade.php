@extends('admin.layouts.admin')

@section('title', 'Quản Lý Tài Khoản Quản Trị')
@section('page_title', 'Quản Lý Tài Khoản Quản Trị Viên (User Accounts)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-users-gear"></i> Danh Sách Quản Trị Viên</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.users.store') }}" method="POST" style="margin-bottom: 1.5rem; background:#f8fafc; padding:1.25rem; border-radius:6px; border:1px solid #e2e8f0;">
            @csrf
            <h4 style="margin-bottom: 0.75rem; color:#0b2545;"><i class="fa-solid fa-user-plus"></i> Tạo Tài Khoản Quản Trị Viên Mới</h4>
            <div style="display:grid; grid-template-columns: repeat(6, 1fr); gap:0.75rem;">
                <div>
                    <label class="form-label">Tên đăng nhập</label>
                    <input type="text" name="username" class="form-control" placeholder="editor1" required>
                </div>
                <div>
                    <label class="form-label">Mật khẩu</label>
                    <input type="password" name="password" class="form-control" placeholder="******" autocomplete="new-password" required>
                </div>
                <div>
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="fullname" class="form-control" placeholder="Nguyễn Văn A" required>
                </div>
                <div>
                    <label class="form-label">Email khôi phục</label>
                    <input type="email" name="email" class="form-control" placeholder="admin@company59.vn" required>
                </div>
                <div>
                    <label class="form-label">Vai trò (Role)</label>
                    <select name="role" class="form-control">
                        <option value="editor">Biên tập viên (Editor)</option>
                        <option value="admin">Quản trị viên (Admin)</option>
                        <option value="superadmin">Quản trị tối cao (Superadmin)</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-control">
                        <option value="1" selected>Kích hoạt ngay</option>
                        <option value="0">Vô hiệu hóa</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 0.75rem;"><i class="fa-solid fa-plus"></i> Tạo Tài Khoản</button>
        </form>

        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên đăng nhập</th>
                    <th>Họ và tên</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>MFA</th>
                    <th>Lần đăng nhập cuối</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>{{ $u->user_id }}</td>
                        <td><strong>{{ $u->username }}</strong></td>
                        <td>{{ $u->fullname }}</td>
                        <td>{{ $u->email ?? 'Chưa nhập' }}</td>
                        <td><span class="badge badge-info" style="background:#e0f2fe; color:#0369a1;">{{ strtoupper($u->role) }}</span></td>
                        <td>
                            @if((int) $u->status === 1)
                                <span class="badge" style="background:#dcfce7; color:#166534;">Hoạt động</span>
                            @else
                                <span class="badge" style="background:#fee2e2; color:#991b1b;">Vô hiệu hóa</span>
                            @endif
                        </td>
                        <td>
                            @if($u->mfa_enabled_at)
                                <span class="badge" style="background:#dcfce7; color:#166534;">Đã bật</span>
                            @else
                                <span style="color:#64748b; font-size:0.8rem;">Chưa bật</span>
                            @endif
                        </td>
                        <td>{{ $u->last_login ? $u->last_login->format('d/m/Y H:i') : 'Chưa đăng nhập' }}</td>
                        <td>
                            <div style="display:flex; flex-wrap:wrap; gap:0.35rem; align-items:center;">
                                @if(admin_can('users.manage'))
                                    <a href="{{ route('admin.users.edit', $u->user_id) }}" class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                        <i class="fa-solid fa-pen"></i> Sửa
                                    </a>
                                @endif

                                @if(Auth::user()->user_id != $u->user_id)
                                    @if(admin_can('users.manage'))
                                        <form action="{{ route('admin.users.status', $u->user_id) }}" method="POST" style="margin:0;">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ (int) $u->status === 1 ? 0 : 1 }}">
                                            <button type="submit" class="btn {{ (int) $u->status === 1 ? 'btn-warning' : 'btn-success' }}"
                                                    aria-label="{{ (int) $u->status === 1 ? 'Vô hiệu hóa tài khoản ' . $u->username : 'Kích hoạt tài khoản ' . $u->username }}"
                                                    style="padding: 0.25rem 0.5rem; font-size: 0.75rem; {{ (int) $u->status === 1 ? 'background:#f59e0b;color:#fff;' : '' }}">
                                                <i class="fa-solid {{ (int) $u->status === 1 ? 'fa-user-slash' : 'fa-user-check' }}" aria-hidden="true"></i>
                                                {{ (int) $u->status === 1 ? 'Khóa' : 'Mở' }}
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.users.force-password-reset', $u->user_id) }}" method="POST" data-confirm="Bắt buộc tài khoản {{ $u->username }} đổi mật khẩu?" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="btn btn-warning" aria-label="Bắt buộc đổi mật khẩu cho {{ $u->username }}" title="Bắt buộc đổi mật khẩu" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; background:#f59e0b; color:#fff;">
                                                <i class="fa-solid fa-key" aria-hidden="true"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.users.logout-all', $u->user_id) }}" method="POST" data-confirm="Đăng xuất tài khoản {{ $u->username }} khỏi mọi thiết bị?" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary" aria-label="Đăng xuất mọi phiên của {{ $u->username }}" title="Đăng xuất mọi phiên" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                            </button>
                                        </form>

                                        @if(config('mfa.enabled', false) && $u->mfa_enabled_at)
                                            <form action="{{ route('admin.users.reset-mfa', $u->user_id) }}" method="POST" data-confirm="Đặt lại MFA của tài khoản {{ $u->username }}?" style="margin:0;">
                                                @csrf
                                                <button type="submit" class="btn btn-danger" aria-label="Đặt lại MFA cho {{ $u->username }}" title="Đặt lại MFA" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('admin.users.destroy', $u->user_id) }}" method="POST" data-confirm="Xóa tài khoản này?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger" aria-label="Xóa tài khoản {{ $u->username }}" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash" aria-hidden="true"></i> Xóa</button>
                                        </form>
                                    @endif
                                @else
                                    <span style="color:#64748b; font-size:0.8rem;">(Hiện tại)</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if($users->hasPages())
            <div style="margin-top: 1rem;">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
