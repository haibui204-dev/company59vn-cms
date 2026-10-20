@extends('admin.layouts.admin')

@section('title', 'Thêm Mốc Lịch Sử Mới')
@section('page_title', 'Thêm Mốc Lịch Sử Truyền Thống Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Mốc Lịch Sử</h3>
        <a href="{{ route('admin.history.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.history.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Năm sự kiện (Year)</label>
                    <input type="number" name="year" class="form-control" placeholder="1977" required>
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh minh họa lịch sử',
                        'required' => false,
                        'module' => 'history',
                        'maxWidth' => 1920
                    ])
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề sự kiện (VI)</label>
                        <input type="text" name="vi_title" class="form-control" placeholder="Thành lập Đội Xây dựng 59" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tóm tắt nội dung (VI)</label>
                        <textarea name="vi_summary" class="form-control" rows="4"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Event Title (EN) <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="en_title" class="form-control" placeholder="Establishment of Construction Team 59" value="{{ old('en_title') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Event Summary (EN)</label>
                        <textarea name="en_summary" class="form-control" rows="4">{{ old('en_summary') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">Thứ tự hiển thị (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="0" style="width: 150px;">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" checked> Hiển thị mốc này</label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu Mốc Lịch Sử</button>
        </form>
    </div>
</div>
@endsection
