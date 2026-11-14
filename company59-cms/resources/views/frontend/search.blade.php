@extends('frontend.layouts.main')

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('tim_kiem') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ lang_is('en', $langId) ? 'SEARCH RESULTS: ' : 'KẾT QUẢ TÌM KIẾM: ' }} "{{ $query }}"</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ lang_is('en', $langId) ? 'Search' : 'Tìm kiếm' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        @if($projects->count() > 0)
            <h2 class="text-blue fs-15 fw-800 font-heading mb-15">
                {{ lang_is('en', $langId) ? 'CONSTRUCTION PROJECTS' : 'CÔNG TRÌNH XÂY DỰNG' }} ({{ $projects->count() }})
            </h2>
            <div class="projects-grid mb-3">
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
                                <p class="project-snippet"><i class="fa-solid fa-location-dot text-gold"></i> {{ $p->location }}</p>
                                <a href="{{ detail_url($p, 'projects.show') }}" class="btn-detail-link">
                                    {{ lang_is('en', $langId) ? 'View Details' : 'Xem chi tiết' }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        @if($newsList->count() > 0)
            <h2 class="text-blue fs-15 fw-800 font-heading mb-15">
                {{ lang_is('en', $langId) ? 'NEWS & ARTICLES' : 'TIN TỨC & BÀI VIẾT' }} ({{ $newsList->count() }})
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
                                <a href="{{ detail_url($n, 'news.show') }}" class="news-link" aria-label="{{ (lang_is('en', $langId) ? 'Read more: ' : 'Xem chi tiết: ').$nDesc->name }}">
                                    {{ lang_is('en', $langId) ? 'Read more' : 'Xem thêm' }}: {{ \Illuminate\Support\Str::limit($nDesc->name, 50) }} <i class="fa-solid fa-arrow-right"></i>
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
                <h3 class="text-slate-500 fs-125">
                    {{ lang_is('en', $langId) ? 'No results found matching keyword' : 'Không tìm thấy kết quả nào phù hợp với từ khóa' }} "{{ $query }}".
                </h3>
            </div>
        @endif
    </div>
</section>
@endsection
