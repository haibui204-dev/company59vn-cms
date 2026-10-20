@extends('frontend.layouts.main')

@php 
    $iDesc = $investment->description($langId); 
    $invTitle = $iDesc ? $iDesc->name : ($langId == 2 ? 'Investment Project Details' : 'Chi tiết dự án đầu tư');
    $invImg = ($investment->image && file_exists(public_path($investment->image))) 
        ? asset($investment->image) 
        : (str_starts_with($investment->image ?? '', 'http') ? $investment->image : asset('images/hero/hero_banner_civil_landmark.jpg'));
@endphp

@section('title', $invTitle . ' | ' . ($langId == 2 ? 'COMPANY 59 - MOD' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG'))

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('du_an_dau_tu') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $invTitle }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <a href="{{ route('investments.index') }}">{{ $langId == 2 ? 'Investments' : 'Dự án đầu tư' }}</a> / 
            <span>{{ \Illuminate\Support\Str::limit($invTitle, 35) }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 3rem;">
            <div>
                <!-- Main Image -->
                <div style="margin-bottom: 2rem;">
                    <img src="{{ $invImg }}" alt="{{ $invTitle }}" onerror="this.onerror=null; this.src='{{ asset('images/hero/hero_banner_civil_landmark.jpg') }}';" style="width: 100%; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
                </div>

                @if($investment->images && $investment->images->count() > 0)
                    <h3 style="color: var(--blue-primary); font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-images" style="color: #f59e0b;"></i> {{ $langId == 2 ? 'INVESTMENT PROJECT PHOTO GALLERY' : 'THƯ VIỆN HÌNH ẢNH DỰ ÁN ĐẦU TƯ' }}
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2.5rem;">
                        @foreach($investment->images as $idx => $gImg)
                            @php
                                $rawImg = $gImg->image ?? '';
                                $gPath = (!empty($rawImg) && (str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://')))
                                    ? $rawImg
                                    : (!empty($rawImg) ? asset(ltrim($rawImg, '/')) : asset('images/hero/hero_banner_civil_landmark.jpg'));
                                $gCaption = $gImg->caption ?: ($invTitle . ' - Ảnh ' . ($idx + 1));
                            @endphp
                            <a href="{{ $gPath }}" class="glightbox" data-gallery="investment-gallery" data-title="{{ $gCaption }}" style="display: block; position: relative; border-radius: var(--radius-sm, 6px); overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.08); border: 1px solid var(--border-light, #e2e8f0); text-decoration: none;">
                                <img src="{{ $gPath }}" alt="{{ $gCaption }}" onerror="this.onerror=null; this.src='{{ asset('images/hero/hero_banner_civil_landmark.jpg') }}';" style="width: 100%; height: 140px; object-fit: cover; transition: transform 0.3s ease; display: block;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
                                <div style="position: absolute; bottom: 0; inset-inline: 0; background: linear-gradient(to top, rgba(0,0,0,0.75) 0%, transparent 100%); padding: 0.4rem 0.6rem; color: #fff; font-size: 0.75rem; font-weight: 500; display: flex; align-items: center; justify-content: space-between;">
                                    <span><i class="fa-solid fa-camera"></i> {{ $langId == 2 ? 'Photo #' : 'Ảnh #' }}{{ $idx + 1 }}</span>
                                    <i class="fa-solid fa-magnifying-glass-plus"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif

                <h2 class="inner-section-heading text-left">
                    {{ $langId == 2 ? 'PROJECT OVERVIEW & SPECIFICATIONS' : 'NỘI DUNG CHI TIẾT DỰ ÁN' }}
                </h2>
                <div class="article-body" style="margin-top: 1.5rem; line-height: 1.8;">
                    {!! \App\Services\HtmlSanitizerService::clean($iDesc->description ?? $iDesc->intro ?? '') !!}
                </div>
            </div>

            <div>
                <div class="spec-panel">
                    <h3 class="spec-panel-title">{{ $langId == 2 ? 'INVESTMENT PARAMETERS' : 'THÔNG SỐ ĐẦU TƯ' }}</h3>

                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Total Capital' : 'Tổng vốn đầu tư' }}</span>
                        <span class="spec-value" style="color: var(--orange-accent);">{{ $investment->total_capital }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Location' : 'Địa điểm' }}</span>
                        <span class="spec-value">{{ $investment->location }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Land Area' : 'Diện tích quỹ đất' }}</span>
                        <span class="spec-value">{{ $investment->land_area }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Project Status' : 'Trạng thái tiến độ' }}</span>
                        <span class="spec-value">{{ $investment->project_status }}</span>
                    </div>

                    <a href="{{ route('contact.index') }}" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-envelope"></i> {{ $langId == 2 ? 'Contact for Investment Inquiries' : 'Liên hệ tư vấn đầu tư' }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
