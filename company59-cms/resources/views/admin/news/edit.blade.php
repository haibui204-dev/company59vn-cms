@extends('admin.layouts.admin')
@section('title', 'Sửa Bài Viết Tin Tức')
@section('page_title', 'Chỉnh Sửa Bài Viết Tin Tức / Sự Kiện')

@section('content')
@php
    $vi = $news->descriptions->firstWhere('language_id', 1);
    $en = $news->descriptions->firstWhere('language_id', 2);
    $galleryPaths = $news->images->pluck('image')->toArray();
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Chỉnh Sửa Bài Viết #{{ $news->news_id }}</h3>
        <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
            @include('admin.components.publish-state', [
                'status' => $news->status,
                'previewUrl' => route('admin.previews.news', $news->news_id),
            ])
            <a href="{{ route('admin.news.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
        </div>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.news.update', $news->news_id) }}" method="POST">
            @csrf @method('PUT')
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Danh mục tin tức <span style="color:#ef4444;">*</span></label>
                    <select name="category_id" class="form-control" required>
                        <option value="">-- Chọn danh mục tin tức --</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->category_id }}" {{ (old('category_id', $news->category_id) == $c->category_id) ? 'selected' : '' }}>
                                {{ $c->description(1)->name ?? ($c->slug ?? 'Danh mục #' . $c->category_id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh minh họa bài viết',
                        'currentImage' => $news->image,
                        'required' => true,
                        'module' => 'news',
                        'maxWidth' => 900,
                        'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9 (hiển thị 210px hình cao trên card).'
                    ])
                </div>
            </div>

            @include('admin.components.image-uploader', [
                'fieldName' => 'gallery_images',
                'label' => 'Bộ sưu tập ảnh sự kiện / Thư viện ảnh bài viết (Gallery)',
                'currentImage' => $galleryPaths,
                'isGallery' => true,
                'module' => 'news',
                'maxWidth' => 1200,
                'helpText' => 'Chọn nhiều hình ảnh sự kiện cùng lúc cho album ảnh bài viết.'
            ])

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề bài viết (VI)</label>
                        <input type="text" name="vi_name" class="form-control" value="{{ $vi->name ?? '' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tóm tắt ngắn (VI)</label>
                        <textarea name="vi_intro" class="form-control" rows="3">{{ $vi->intro ?? '' }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nội dung chi tiết (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="6">{{ $vi->description ?? '' }}</textarea>
                    </div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề bài viết (EN) <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="en_name" class="form-control" value="{{ old('en_name', $en->name ?? '') }}" placeholder="Article title in English..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Short Summary (EN)</label>
                        <textarea name="en_intro" class="form-control" rows="3">{{ $en->intro ?? '' }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Full Content (EN)</label>
                        <textarea name="en_description" class="form-control" rows="6">{{ $en->description ?? '' }}</textarea>
                    </div>
                </div>
            </div>

            @include('admin.components.seo-fields', [
                'viMeta' => $vi,
                'enMeta' => $en,
                'imageOg' => $news->image_og ?? '',
                'fallbackTitle' => $vi->name ?? '',
                'fallbackDescription' => $vi->intro ?? '',
            ])

            <div style="display: flex; gap: 1.5rem; margin-top: 1rem; flex-wrap:wrap;">
                <label>
                    <input type="hidden" name="tinhot" value="0">
                    <input type="checkbox" name="tinhot" value="1" {{ (int) old('tinhot', $news->tinhot) === 1 ? 'checked' : '' }}>
                    🔥 Đánh dấu là Tin Hot nổi bật
                </label>
                <label>
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" {{ (int) old('status', $news->status) === 1 ? 'checked' : '' }}>
                    Xuất bản bài viết (bỏ chọn để lưu bản nháp)
                </label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
