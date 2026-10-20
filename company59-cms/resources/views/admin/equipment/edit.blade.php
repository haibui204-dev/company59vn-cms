@extends('admin.layouts.admin')
@section('title', 'Sửa Thiết Bị Cơ Giới')
@section('page_title', 'Chỉnh Sửa Thông Tin Thiết Bị / Máy Móc')

@section('content')
@php
    $vi = $equipment->descriptions->firstWhere('language_id', 1);
    $en = $equipment->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Thiết Bị #{{ $equipment->equipment_id }}</h3>
        <a href="{{ route('admin.equipment.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.equipment.update', $equipment->equipment_id) }}" method="POST">
            @csrf @method('PUT')
            @include('admin.components.image-uploader', [
                'fieldName' => 'image',
                'label' => 'Hình ảnh thiết bị / máy móc',
                'currentImage' => $equipment->image,
                'required' => true,
                'module' => 'equipment',
                'maxWidth' => 900,
                'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9 (hiển thị 210px cao trên card).'
            ])
            <div style="display: grid; grid-template-columns: repeat(3,1fr); gap: 1rem; margin-top: 0.75rem;">
                <div class="form-group">
                    <label class="form-label">Danh mục thiết bị</label>
                    <select name="category" class="form-control">
                        @foreach(['xe-cau' => 'Xe Cẩu', 'may-dao' => 'Máy Đào', 'xe-tai' => 'Xe Tải', 'may-dam' => 'Máy Đầm', 'thiet-bi-khac' => 'Thiết Bị Khác'] as $k => $v)
                            <option value="{{ $k }}" {{ $equipment->category == $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Số lượng</label><input type="number" name="quantity" class="form-control" value="{{ $equipment->quantity }}"></div>
                <div class="form-group"><label class="form-label">Xuất xứ</label><input type="text" name="origin" class="form-control" value="{{ $equipment->origin }}"></div>
                <div class="form-group"><label class="form-label">Tình trạng hoạt động</label><input type="text" name="operational_status" class="form-control" value="{{ $equipment->operational_status }}"></div>
                <div class="form-group"><label class="form-label">Thứ tự hiển thị</label><input type="number" name="sort_order" class="form-control" value="{{ $equipment->sort_order }}"></div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group"><label class="form-label">Tên thiết bị (VI)</label><input type="text" name="vi_name" class="form-control" value="{{ $vi->name ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Thông số kỹ thuật (VI)</label><textarea name="vi_specs" class="form-control" rows="4">{{ $vi->specs ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Mô tả (VI)</label><textarea name="vi_description" class="form-control" rows="3">{{ $vi->description ?? '' }}</textarea></div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group"><label class="form-label">Equipment Name (EN)</label><input type="text" name="en_name" class="form-control" value="{{ $en->name ?? '' }}"></div>
                    <div class="form-group"><label class="form-label">Technical Specs (EN)</label><textarea name="en_specs" class="form-control" rows="4">{{ $en->specs ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Description (EN)</label><textarea name="en_description" class="form-control" rows="3">{{ $en->description ?? '' }}</textarea></div>
                </div>
            </div>
            <label style="margin-top:1rem; display:block;"><input type="checkbox" name="status" value="1" {{ $equipment->status ? 'checked' : '' }}> Hiển thị thiết bị này</label>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
