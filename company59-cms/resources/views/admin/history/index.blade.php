@extends('admin.layouts.admin')

@section('title', 'Quản Lý Lịch Sử Truyền Thống')
@section('page_title', 'Quản Lý Lịch Sử Truyền Thống (1977 - 2026)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-timeline"></i> Các Mốc Lịch Sử Phát Triển</h3>
        <a href="{{ route('admin.history.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm Mốc Lịch Sử Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'history',
            'url'        => route('admin.history.bulk-delete'),
            'entityName' => 'mốc lịch sử'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="history" title="Chọn tất cả trên trang này">
                    </th>
                    <th>Năm</th>
                    <th>Tiêu đề mốc lịch sử (VI)</th>
                    <th>Tóm tắt sự kiện</th>
                    <th>Thứ tự</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $e)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="history" value="{{ $e->timeline_id }}">
                        </td>
                        <td><span class="badge badge-info" style="font-size:1rem; background:#0b2545; color:#fff;">{{ $e->year }}</span></td>
                        <td><strong>{{ $e->description(1)->title ?? '' }}</strong></td>
                        <td>{{ $e->description(1)->summary ?? '' }}</td>
                        <td>{{ $e->sort_order }}</td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.history.edit', $e->timeline_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.history.destroy', $e->timeline_id) }}" method="POST" data-confirm="Xóa mốc lịch sử này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có mốc lịch sử nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
