@extends('admin.layouts.admin')

@section('title', 'Cấu Hình Hệ Thống')
@section('page_title', 'Cấu Hình Logo, Slogan & Thông Tin Hệ Thống')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-sliders"></i> Quản Lý Cấu Hình Logo, Slogan, Social & Tracking</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf

            <h4 style="color: #0b2545; border-bottom: 2px solid #e2e8f0; padding-bottom: 0.5rem; margin-bottom: 1rem;">
                <i class="fa-solid fa-image"></i> Cấu Hình Logo (6 Biến Thể) & Slogan
            </h4>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Logo Tiếng Việt (Chính)</label>
                    <input type="text" name="config_logo" class="form-control" value="{{ $settings['config_logo'] ?? '' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Logo Tiếng Anh (English Logo)</label>
                    <input type="text" name="config_logo_en" class="form-control" value="{{ $settings['config_logo_en'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Logo Thu Nhỏ (Min / Mobile)</label>
                    <input type="text" name="config_logo_min" class="form-control" value="{{ $settings['config_logo_min'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Logo Thu Nhỏ Tiếng Anh (Min EN)</label>
                    <input type="text" name="config_logo_en_min" class="form-control" value="{{ $settings['config_logo_en_min'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Slogan Tiếng Việt</label>
                    <input type="text" name="config_slogan" class="form-control" value="{{ $settings['config_slogan'] ?? '' }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Slogan Tiếng Anh</label>
                    <input type="text" name="config_slogan_en" class="form-control" value="{{ $settings['config_slogan_en'] ?? '' }}">
                </div>
            </div>

            <h4 style="color: #0b2545; border-bottom: 2px solid #e2e8f0; padding-bottom: 0.5rem; margin: 1.5rem 0 1rem;">
                <i class="fa-solid fa-headset"></i> Thông Tin Liên Hệ & Topbar
            </h4>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Địa chỉ Trụ sở chính (VI)</label>
                    <input type="text" name="config_address" class="form-control" value="{{ $settings['config_address'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Địa chỉ Trụ sở chính (EN)</label>
                    <input type="text" name="config_address_en" class="form-control" value="{{ $settings['config_address_en'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Hotline Liên hệ</label>
                    <input type="text" name="config_hotline" class="form-control" value="{{ $settings['config_hotline'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Số Fax</label>
                    <input type="text" name="config_fax" class="form-control" value="{{ $settings['config_fax'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Liên hệ</label>
                    <input type="email" name="config_email" class="form-control" value="{{ $settings['config_email'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Link Webmail Nội Bộ</label>
                    <input type="text" name="config_link_webmail" class="form-control" value="{{ $settings['config_link_webmail'] ?? '' }}">
                </div>
                @if(admin_can('tracking.update'))
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Google Maps Embed URL (Bản đồ chỉ đường)</label>
                    <input type="text" name="config_map_iframe" class="form-control" value="{{ \App\Services\HtmlSanitizerService::mapEmbedUrl($settings['config_map_iframe'] ?? '') ?? '' }}" placeholder="https://www.google.com/maps/embed?pb=...">
                    <small style="color: #64748b; font-size: 0.85rem; margin-top: 0.25rem; display: block;">Chỉ chấp nhận URL nhúng Google Maps (https) hoặc mã &lt;iframe&gt; Google Maps hợp lệ. Hệ thống chỉ lưu URL đã kiểm duyệt và tự tạo iframe an toàn.</small>
                </div>
                @endif
            </div>

            <h4 style="color: #0b2545; border-bottom: 2px solid #e2e8f0; padding-bottom: 0.5rem; margin: 1.5rem 0 1rem;">
                <i class="fa-share-nodes fa-solid"></i> Mạng Xã Hội & Tracking Analytics
            </h4>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Link Facebook Page</label>
                    <input type="text" name="config_link_facebook" class="form-control" value="{{ $settings['config_link_facebook'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Link YouTube Channel</label>
                    <input type="text" name="config_link_youtube" class="form-control" value="{{ $settings['config_link_youtube'] ?? '' }}">
                </div>
                @if(admin_can('tracking.update'))
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Google Analytics 4 Measurement ID</label>
                    <textarea name="config_google_analytics" class="form-control" rows="2" placeholder="G-XXXXXXXXXX">{{ \App\Services\HtmlSanitizerService::googleAnalyticsId($settings['config_google_analytics'] ?? '') ?? '' }}</textarea>
                    <small style="color: #64748b; font-size: 0.85rem; margin-top: 0.25rem; display: block;">Chỉ nhập Measurement ID (dạng G-XXXXXXXXXX), không dán mã script. Giá trị cũ dạng snippet được tự động trích xuất ID khi hiển thị; website chỉ xuất snippet gtag cố định.</small>
                </div>
                @endif
            </div>

            <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem; font-size: 1rem; margin-top: 1rem;">
                <i class="fa-solid fa-floppy-disk"></i> Lưu Cấu Hình Hệ Thống
            </button>
        </form>
    </div>
</div>
@endsection
