@extends('admin.layouts.admin')
@section('title', 'Sửa Thành Viên Ban Lãnh Đạo')
@section('page_title', 'Chỉnh Sửa Thông Tin Thành Viên Ban Lãnh Đạo')

@section('content')
@php
    $vi = $leader->descriptions->firstWhere('language_id', 1);
    $en = $leader->descriptions->firstWhere('language_id', 2);
@endphp
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-pencil"></i> Sửa Lãnh Đạo #{{ $leader->leadership_id }}</h3>
        <a href="{{ route('admin.leadership.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.leadership.update', $leader->leadership_id) }}" method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; align-items: start; margin-bottom: 1rem;">
                <div>
                    <div class="form-group">
                        <label class="form-label">Phân loại cấp bậc lãnh đạo <span style="color:#ef4444;">*</span></label>
                        <select name="leadership_group" class="form-control" required style="font-weight: 600;">
                            <option value="board" {{ old('leadership_group', $leader->leadership_group ?? 'board') == 'board' ? 'selected' : '' }}>⭐ Ban Lãnh đạo & Ban Giám đốc (Board of Directors)</option>
                            <option value="department_heads" {{ old('leadership_group', $leader->leadership_group) == 'department_heads' ? 'selected' : '' }}>🏢 Chỉ huy các Phòng ban chức năng (Department Heads)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cấp bậc quân hàm (Military Rank)</label>
                        <input type="text" name="military_rank" class="form-control" value="{{ old('military_rank', $leader->military_rank) }}" placeholder="Đại tá / Thượng tá">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 0.5rem;">
                        <div class="form-group"><label class="form-label">Số dự án</label><input type="number" name="projects_count" class="form-control" value="{{ old('projects_count', $leader->projects_count) }}"></div>
                        <div class="form-group"><label class="form-label">Năm KN</label><input type="number" name="experience_years" class="form-control" value="{{ old('experience_years', $leader->experience_years) }}"></div>
                        <div class="form-group"><label class="form-label">Danh hiệu</label><input type="number" name="awards_count" class="form-control" value="{{ old('awards_count', $leader->awards_count) }}"></div>
                        <div class="form-group"><label class="form-label">Thứ tự</label><input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $leader->sort_order) }}"></div>
                    </div>
                </div>

                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'avatar',
                        'label' => 'Ảnh chân dung đại diện (Avatar)',
                        'currentImage' => $leader->avatar,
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
                    <div class="form-group"><label class="form-label">Họ và tên (VI)</label><input type="text" name="vi_name" class="form-control" value="{{ $vi->name ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Chức vụ (VI)</label><input type="text" name="vi_role" class="form-control" value="{{ $vi->role ?? '' }}" required></div>
                    <div class="form-group"><label class="form-label">Tiểu sử (VI)</label><textarea name="vi_bio" class="form-control" rows="5">{{ $vi->bio ?? '' }}</textarea></div>
                </div>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0; border-top: 3px solid #e65100;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group"><label class="form-label">Full Name (EN) <span style="color:#ef4444;">*</span></label><input type="text" name="en_name" class="form-control" value="{{ old('en_name', $en->name ?? '') }}" placeholder="Full Name in English..." required></div>
                    <div class="form-group"><label class="form-label">Position / Role (EN) <span style="color:#ef4444;">*</span></label><input type="text" name="en_role" class="form-control" value="{{ old('en_role', $en->role ?? '') }}" placeholder="Position in English..." required></div>
                    <div class="form-group"><label class="form-label">Biography (EN)</label><textarea name="en_bio" class="form-control" rows="5">{{ old('en_bio', $en->bio ?? '') }}</textarea></div>
                </div>
            </div>
            <label style="margin-top:1rem; display:block;"><input type="checkbox" name="status" value="1" {{ $leader->status ? 'checked' : '' }}> Hiển thị thành viên này</label>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; padding: 0.75rem 2rem;"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection
