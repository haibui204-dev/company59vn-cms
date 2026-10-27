@extends('admin.layouts.admin')

@section('title', 'Quản Lý Banner & Nội Dung Trang Con')
@section('page_title', 'Quản Lý Banner Ảnh Nền, Tiêu Đề & Khối Nội Dung 12 Trang Con')

@section('styles')
<style>
    .banner-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
        gap: 1.5rem;
    }
    .banner-card {
        background: #ffffff;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .banner-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .banner-card-header {
        padding: 1rem 1.25rem;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .banner-card-title {
        font-size: 1rem;
        font-weight: 700;
        color: var(--blue-primary);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .banner-route-badge {
        font-size: 0.75rem;
        background: #e2e8f0;
        color: #475569;
        padding: 0.2rem 0.5rem;
        border-radius: 4px;
        font-family: monospace;
    }
    .banner-preview-box {
        position: relative;
        height: 140px;
        background-size: cover;
        background-position: center;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 1rem;
        color: #ffffff;
        overflow: hidden;
    }
    .banner-preview-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(6, 25, 52, 0.82) 0%, rgba(0, 55, 120, 0.65) 100%);
        border-bottom: 3px solid #f59e0b;
    }
    .banner-preview-content {
        position: relative;
        z-index: 2;
    }
    .banner-preview-sub {
        font-size: 0.75rem;
        color: #fbbf24;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 600;
    }
    .banner-preview-main {
        font-size: 0.95rem;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.2;
    }
    .banner-card-body {
        padding: 1.25rem;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .banner-status-badge {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.6rem;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        width: fit-content;
    }
    .badge-custom {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }
    .badge-default {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }
    .accordion-box {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 0.5rem 0.75rem;
        margin-bottom: 0.5rem;
        background: #f8fafc;
    }
    .accordion-summary {
        font-size: 0.8rem;
        font-weight: 700;
        color: #334155;
        cursor: pointer;
        outline: none;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
</style>
@endsection

@section('content')
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header" style="background: linear-gradient(135deg, #0b2545 0%, #134074 100%); color: #ffffff;">
        <div>
            <h3 class="card-title" style="color: #ffffff; font-size: 1.15rem;">
                <i class="fa-solid fa-panorama" style="color: #fbbf24;"></i> Quản Lý Banner Ảnh Nền & Tiêu Đề 12 Trang Con
            </h3>
            <p style="margin: 0.25rem 0 0; font-size: 0.85rem; color: #cbd5e1;">
                Tùy chỉnh toàn diện hình ảnh background banner, tiêu đề hero, phụ đề, tiêu đề khối nội dung (In-Page Headings) và các huy hiệu đặc biệt (Pillar cards/Badges) cho từng trang con trên toàn hệ thống.
            </p>
        </div>
        <a href="{{ route('admin.media.index') }}" class="btn btn-outline-light" style="background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.3); font-size: 0.85rem;">
            <i class="fa-solid fa-photo-film"></i> Thư Viện Media
        </a>
    </div>
</div>

<div class="banner-grid">
    @foreach($pages as $key => $page)
    <div class="banner-card">
        <div class="banner-card-header">
            <div class="banner-card-title">
                <i class="fa-solid fa-file-lines" style="color: #0284c7;"></i> {{ $page['label'] }}
            </div>
            <span class="banner-route-badge">{{ $page['route'] }}</span>
        </div>

        <!-- Banner Live Preview -->
        <div class="banner-preview-box" style="background-image: url('{{ $page['effective_img_url'] }}');">
            <div class="banner-preview-overlay"></div>
            <div class="banner-preview-content">
                <div class="banner-preview-sub">
                    {{ $page['subtitle_vi'] ?: $page['default_subtitle_vi'] }}
                </div>
                <div class="banner-preview-main">
                    {{ $page['title_vi'] ?: $page['default_title_vi'] }}
                </div>
            </div>
        </div>

        <!-- Form Body -->
        <div class="banner-card-body">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                @if(!empty($page['current_img']))
                    <span class="banner-status-badge badge-custom">
                        <i class="fa-solid fa-circle-check"></i> Đang dùng ảnh tùy chỉnh
                    </span>
                @else
                    <span class="banner-status-badge badge-default">
                        <i class="fa-solid fa-cube"></i> Đang dùng ảnh mặc định
                    </span>
                @endif

                <a href="{{ $page['route'] }}" target="_blank" style="font-size: 0.8rem; color: #0284c7; text-decoration: none; font-weight: 600;">
                    Xem trang <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            </div>

            <form action="{{ route('admin.banners.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="page_key" value="{{ $key }}">

                <!-- 1. Banner Image Fields -->
                <div class="form-group" style="margin-bottom: 0.75rem;">
                    <label class="form-label" style="font-size: 0.825rem; font-weight: 700;">Đường dẫn ảnh nền (URL / Path)</label>
                    <input type="text" name="banner_image" class="form-control form-control-sm" value="{{ $page['current_img'] }}" placeholder="Ví dụ: images/hero/hero-defense-hq.jpg hoặc uploads/...">
                </div>

                <div class="form-group" style="margin-bottom: 0.75rem;">
                    <label class="form-label" style="font-size: 0.825rem; font-weight: 700;">Hoặc tải lên ảnh mới từ máy tính</label>
                    <input type="file" name="banner_file" class="form-control form-control-sm" accept="image/*">
                    <small style="color: #64748b; font-size: 0.75rem;">Khuyến nghị: 1920x800px, dung lượng &lt; 5MB (JPG, PNG, WEBP)</small>
                </div>

                <!-- 2. Accordion for Banner Titles -->
                <details class="accordion-box">
                    <summary class="accordion-summary">
                        <i class="fa-solid fa-heading" style="color: #0284c7;"></i> Tiêu đề & Phụ đề Banner Hero (VI / EN)
                    </summary>
                    <div style="margin-top: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Phụ đề Banner (VI)</label>
                            <input type="text" name="subtitle_vi" class="form-control form-control-sm" value="{{ $page['subtitle_vi'] }}" placeholder="{{ $page['default_subtitle_vi'] }}">
                        </div>
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Tiêu đề chính Banner (VI)</label>
                            <input type="text" name="title_vi" class="form-control form-control-sm" value="{{ $page['title_vi'] }}" placeholder="{{ $page['default_title_vi'] }}">
                        </div>
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Subtitle Banner (EN)</label>
                            <input type="text" name="subtitle_en" class="form-control form-control-sm" value="{{ $page['subtitle_en'] }}" placeholder="{{ $page['default_subtitle_en'] }}">
                        </div>
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Title Banner (EN)</label>
                            <input type="text" name="title_en" class="form-control form-control-sm" value="{{ $page['title_en'] }}" placeholder="{{ $page['default_title_en'] }}">
                        </div>
                    </div>
                </details>

                <!-- 3. Accordion for In-Page Section Headings -->
                <details class="accordion-box">
                    <summary class="accordion-summary">
                        <i class="fa-solid fa-align-left" style="color: #d97706;"></i> Tiêu đề & Phụ đề Khối Nội Dung (VI / EN)
                    </summary>
                    <div style="margin-top: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Tiêu đề khối nội dung (VI)</label>
                            <input type="text" name="sec_heading_vi" class="form-control form-control-sm" value="{{ $page['sec_heading_vi'] ?? '' }}" placeholder="{{ $page['default_sec_heading_vi'] ?? '' }}">
                        </div>
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Section Heading (EN)</label>
                            <input type="text" name="sec_heading_en" class="form-control form-control-sm" value="{{ $page['sec_heading_en'] ?? '' }}" placeholder="{{ $page['default_sec_heading_en'] ?? '' }}">
                        </div>
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Mô tả/Phụ đề khối nội dung (VI)</label>
                            <input type="text" name="sec_subtitle_vi" class="form-control form-control-sm" value="{{ $page['sec_subtitle_vi'] ?? '' }}" placeholder="{{ $page['default_sec_subtitle_vi'] ?? '' }}">
                        </div>
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Section Subtitle (EN)</label>
                            <input type="text" name="sec_subtitle_en" class="form-control form-control-sm" value="{{ $page['sec_subtitle_en'] ?? '' }}" placeholder="{{ $page['default_sec_subtitle_en'] ?? '' }}">
                        </div>
                    </div>
                </details>

                <!-- 4. Special Fields for Overview (/gioi-thieu) -->
                @if($key === 'gioi_thieu')
                <details class="accordion-box" style="border-left: 3px solid #16a34a;">
                    <summary class="accordion-summary" style="color: #166534;">
                        <i class="fa-solid fa-shield-halved" style="color: #16a34a;"></i> Huy Hiệu & Thẻ Trụ Cột (/gioi-thieu)
                    </summary>
                    <div style="margin-top: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Huy hiệu quân đội (Badge VI)</label>
                            <input type="text" name="badge_vi" class="form-control form-control-sm" value="{{ $page['badge_vi'] ?? '' }}" placeholder="{{ $page['default_badge_vi'] ?? '' }}">
                        </div>
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Military Badge (Badge EN)</label>
                            <input type="text" name="badge_en" class="form-control form-control-sm" value="{{ $page['badge_en'] ?? '' }}" placeholder="{{ $page['default_badge_en'] ?? '' }}">
                        </div>
                        <hr style="margin: 0.25rem 0; border: 0; border-top: 1px dashed #cbd5e1;">
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Trụ cột 1 - Tiêu đề & Mô tả (VI / EN)</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.35rem;">
                                <input type="text" name="p1_title_vi" class="form-control form-control-sm" value="{{ $page['p1_title_vi'] ?? '' }}" placeholder="ISO 9001 & 45001">
                                <input type="text" name="p1_title_en" class="form-control form-control-sm" value="{{ $page['p1_title_en'] ?? '' }}" placeholder="ISO 9001 & 45001">
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.35rem; margin-top: 0.25rem;">
                                <input type="text" name="p1_desc_vi" class="form-control form-control-sm" value="{{ $page['p1_desc_vi'] ?? '' }}" placeholder="Hệ thống quản lý chất lượng và HSE">
                                <input type="text" name="p1_desc_en" class="form-control form-control-sm" value="{{ $page['p1_desc_en'] ?? '' }}" placeholder="Quality & HSE Certified">
                            </div>
                        </div>
                        <hr style="margin: 0.25rem 0; border: 0; border-top: 1px dashed #cbd5e1;">
                        <div>
                            <label style="font-size: 0.75rem; font-weight: 600; color: #64748b;">Trụ cột 2 - Tiêu đề & Mô tả (VI / EN)</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.35rem;">
                                <input type="text" name="p2_title_vi" class="form-control form-control-sm" value="{{ $page['p2_title_vi'] ?? '' }}" placeholder="Năng lực Cơ giới Hùng hậu">
                                <input type="text" name="p2_title_en" class="form-control form-control-sm" value="{{ $page['p2_title_en'] ?? '' }}" placeholder="Modern Heavy Fleet">
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.35rem; margin-top: 0.25rem;">
                                <input type="text" name="p2_desc_vi" class="form-control form-control-sm" value="{{ $page['p2_desc_vi'] ?? '' }}" placeholder="Trang thiết bị CHLB Đức & Nhật Bản">
                                <input type="text" name="p2_desc_en" class="form-control form-control-sm" value="{{ $page['p2_desc_en'] ?? '' }}" placeholder="German & Japanese Fleet">
                            </div>
                        </div>
                    </div>
                </details>
                @endif

                <div style="display: flex; gap: 0.5rem; justify-content: space-between; align-items: center; margin-top: auto;">
                    <button type="submit" class="btn btn-primary btn-sm" style="flex-grow: 1; justify-content: center;">
                        <i class="fa-solid fa-floppy-disk"></i> Lưu Cấu Hình Trang
                    </button>

                    @if(!empty($page['current_img']) || !empty($page['subtitle_vi']) || !empty($page['title_vi']) || !empty($page['sec_heading_vi']))
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-csp-action="confirm-submit" data-confirm="Khôi phục banner và nội dung trang này về mặc định?" data-csp-target="reset-form-{{ $key }}" title="Khôi phục mặc định">
                        <i class="fa-solid fa-rotate-left"></i>
                    </button>
                    @endif
                </div>
            </form>

            <form id="reset-form-{{ $key }}" action="{{ route('admin.banners.reset', $key) }}" method="POST" style="display: none;">
                @csrf
            </form>
        </div>
    </div>
    @endforeach
</div>
@endsection
