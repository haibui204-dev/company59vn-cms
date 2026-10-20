@extends('admin.layouts.admin')

@section('title', 'Thêm Danh Mục Mới')
@section('page_title', 'Tạo Danh Mục Mới')

@section('content')
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h3 class="card-title"><i class="fa-solid fa-folder-plus"></i> Tạo Mới Danh Mục Phân Loại</h3>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-primary">
            <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
        </a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.categories.store') }}" method="POST">
            @csrf
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-bottom: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">Loại Module <span style="color: #ef4444;">*</span></label>
                    <select name="module_type" class="form-control" required style="font-weight: 600;">
                        @foreach($moduleTypes as $mKey => $mLabel)
                            <option value="{{ $mKey }}" {{ old('module_type') === $mKey ? 'selected' : '' }}>
                                {{ $mLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Đường dẫn SEO (Slug)</label>
                    <input type="text" name="slug" id="slugInput" class="form-control" value="{{ old('slug') }}" placeholder="Tự động tạo từ tên tiếng Việt...">
                    <small style="color: #64748b; font-size: 0.75rem;">Ví dụ: cong-trinh-dan-dung, tin-tuc-su-kien</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Thứ tự hiển thị (Sort Order)</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 1) }}" min="0">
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
                        <input type="text" name="vi_name" id="viNameInput" class="form-control" value="{{ old('vi_name') }}" placeholder="Nhập tên danh mục..." required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Mô tả tóm tắt (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="3" placeholder="Mô tả ngắn gọn về danh mục...">{{ old('vi_description') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Title SEO (VI)</label>
                        <input type="text" name="vi_meta_title" class="form-control" value="{{ old('vi_meta_title') }}" placeholder="Tiêu đề SEO...">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Description SEO (VI)</label>
                        <textarea name="vi_meta_description" class="form-control" rows="2" placeholder="Mô tả SEO...">{{ old('vi_meta_description') }}</textarea>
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
                        <input type="text" name="en_name" class="form-control" value="{{ old('en_name') }}" placeholder="Enter category name in English...">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description (EN)</label>
                        <textarea name="en_description" class="form-control" rows="3" placeholder="Short description in English...">{{ old('en_description') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Title SEO (EN)</label>
                        <input type="text" name="en_meta_title" class="form-control" value="{{ old('en_meta_title') }}" placeholder="SEO Title...">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Description SEO (EN)</label>
                        <textarea name="en_meta_description" class="form-control" rows="2" placeholder="SEO Description...">{{ old('en_meta_description') }}</textarea>
                    </div>
                </div>
            </div>

            <div style="background: #ffffff; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; display: flex; align-items: center;">
                <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; cursor: pointer; color: var(--text-dark);">
                    <input type="checkbox" name="status" value="1" checked style="width: 18px; height: 18px;">
                    <span>Kích hoạt hiển thị công khai trên website</span>
                </label>
            </div>

            <div style="display: flex; gap: 0.75rem;">
                <button type="submit" class="btn btn-success" style="padding: 0.65rem 1.75rem; font-size: 0.95rem;">
                    <i class="fa-solid fa-save"></i> Lưu Danh Mục Mới
                </button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary" style="padding: 0.65rem 1.25rem;">
                    Hủy bỏ
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
