@extends('admin.layouts.admin')
@section('title', 'Sửa Slide Hero')
@section('page_title', 'Chỉnh Sửa Slide Carousel Hero')

@section('content')
@php
    $vi = $slide->descriptions->firstWhere('language_id', 1);
    $en = $slide->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Slide #{{ $slide->hero_slide_id }}</h3>
        <a href="{{ route('admin.hero-slides.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.hero-slides.update', $slide->hero_slide_id) }}" method="POST">
            @csrf @method('PUT')
            @include('admin.components.image-uploader', [
                'fieldName' => 'background_image',
                'label' => 'Hình nền Slide Hero (Background Image)',
                'currentImage' => $slide->background_image,
                'required' => true,
                'module' => 'hero-slides',
                'maxWidth' => 2560,
                'helpText' => 'Hình nền toàn màn hình (2K). Khuyến nghị tỷ lệ 16:9 hoặc 21:9.'
            ])
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Badge 1 Text & Icon Class</label>
                        <input type="text" name="vi_b1" class="form-control" value="{{ $vi->badge_text_1 ?? '' }}" style="margin-bottom:0.3rem;">
                        <input type="text" name="b1_icon" class="form-control" value="{{ $vi->badge_icon_1 ?? 'fa-solid fa-shield-halved' }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Badge 2 Text & Icon Class</label>
                        <input type="text" name="vi_b2" class="form-control" value="{{ $vi->badge_text_2 ?? '' }}" style="margin-bottom:0.3rem;">
                        <input type="text" name="b2_icon" class="form-control" value="{{ $vi->badge_icon_2 ?? 'fa-solid fa-medal' }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề Hero H1 (VI)</label>
                        <textarea name="vi_title" class="form-control" rows="3" required>{{ $vi->title ?? '' }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mô tả phụ (VI)</label>
                        <input type="text" name="vi_desc" class="form-control" value="{{ $vi->description ?? '' }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nút 1 Label & Icon & Link</label>
                        <input type="text" name="vi_btn1" class="form-control" value="{{ $vi->cta_primary_text ?? '' }}" style="margin-bottom:0.3rem;">
                        <input type="text" name="btn1_icon" class="form-control" value="{{ $vi->cta_primary_icon ?? 'fa-solid fa-video' }}" style="margin-bottom:0.3rem;">
                        <input type="text" name="btn1_link" class="form-control" value="{{ $vi->cta_primary_link ?? '#' }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nút 2 Label & Link</label>
                        <input type="text" name="vi_btn2" class="form-control" value="{{ $vi->cta_secondary_text ?? '' }}" style="margin-bottom:0.3rem;">
                        <input type="text" name="btn2_link" class="form-control" value="{{ $vi->cta_secondary_link ?? '#' }}">
                    </div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group"><label class="form-label">Badge 1 Text (EN)</label><input type="text" name="en_b1" class="form-control" value="{{ $en->badge_text_1 ?? '' }}"></div>
                    <div class="form-group"><label class="form-label">Badge 2 Text (EN)</label><input type="text" name="en_b2" class="form-control" value="{{ $en->badge_text_2 ?? '' }}"></div>
                    <div class="form-group"><label class="form-label">Hero Title H1 (EN)</label><textarea name="en_title" class="form-control" rows="3">{{ $en->title ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Subtitle Description (EN)</label><input type="text" name="en_desc" class="form-control" value="{{ $en->description ?? '' }}"></div>
                    <div class="form-group"><label class="form-label">Button 1 Label (EN)</label><input type="text" name="en_btn1" class="form-control" value="{{ $en->cta_primary_text ?? '' }}"></div>
                    <div class="form-group"><label class="form-label">Button 2 Label (EN)</label><input type="text" name="en_btn2" class="form-control" value="{{ $en->cta_secondary_text ?? '' }}"></div>
                </div>
            </div>
            <div style="display: flex; gap: 1.5rem; margin-top: 1rem; align-items: center;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Thứ tự hiển thị</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ $slide->sort_order }}" style="width: 150px;">
                </div>
                <label style="margin-top:1.5rem;"><input type="checkbox" name="status" value="1" {{ $slide->status ? 'checked' : '' }}> Hiển thị slide này</label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 1.5rem;"><i class="fa-solid fa-save"></i> Lưu Slide Hero</button>
        </form>
    </div>
</div>
@endsection
