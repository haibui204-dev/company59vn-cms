@extends('admin.layouts.admin')

@section('title', 'Thêm Thành Viên Lãnh Đạo Mới')
@section('page_title', 'Thêm Thành Viên Ban Lãnh Đạo Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Thành Viên Lãnh Đạo</h3>
        <a href="{{ route('admin.leadership.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.leadership.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; align-items: start;">
                <div>
                    <div class="form-group">
                        <label class="form-label">Phân loại cấp bậc lãnh đạo <span style="color:#ef4444;">*</span></label>
                        <select name="leadership_group" class="form-control" required style="font-weight: 600;">
                            <option value="board" {{ old('leadership_group') == 'board' ? 'selected' : '' }}>⭐ Ban Lãnh đạo & Ban Giám đốc (Board of Directors)</option>
                            <option value="department_heads" {{ old('leadership_group') == 'department_heads' ? 'selected' : '' }}>🏢 Chỉ huy các Phòng ban chức năng (Department Heads)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cấp bậc quân hàm (Military Rank)</label>
                        <input type="text" name="military_rank" class="form-control" placeholder="Đại tá / Thượng tá / Thiếu tá" value="{{ old('military_rank') }}">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.75rem;">
                        <div class="form-group">
                            <label class="form-label">Số dự án</label>
                            <input type="number" name="projects_count" class="form-control" value="{{ old('projects_count', 30) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Số năm KN</label>
                            <input type="number" name="experience_years" class="form-control" value="{{ old('experience_years', 20) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Thứ tự</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}">
                        </div>
                    </div>
                </div>

                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'avatar',
                        'label' => 'Ảnh chân dung đại diện (Avatar)',
                        'required' => true,
                        'module' => 'leadership',
                        'maxWidth' => 480,
                        'helpText' => 'Tỷ lệ tối ưu: 3:4 dọc (ảnh chân dung). Hiển thị 280px chiều cao.'
                    ])
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Họ và tên</label>
                        <input type="text" name="vi_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Chức vụ</label>
                        <input type="text" name="vi_role" class="form-control" placeholder="Chủ Tịch Hội Đồng Thành Viên / Tổng Giám Đốc" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tóm tắt tiểu sử & Quá trình công tác</label>
                        <textarea name="vi_bio" class="form-control" rows="4"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Full Name (EN) <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="en_name" class="form-control" value="{{ old('en_name') }}" placeholder="Full Name in English..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Position / Role (EN) <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="en_role" class="form-control" value="{{ old('en_role') }}" placeholder="Chairman of the Member Board / General Director" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Biography Summary (EN)</label>
                        <textarea name="en_bio" class="form-control" rows="4">{{ old('en_bio') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">Thứ tự hiển thị (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="0" style="width: 150px;">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" checked> Hiển thị thành viên này</label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu Lãnh Đạo</button>
        </form>
    </div>
</div>
@endsection
