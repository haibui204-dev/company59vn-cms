@extends('admin.layouts.admin')
@section('title', 'Sửa Công Trình Xây Dựng')
@section('page_title', 'Chỉnh Sửa Công Trình Xây Dựng')

@section('content')
@php
    $vi = $project->descriptions->firstWhere('language_id', 1);
    $en = $project->descriptions->firstWhere('language_id', 2);
    $galleryPaths = $project->images->pluck('image')->toArray();
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Công Trình #{{ $project->congtrinhxaydung_id }}</h3>
        <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
            @include('admin.components.publish-state', [
                'status' => $project->status,
                'previewUrl' => route('admin.previews.projects', $project->congtrinhxaydung_id),
            ])
            <a href="{{ route('admin.projects.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
        </div>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.projects.update', $project->congtrinhxaydung_id) }}" method="POST">
            @csrf @method('PUT')
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Danh mục công trình <span style="color:#ef4444;">*</span></label>
                    <select name="category_id" class="form-control" required>
                        <option value="">-- Chọn danh mục công trình --</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->category_id }}" {{ (old('category_id', $project->category_id) == $c->category_id) ? 'selected' : '' }}>
                                {{ $c->description(1)->name ?? ($c->slug ?? 'Danh mục #' . $c->category_id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh chính công trình',
                        'currentImage' => $project->image,
                        'required' => true,
                        'module' => 'projects',
                        'maxWidth' => 900,
                        'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9 (hiển thị 220px cao trên card).'
                    ])
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(3,1fr); gap: 1rem; margin-top: 0.75rem;">
                <div class="form-group"><label class="form-label">Chủ đầu tư</label><input type="text" name="investor" class="form-control" value="{{ $project->investor }}"></div>
                <div class="form-group"><label class="form-label">Địa điểm</label><input type="text" name="location" class="form-control" value="{{ $project->location }}"></div>
                <div class="form-group"><label class="form-label">Quy mô</label><input type="text" name="scale" class="form-control" value="{{ $project->scale }}"></div>
                <div class="form-group"><label class="form-label">Thời gian thi công</label><input type="text" name="execution_time" class="form-control" value="{{ $project->execution_time }}"></div>
                <div class="form-group"><label class="form-label">Vai trò</label><input type="text" name="role" class="form-control" value="{{ $project->role }}"></div>
            </div>

            @include('admin.components.image-uploader', [
                'fieldName' => 'gallery_images',
                'label' => 'Bộ sưu tập ảnh thư viện dự án (Gallery)',
                'currentImage' => $galleryPaths,
                'isGallery' => true,
                'module' => 'projects',
                'maxWidth' => 900,
                'helpText' => 'Chọn nhiều ảnh cùng lúc cho carousel gallery dự án.'
            ])
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group"><label class="form-label">Tên công trình (VI)</label><input type="text" name="vi_name" class="form-control" value="{{ $vi->name ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Giới thiệu ngắn (VI)</label><textarea name="vi_intro" class="form-control" rows="3">{{ $vi->intro ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Mô tả chi tiết (VI)</label><textarea name="vi_description" class="form-control" rows="5">{{ $vi->description ?? '' }}</textarea></div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group"><label class="form-label">Tên công trình (EN) <span style="color:#ef4444;">*</span></label><input type="text" name="en_name" class="form-control" value="{{ old('en_name', $en->name ?? '') }}" placeholder="Project name in English..." required></div>
                    <div class="form-group"><label class="form-label">Short Intro (EN)</label><textarea name="en_intro" class="form-control" rows="3">{{ old('en_intro', $en->intro ?? '') }}</textarea></div>
                    <div class="form-group"><label class="form-label">Full Description (EN)</label><textarea name="en_description" class="form-control" rows="5">{{ old('en_description', $en->description ?? '') }}</textarea></div>
                </div>
            </div>

            @include('admin.components.seo-fields', [
                'viMeta' => $vi,
                'enMeta' => $en,
                'imageOg' => $project->image_og ?? '',
                'fallbackTitle' => $vi->name ?? '',
                'fallbackDescription' => $vi->intro ?? '',
            ])

            <div style="display: flex; gap: 1.5rem; margin-top: 1rem; flex-wrap:wrap;">
                <label>
                    <input type="hidden" name="noibat" value="0">
                    <input type="checkbox" name="noibat" value="1" {{ (int) old('noibat', $project->noibat) === 1 ? 'checked' : '' }}>
                    ⭐ Công trình nổi bật (Hiển thị trang chủ)
                </label>
                <label>
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" {{ (int) old('status', $project->status) === 1 ? 'checked' : '' }}>
                    Xuất bản công trình (bỏ chọn để lưu bản nháp)
                </label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
