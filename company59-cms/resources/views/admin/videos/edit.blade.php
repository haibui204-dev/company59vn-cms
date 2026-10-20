@extends('admin.layouts.admin')
@section('title', 'Sửa Video Showcase')
@section('page_title', 'Chỉnh Sửa Video Showcase & Drone Timelapse')

@section('content')
@php
    $vi = $video->descriptions->firstWhere('language_id', 1);
    $en = $video->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Video #{{ $video->video_id }}</h3>
        <a href="{{ route('admin.videos.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.videos.update', $video->video_id) }}" method="POST">
            @csrf @method('PUT')
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Tên Video (Tiếng Việt)</label>
                    <input type="text" name="vi_name" class="form-control" value="{{ $vi->name ?? '' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tên Video (English)</label>
                    <input type="text" name="en_name" class="form-control" value="{{ $en->name ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Loại Video</label>
                    <select name="video_type" class="form-control">
                        <option value="youtube" {{ $video->video_type == 'youtube' ? 'selected' : '' }}>YouTube Embed</option>
                        <option value="mp4" {{ $video->video_type == 'mp4' ? 'selected' : '' }}>Local MP4</option>
                        <option value="webm" {{ $video->video_type == 'webm' ? 'selected' : '' }}>Local WEBM</option>
                    </select>
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image_poster',
                        'label' => 'Hình Poster (Thumbnail Video)',
                        'currentImage' => $video->image_poster,
                        'required' => false,
                        'module' => 'videos',
                        'maxWidth' => 1280,
                        'helpText' => 'Tỷ lệ tối ưu: 16:9 (380px cao player). Khuyến nghị 1280x720.'
                    ])
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Link YouTube / Embed URL</label>
                    <input type="text" name="youtube_script" class="form-control" value="{{ $video->youtube_script }}">
                </div>
                <div class="form-group">
                    <label class="form-label">File MP4 (path)</label>
                    <input type="text" name="filename_mp4" class="form-control" value="{{ $video->filename_mp4 }}">
                </div>
                <div class="form-group">
                    <label class="form-label">File WEBM (path)</label>
                    <input type="text" name="filename_webm" class="form-control" value="{{ $video->filename_webm }}">
                </div>
            </div>
            <div style="display: flex; gap: 1.5rem; margin-top: 0.75rem;">
                <label><input type="checkbox" name="ishome" value="1" {{ $video->ishome ? 'checked' : '' }}> Hiển thị trên Trang Chủ</label>
                <label><input type="checkbox" name="status" value="1" {{ $video->status ? 'checked' : '' }}> Kích hoạt</label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 1.5rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
