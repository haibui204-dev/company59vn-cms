@php
    use App\Models\Setting;
    use App\Services\LanguageService;

    $currLang = LanguageService::getLanguageCode();
    $address = Setting::getByKey($currLang === 'en' ? 'config_address_en' : 'config_address', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội');
    $hotline = Setting::getByKey('config_hotline', '(024) 3845 5959 - 0988 595 959');
    $webmail = safe_url(Setting::getByKey('config_link_webmail', 'http://mail.company59.vn/webmail/'));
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
            <div class="lang-switch" role="group" aria-label="{{ $currLang === 'en' ? 'Language' : 'Ngôn ngữ' }}">
                <span class="lang-label" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>
                <a href="{{ language_switch_url('vi') }}" class="lang-btn {{ $currLang === 'vi' ? 'active' : '' }}" id="lang-vi" hreflang="vi" lang="vi" aria-label="Tiếng Việt" @if($currLang === 'vi') aria-current="true" @endif><span class="lang-full">TIẾNG VIỆT</span><span class="lang-short" aria-hidden="true">VI</span></a>
                <a href="{{ language_switch_url('en') }}" class="lang-btn {{ $currLang === 'en' ? 'active' : '' }}" id="lang-en" hreflang="en" lang="en" aria-label="English" @if($currLang === 'en') aria-current="true" @endif><span class="lang-full">ENGLISH</span><span class="lang-short" aria-hidden="true">EN</span></a>
            </div>
        </div>
    </div>
</div>

