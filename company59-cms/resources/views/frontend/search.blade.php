{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
@extends('frontend.layouts.main')

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('tim_kiem') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $langId == 2 ? 'SEARCH RESULTS: ' : 'KẾT QUẢ TÌM KIẾM: ' }} "{{ $query }}"</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'Search' : 'Tìm kiếm' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        @if($projects->count() > 0)
            <h2 style="color: var(--blue-primary); font-size: 1.5rem; font-weight: 800; font-family: var(--font-heading); margin-bottom: 1.5rem;">
                {{ $langId == 2 ? 'CONSTRUCTION PROJECTS' : 'CÔNG TRÌNH XÂY DỰNG' }} ({{ $projects->count() }})
            </h2>
            <div class="projects-grid" style="margin-bottom: 3rem;">
                @foreach($projects as $p)
                    @php 
                        $pDesc = $p->description($langId); 
                        $pImg = image_display_url($p->image, 'images/hero/hero_banner_infrastructure.jpg');
                    @endphp
                    @if($pDesc)
                        <div class="project-card">
                            <div class="project-thumb-box">
                                <x-responsive-image
                                    :src="$pImg"
                                    :alt="$pDesc->name"
                                    sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 33vw"
                                    loading="lazy"
                                    fallback="images/hero/hero_banner_infrastructure.jpg"
                                    data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}" />
                            </div>
                            <div class="project-details">
                                <h3 class="project-name"><a href="{{ detail_url($p, 'projects.show') }}">{{ $pDesc->name }}</a></h3>
                                <p class="project-snippet"><i class="fa-solid fa-location-dot" style="color: var(--accent-gold);"></i> {{ $p->location }}</p>
                                <a href="{{ detail_url($p, 'projects.show') }}" class="btn-detail-link">
                                    {{ $langId == 2 ? 'View Details' : 'Xem chi tiết' }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        @if($newsList->count() > 0)
            <h2 style="color: var(--blue-primary); font-size: 1.5rem; font-weight: 800; font-family: var(--font-heading); margin-bottom: 1.5rem;">
                {{ $langId == 2 ? 'NEWS & ARTICLES' : 'TIN TỨC & BÀI VIẾT' }} ({{ $newsList->count() }})
            </h2>
            <div class="news-grid">
                @foreach($newsList as $n)
                    @php 
                        $nDesc = $n->description($langId); 
                        $nImg = image_display_url($n->image, 'images/hero/hero_banner_infrastructure.jpg');
                    @endphp
                    @if($nDesc)
                        <div class="news-card">
                            <div class="news-thumb-box">
                                <x-responsive-image
                                    :src="$nImg"
                                    :alt="$nDesc->name"
                                    sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 33vw"
                                    loading="lazy"
                                    fallback="images/hero/hero_banner_infrastructure.jpg"
                                    data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}" />
                                <span class="news-date"><i class="fa-regular fa-calendar"></i> {{ $n->created_at->format('d/m/Y') }}</span>
                            </div>
                            <div class="news-body">
                                <h3 class="news-title"><a href="{{ detail_url($n, 'news.show') }}">{{ $nDesc->name }}</a></h3>
                                <p class="news-excerpt">{{ \Illuminate\Support\Str::limit($nDesc->intro, 110) }}</p>
                                <a href="{{ detail_url($n, 'news.show') }}" class="news-link" aria-label="{{ ($langId == 2 ? 'Read more: ' : 'Xem chi tiết: ').$nDesc->name }}">
                                    {{ $langId == 2 ? 'Read more' : 'Xem thêm' }}: {{ \Illuminate\Support\Str::limit($nDesc->name, 50) }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        @if($projects->count() == 0 && $newsList->count() == 0)
            <div style="text-align: center; padding: 4rem 1rem; background: #fff; border-radius: var(--radius-md); border: 1px dashed var(--border-light);">
                <i class="fa-solid fa-magnifying-glass" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                <h3 style="color: #64748b; font-size: 1.25rem;">
                    {{ $langId == 2 ? 'No results found matching keyword' : 'Không tìm thấy kết quả nào phù hợp với từ khóa' }} "{{ $query }}".
                </h3>
            </div>
        @endif
    </div>
</section>
@endsection
