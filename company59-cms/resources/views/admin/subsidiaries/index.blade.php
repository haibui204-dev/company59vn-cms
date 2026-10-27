@extends('admin.layouts.admin')

@section('title', 'Quản Lý Đơn Vị Thành Viên')
@section('page_title', 'Quản Lý Các Đơn Vị Thành Viên & Chi Nhánh')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-sitemap"></i> Danh Sách Chi Nhánh & Xí Nghiệp Thành Viên</h3>
        <a href="{{ route('admin.subsidiaries.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm Đơn Vị Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'subsidiaries',
            'url'        => route('admin.subsidiaries.bulk-delete'),
            'statusUrl'  => route('admin.subsidiaries.bulk-status'),
            'entityName' => 'đơn vị thành viên'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="subsidiaries" title="Chọn tất cả trên trang này">
                    </th>
                    <th>ID</th>
                    <th>Tên Đơn vị (VI)</th>
                    <th>Khu vực</th>
                    <th>Điện thoại / Email</th>
                    <th>Địa chỉ</th>
                    <th>Thứ tự</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subsidiaries as $s)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="subsidiaries" value="{{ $s->congtythanhvien_id }}">
                        </td>
                        <td>{{ $s->congtythanhvien_id }}</td>
                        <td><strong>{{ $s->description(1)->name ?? '' }}</strong></td>
                        <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7;">{{ strtoupper($s->region) }}</span></td>
                        <td>{{ $s->phone }}<br><small>{{ $s->email }}</small></td>
                        <td>{{ $s->address }}</td>
                        <td>{{ $s->sort_order }}</td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.subsidiaries.edit', $s->congtythanhvien_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.subsidiaries.destroy', $s->congtythanhvien_id) }}" method="POST" data-confirm="Xóa đơn vị này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có đơn vị thành viên nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
