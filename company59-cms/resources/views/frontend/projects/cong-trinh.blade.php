@extends('frontend.layouts.main')

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('cong_trinh') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('cong_trinh', $langId, lang_is('en', $langId) ? 'FEATURED ENGINEERING & CONSTRUCTION WORKS' : 'CÔNG TRÌNH XÂY DỰNG TIÊU BIỂU') }}</h1>
        <p class="breadcrumbs"><a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> / <span>{{ lang_is('en', $langId) ? 'Projects' : 'Công trình xây dựng' }}</span></p>
    </div>
</div>

<section class="section projects-section">
    <div class="container">
        <!-- Category Filter Tabs -->
        <div class="project-filter-tabs mb-25 flex flex-wrap gap-075 justify-center">
            <a href="{{ route('projects.index') }}" class="filter-btn {{ !$catSlug ? 'active' : '' }}">
                {{ lang_is('en', $langId) ? 'All Projects' : 'Tất Cả Công Trình' }}
            </a>
            @foreach($categories as $c)
                @php $cDesc = $c->description($langId); @endphp
                @if($cDesc)
                    <a href="{{ route('projects.index', ['cat' => $c->slug]) }}" class="filter-btn {{ $catSlug === $c->slug ? 'active' : '' }}">
                        {{ $cDesc->name }}
                    </a>
                @endif
            @endforeach
        </div>

        <!-- Projects Grid -->
        <div class="projects-grid">
            @foreach($projects as $p)
                @php 
                    $pDesc = $p->description($langId); 
                    $projImg = image_display_url($p->image, 'images/hero/hero-civil-landmark.jpg');
                @endphp
                @if($pDesc)
                    <div class="project-card">
                        <div class="project-thumb-box">
                            <x-responsive-image
                                :src="$projImg"
                                :alt="$pDesc->name"
                                sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 33vw"
                                loading="lazy"
                                fallback="images/hero/hero-civil-landmark.jpg"
                                data-fallback-src="{{ asset('images/hero/hero-civil-landmark.jpg') }}" />
                            <span class="project-category-badge">{{ $p->category?->description($langId)?->name ?? 'Dân dụng' }}</span>
                            <div class="project-overlay-btn">
                                <button class="zoom-btn" aria-label="Xem nhanh dự án: {{ $pDesc->name }}" data-title="{{ $pDesc->name }}" data-image="{{ $projImg }}" data-desc="{{ $pDesc->intro }}" data-csp-action="project-modal">
                                    <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="project-details">
                            <h2 class="project-name"><a href="{{ detail_url($p, 'projects.show') }}">{{ $pDesc->name }}</a></h2>
                            <p class="project-snippet">{{ \Illuminate\Support\Str::limit($pDesc->intro, 100) }}</p>

                            <div class="project-metrics-strip">
                                <div class="p-metric-item">
                                    <span class="p-metric-val">{{ $p->scale ?? '22,000 m²' }}</span>
                                    <span class="p-metric-lbl">Quy mô</span>
                                </div>
                                <div class="p-metric-item">
                                    <span class="p-metric-val">{{ $p->location ?? 'Hà Nội' }}</span>
                                    <span class="p-metric-lbl">Địa điểm</span>
                                </div>
                                <div class="p-metric-item">
                                    <span class="p-metric-val">100% Đúng Hạn</span>
                                    <span class="p-metric-lbl">Tiến độ</span>
                                </div>
                            </div>
                            <a href="{{ detail_url($p, 'projects.show') }}" class="btn-detail-link" aria-label="{{ (lang_is('en', $langId) ? 'View details: ' : 'Xem chi tiết: ').$pDesc->name }}">
                                Xem Chi Tiết Công Trình <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-2">
            {{ $projects->links('vendor.pagination.custom') }}
        </div>
    </div>
</section>
@endsection
