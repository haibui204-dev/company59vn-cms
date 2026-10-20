@extends('frontend.layouts.main')

@php
    $aboutDesc = $about ? $about->description($langId) : null;
    $aboutTitle = $aboutDesc ? $aboutDesc->name : ($langId == 2 ? 'COMPANY OVERVIEW - COMPANY 59' : 'TỔNG QUAN CÔNG TY TNHH MTV 59');
    $aboutContent = $aboutDesc ? $aboutDesc->description : ($langId == 2 
        ? 'Company 59 is a leading military enterprise under the Ministry of National Defence, specializing in defense, civil, industrial and infrastructure construction.'
        : 'Công ty TNHH MTV 59 - Bộ Quốc Phòng là doanh nghiệp quân đội uy tín hàng đầu trong lĩnh vực thi công xây lắp công trình quốc phòng, dân dụng, công nghiệp và phát triển hạ tầng kỹ thuật hiện đại.');
    
    $heroImg = ($about && $about->image_home && !str_contains($about->image_home, 'hero_military_hq.png')) 
        ? (str_starts_with($about->image_home, 'http') ? $about->image_home : asset($about->image_home))
        : asset('images/hero/hero_banner_defense_hq.jpg');

    $featureImg = ($about && $about->image_chutich && !str_starts_with($about->image_chutich, 'http://') && !str_contains($about->image_chutich, 'chairman.jpg'))
        ? (str_starts_with($about->image_chutich, 'http') ? $about->image_chutich : asset($about->image_chutich))
        : asset('images/hero/hero-defense-hq.jpg');
@endphp

@section('title', $aboutTitle . ' | ' . ($langId == 2 ? 'COMPANY 59 - MOD' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG'))

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('gioi_thieu', $heroImg) }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $aboutTitle }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'About Us' : 'Giới thiệu' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div style="display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 3.5rem; align-items: center;">
            <div>
                @php
                    $badgeTag = \App\Helpers\BannerHelper::getBadgeTag('gioi_thieu', $langId, $langId == 2 ? 'MINISTRY OF NATIONAL DEFENCE - TRADITION SINCE 1977' : 'BỘ QUỐC PHÒNG — TRUYỀN THỐNG TỪ 1977');
                    $pillar1 = \App\Helpers\BannerHelper::getPillar1($langId);
                    $pillar2 = \App\Helpers\BannerHelper::getPillar2($langId);
                @endphp
                <div class="section-tag" style="margin-bottom: 0.5rem;">
                    <i class="fa-solid fa-shield-halved" style="color: var(--accent-gold); margin-right: 6px;"></i>
                    {{ $badgeTag }}
                </div>
                <h2 class="inner-section-heading text-left" style="font-size: 2.2rem; line-height: 1.3; color: var(--blue-primary); margin-bottom: 1.5rem;">
                    {{ $aboutTitle }}
                </h2>
                
                <div class="article-body" style="font-size: 1.05rem; line-height: 1.85; color: var(--text-main);">
                    {!! \App\Services\HtmlSanitizerService::clean($aboutContent ?? '') !!}
                </div>

                <!-- Core Pillars Highlights -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-top: 2rem;">
                    <div style="background: var(--bg-surface); padding: 1.25rem; border-radius: var(--radius-sm); border-left: 4px solid var(--blue-primary); box-shadow: var(--shadow-sm);">
                        <div style="font-weight: 700; color: var(--blue-primary); margin-bottom: 0.25rem;">
                            <i class="fa-solid fa-medal" style="color: var(--accent-gold); margin-right: 6px;"></i>
                            {{ $pillar1['title'] }}
                        </div>
                        <div style="font-size: 0.88rem; color: var(--text-muted);">
                            {{ $pillar1['desc'] }}
                        </div>
                    </div>

                    <div style="background: var(--bg-surface); padding: 1.25rem; border-radius: var(--radius-sm); border-left: 4px solid var(--accent-gold); box-shadow: var(--shadow-sm);">
                        <div style="font-weight: 700; color: var(--blue-primary); margin-bottom: 0.25rem;">
                            <i class="fa-solid fa-truck-monster" style="color: var(--accent-gold); margin-right: 6px;"></i>
                            {{ $pillar2['title'] }}
                        </div>
                        <div style="font-size: 0.88rem; color: var(--text-muted);">
                            {{ $pillar2['desc'] }}
                        </div>
                    </div>
                </div>

                <div style="margin-top: 2.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="{{ route('projects.index') }}" class="btn btn-primary" style="padding: 0.85rem 1.75rem;">
                        <i class="fa-solid fa-building"></i> {{ $langId == 2 ? 'View Projects' : 'Xem Công Trình Tiêu Biểu' }}
                    </a>
                    <a href="{{ route('about.capacity') }}" class="btn btn-secondary" style="padding: 0.85rem 1.75rem;">
                        <i class="fa-solid fa-chart-pie"></i> {{ $langId == 2 ? 'Capacity Metrics' : 'Báo Cáo Năng Lực' }}
                    </a>
                </div>
            </div>

            <div>
                <div style="position: relative; border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--shadow-lg); border: 2px solid var(--border-light);">
                    <img src="{{ $featureImg }}" alt="{{ $aboutTitle }}" onerror="this.onerror=null; this.src='{{ asset('images/hero/hero-defense-hq.jpg') }}';" style="width: 100%; height: auto; display: block; object-fit: cover;">
                    <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(transparent, rgba(10,37,64,0.92)); padding: 1.5rem; color: #fff;">
                        <div style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: var(--accent-gold); font-weight: 700; margin-bottom: 0.25rem;">
                            {{ $langId == 2 ? 'Defense & Key Projects' : 'Trụ Sở & Công Trình Trọng Điểm' }}
                        </div>
                        <div style="font-size: 1.1rem; font-weight: 600; font-family: var(--font-heading);">
                            {{ $langId == 2 ? 'Company 59 - Ministry of National Defence' : 'Công Ty TNHH MTV 59 — Bộ Quốc Phòng' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
