@extends('admin.layouts.admin')

@section('title', 'Thêm Công Trình Mới')
@section('page_title', 'Thêm Công Trình Xây Dựng Mới (Bao gồm Gallery Ảnh)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Công Trình Xây Dựng</h3>
        <a href="{{ route('admin.projects.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.projects.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Danh mục công trình <span style="color:#ef4444;">*</span></label>
                    <select name="category_id" class="form-control" required>
                        <option value="">-- Chọn danh mục công trình --</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->category_id }}" {{ old('category_id') == $c->category_id ? 'selected' : '' }}>
                                {{ $c->description(1)->name ?? ($c->slug ?? 'Danh mục #' . $c->category_id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Chủ đầu tư (Investor)</label>
                    <input type="text" name="investor" class="form-control" placeholder="Bộ Quốc Phòng">
                </div>
                <div class="form-group">
                    <label class="form-label">Địa điểm thi công</label>
                    <input type="text" name="location" class="form-control" placeholder="Ba Đình, Hà Nội">
                </div>
                <div class="form-group">
                    <label class="form-label">Quy mô công trình</label>
                    <input type="text" name="scale" class="form-control" placeholder="45,000 m² sàn">
                </div>
                <div class="form-group">
                    <label class="form-label">Thời gian thi công</label>
                    <input type="text" name="execution_time" class="form-control" placeholder="18 Tháng">
                </div>
                <div class="form-group">
                    <label class="form-label">Vai trò nhà thầu</label>
                    <input type="text" name="role" class="form-control" placeholder="Tổng thầu EPC / Thi công chính">
                </div>
            </div>

            @include('admin.components.image-uploader', [
                'fieldName' => 'image',
                'label' => 'Hình ảnh đại diện công trình',
                'required' => true,
                'module' => 'projects',
                'maxWidth' => 900,
                'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9 (hiển thị 220px cao trên card 3 cột).'
            ])

            @include('admin.components.image-uploader', [
                'fieldName' => 'gallery_images',
                'label' => 'Bộ sưu tập ảnh thư viện dự án (Gallery)',
                'isGallery' => true,
                'module' => 'projects',
                'maxWidth' => 900,
                'helpText' => 'Chọn nhiều ảnh cùng lúc cho carousel gallery dự án.'
            ])

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tên Công trình (VI)</label>
                        <input type="text" name="vi_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mô tả tóm tắt (VI)</label>
                        <textarea name="vi_intro" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nội dung chi tiết (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="5"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Tên Công trình (EN) <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="en_name" class="form-control" value="{{ old('en_name') }}" placeholder="Project name in English..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Short Summary (EN)</label>
                        <textarea name="en_intro" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Detailed Content (EN)</label>
                        <textarea name="en_description" class="form-control" rows="5"></textarea>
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
                    <input type="hidden" name="noibat" value="0">
                    <input type="checkbox" name="noibat" value="1" {{ (int) old('noibat', 1) === 1 ? 'checked' : '' }}>
                    ⭐ Đánh dấu là Công trình Nổi bật (Hiển thị Trang chủ)
                </label>
                <label>
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" {{ (int) old('status', 1) === 1 ? 'checked' : '' }}>
                    Xuất bản ngay (bỏ chọn để lưu bản nháp)
                </label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Công Trình</button>
        </form>
    </div>
</div>
@endsection
