@extends('admin.layouts.admin')

@section('title', 'Thêm Báo Cáo Năng Lực PDF')
@section('page_title', 'Thêm File PDF Báo Cáo Năng Lực Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Tài Liệu PDF Mới</h3>
        <a href="{{ route('admin.capacity-reports.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.capacity-reports.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Đường dẫn File PDF (PDF Path / URL)</label>
                    <input type="text" name="file_pdf" class="form-control" placeholder="pdf/ho-so-nang-luc-2026.pdf" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Dung lượng File</label>
                    <input type="text" name="file_size" class="form-control" value="18.5 MB">
                </div>
                <div class="form-group">
                    <label class="form-label">Phiên bản (Version)</label>
                    <input type="text" name="file_version" class="form-control" value="v2026.1">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề tài liệu (VI)</label>
                        <input type="text" name="vi_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mô tả tài liệu (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Document Title (EN)</label>
                        <input type="text" name="en_title" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Document Description (EN)</label>
                        <textarea name="en_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">Thứ tự (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="0" style="width: 150px;">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" checked> Cho phép tải về</label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu File PDF</button>
        </form>
    </div>
</div>
@endsection
