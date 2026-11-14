<!-- TOPBAR -->
<header class="topbar">
    <div class="topbar-left">
        <div class="topbar-title">@yield('page_title', 'Bảng Điều Khiển CMS')</div>
        <button type="button" class="quick-search-trigger" data-csp-action="palette-open" aria-label="Mở tìm kiếm nhanh (Ctrl K)" aria-haspopup="dialog" title="Nhấn Ctrl + K để tìm kiếm nhanh">
            <i class="fa-solid fa-magnifying-glass text-sky-600" aria-hidden="true"></i>
            <span>Tìm nhanh dữ liệu...</span>
            <kbd class="topbar-kbd">Ctrl + K</kbd>
        </button>
    </div>
    <div class="topbar-user">
        <button class="topbar-action" type="button" data-csp-action="shortcuts-open" aria-label="Xem phím tắt" aria-haspopup="dialog" title="Xem danh sách phím tắt hữu ích (Nhấn ?)">
            <i class="fa-solid fa-keyboard text-slate-500" aria-hidden="true"></i> Phím tắt
        </button>
        <a class="topbar-action topbar-action--site" href="/" target="_blank" rel="noopener" aria-label="Mở website trong tab mới" title="Xem website trực tiếp">
            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Xem Trang Web
        </a>
        <div class="user-info">
            <div class="user-name">{{ Auth::user()->fullname ?? 'Quản trị viên' }}</div>
            <div class="user-role">{{ strtoupper(Auth::user()->role ?? 'Admin') }}</div>
        </div>
        <form class="m-0" action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout-btn" aria-label="Đăng xuất khỏi CMS"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Đăng xuất</button>
        </form>
    </div>
</header>
