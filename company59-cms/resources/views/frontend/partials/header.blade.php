@php
    use App\Models\Setting;
    use App\Models\Menu;
    use App\Services\LanguageService;

    $langId = LanguageService::getLanguageId();
    $currLang = LanguageService::getLanguageCode();

    $logoKey = $currLang === 'en' ? 'config_logo_en' : 'config_logo';
    $logoVal = Setting::getByKey($logoKey, $currLang === 'en' ? 'images/logo-en.png' : 'images/logo-vi.png');
    $logo = str_starts_with($logoVal, 'http') ? $logoVal : asset($logoVal);

    $menus = Menu::with(['descriptions', 'children.descriptions'])->where('parent_id', 0)->where('status', 1)->orderBy('sort_order', 'asc')->get();
@endphp

<!-- SITE HEADER & NAVIGATION -->
<header class="site-header" id="site-header">
    <div class="container header-inner">
        <!-- Brand Logo Redirects to Home -->
        <a href="{{ route('home') }}" class="brand-wrapper" title="Về trang chủ Công ty 59">
            <img src="{{ $logo }}" alt="Company 59 Logo" class="brand-logo" width="195" height="48" fetchpriority="high">
        </a>

        <!-- Desktop Navigation Menu -->
        <nav class="main-nav">
            <ul class="nav-list">
                @foreach($menus as $m)
                    @php $mDesc = $m->description($langId); @endphp
                    @if($mDesc)
                        <li class="nav-item {{ $m->children->count() > 0 ? 'has-dropdown' : '' }}">
                            <a href="{{ locale_url($m->link) }}" class="nav-link">
                                {{ $mDesc->name }}
                                @if($m->children->count() > 0)
                                    <i class="fa-solid fa-chevron-down"></i>
                                @endif
                            </a>

                            @if($m->children->count() > 0)
                                <ul class="dropdown-menu">
                                    @foreach($m->children as $child)
                                        @php $cDesc = $child->description($langId); @endphp
                                        @if($cDesc)
                                            <li>
                                                <a href="{{ locale_url($child->link) }}" class="dropdown-link">
                                                    {{ $cDesc->name }}
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <!-- Header Actions -->
        <div class="header-actions">
            <button class="search-toggle-btn" id="search-toggle-btn" title="Tìm kiếm" aria-label="Mở tìm kiếm nhanh" aria-expanded="false" aria-controls="search-popover">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </button>
            <button class="sidemenu-trigger" id="sidemenu-trigger" title="Menu hông" aria-label="Mở menu điều hướng" aria-expanded="false" aria-controls="sidemenu-drawer">
                <i class="fa-solid fa-bars-staggered" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Popover Quick Search Bar -->
        <div class="search-popover" id="search-popover" role="search">
            <form action="{{ route('search') }}" method="GET" class="search-form-inner">
                <label class="sr-only" for="search-input">Tìm kiếm công trình, tin tức hoặc báo cáo năng lực</label>
                <input type="text" name="q" placeholder="Tìm nhanh công trình, báo cáo năng lực..." id="search-input" autocomplete="off">
                <button type="submit" aria-label="Tìm kiếm"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
            </form>
        </div>
    </div>
</header>
