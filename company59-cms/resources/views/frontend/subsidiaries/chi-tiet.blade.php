@extends('frontend.layouts.main')

@php 
    $subDesc = $subsidiary->description($langId); 
    $subTitle = $subDesc ? $subDesc->name : (lang_is('en', $langId) ? 'Member Enterprise' : 'Chi tiết đơn vị');
    $logoPath = safe_image_url($subsidiary->logo, asset('images/logo-vi.png'));
@endphp

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('cong_ty_thanh_vien') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $subTitle }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <a href="{{ route('subsidiaries.index') }}">{{ lang_is('en', $langId) ? 'Subsidiaries' : 'Đơn vị thành viên' }}</a> /
            <span>{{ \Illuminate\Support\Str::limit($subTitle, 35) }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="grid grid-21 gap-3">
            <div>
                <h2 class="inner-section-heading text-left">
                    {{ lang_is('en', $langId) ? 'ENTERPRISE PROFILE & CAPABILITIES' : 'NỘI DUNG GIỚI THIỆU ĐƠN VỊ' }}
                </h2>
                <div class="article-body mt-15 leading-18">
                    {!! \App\Services\HtmlSanitizerService::clean($subDesc->description ?? $subDesc->short_intro ?? '') !!}
                </div>
            </div>

            <div>
                <div class="spec-panel">
                    @if($subsidiary->logo)
                        <img src="{{ $logoPath }}" alt="Logo" data-fallback-src="{{ asset('images/logo-vi.png') }}" style="height: 60px; object-fit: contain; margin-bottom: 1.25rem;">
                    @endif
                    <h3 class="spec-panel-title">{{ lang_is('en', $langId) ? 'CONTACT INFORMATION' : 'THÔNG TIN LIÊN HỆ' }}</h3>
                    <div class="spec-row">
                        <span class="spec-label">{{ lang_is('en', $langId) ? 'Address' : 'Địa chỉ' }}</span>
                        <span class="spec-value">{{ $subsidiary->address }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ lang_is('en', $langId) ? 'Phone' : 'Điện thoại' }}</span>
                        <span class="spec-value">{{ $subsidiary->phone }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">Email</span>
                        <span class="spec-value">{{ $subsidiary->email }}</span>
                    </div>
                    @php $websiteUrl = safe_url($subsidiary->website, ''); @endphp
                    @if($websiteUrl !== '')
                        <div class="spec-row">
                            <span class="spec-label">Website</span>
                            <span class="spec-value"><a class="text-blue" href="{{ $websiteUrl }}" target="_blank" rel="noopener">{{ $subsidiary->website }}</a></span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
