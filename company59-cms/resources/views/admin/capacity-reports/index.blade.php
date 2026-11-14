@extends('admin.layouts.admin')

@section('title', 'Quản Lý Báo Cáo Năng Lực PDF')
@section('page_title', 'Quản Lý Tài Liệu & Báo Cáo Năng Lực PDF')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-file-pdf"></i> Danh Sách Báo Cáo Năng Lực PDF</h3>
        <a href="{{ route('admin.capacity-reports.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm File PDF Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'capacity-reports',
            'url'        => route('admin.capacity-reports.bulk-delete'),
            'entityName' => 'báo cáo năng lực'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="capacity-reports" title="Chọn tất cả trên trang này">
                    </th>
                    <th>ID</th>
                    <th>Tiêu đề tài liệu (VI)</th>
                    <th>File PDF</th>
                    <th>Dung lượng</th>
                    <th>Phiên bản</th>
                    <th>Lượt tải</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $r)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="capacity-reports" value="{{ $r->report_id }}">
                        </td>
                        <td>{{ $r->report_id }}</td>
                        <td><strong>{{ $r->description(1)->title ?? '' }}</strong></td>
                        <td><code>{{ $r->file_pdf }}</code></td>
                        <td>{{ $r->file_size }}</td>
                        <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7;">{{ $r->file_version }}</span></td>
                        <td>{{ number_format($r->download_count) }}</td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.capacity-reports.edit', $r->report_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.capacity-reports.destroy', $r->report_id) }}" method="POST" data-confirm="Xóa tài liệu này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có tài liệu nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($reports->hasPages())
            <div style="margin-top: 1rem;">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
