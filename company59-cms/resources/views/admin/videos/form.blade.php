@extends('admin.layouts.admin')
@section('title', 'Thêm Video Mới')
@section('page_title', 'Thêm Video Showcase / Drone Timelapse Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Thêm Video Mới</h3>
        <a href="{{ route('admin.videos.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.videos.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group"><label class="form-label">Tên Video (Tiếng Việt)</label><input type="text" name="vi_name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Tên Video (English)</label><input type="text" name="en_name" class="form-control"></div>
                <div class="form-group">
                    <label class="form-label">Loại Video</label>
                    <select name="video_type" class="form-control">
                        <option value="youtube">YouTube Embed</option>
                        <option value="mp4">Local MP4</option>
                        <option value="webm">Local WEBM</option>
                    </select>
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image_poster',
                        'label' => 'Hình Poster (Thumbnail Video)',
                        'required' => false,
                        'module' => 'videos',
                        'maxWidth' => 1280,
                        'helpText' => 'Tỷ lệ tối ưu: 16:9 (380px cao player). Khuyến nghị 1280x720.'
                    ])
                </div>
                <div class="form-group" style="grid-column: span 2;"><label class="form-label">Link YouTube / Embed URL</label><input type="text" name="youtube_script" class="form-control" placeholder="https://www.youtube.com/embed/VIDEO_ID"></div>
            </div>
            <div style="display: flex; gap: 1.5rem; margin-top: 0.75rem;">
                <label><input type="checkbox" name="ishome" value="1" checked> Hiển thị trên Trang Chủ</label>
                <label><input type="checkbox" name="status" value="1" checked> Kích hoạt</label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 1.5rem;"><i class="fa-solid fa-save"></i> Lưu Video</button>
        </form>
    </div>
</div>
@endsection
