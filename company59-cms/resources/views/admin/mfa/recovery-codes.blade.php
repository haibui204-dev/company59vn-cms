@extends('admin.layouts.admin')

@section('title', 'Mã khôi phục MFA')
@section('page_title', 'Mã khôi phục xác thực hai lớp')

@section('content')
<div class="card" style="max-width: 720px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-key"></i> Lưu các mã khôi phục</h3>
    </div>
    <div class="card-body">
        <div class="alert alert-warning" style="background:#fef3c7; color:#92400e; padding:.8rem 1rem; border-radius:6px; margin-bottom:1rem;">
            Các mã này chỉ được hiển thị <strong>một lần</strong>. Hãy lưu vào nơi an toàn
            (trình quản lý mật khẩu hoặc bản in để trong tủ khoá). Mỗi mã dùng được một lần.
        </div>

        <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.5rem; font-family:monospace; font-size:1rem;">
            @foreach ($codes as $code)
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:.55rem .75rem; letter-spacing:.08em; user-select:all;">
                    {{ $code }}
                </div>
            @endforeach
        </div>

        <p style="margin-top:1.25rem; font-size:.85rem; color:#475569; line-height:1.6;">
            Sau khi rời trang này, hệ thống không thể hiển thị lại các mã trên.
            Nếu bị mất, bạn có thể tạo bộ mã mới trong trang Đổi mật khẩu &amp; Bảo mật
            (cần mật khẩu hiện tại và một mã xác thực).
        </p>

        <a href="{{ route('admin.change-password') }}" class="btn btn-primary" style="margin-top:.5rem;">
            <i class="fa-solid fa-arrow-left"></i> Về trang bảo mật tài khoản
        </a>
    </div>
</div>
@endsection
