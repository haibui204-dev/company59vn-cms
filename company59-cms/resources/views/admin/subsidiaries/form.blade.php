@extends('admin.layouts.admin')

@section('title', 'Thêm Đơn Vị Thành Viên Mới')
@section('page_title', 'Thêm Chi Nhánh / Xí Nghiệp Thành Viên Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Đơn Vị Thành Viên</h3>
        <a href="{{ route('admin.subsidiaries.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.subsidiaries.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Khu vực (Region)</label>
                    <select name="region" class="form-control">
                        <option value="mien-bac">Miền Bắc</option>
                        <option value="mien-trung">Miền Trung</option>
                        <option value="mien-nam">Miền Nam</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" placeholder="(024) 3845 5959">
                </div>
                <div class="form-group">
                    <label class="form-label">Email liên hệ</label>
                    <input type="email" name="email" class="form-control" placeholder="hanoi@company59.vn">
                </div>
                <div class="form-group">
                    <label class="form-label">Website</label>
                    <input type="text" name="website" class="form-control" value="https://company59.vn">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Địa chỉ trụ sở đơn vị</label>
                    <input type="text" name="address" class="form-control" placeholder="Số 59, Lý Nam Đế, Hoàn Kiếm, Hà Nội">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'logo',
                        'label' => 'Logo đơn vị thành viên',
                        'required' => true,
                        'module' => 'subsidiaries',
                        'maxWidth' => 400,
                        'helpText' => 'Logo nền trong/trắng, hiển thị 60px chiều cao (contain). PNG nền trong lý tưởng.'
                    ])
                </div>
                <div>
                    @include('admin.components.image-uploader', [
                        'fieldName' => 'image',
                        'label' => 'Hình ảnh trụ sở / đại diện',
                        'required' => false,
                        'module' => 'subsidiaries',
                        'maxWidth' => 900,
                        'helpText' => 'Tỷ lệ tối ưu: 4:3 hoặc 16:9.'
                    ])
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Tên Đơn vị (VI)</label>
                        <input type="text" name="vi_name" class="form-control" placeholder="Chi Nhánh Hà Nội" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Giới thiệu ngắn (VI)</label>
                        <textarea name="vi_intro" class="form-control" rows="4"></textarea>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Unit Name (EN)</label>
                        <input type="text" name="en_name" class="form-control" placeholder="Hanoi Branch (HQ)">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Short Intro (EN)</label>
                        <textarea name="en_intro" class="form-control" rows="4"></textarea>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">Thứ tự (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="0" style="width: 150px;">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" checked> Hiển thị đơn vị này</label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu Đơn Vị</button>
        </form>
    </div>
</div>
@endsection
