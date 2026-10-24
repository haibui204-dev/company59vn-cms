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
            <div style="display:grid; grid-template-columns: repeat(5, 1fr); gap:0.75rem;">
                <div>
                    <label class="form-label">Tên đăng nhập</label>
                    <input type="text" name="username" class="form-control" placeholder="editor1" required>
                </div>
                <div>
                    <label class="form-label">Mật khẩu</label>
                    <input type="password" name="password" class="form-control" placeholder="******" required>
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
                        <td>{{ $u->last_login ? $u->last_login->format('d/m/Y H:i') : 'Chưa đăng nhập' }}</td>
                        <td>
                            @if(Auth::user()->user_id != $u->user_id)
                                <form action="{{ route('admin.users.destroy', $u->user_id) }}" method="POST" onsubmit="return confirm('Xóa tài khoản này?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                            @else
                                <span style="color:#64748b; font-size:0.8rem;">(Hiện tại)</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
