@extends('admin.layouts.admin')

@section('title', 'Quản Lý Hero Slider & Banners')
@section('page_title', 'Quản Lý Hero Banners & Carousel Trang Chủ')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-images"></i> Danh Sách Slides Hero Carousel</h3>
        <a href="{{ route('admin.hero-slides.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm Slide Mới</a>
    </div>
    <div class="card-body">
        @include('admin.components.bulk-toolbar', [
            'module'     => 'hero-slides',
            'url'        => route('admin.hero-slides.bulk-delete'),
            'statusUrl'  => route('admin.hero-slides.bulk-status'),
            'entityName' => 'banner slide'
        ])

        <table class="table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" class="bulk-select-all" data-module="hero-slides" title="Chọn tất cả trên trang này">
                    </th>
                    <th>STT</th>
                    <th>Hình Nền (Background)</th>
                    <th>Tiêu đề Slide (VI)</th>
                    <th>Sub-description</th>
                    <th>Thứ tự</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($slides as $s)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bulk-row-select" data-module="hero-slides" value="{{ $s->hero_slide_id }}">
                        </td>
                        <td>{{ $s->hero_slide_id }}</td>
                        <td>
                            <img src="{{ asset_versioned($s->background_image) }}" style="width: 100px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #ccc;">
                        </td>
                        <td><strong>{{ \App\Services\HtmlSanitizerService::plainText($s->description(1)->title ?? '') }}</strong></td>
                        <td>{{ $s->description(1)->description ?? '' }}</td>
                        <td>{{ $s->sort_order }}</td>
                        <td>
                            <div style="display:flex; gap:0.4rem;">
                                <a href="{{ route('admin.hero-slides.edit', $s->hero_slide_id) }}" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-pencil"></i> Sửa</a>
                                @if(admin_can('content.delete'))
                                <form action="{{ route('admin.hero-slides.destroy', $s->hero_slide_id) }}" method="POST" data-confirm="Xóa slide này?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;"><i class="fa-solid fa-trash"></i> Xóa</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2rem;">Chưa có slide nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
