@extends('admin.layouts.admin')
@section('title', 'Sửa Mốc Lịch Sử')
@section('page_title', 'Chỉnh Sửa Mốc Lịch Sử / Truyền Thống')

@section('content')
@php
    $vi = $event->descriptions->firstWhere('language_id', 1);
    $en = $event->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Mốc Lịch Sử #{{ $event->timeline_id }}</h3>
        <a href="{{ route('admin.history.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.history.update', $event->timeline_id) }}" method="POST">
            @csrf @method('PUT')
            @include('admin.components.image-uploader', [
                'fieldName' => 'image',
                'label' => 'Hình ảnh minh họa lịch sử',
                'currentImage' => $event->image,
                'required' => false,
                'module' => 'history',
                'maxWidth' => 1920
            ])
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 0.75rem;">
                <div class="form-group"><label class="form-label">Năm</label><input type="number" name="year" class="form-control" value="{{ $event->year }}" required></div>
                <div class="form-group"><label class="form-label">Thứ tự hiển thị</label><input type="number" name="sort_order" class="form-control" value="{{ $event->sort_order }}"></div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group"><label class="form-label">Tiêu đề sự kiện (VI)</label><input type="text" name="vi_title" class="form-control" value="{{ $vi->title ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Mô tả ngắn (VI)</label><textarea name="vi_summary" class="form-control" rows="5">{{ $vi->summary ?? '' }}</textarea></div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group"><label class="form-label">Event Title (EN) <span style="color: #ef4444;">*</span></label><input type="text" name="en_title" class="form-control" value="{{ old('en_title', $en->title ?? '') }}" required></div>
                    <div class="form-group"><label class="form-label">Summary (EN)</label><textarea name="en_summary" class="form-control" rows="5">{{ old('en_summary', $en->summary ?? '') }}</textarea></div>
                </div>
            </div>
            <label style="margin-top:1rem; display:block;"><input type="checkbox" name="status" value="1" {{ $event->status ? 'checked' : '' }}> Hiển thị</label>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
