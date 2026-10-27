@extends('admin.layouts.admin')
@section('title', 'Sửa Dự Án Đầu Tư')
@section('page_title', 'Chỉnh Sửa Dự Án Đầu Tư')

@section('content')
@php
    $vi = $investment->descriptions->firstWhere('language_id', 1);
    $en = $investment->descriptions->firstWhere('language_id', 2);
    $galleryPaths = $investment->images->pluck('image')->toArray();
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Dự Án #{{ $investment->duandautu_id }}</h3>
        <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
            @include('admin.components.publish-state', ['status' => $investment->status])
            <a href="{{ route('admin.investments.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
        </div>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.investments.update', $investment->duandautu_id) }}" method="POST">
            @csrf @method('PUT')
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start; margin-bottom: 1rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Tổng vốn đầu tư</label>
                        <input type="text" name="total_capital" class="form-control" value="{{ $investment->total_capital }}" placeholder="1,200 Tỷ VNĐ">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Địa điểm dự án</label>
                        <input type="text" name="location" class="form-control" value="{{ $investment->location }}" placeholder="Hà Nội">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Diện tích quỹ đất</label>
                        <input type="text" name="land_area" class="form-control" value="{{ $investment->land_area }}" placeholder="15.5 Hécta">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Trạng thái dự án</label>
                        <select name="project_status" class="form-control">
                            @foreach(['Đang triển khai','Hoàn thành','Đang nghiên cứu'] as $s)
                                <option value="{{ $s }}" {{ $investment->project_status == $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh chính dự án đầu tư',
                        'currentImage' => $investment->image,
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
                'currentImage' => $galleryPaths,
                'isGallery' => true,
                'module' => 'investments',
                'maxWidth' => 900,
                'helpText' => 'Chọn nhiều ảnh cùng lúc cho carousel gallery dự án đầu tư.'
            ])

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group"><label class="form-label">Tên dự án (VI)</label><input type="text" name="vi_name" class="form-control" value="{{ $vi->name ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Giới thiệu ngắn (VI)</label><textarea name="vi_intro" class="form-control" rows="3">{{ $vi->intro ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Mô tả chi tiết (VI)</label><textarea name="vi_description" class="form-control" rows="5">{{ $vi->description ?? '' }}</textarea></div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group"><label class="form-label">Tên dự án (EN) <span style="color:#ef4444;">*</span></label><input type="text" name="en_name" class="form-control" value="{{ old('en_name', $en->name ?? '') }}" placeholder="Project name in English..." required></div>
                    <div class="form-group"><label class="form-label">Short Intro (EN)</label><textarea name="en_intro" class="form-control" rows="3">{{ old('en_intro', $en->intro ?? '') }}</textarea></div>
                    <div class="form-group"><label class="form-label">Full Description (EN)</label><textarea name="en_description" class="form-control" rows="5">{{ $en->description ?? '' }}</textarea></div>
                </div>
            </div>
            <label style="margin-top:1rem; display:block;">
                <input type="hidden" name="status" value="0">
                <input type="checkbox" name="status" value="1" {{ (int) old('status', $investment->status) === 1 ? 'checked' : '' }}>
                Xuất bản dự án này (bỏ chọn để lưu bản nháp)
            </label>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
