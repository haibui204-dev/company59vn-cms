@extends('admin.layouts.admin')

@section('title', 'Quản Lý Dự Án Đầu Tư')
@section('page_title', 'Quản Lý Danh Sách Dự Án Đầu Tư & Phát Triển Quỹ Đất')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-chart-pie"></i> Danh Sách Dự Án Đầu Tư</h3>
        <a href="{{ route('admin.investments.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm Dự Án Đầu Tư Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'investments',
            'url'        => route('admin.investments.bulk-delete'),
            'statusUrl'  => route('admin.investments.bulk-status'),
            'entityName' => 'dự án đầu tư'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="investments" title="Chọn tất cả trên trang này">
                    </th>
                    <th>ID</th>
                    <th>Tên Dự án (VI)</th>
                    <th>Tổng vốn đầu tư</th>
                    <th>Địa điểm</th>
                    <th>Diện tích</th>
                    <th>Tiến độ</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($investments as $inv)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="investments" value="{{ $inv->duandautu_id }}">
                        </td>
                        <td>{{ $inv->duandautu_id }}</td>
                        <td><strong>{{ $inv->description(1)->name ?? '' }}</strong></td>
                        <td><strong style="color:#e65100;">{{ $inv->total_capital }}</strong></td>
                        <td>{{ $inv->location }}</td>
                        <td>{{ $inv->land_area }}</td>
                        <td><span class="badge badge-success">{{ $inv->project_status }}</span></td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.investments.edit', $inv->duandautu_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.investments.destroy', $inv->duandautu_id) }}" method="POST" data-confirm="Xóa dự án này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có dự án đầu tư nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
