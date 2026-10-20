@php
    use App\Models\Setting;
    use App\Services\LanguageService;

    $currLang = LanguageService::getLanguageCode();
    $address = Setting::getByKey($currLang === 'en' ? 'config_address_en' : 'config_address', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội');
    $hotline = Setting::getByKey('config_hotline', '(024) 3845 5959 - 0988 595 959');
    $webmail = Setting::getByKey('config_link_webmail', 'http://mail.company59.vn/webmail/');
@endphp

<!-- TOP BAR -->
<div class="top-bar">
    <div class="container top-bar-inner">
        <div class="top-bar-left">
            <div class="top-bar-item">
                <i class="fa-solid fa-location-dot"></i>
                <span>{{ $address }}</span>
            </div>
            <div class="top-bar-item">
                <i class="fa-solid fa-phone"></i>
                <span>Hotline: {{ $hotline }}</span>
            </div>
        </div>
        <div class="top-bar-right">
            <a href="{{ $webmail }}" target="_blank" rel="noopener" class="webmail-link">
                <i class="fa-solid fa-envelope"></i> WEBMAIL
            </a>
            <div class="lang-switch">
                <a href="?lang=vi" class="lang-btn {{ $currLang === 'vi' ? 'active' : '' }}" id="lang-vi">TIẾNG VIỆT</a>
                <a href="?lang=en" class="lang-btn {{ $currLang === 'en' ? 'active' : '' }}" id="lang-en">ENGLISH</a>
            </div>
        </div>
    </div>
</div>

