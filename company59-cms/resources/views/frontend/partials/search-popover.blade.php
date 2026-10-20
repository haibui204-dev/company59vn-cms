<!-- SEARCH POPOVER OVERLAY -->
<div class="search-popover-overlay" id="search-popover-overlay">
    <div class="search-popover-card">
        <button class="search-popover-close" id="search-popover-close" aria-label="Close Search">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <h3 class="search-popover-title"><i class="fa-solid fa-magnifying-glass"></i> ТÌM KIẾM TRÊN CÔNG TY 59</h3>
        <form action="{{ route('search') }}" method="GET" class="search-popover-form">
            <input type="text" name="q" class="search-input" placeholder="Nhập từ khóa tìm kiếm (ví dụ: Sở chỉ huy, KCN, tin tức...)" required autofocus>
            <button type="submit" class="search-submit-btn"><i class="fa-solid fa-arrow-right"></i> Tìm kiếm</button>
        </form>
    </div>
</div>
