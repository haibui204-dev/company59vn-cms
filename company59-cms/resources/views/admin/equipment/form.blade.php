@extends('admin.layouts.admin')

@section('title', 'Thêm Thiết Bị Mới')
@section('page_title', 'Thêm Xe Máy & Thiết Bị Thi Công Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Thiết Bị</h3>
        <a href="{{ route('admin.equipment.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.equipment.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Phân loại (Category)</label>
                    <input type="text" name="category" class="form-control" placeholder="Xe máy thi công đất / Cần trục" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Số lượng hiện có</label>
                    <input type="number" name="quantity" class="form-control" value="5">
                </div>
                <div class="form-group">
                    <label class="form-label">Xuất xứ Hãng sản xuất</label>
                    <input type="text" name="origin" class="form-control" placeholder="Nhật Bản (Komatsu) / Đức (Liebherr)">
                </div>
                <div class="form-group">
                    <label class="form-label">Tình trạng kỹ thuật</label>
                    <input type="text" name="operational_status" class="form-control" value="Hoạt động tốt 100%">
                </div>
            </div>

            @include('admin.components.image-uploader', [
                'fieldName' => 'image',
                'label' => 'Hình ảnh thiết bị / máy móc',
                'required' => true,
                'module' => 'equipment',
                'maxWidth' => 900,
                'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9 (hiển thị 210px cao trên card).'
            ])

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tên thiết bị (VI)</label>
                        <input type="text" name="vi_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Thông số kỹ thuật chính (VI)</label>
                        <textarea name="vi_specs" class="form-control" rows="3"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Equipment Name (EN)</label>
                        <input type="text" name="en_name" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Technical Specs (EN)</label>
                        <textarea name="en_specs" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">Thứ tự (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="0" style="width: 150px;">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" checked> Hiển thị thiết bị này</label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu Thiết Bị</button>
        </form>
    </div>
</div>
@endsection
