@extends('admin.layouts.admin')
@section('title', 'Sửa Đơn Vị Thành Viên')
@section('page_title', 'Chỉnh Sửa Đơn Vị Thành Viên / Chi Nhánh')

@section('content')
@php
    $vi = $subsidiary->descriptions->firstWhere('language_id', 1);
    $en = $subsidiary->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Đơn Vị #{{ $subsidiary->congtythanhvien_id }}</h3>
        <a href="{{ route('admin.subsidiaries.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.subsidiaries.update', $subsidiary->congtythanhvien_id) }}" method="POST">
            @csrf @method('PUT')
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'logo',
                        'label' => 'Logo đơn vị thành viên',
                        'currentImage' => $subsidiary->logo,
                        'required' => true,
                        'module' => 'subsidiaries',
                        'maxWidth' => 400,
                        'helpText' => 'Logo nền trong/trắng, hiển thị 60px chiều cao (contain). PNG nền trong lý tưởng.'
                    ])
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh đại diện / banner',
                        'currentImage' => $subsidiary->image,
                        'required' => false,
                        'module' => 'subsidiaries',
                        'maxWidth' => 900,
                        'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9.'
                    ])
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(3,1fr); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Khu vực</label>
                    <select name="region" class="form-control">
                        @foreach(['mien-bac'=>'Miền Bắc','mien-trung'=>'Miền Trung','mien-nam'=>'Miền Nam'] as $k=>$v)
                            <option value="{{ $k }}" {{ $subsidiary->region == $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Điện thoại</label><input type="text" name="phone" class="form-control" value="{{ $subsidiary->phone }}"></div>
                <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ $subsidiary->email }}"></div>
                <div class="form-group"><label class="form-label">Website</label><input type="text" name="website" class="form-control" value="{{ $subsidiary->website }}"></div>
                <div class="form-group"><label class="form-label">Địa chỉ</label><input type="text" name="address" class="form-control" value="{{ $subsidiary->address }}"></div>
                <div class="form-group"><label class="form-label">Năm thành lập</label><input type="number" name="established_year" class="form-control" value="{{ $subsidiary->established_year }}"></div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group"><label class="form-label">Tên đơn vị (VI)</label><input type="text" name="vi_name" class="form-control" value="{{ $vi->name ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Giới thiệu ngắn (VI)</label><textarea name="vi_intro" class="form-control" rows="3">{{ $vi->short_intro ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Mô tả chi tiết (VI)</label><textarea name="vi_description" class="form-control" rows="4">{{ $vi->description ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Các dự án tiêu biểu (VI)</label><textarea name="vi_key_projects" class="form-control" rows="3">{{ $vi->key_projects ?? '' }}</textarea></div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group"><label class="form-label">Company Name (EN)</label><input type="text" name="en_name" class="form-control" value="{{ $en->name ?? '' }}"></div>
                    <div class="form-group"><label class="form-label">Short Intro (EN)</label><textarea name="en_intro" class="form-control" rows="3">{{ $en->short_intro ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Full Description (EN)</label><textarea name="en_description" class="form-control" rows="4">{{ $en->description ?? '' }}</textarea></div>
                    <div class="form-group"><label class="form-label">Key Projects (EN)</label><textarea name="en_key_projects" class="form-control" rows="3">{{ $en->key_projects ?? '' }}</textarea></div>
                </div>
            </div>
            <label style="margin-top:1rem; display:block;"><input type="checkbox" name="status" value="1" {{ $subsidiary->status ? 'checked' : '' }}> Hiển thị đơn vị này</label>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
