@php
    use App\Models\Setting;
    use App\Models\Copyright;
    use App\Services\LanguageService;

    $langId = LanguageService::getLanguageId();
    $currLang = LanguageService::getLanguageCode();

    $logoKey = $currLang === 'en' ? 'config_logo_en' : 'config_logo';
    $logoVal = Setting::getByKey($logoKey, $currLang === 'en' ? 'images/logo-en.png' : 'images/logo-vi.png');
    $logo = safe_image_url($logoVal, asset('images/logo-vi.png'));
    $hotline = Setting::getByKey('config_hotline', '(024) 3845 5959');
    $fax = Setting::getByKey('config_fax', '(024) 3845 5960');
    $email = Setting::getByKey('config_email', 'info@company59.vn');
    $address = Setting::getByKey($currLang === 'en' ? 'config_address_en' : 'config_address', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội');
    $fb = safe_url(Setting::getByKey('config_link_facebook', 'https://facebook.com/company59vn'));
    $yt = safe_url(Setting::getByKey('config_link_youtube', 'https://youtube.com/@company59vn'));
    $in = safe_url(Setting::getByKey('config_link_linkedin', 'https://linkedin.com/company/company59'));

    $copyrightObj = Copyright::with('descriptions')->first();
    $cDesc = $copyrightObj ? $copyrightObj->description($langId) : null;
    $footerTitle = $cDesc ? $cDesc->name : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG';
    $footerDesc = $cDesc ? $cDesc->description : 'An toàn - Hiệu quả - Từng bước phát triển vững chắc.';
@endphp

<!-- FOOTER COMPONENT -->
<footer class="site-footer" id="site-footer">
    <div class="footer-top">
        <div class="container footer-grid">
            <!-- Col 1: Brand & Introduction -->
            <div class="footer-col footer-brand">
                <a href="{{ route('home') }}" class="footer-logo">
                    <img src="{{ $logo }}" alt="Company 59 Logo">
                </a>
                <h3 class="footer-company-name">{{ $footerTitle }}</h3>
                <p class="footer-desc">{!! \App\Services\HtmlSanitizerService::clean(strip_tags($footerDesc, '<br><br/><span><b><strong><i><em>')) !!}</p>
                <div class="footer-social font-icons">
                    <a href="{{ $fb }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="{{ $yt }}" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                    <a href="{{ $in }}" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                </div>
            </div>

            <!-- Col 2: Navigation Links -->
            <div class="footer-col footer-links">
                <h4 class="footer-heading">{{ $currLang === 'en' ? 'QUICK LINKS' : 'LIÊN KẾT NHANH' }}</h4>
                <ul>
                    <li><a href="{{ route('home') }}"><i class="fa-solid fa-chevron-right"></i> {{ $currLang === 'en' ? 'Home' : 'Trang chủ' }}</a></li>
                    <li><a href="{{ route('about') }}"><i class="fa-solid fa-chevron-right"></i> {{ $currLang === 'en' ? 'About Company' : 'Giới thiệu Công ty' }}</a></li>
                    <li><a href="{{ route('projects.index') }}"><i class="fa-solid fa-chevron-right"></i> {{ $currLang === 'en' ? 'Construction Projects' : 'Công trình Xây dựng' }}</a></li>
                    <li><a href="{{ route('investments.index') }}"><i class="fa-solid fa-chevron-right"></i> {{ $currLang === 'en' ? 'Investment Projects' : 'Dự án Đầu tư' }}</a></li>
                    <li><a href="{{ route('subsidiaries.index') }}"><i class="fa-solid fa-chevron-right"></i> {{ $currLang === 'en' ? 'Member Subsidiaries' : 'Đơn vị Thành viên' }}</a></li>
                    <li><a href="{{ route('news.index') }}"><i class="fa-solid fa-chevron-right"></i> {{ $currLang === 'en' ? 'News & Events' : 'Tin tức & Sự kiện' }}</a></li>
                </ul>
            </div>

            <!-- Col 3: General Information -->
            <div class="footer-col footer-capacity">
                <h4 class="footer-heading">{{ $currLang === 'en' ? 'GENERAL INFORMATION' : 'THÔNG TIN CHUNG' }}</h4>
                <ul>
                    <li><a href="{{ route('about.history') }}"><i class="fa-solid fa-shield-halved"></i> {{ $currLang === 'en' ? 'Historical Timeline (1977 - 2026)' : 'Lịch sử truyền thống (1977 - 2026)' }}</a></li>
                    <li><a href="{{ route('about.capacity') }}"><i class="fa-solid fa-file-pdf"></i> {{ $currLang === 'en' ? 'Capacity Report 2026' : 'Báo cáo số liệu năng lực 2026' }}</a></li>
                    <li><a href="{{ route('about.leadership') }}"><i class="fa-solid fa-user-tie"></i> {{ $currLang === 'en' ? 'Company Leadership' : 'Ban Lãnh đạo Công ty' }}</a></li>
                    <li><a href="{{ route('about.equipment') }}"><i class="fa-solid fa-truck-monster"></i> {{ $currLang === 'en' ? 'Machinery & Equipment' : 'Năng lực Cơ giới & Thiết bị' }}</a></li>
                </ul>
            </div>

            <!-- Col 4: Contact Info -->
            <div class="footer-col footer-contact">
                <h4 class="footer-heading">{{ $currLang === 'en' ? 'CONTACT INFORMATION' : 'THÔNG TIN LIÊN HỆ' }}</h4>
                <p><i class="fa-solid fa-location-dot"></i> {{ $address }}</p>
                <p><i class="fa-solid fa-phone"></i> Hotline: {{ $hotline }}</p>
                <p><i class="fa-solid fa-fax"></i> Fax: {{ $fax }}</p>
                <p><i class="fa-solid fa-envelope"></i> Email: {{ $email }}</p>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-container">
            <p>&copy; {{ date('Y') }} {{ $currLang === 'en' ? 'COMPANY 59 ONE MEMBER LIMITED LIABILITY COMPANY - MINISTRY OF NATIONAL DEFENSE. All Rights Reserved.' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG. All Rights Reserved.' }}</p>
            <p>
                <a href="{{ route('privacy') }}" style="color:inherit; text-decoration:underline;">{{ $currLang === 'en' ? 'Privacy Policy' : 'Chính sách bảo mật' }}</a>
                · {{ $currLang === 'en' ? 'Designed & Developed according to MOD & ISO 9001:2015 standards.' : 'Thiết kế & Phát triển theo tiêu chuẩn BQP & ISO 9001:2015.' }}
            </p>
        </div>
    </div>
</footer>
