@extends('admin.layouts.admin')

@section('title', 'Thêm Dự Án Đầu Tư Mới')
@section('page_title', 'Thêm Dự Án Đầu Tư Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Dự Án Đầu Tư</h3>
        <a href="{{ route('admin.investments.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.investments.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start; margin-bottom: 1rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Tổng vốn đầu tư</label>
                        <input type="text" name="total_capital" class="form-control" placeholder="1,200 Tỷ VNĐ" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Địa điểm dự án</label>
                        <input type="text" name="location" class="form-control" placeholder="Hà Nội / Bắc Ninh">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Diện tích quỹ đất</label>
                        <input type="text" name="land_area" class="form-control" placeholder="15.5 Hécta">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Trạng thái tiến độ</label>
                        <select name="project_status" class="form-control">
                            <option value="Đang triển khai" selected>Đang triển khai</option>
                            <option value="Hoàn thành">Hoàn thành</option>
                            <option value="Đang nghiên cứu">Đang nghiên cứu</option>
                        </select>
                    </div>
                </div>

                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh chính dự án đầu tư',
                        'required' => true,
                        'module' => 'investments',
                        'maxWidth' => 900,
                        'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9 (hiển thị 220px cao trên card).'
                    ])
                </div>
            </div>

            @include('admin.components.image-uploader', [
                'fieldName' => 'gallery_images',
                'label' => 'Bộ sưu tập ảnh thư viện dự án (Gallery)',
                'isGallery' => true,
                'module' => 'investments',
                'maxWidth' => 900,
                'helpText' => 'Chọn nhiều ảnh cùng lúc cho carousel gallery dự án đầu tư.'
            ])

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tên Dự án (VI)</label>
                        <input type="text" name="vi_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mô tả tóm tắt (VI)</label>
                        <textarea name="vi_intro" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Chi tiết dự án (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="4"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Tên Dự án (EN) <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="en_name" class="form-control" value="{{ old('en_name') }}" placeholder="Project name in English..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Short Summary (EN)</label>
                        <textarea name="en_intro" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Detailed Info (EN)</label>
                        <textarea name="en_description" class="form-control" rows="4"></textarea>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">Thứ tự (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="0" style="width: 150px;">
            </div>
            <div class="form-group">
                <label>
                    <input type="hidden" name="status" value="0">
                    <input type="checkbox" name="status" value="1" {{ (int) old('status', 1) === 1 ? 'checked' : '' }}>
                    Xuất bản ngay (bỏ chọn để lưu bản nháp)
                </label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu Dự Án Đầu Tư</button>
        </form>
    </div>
</div>
@endsection
