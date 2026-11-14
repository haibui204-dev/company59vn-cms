@extends('frontend.layouts.main')

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('cong_ty_thanh_vien') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('cong_ty_thanh_vien', $langId, lang_is('en', $langId) ? 'MEMBER ENTERPRISES & NATIONWIDE BRANCHES' : 'HỆ THỐNG ĐƠN VỊ THÀNH VIÊN & CHI NHÁNH') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ lang_is('en', $langId) ? 'Subsidiaries' : 'Đơn vị thành viên' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <h2 class="inner-section-heading">
            {{ \App\Helpers\BannerHelper::getSectionHeading('cong_ty_thanh_vien', $langId, lang_is('en', $langId) ? 'NATIONWIDE ENTERPRISES & OPERATIONAL NETWORK' : 'MẠNG LƯỚI ĐƠN VỊ & CHI NHÁNH TRÊN TOÀN QUỐC') }}
        </h2>
        <p class="inner-section-subtitle">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('cong_ty_thanh_vien', $langId, lang_is('en', $langId) ? 'Specialized enterprises and regional branches under Company 59 executing major engineering projects.' : 'Các xí nghiệp, chi nhánh trực thuộc Công ty 59 đảm nhiệm thi công dự án khắp các vùng miền.') }}
        </p>

        <div class="sub-grid">
            @foreach($subsidiaries as $sub)
                @php 
                    $subDesc = $sub->description($langId);
                    $logoPath = safe_image_url($sub->logo, asset('images/logo-vi.png'));
                @endphp
                @if($subDesc)
                    <div class="sub-card">
                        <img src="{{ $logoPath }}" alt="{{ $subDesc->name }}" class="sub-card-logo" data-fallback-src="{{ asset('images/logo-vi.png') }}">
                        <h3 class="sub-card-name"><a href="{{ detail_url($sub, 'subsidiaries.show') }}">{{ $subDesc->name }}</a></h3>
                        <p class="sub-card-intro">{{ $subDesc->short_intro }}</p>
                        <div class="sub-card-contact">
                            <p><i class="fa-solid fa-location-dot"></i> {{ $sub->address }}</p>
                            <p class="mt-025"><i class="fa-solid fa-phone"></i> {{ $sub->phone }}</p>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-2">
            {{ $subsidiaries->links('vendor.pagination.custom') }}
        </div>
    </div>
</section>
@endsection
