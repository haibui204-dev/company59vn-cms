@extends('frontend.layouts.main')

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('du_an_dau_tu') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('du_an_dau_tu', $langId, lang_is('en', $langId) ? 'STRATEGIC INVESTMENT & REAL ESTATE PROJECTS' : 'DỰ ÁN ĐẦU TƯ & BẤT ĐỘNG SẢN') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ lang_is('en', $langId) ? 'Investments' : 'Dự án đầu tư' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <h2 class="inner-section-heading">
            {{ \App\Helpers\BannerHelper::getSectionHeading('du_an_dau_tu', $langId, lang_is('en', $langId) ? 'STRATEGIC REAL ESTATE & INDUSTRIAL LAND RESERVES' : 'DANH MỤC DỰ ÁN ĐẦU TƯ TRỌNG ĐIỂM') }}
        </h2>
        <p class="inner-section-subtitle">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('du_an_dau_tu', $langId, lang_is('en', $langId) ? 'High-potential commercial, residential, and industrial park investment portfolio.' : 'Hệ thống quỹ đất sạch, dự án nhà ở quân đội và khu công nghiệp sinh thái quy mô lớn.') }}
        </p>

        <div class="projects-grid">
            @foreach($investments as $inv)
                @php 
                    $iDesc = $inv->description($langId); 
                    $invImg = image_display_url($inv->image, 'images/hero/hero_banner_civil_landmark.jpg');
                @endphp
                @if($iDesc)
                    <div class="project-card">
                        <div class="project-thumb-box">
                            <x-responsive-image
                                :src="$invImg"
                                :alt="$iDesc->name"
                                sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 33vw"
                                loading="lazy"
                                fallback="images/hero/hero_banner_civil_landmark.jpg"
                                data-fallback-src="{{ asset('images/hero/hero_banner_civil_landmark.jpg') }}" />
                            <span class="project-category-badge" style="background: linear-gradient(135deg, #f37021 0%, #d8580c 100%); color: #fff; font-weight: 700;">{{ $inv->total_capital }}</span>
                        </div>
                        <div class="project-details">
                            <h3 class="project-name"><a href="{{ detail_url($inv, 'investments.show') }}">{{ $iDesc->name }}</a></h3>
                            <p class="project-snippet"><i class="fa-solid fa-location-dot text-orange"></i> {{ $inv->location }} &bull; <i class="fa-solid fa-ruler text-blue"></i> {{ $inv->land_area }}</p>
                            <p class="fs-09 text-muted mb-1">{{ \Illuminate\Support\Str::limit($iDesc->intro, 110) }}</p>
                            <a href="{{ detail_url($inv, 'investments.show') }}" class="btn-detail-link" aria-label="{{ (lang_is('en', $langId) ? 'View details: ' : 'Xem chi tiết: ').$iDesc->name }}">
                                {{ lang_is('en', $langId) ? 'View Details' : 'Xem chi tiết' }} <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endsection
