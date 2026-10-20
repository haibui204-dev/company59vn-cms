@extends('admin.layouts.admin')
@section('title', 'Sửa Tin Tuyển Dụng')
@section('page_title', 'Chỉnh Sửa Tin Tuyển Dụng')

@section('content')
@php
    $vi = $job->descriptions->firstWhere('language_id', 1);
    $en = $job->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Tin Tuyển Dụng #{{ $job->recruitment_id }}</h3>
        <a href="{{ route('admin.recruitment.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.recruitment.update', $job->recruitment_id) }}" method="POST">
            @csrf @method('PUT')
            <div style="display: grid; grid-template-columns: repeat(3,1fr); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Khu vực / Địa điểm làm việc</label>
                    <input type="text" name="work_location" class="form-control" value="{{ $job->work_location }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Mức lương / Thu nhập</label>
                    <input type="text" name="salary_range" class="form-control" value="{{ $job->salary_range }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Số lượng tuyển</label>
                    <input type="number" name="quantity" class="form-control" value="{{ $job->quantity }}" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Hạn nộp hồ sơ</label>
                    <input type="date" name="deadline" class="form-control" value="{{ $job->deadline }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Thứ tự hiển thị</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ $job->sort_order }}">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1.5rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề vị trí (VI) <span style="color:red;">*</span></label>
                        <input type="text" name="vi_title" class="form-control" value="{{ $vi->title ?? '' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phòng ban / Bộ phận (VI)</label>
                        <input type="text" name="vi_department" class="form-control" value="{{ $vi->department ?? '' }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Yêu cầu ứng viên (VI)</label>
                        <textarea name="vi_requirements" class="form-control" rows="5">{{ $vi->requirements ?? '' }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Quyền lợi & Đãi ngộ (VI)</label>
                        <textarea name="vi_benefits" class="form-control" rows="4">{{ $vi->benefits ?? '' }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mô tả công việc chi tiết (VI)</label>
                        <textarea name="vi_description" class="form-control" rows="6">{{ $vi->description ?? '' }}</textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Job Title (EN) <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="en_title" class="form-control" value="{{ old('en_title', $en->title ?? '') }}" placeholder="Military Construction Engineer" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Department (EN)</label>
                        <input type="text" name="en_department" class="form-control" value="{{ $en->department ?? '' }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Candidate Requirements (EN)</label>
                        <textarea name="en_requirements" class="form-control" rows="5">{{ $en->requirements ?? '' }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Benefits & Compensation (EN)</label>
                        <textarea name="en_benefits" class="form-control" rows="4">{{ $en->benefits ?? '' }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Job Description (EN)</label>
                        <textarea name="en_description" class="form-control" rows="6">{{ $en->description ?? '' }}</textarea>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 1.5rem; margin-top: 1rem;">
                <label><input type="checkbox" name="status" value="1" {{ $job->status ? 'checked' : '' }}> Hiển thị tin tuyển dụng này</label>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
