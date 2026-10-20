@extends('admin.layouts.admin')
@section('title', 'Sửa Báo Cáo Năng Lực PDF')
@section('page_title', 'Chỉnh Sửa Hồ Sơ Báo Cáo Năng Lực')

@section('content')
@php
    $vi = $report->descriptions->firstWhere('language_id', 1);
    $en = $report->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Báo Cáo #{{ $report->report_id }}</h3>
        <a href="{{ route('admin.capacity-reports.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.capacity-reports.update', $report->report_id) }}" method="POST">
            @csrf @method('PUT')
            <div style="display: grid; grid-template-columns: repeat(3,1fr); gap: 1rem;">
                <div class="form-group"><label class="form-label">Đường dẫn file PDF</label><input type="text" name="file_pdf" class="form-control" value="{{ $report->file_pdf }}"></div>
                <div class="form-group"><label class="form-label">Kích thước file (VD: 15 MB)</label><input type="text" name="file_size" class="form-control" value="{{ $report->file_size }}"></div>
                <div class="form-group"><label class="form-label">Phiên bản (VD: v2026.1)</label><input type="text" name="file_version" class="form-control" value="{{ $report->file_version }}"></div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Tiếng Việt</h4>
                    <div class="form-group"><label class="form-label">Tiêu đề tài liệu (VI)</label><input type="text" name="vi_title" class="form-control" value="{{ $vi->title ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Mô tả ngắn (VI)</label><textarea name="vi_description" class="form-control" rows="4">{{ $vi->description ?? '' }}</textarea></div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English</h4>
                    <div class="form-group"><label class="form-label">Document Title (EN)</label><input type="text" name="en_title" class="form-control" value="{{ $en->title ?? '' }}"></div>
                    <div class="form-group"><label class="form-label">Description (EN)</label><textarea name="en_description" class="form-control" rows="4">{{ $en->description ?? '' }}</textarea></div>
                </div>
            </div>
            <label style="margin-top:1rem; display:block;"><input type="checkbox" name="status" value="1" {{ $report->status ? 'checked' : '' }}> Hiển thị tài liệu này</label>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
