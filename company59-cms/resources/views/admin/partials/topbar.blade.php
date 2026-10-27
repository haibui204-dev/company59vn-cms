<!-- TOPBAR -->
<header class="topbar">
    <div style="display:flex; align-items:center; gap:1rem;">
        <div class="topbar-title">@yield('page_title', 'Bảng Điều Khiển CMS')</div>
        <button type="button" class="quick-search-trigger" data-csp-action="palette-open" aria-label="Mở tìm kiếm nhanh (Ctrl K)" aria-haspopup="dialog" style="display:flex; align-items:center; gap:0.5rem; background:#f1f5f9; border:1px solid #cbd5e1; padding:0.35rem 0.75rem; border-radius:6px; font-size:0.825rem; color:#64748b; cursor:pointer; transition:all 0.2s;" title="Nhấn Ctrl + K để tìm kiếm nhanh">
            <i class="fa-solid fa-magnifying-glass" style="color:#0284c7;" aria-hidden="true"></i>
            <span>Tìm nhanh dữ liệu...</span>
            <kbd style="background:#ffffff; border:1px solid #cbd5e1; border-radius:4px; padding:0.1rem 0.35rem; font-size:0.75rem; font-family:monospace; color:#475569; font-weight:700;">Ctrl + K</kbd>
        </button>
    </div>
    <div class="topbar-user">
        <button type="button" data-csp-action="shortcuts-open" aria-label="Xem phím tắt" aria-haspopup="dialog" style="display:inline-flex; align-items:center; gap:0.4rem; padding:0.4rem 0.75rem; border-radius:4px; font-size:0.8rem; font-weight:600; background:#f8fafc; color:#475569; border:1px solid #cbd5e1; cursor:pointer; transition:all 0.2s;" title="Xem danh sách phím tắt hữu ích (Nhấn ?)">
            <i class="fa-solid fa-keyboard" style="color:#64748b;" aria-hidden="true"></i> Phím tắt
        </button>
        <a href="/" target="_blank" rel="noopener" aria-label="Mở website trong tab mới" style="display:inline-flex; align-items:center; gap:0.4rem; padding:0.4rem 0.85rem; border-radius:4px; font-size:0.8rem; font-weight:600; text-decoration:none; background:#e0f2fe; color:#0284c7; border:1px solid #bae6fd; transition:all 0.2s;" title="Xem website trực tiếp">
            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Xem Trang Web
        </a>
        <div class="user-info">
            <div class="user-name">{{ Auth::user()->fullname ?? 'Quản trị viên' }}</div>
            <div class="user-role">{{ strtoupper(Auth::user()->role ?? 'Admin') }}</div>
        </div>
        <form action="{{ route('admin.logout') }}" method="POST" style="margin:0;">
            @csrf
            <button type="submit" class="logout-btn" aria-label="Đăng xuất khỏi CMS"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Đăng xuất</button>
        </form>
    </div>
</header>
