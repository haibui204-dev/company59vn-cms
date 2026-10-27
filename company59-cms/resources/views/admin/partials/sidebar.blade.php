<!-- SIDEBAR -->
<aside class="sidebar" aria-label="Điều hướng quản trị">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand" style="text-decoration: none;">
        <div class="sidebar-logo-badge">
            <img src="{{ asset('images/logo-vi-m.png') }}" alt="Emblem Company 59">
        </div>
        <div class="sidebar-brand-info">
            <div class="sidebar-brand-title">CÔNG TY 59</div>
            <div class="sidebar-brand-subtitle">BỘ QUỐC PHÒNG</div>
        </div>
    </a>

    <nav class="sidebar-nav" aria-label="Chức năng quản trị">
        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Bảng điều khiển
        </a>

        <!-- 1. OPERATIONS & CONTENT -->
        <div class="nav-section-label">1. Nghiệp vụ & Nội dung</div>
        <a href="{{ route('admin.categories.index') }}" class="nav-link {{ request()->routeIs('admin.categories*') ? 'active' : '' }}">
            <i class="fa-solid fa-layer-group"></i> Quản lý Danh mục
        </a>
        <a href="{{ route('admin.projects.index') }}" class="nav-link {{ request()->routeIs('admin.projects*') ? 'active' : '' }}">
            <i class="fa-solid fa-building-circle-check"></i> Công trình & Dự án
        </a>
        <a href="{{ route('admin.investments.index') }}" class="nav-link {{ request()->routeIs('admin.investments*') ? 'active' : '' }}">
            <i class="fa-solid fa-chart-pie"></i> Dự Án Đầu Tư
        </a>
        <a href="{{ route('admin.news.index') }}" class="nav-link {{ request()->routeIs('admin.news*') ? 'active' : '' }}">
            <i class="fa-solid fa-newspaper"></i> Tin tức & Truyền thông
        </a>
        <a href="{{ route('admin.recruitment.index') }}" class="nav-link {{ request()->routeIs('admin.recruitment*') ? 'active' : '' }}">
            <i class="fa-solid fa-briefcase"></i> Vị trí Tuyển dụng
        </a>
        @if(admin_can('pii.view'))
        <a href="{{ route('admin.formtuyendung.index') }}" class="nav-link {{ request()->routeIs('admin.formtuyendung*') ? 'active' : '' }}">
            <i class="fa-solid fa-user-graduate"></i> Hồ sơ Ứng tuyển (CV Vault)
        </a>
        @endif

        <!-- 2. CORPORATE & MILITARY IDENTITY -->
        <div class="nav-section-label">2. Nhận diện & Tổng Công ty</div>
        <a href="{{ route('admin.gioithieu.index') }}" class="nav-link {{ request()->routeIs('admin.gioithieu*') ? 'active' : '' }}">
            <i class="fa-solid fa-landmark"></i> Giới thiệu Tổng quan
        </a>
        <a href="{{ route('admin.leadership.index') }}" class="nav-link {{ request()->routeIs('admin.leadership*') ? 'active' : '' }}">
            <i class="fa-solid fa-user-tie"></i> Ban Lãnh đạo
        </a>
        <a href="{{ route('admin.history.index') }}" class="nav-link {{ request()->routeIs('admin.history*') ? 'active' : '' }}">
            <i class="fa-solid fa-timeline"></i> Lịch sử hình thành
        </a>
        <a href="{{ route('admin.awards.index') }}" class="nav-link {{ request()->routeIs('admin.awards*') ? 'active' : '' }}">
            <i class="fa-solid fa-medal"></i> Huân chương & Giải thưởng
        </a>
        <a href="{{ route('admin.capacity-reports.index') }}" class="nav-link {{ request()->routeIs('admin.capacity-reports*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-shield"></i> Hồ sơ Năng lực (PDF)
        </a>
        <a href="{{ route('admin.equipment.index') }}" class="nav-link {{ request()->routeIs('admin.equipment*') ? 'active' : '' }}">
            <i class="fa-solid fa-truck-monster"></i> Năng lực Thiết bị
        </a>
        <a href="{{ route('admin.subsidiaries.index') }}" class="nav-link {{ request()->routeIs('admin.subsidiaries*') ? 'active' : '' }}">
            <i class="fa-solid fa-sitemap"></i> Đơn vị thành viên
        </a>

        <!-- 3. ENGAGEMENT & MARKETING -->
        <div class="nav-section-label">3. Tương tác & Tiếp thị</div>
        <a href="{{ route('admin.homepage-sections.index') }}" class="nav-link {{ request()->routeIs('admin.homepage-sections*') ? 'active' : '' }}">
            <i class="fa-solid fa-cubes"></i> Khối Trang Chủ
        </a>
        <a href="{{ route('admin.hero-slides.index') }}" class="nav-link {{ request()->routeIs('admin.hero-slides*') ? 'active' : '' }}">
            <i class="fa-solid fa-images"></i> Hero Banners Trang Chủ
        </a>
        <a href="{{ route('admin.banners.index') }}" class="nav-link {{ request()->routeIs('admin.banners*') ? 'active' : '' }}">
            <i class="fa-solid fa-panorama"></i> Banner Trang Con
        </a>
        <a href="{{ route('admin.videos.index') }}" class="nav-link {{ request()->routeIs('admin.videos*') ? 'active' : '' }}">
            <i class="fa-solid fa-video"></i> Video & Drone 4K
        </a>
        <a href="{{ route('admin.media.index') }}" class="nav-link {{ request()->routeIs('admin.media*') ? 'active' : '' }}">
            <i class="fa-solid fa-photo-film"></i> Thư viện Media & Tệp
        </a>
        @if(admin_can('pii.view'))
        <a href="{{ route('admin.contact.index') }}" class="nav-link {{ request()->routeIs('admin.contact*') ? 'active' : '' }}">
            <i class="fa-solid fa-envelope-open-text"></i> Hộp thư Liên hệ
        </a>
        @endif
        @if(admin_can('seo.view'))
        <a href="{{ route('admin.redirects.index') }}" class="nav-link {{ request()->routeIs('admin.redirects*') ? 'active' : '' }}">
            <i class="fa-solid fa-route"></i> SEO & Chuyển hướng 301
        </a>
        @endif
        <a href="{{ route('admin.lang.index') }}" class="nav-link {{ request()->routeIs('admin.lang*') ? 'active' : '' }}">
            <i class="fa-solid fa-language"></i> Trình dịch Từ khóa
        </a>
        <a href="{{ route('admin.menu.index') }}" class="nav-link {{ request()->routeIs('admin.menu*') ? 'active' : '' }}">
            <i class="fa-solid fa-bars"></i> Quản lý Menu
        </a>
        <a href="{{ route('admin.copyright.index') }}" class="nav-link {{ request()->routeIs('admin.copyright*') ? 'active' : '' }}">
            <i class="fa-solid fa-copyright"></i> Chân trang (Footer)
        </a>

        <!-- 4. SECURITY & ADMINISTRATION -->
        <div class="nav-section-label">4. Quản trị & An Toàn</div>
        <a href="{{ route('admin.change-password') }}" class="nav-link {{ request()->routeIs('admin.change-password*', 'admin.mfa.*') ? 'active' : '' }}">
            <i class="fa-solid fa-user-shield"></i> Đổi mật khẩu & Bảo mật
        </a>
        @if(admin_can('users.manage'))
        <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
            <i class="fa-solid fa-users-gear"></i> Tài khoản Quản trị
        </a>
        @endif
        @if(admin_can('audit.view'))
        <a href="{{ route('admin.audit-logs.index') }}" class="nav-link {{ request()->routeIs('admin.audit-logs*') ? 'active' : '' }}">
            <i class="fa-solid fa-shield-halved"></i> Nhật Ký Hệ Thống (Audit Logs)
        </a>
        @endif
        @if(admin_can('settings.view'))
        <a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
            <i class="fa-solid fa-sliders"></i> Cấu hình Hệ thống
        </a>
        @endif
        @if(admin_can('api.docs.view'))
        <a href="/api/docs" target="_blank" class="nav-link">
            <i class="fa-solid fa-code"></i> Tài liệu API (Swagger) <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.7rem; margin-left: auto;"></i>
        </a>
        @endif
    </nav>
</aside>
