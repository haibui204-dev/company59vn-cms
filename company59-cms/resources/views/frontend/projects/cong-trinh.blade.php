{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
@extends('frontend.layouts.main')

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('cong_trinh') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('cong_trinh', $langId, $langId == 2 ? 'FEATURED ENGINEERING & CONSTRUCTION WORKS' : 'CÔNG TRÌNH XÂY DỰNG TIÊU BIỂU') }}</h1>
        <p class="breadcrumbs"><a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / <span>{{ $langId == 2 ? 'Projects' : 'Công trình xây dựng' }}</span></p>
    </div>
</div>

<section class="section projects-section">
    <div class="container">
        <!-- Category Filter Tabs -->
        <div class="project-filter-tabs" style="margin-bottom: 2.5rem; display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: center;">
            <a href="{{ route('projects.index') }}" class="filter-btn {{ !$catSlug ? 'active' : '' }}">
                {{ $langId == 2 ? 'All Projects' : 'Tất Cả Công Trình' }}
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
                            <a href="{{ detail_url($p, 'projects.show') }}" class="btn-detail-link" aria-label="{{ ($langId == 2 ? 'View details: ' : 'Xem chi tiết: ').$pDesc->name }}">
                                Xem Chi Tiết Công Trình <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div style="margin-top: 2rem;">
            {{ $projects->links('vendor.pagination.custom') }}
        </div>
    </div>
</section>
@endsection
