@extends('admin.layouts.admin')

@section('title', 'Viết Bài Tin Tức Mới')
@section('page_title', 'Tạo Bài Viết Tin Tức / Sự Kiện Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Bài Viết</h3>
        <a href="{{ route('admin.news.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.news.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Danh mục tin tức <span style="color:#ef4444;">*</span></label>
                    <select name="category_id" class="form-control" required>
                        <option value="">-- Chọn danh mục tin tức --</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->category_id }}" {{ old('category_id') == $c->category_id ? 'selected' : '' }}>
                                {{ $c->description(1)->name ?? ($c->slug ?? 'Danh mục #' . $c->category_id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh minh họa bài viết',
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
                        <input type="text" name="vi_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tóm tắt ngắn (VI)</label>
                        <textarea name="vi_intro" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nội dung chi tiết (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="6"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề bài viết (EN) <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="en_name" class="form-control" value="{{ old('en_name') }}" placeholder="Article title in English..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Short Summary (EN)</label>
                        <textarea name="en_intro" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Full Content (EN)</label>
                        <textarea name="en_description" class="form-control" rows="6"></textarea>
                    </div>
                </div>
            </div>

            @include('admin.components.seo-fields', [
                'viMeta' => null,
                'enMeta' => null,
                'imageOg' => '',
                'fallbackTitle' => old('vi_name', ''),
                'fallbackDescription' => old('vi_intro', ''),
            ])

            <div style="display: flex; gap: 1.5rem; margin-top: 1rem; flex-wrap:wrap;">
                <label>
                    <input type="hidden" name="tinhot" value="0">
                    <input type="checkbox" name="tinhot" value="1" {{ (int) old('tinhot', 0) === 1 ? 'checked' : '' }}>
                    🔥 Đánh dấu là Tin Hot nổi bật
                </label>
                <label>
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" {{ (int) old('status', 1) === 1 ? 'checked' : '' }}>
                    Xuất bản ngay (bỏ chọn để lưu bản nháp)
                </label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Đăng Bài Viết</button>
        </form>
    </div>
</div>
@endsection
