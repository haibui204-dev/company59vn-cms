@extends('admin.layouts.admin')

@section('title', 'Quản Lý Giới Thiệu Công Ty')
@section('page_title', 'Quản Lý Nội Dung Giới Thiệu Công Ty (About Page)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-address-card"></i> Thông Tin Tổng Quan Công Ty 59</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.gioithieu.update') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image_chutich',
                        'label' => 'Hình ảnh Chủ tịch / Lãnh đạo',
                        'currentImage' => $gioithieu->image_chutich ?? '',
                        'required' => false,
                        'module' => 'about',
                        'maxWidth' => 800
                    ])
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image_home',
                        'label' => 'Hình ảnh Banner Giới thiệu Trang chủ',
                        'currentImage' => $gioithieu->image_home ?? '',
                        'required' => false,
                        'module' => 'about',
                        'maxWidth' => 1920
                    ])
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Tiêu đề Trang Giới Thiệu (Tiếng Việt)</label>
                <input type="text" name="vi_name" class="form-control" value="{{ $gioithieu?->description(1)?->name ?? 'Tổng Quan Công Ty TNHH MTV 59 - Bộ Quốc Phòng' }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nội dung chi tiết Giới thiệu (Tiếng Việt)</label>
                <textarea name="vi_description" class="form-control" rows="6" required>{{ $gioithieu?->description(1)?->description ?? '' }}</textarea>
            </div>

            <hr style="margin: 1.5rem 0;">

            <div class="form-group">
                <label class="form-label">About Title (English)</label>
                <input type="text" name="en_name" class="form-control" value="{{ $gioithieu?->description(2)?->name ?? 'Company Overview - Company 59 (MOD)' }}">
            </div>
            <div class="form-group">
                <label class="form-label">About Content (English)</label>
                <textarea name="en_description" class="form-control" rows="6">{{ $gioithieu?->description(2)?->description ?? '' }}</textarea>
            </div>

            <div class="form-group">
                <label><input type="checkbox" name="ishome" value="1" {{ ($gioithieu?->ishome ?? 1) ? 'checked' : '' }}> Hiển thị trên Trang chủ</label>
            </div>

            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Lưu Nội Dung Giới Thiệu</button>
        </form>
    </div>
</div>
@endsection
