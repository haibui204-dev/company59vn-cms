@extends('admin.layouts.admin')

@section('title', 'Quản Lý Ban Lãnh Đạo')
@section('page_title', 'Quản Lý Danh Sách Ban Lãnh Đạo (Board of Directors)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-user-tie"></i> Danh Sách Ban Lãnh Đạo</h3>
        <a href="{{ route('admin.leadership.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm Lãnh Đạo Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'leadership',
            'url'        => route('admin.leadership.bulk-delete'),
            'entityName' => 'lãnh đạo chỉ huy'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="leadership" title="Chọn tất cả trên trang này">
                    </th>
                    <th>Ảnh</th>
                    <th>Phân loại</th>
                    <th>Cấp quân hàm</th>
                    <th>Họ và tên (VI)</th>
                    <th>Chức vụ (VI)</th>
                    <th>Kinh nghiệm</th>
                    <th>Thứ tự</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaders as $l)
                    @php
                        $avatarPath = ($l->avatar && file_exists(public_path($l->avatar))) ? asset($l->avatar) : (str_starts_with($l->avatar ?? '', 'http') ? $l->avatar : asset('images/hero/hero-defense-hq.jpg'));
                    @endphp
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="leadership" value="{{ $l->leadership_id }}">
                        </td>
                        <td style="width: 50px;">
                            <img src="{{ $avatarPath }}" alt="Avatar" style="width: 40px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #e2e8f0;">
                        </td>
                        <td>
                            @if(($l->leadership_group ?? 'board') === 'department_heads')
                                <span class="badge" style="background:#e0e7ff; color:#4338ca; font-weight:700; font-size: 0.75rem; padding: 0.35rem 0.6rem; border-radius: 4px;">
                                    <i class="fa-solid fa-building-user"></i> Trưởng Phòng Ban
                                </span>
                            @else
                                <span class="badge" style="background:#fef3c7; color:#b45309; font-weight:700; font-size: 0.75rem; padding: 0.35rem 0.6rem; border-radius: 4px;">
                                    <i class="fa-solid fa-star"></i> Ban Lãnh Đạo
                                </span>
                            @endif
                        </td>
                        <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7; font-weight: 600;">{{ $l->military_rank }}</span></td>
                        <td><strong>{{ $l->description(1)->name ?? '' }}</strong></td>
                        <td>{{ $l->description(1)->role ?? '' }}</td>
                        <td>{{ $l->experience_years }} năm ({{ $l->projects_count }} dự án)</td>
                        <td>{{ $l->sort_order }}</td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.leadership.edit', $l->leadership_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.leadership.destroy', $l->leadership_id) }}" method="POST" data-confirm="Xóa thành viên này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có thành viên ban lãnh đạo nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
