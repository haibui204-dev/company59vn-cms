@php
    use App\Models\Setting;
    use App\Models\Menu;
    use App\Services\LanguageService;

    $langId = LanguageService::getLanguageId();
    $currLang = LanguageService::getLanguageCode();

    $logoKey = $currLang === 'en' ? 'config_logo_en' : 'config_logo';
    $logoVal = Setting::getByKey($logoKey, $currLang === 'en' ? 'images/logo-en.png' : 'images/logo-vi.png');
    $logo = safe_image_url($logoVal, asset('images/logo-vi.png'));
    $hotline = Setting::getByKey('config_hotline', '(024) 3845 5959');
    $email = Setting::getByKey('config_email', 'info@company59.vn');
    $webmail = safe_url(Setting::getByKey('config_link_webmail', 'http://mail.company59.vn/webmail/'));

    $menus = Menu::with('children')->where('parent_id', 0)->orderBy('sort_order', 'asc')->get();
@endphp

<!-- INTERACTIVE SIDEMENU DRAWER PANEL -->
<div class="sidemenu-overlay" id="sidemenu-overlay"></div>
<aside class="sidemenu-drawer" id="sidemenu-drawer" role="dialog" aria-modal="true" aria-label="{{ $currLang === 'en' ? 'Navigation menu' : 'Menu điều hướng' }}" aria-hidden="true">
    <div class="drawer-header">
        <a href="{{ route('home') }}">
            <img src="{{ $logo }}" alt="Company 59 Logo" class="drawer-logo" width="195" height="62">
        </a>
        <button class="drawer-close-btn" id="drawer-close-btn" aria-label="{{ $currLang === 'en' ? 'Close menu' : 'Đóng menu' }}">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <div class="drawer-body">
        <ul class="drawer-nav-list">
            @foreach($menus as $m)
                @php $mDesc = $m->description($langId); @endphp
                @if($mDesc)
                    <li class="drawer-nav-item">
                        @if($m->children->count() > 0)
                            <div class="drawer-nav-link drawer-toggle">
                                {{ $mDesc->name }} <i class="fa-solid fa-chevron-down"></i>
                            </div>
                            <div class="drawer-sub-menu">
                                @foreach($m->children as $child)
                                    @php $cDesc = $child->description($langId); @endphp
                                    @if($cDesc)
                                        <a href="{{ locale_url($child->link) }}" class="drawer-sub-link">• {{ $cDesc->name }}</a>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <a href="{{ locale_url($m->link) }}" class="drawer-nav-link">{{ $mDesc->name }}</a>
                        @endif
                    </li>
                @endif
            @endforeach
        </ul>
    </div>

    <div class="drawer-footer">
        <div class="drawer-contact-item">
            <i class="fa-solid fa-headset"></i>
            <span>Hotline: {{ $hotline }}</span>
        </div>
        <div class="drawer-contact-item">
            <i class="fa-solid fa-envelope"></i>
            <span>Email: {{ $email }}</span>
        </div>
        {{-- Phones hide the top-bar WEBMAIL pill, so keep the same link reachable here. --}}
        <a href="{{ $webmail }}" target="_blank" rel="noopener" class="webmail-link drawer-webmail-link">
            <i class="fa-solid fa-envelope" aria-hidden="true"></i> WEBMAIL
        </a>
        <div class="drawer-lang-switch" role="group" aria-label="{{ $currLang === 'en' ? 'Language' : 'Ngôn ngữ' }}" style="display:flex; gap:0.5rem; margin:0.75rem 0;">
            <a href="{{ language_switch_url('vi') }}" class="lang-btn {{ $currLang === 'vi' ? 'active' : '' }}" hreflang="vi" @if($currLang === 'vi') aria-current="true" @endif style="flex:1; text-align:center; padding:0.4rem; border:1px solid #cbd5e1; border-radius:4px; text-decoration:none;">Tiếng Việt</a>
            <a href="{{ language_switch_url('en') }}" class="lang-btn {{ $currLang === 'en' ? 'active' : '' }}" hreflang="en" @if($currLang === 'en') aria-current="true" @endif style="flex:1; text-align:center; padding:0.4rem; border:1px solid #cbd5e1; border-radius:4px; text-decoration:none;">English</a>
        </div>
        <a href="{{ url('bao-cao-nang-luc.html') }}" class="download-profile-btn">
            <i class="fa-solid fa-file-pdf"></i> Tải Hồ Sơ Năng Lực 2026
        </a>
    </div>
</aside>

