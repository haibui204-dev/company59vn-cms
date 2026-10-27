@extends('frontend.layouts.main')

@php 
    $nDesc = $news->description($langId); 
    $newsTitle = $nDesc ? $nDesc->name : ($langId == 2 ? 'News Details' : 'Chi tiết tin tức');
    $newsImg = ($news->image && file_exists(public_path($news->image))) 
        ? asset($news->image) 
        : (str_starts_with($news->image ?? '', 'http') ? $news->image : asset('images/hero/hero_banner_infrastructure.jpg'));
@endphp

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('tin_tuc') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h2 class="banner-title">{{ $langId == 2 ? 'NEWS & CORPORATE MEDIA' : 'CHI TIẾT TIN TỨC & SỰ KIỆN' }}</h2>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <a href="{{ route('news.index') }}">{{ $langId == 2 ? 'News' : 'Tin tức' }}</a> / 
            <span>{{ \Illuminate\Support\Str::limit($newsTitle, 35) }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container" style="max-width: 900px;">
        <div class="article-meta">
            <i class="fa-regular fa-calendar-days"></i> {{ $news->created_at->format('d/m/Y H:i') }}
        </div>
        <h1 class="article-heading">{{ $newsTitle }}</h1>

        @if($nDesc && $nDesc->intro)
            <div class="article-lead">
                {{ $nDesc->intro }}
            </div>
        @endif

        <div style="margin-bottom: 2rem;">
            <x-responsive-image
                :src="$newsImg"
                :alt="$newsTitle"
                sizes="(max-width: 900px) 100vw, 900px"
                loading="eager"
                decoding="async"
                fetchpriority="high"
                fallback="images/hero/hero_banner_infrastructure.jpg"
                data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}"
                style="width: 100%; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);" />
        </div>

        <div class="article-body">
            {!! \App\Services\HtmlSanitizerService::clean($nDesc->description ?? '') !!}
        </div>

        @if($news->images && $news->images->count() > 0)
            <div class="news-gallery-section" style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid var(--border-light, #e2e8f0);">
                <h3 style="color: var(--blue-primary, #061934); font-family: var(--font-heading, 'Inter', sans-serif); font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-images" style="color: #f59e0b;"></i> {{ $langId == 2 ? 'EVENT PHOTO GALLERY' : 'THƯ VIỆN HÌNH ẢNH SỰ KIỆN' }}
                </h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
                    @foreach($news->images as $idx => $gImg)
                        @php
                            $rawImg = $gImg->image ?? '';
                            $gPath = (!empty($rawImg) && (str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://')))
                                ? $rawImg
                                : (!empty($rawImg) ? asset(ltrim($rawImg, '/')) : asset('images/hero/hero_banner_infrastructure.jpg'));
                            $gCaption = $gImg->caption ?: ($newsTitle . ' - Ảnh ' . ($idx + 1));
                        @endphp
                        <a href="{{ $gPath }}" class="glightbox" data-gallery="news-gallery" data-title="{{ $gCaption }}" style="display: block; position: relative; border-radius: var(--radius-sm, 6px); overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; text-decoration: none;">
                            <img src="{{ $gPath }}" alt="{{ $gCaption }}" data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}" style="width: 100%; height: 160px; object-fit: cover; transition: transform 0.3s ease; display: block;" class="gallery-zoom-img">
                            <div style="position: absolute; bottom: 0; inset-inline: 0; background: linear-gradient(to top, rgba(0,0,0,0.75) 0%, transparent 100%); padding: 0.5rem 0.75rem; color: #fff; font-size: 0.75rem; font-weight: 500; display: flex; align-items: center; justify-content: space-between;">
                                <span><i class="fa-solid fa-camera"></i> {{ $langId == 2 ? 'Photo #' : 'Ảnh #' }}{{ $idx + 1 }}</span>
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
