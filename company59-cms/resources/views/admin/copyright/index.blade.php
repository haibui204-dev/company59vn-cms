@extends('admin.layouts.admin')

@section('title', 'Quản Lý Nội Dung Footer')
@section('page_title', 'Quản Lý Nội Dung Chân Trang (Copyright & Footer Info)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-copyright"></i> Nội Dung Footer & Giới Thiệu Bản Quyền</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.copyright.update') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Tiêu đề Footer (Tiếng Việt)</label>
                <input type="text" name="vi_name" class="form-control" value="{{ $copyright?->description(1)?->name ?? 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG' }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Mô tả Footer (Tiếng Việt - Cho phép HTML &lt;br&gt;)</label>
                <textarea name="vi_description" class="form-control" rows="4" required>{{ $copyright?->description(1)?->description ?? 'An toàn - Hiệu quả - Từng bước phát triển vững chắc. Đơn vị thi công uy tín cho các công trình quốc phòng và dân dụng cấp quốc gia, tuân thủ ISO 9001, ISO 45001 & ESG môi trường.' }}</textarea>
            </div>

            <hr style="margin: 1.5rem 0;">

            <div class="form-group">
                <label class="form-label">Footer Title (English)</label>
                <input type="text" name="en_name" class="form-control" value="{{ $copyright?->description(2)?->name ?? 'COMPANY 59 - MINISTRY OF NATIONAL DEFENCE' }}">
            </div>
            <div class="form-group">
                <label class="form-label">Footer Description (English)</label>
                <textarea name="en_description" class="form-control" rows="4">{{ $copyright?->description(2)?->description ?? 'Safety - Efficiency - Steady Development. Prestigious construction contractor for national defense and civil projects complying with ISO 9001, ISO 45001 & ESG.' }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Lưu Nội Dung Footer</button>
        </form>
    </div>
</div>
@endsection
