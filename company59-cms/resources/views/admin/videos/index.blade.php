@extends('admin.layouts.admin')
@section('title', 'Quản Lý Video & Drone 4K')
@section('page_title', 'Quản Lý Video Showcase & Drone Timelapse (Section Visual Showcase)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-video"></i> Danh Sách Video Background & Timelapse</h3>
        <a href="{{ route('admin.videos.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm Video Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'videos',
            'url'        => route('admin.videos.bulk-delete'),
            'statusUrl'  => route('admin.videos.bulk-status'),
            'entityName' => 'video & drone 4K'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="videos" title="Chọn tất cả trên trang này">
                    </th>
                    <th>STT</th>
                    <th>Poster</th>
                    <th>Tên Video (VI)</th>
                    <th>Loại</th>
                    <th>Trang chủ</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($videos as $v)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="videos" value="{{ $v->video_id }}">
                        </td>
                        <td>{{ $v->video_id }}</td>
                        <td>
                            @if($v->image_poster)
                                <img src="{{ $v->image_poster }}" style="width:80px; height:50px; object-fit:cover; border-radius:4px; border:1px solid #ccc;">
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        <td><strong>{{ $v->description(1)->name ?? '' }}</strong></td>
                        <td><span class="badge badge-info" style="background:#e0f2fe; color:#0284c7;">{{ strtoupper($v->video_type) }}</span></td>
                        <td>{{ $v->ishome ? '✅' : '—' }}</td>
                        <td>{{ $v->status ? '✅ Hiển thị' : '❌ Ẩn' }}</td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.videos.edit', $v->video_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.videos.destroy', $v->video_id) }}" method="POST" data-confirm="Xóa video này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có video nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
