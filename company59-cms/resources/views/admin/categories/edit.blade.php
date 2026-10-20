@extends('admin.layouts.admin')

@section('title', 'Sửa Danh Mục')
@section('page_title', 'Chỉnh Sửa Danh Mục Nội Dung')

@section('content')
@php
    $vi = $category->descriptions->firstWhere('language_id', 1);
    $en = $category->descriptions->firstWhere('language_id', 2);
@endphp

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Chỉnh Sửa Danh Mục #{{ $category->category_id }} - {{ $vi->name ?? $category->slug }}</h3>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-primary">
            <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
        </a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.categories.update', $category->category_id) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-bottom: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">Loại Module <span style="color: #ef4444;">*</span></label>
                    <select name="module_type" class="form-control" required style="font-weight: 600;">
                        @foreach($moduleTypes as $mKey => $mLabel)
                            <option value="{{ $mKey }}" {{ (old('module_type', $category->module_type) === $mKey) ? 'selected' : '' }}>
                                {{ $mLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Đường dẫn SEO (Slug)</label>
                    <input type="text" name="slug" class="form-control" value="{{ old('slug', $category->slug) }}">
                    <small style="color: #64748b; font-size: 0.75rem;">Ví dụ: cong-trinh-dan-dung, tin-tuc-su-kien</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Thứ tự hiển thị (Sort Order)</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $category->sort_order) }}" min="0">
                </div>
            </div>

            <!-- Bilingual Content Cards -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                <!-- VIETNAMESE TAB -->
                <div style="background: #f8fafc; padding: 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0; border-top: 3px solid #0284c7;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                        <span style="font-size: 1.2rem;">🇻🇳</span>
                        <h4 style="color: var(--blue-primary); font-size: 1rem; font-weight: 700; margin: 0;">Nội Dung Tiếng Việt</h4>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tên Danh Mục (VI) <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="vi_name" class="form-control" value="{{ old('vi_name', $vi->name ?? '') }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Mô tả tóm tắt (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="3">{{ old('vi_description', $vi->description ?? '') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Title SEO (VI)</label>
                        <input type="text" name="vi_meta_title" class="form-control" value="{{ old('vi_meta_title', $vi->meta_title ?? '') }}">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Description SEO (VI)</label>
                        <textarea name="vi_meta_description" class="form-control" rows="2">{{ old('vi_meta_description', $vi->meta_description ?? '') }}</textarea>
                    </div>
                </div>

                <!-- ENGLISH TAB -->
                <div style="background: #f8fafc; padding: 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                        <span style="font-size: 1.2rem;">🇬🇧</span>
                        <h4 style="color: var(--blue-primary); font-size: 1rem; font-weight: 700; margin: 0;">English Content</h4>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Category Name (EN)</label>
                        <input type="text" name="en_name" class="form-control" value="{{ old('en_name', $en->name ?? '') }}">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description (EN)</label>
                        <textarea name="en_description" class="form-control" rows="3">{{ old('en_description', $en->description ?? '') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Title SEO (EN)</label>
                        <input type="text" name="en_meta_title" class="form-control" value="{{ old('en_meta_title', $en->meta_title ?? '') }}">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Description SEO (EN)</label>
                        <textarea name="en_meta_description" class="form-control" rows="2">{{ old('en_meta_description', $en->meta_description ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div style="background: #ffffff; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; display: flex; align-items: center;">
                <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; cursor: pointer; color: var(--text-dark);">
                    <input type="checkbox" name="status" value="1" {{ old('status', $category->status) ? 'checked' : '' }} style="width: 18px; height: 18px;">
                    <span>Kích hoạt hiển thị công khai trên website</span>
                </label>
            </div>

            <div style="display: flex; gap: 0.75rem;">
                <button type="submit" class="btn btn-success" style="padding: 0.65rem 1.75rem; font-size: 0.95rem;">
                    <i class="fa-solid fa-save"></i> Cập Nhật Danh Mục
                </button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary" style="padding: 0.65rem 1.25rem;">
                    Hủy bỏ
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
