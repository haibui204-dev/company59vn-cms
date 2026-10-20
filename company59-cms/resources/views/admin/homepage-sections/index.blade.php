@extends('admin.layouts.admin')

@section('title', 'Quản lý Khối Trang Chủ')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-layer-group"></i> Cấu hình Khối Giao diện & Số liệu Trang Chủ (Controlled Section Manager)</h3>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
        @endif

        <p style="color: #64748b; margin-bottom: 1.5rem;">
            Bật/tắt và trực tiếp điều chỉnh nội dung, các huy hiệu số liệu nổi bật (Hero Stats) và thẻ Báo cáo năng lực thực tế hiển thị trên Trang chủ.
        </p>

        <form action="{{ route('admin.homepage-sections.update') }}" method="POST">
            @csrf

            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                @include('admin.homepage-sections.partials.hero-banner')
                @include('admin.homepage-sections.partials.metrics-counter')
                @include('admin.homepage-sections.partials.core-capabilities')
                @include('admin.homepage-sections.partials.featured-projects')
                @include('admin.homepage-sections.partials.drone-video')
                @include('admin.homepage-sections.partials.compliance-iso')
                @include('admin.homepage-sections.partials.subsidiaries')
                @include('admin.homepage-sections.partials.news-events')
                @include('admin.homepage-sections.partials.careers-banner')
            </div>

            <div style="margin-top: 2rem; text-align: right;">
                <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2.5rem; font-size: 1rem; font-weight: 700;">
                    <i class="fa-solid fa-floppy-disk"></i> Lưu Cấu Hình Khối & Số Liệu Trang Chủ
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
