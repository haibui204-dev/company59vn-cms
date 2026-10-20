@extends('admin.layouts.admin')

@section('title', 'Thêm Slide Hero Mới')
@section('page_title', 'Thêm Slide Carousel Hero Mới')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-plus"></i> Tạo Slide Mới</h3>
        <a href="{{ route('admin.hero-slides.index') }}" class="btn btn-primary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.hero-slides.store') }}" method="POST">
            @csrf
            @include('admin.components.image-uploader', [
                'fieldName' => 'background_image',
                'label' => 'Hình nền Slide Hero (Background Image)',
                'required' => true,
                'module' => 'hero-slides',
                'maxWidth' => 2560,
                'helpText' => 'Hình nền toàn màn hình (2K). Khuyến nghị tỷ lệ 16:9 hoặc 21:9.'
            ])

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                <!-- VI TAB -->
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-flag"></i> Nội Dung Tiếng Việt</h4>
                    <div class="form-group">
                        <label class="form-label">Badge 1 Text & Icon Class</label>
                        <input type="text" name="vi_b1" class="form-control" placeholder="Biểu Tượng Thời Đại" style="margin-bottom:0.3rem;">
                        <input type="text" name="b1_icon" class="form-control" placeholder="fa-solid fa-shield-halved">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Badge 2 Text & Icon Class</label>
                        <input type="text" name="vi_b2" class="form-control" placeholder="Đơn Vị Thi Công BQP" style="margin-bottom:0.3rem;">
                        <input type="text" name="b2_icon" class="form-control" placeholder="fa-solid fa-medal">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tiêu đề Hero H1 (Cho phép HTML &lt;br&gt; &lt;span&gt;)</label>
                        <textarea name="vi_title" class="form-control" rows="3" required>AN TOÀN<br>HIỆU QUẢ<br><span>TỪNG BƯỚC PHÁT TRIỂN VỮNG CHẮC</span></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mô tả phụ (Description)</label>
                        <input type="text" name="vi_desc" class="form-control" placeholder="Tiên phong thi công Sở chỉ huy & Công trình Quốc phòng">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nút 1 Label & Icon Class</label>
                        <input type="text" name="vi_btn1" class="form-control" placeholder="Xem Drone & Timelapse" style="margin-bottom:0.3rem;">
                        <input type="text" name="btn1_icon" class="form-control" placeholder="fa-solid fa-video">
                        <input type="text" name="btn1_link" class="form-control" placeholder="#visual-showcase" style="margin-top:0.3rem;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nút 2 Label & Link</label>
                        <input type="text" name="vi_btn2" class="form-control" placeholder="Số liệu năng lực" style="margin-bottom:0.3rem;">
                        <input type="text" name="btn2_link" class="form-control" placeholder="#about">
                    </div>
                </div>

                <!-- EN TAB -->
                <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4 style="color: #0b2545; margin-bottom: 0.75rem;"><i class="fa-solid fa-globe"></i> English Content</h4>
                    <div class="form-group">
                        <label class="form-label">Badge 1 Text (EN)</label>
                        <input type="text" name="en_b1" class="form-control" placeholder="Symbol of the Era">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Badge 2 Text (EN)</label>
                        <input type="text" name="en_b2" class="form-control" placeholder="MOD Construction Unit">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hero Title H1 (EN)</label>
                        <textarea name="en_title" class="form-control" rows="3">SAFETY<br>EFFICIENCY<br><span>STEADY DEVELOPMENT</span></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subtitle Description (EN)</label>
                        <input type="text" name="en_desc" class="form-control" placeholder="Pioneer in constructing Headquarters & Defense Works">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Button 1 Label (EN)</label>
                        <input type="text" name="en_btn1" class="form-control" placeholder="View Drone 4K">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Button 2 Label (EN)</label>
                        <input type="text" name="en_btn2" class="form-control" placeholder="Capacity Data">
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">Thứ tự hiển thị (Sort Order)</label>
                <input type="number" name="sort_order" class="form-control" value="1" style="width: 150px;">
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" checked> Hiển thị slide này</label>
            </div>
            <button type="submit" class="btn btn-success" style="padding: 0.75rem 1.5rem;"><i class="fa-solid fa-save"></i> Lưu Slide Hero</button>
        </form>
    </div>
</div>
@endsection
