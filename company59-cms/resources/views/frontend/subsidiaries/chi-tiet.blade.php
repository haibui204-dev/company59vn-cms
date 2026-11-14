{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
@extends('frontend.layouts.main')

@php 
    $subDesc = $subsidiary->description($langId); 
    $subTitle = $subDesc ? $subDesc->name : ($langId == 2 ? 'Member Enterprise' : 'Chi tiết đơn vị');
    $logoPath = safe_image_url($subsidiary->logo, asset('images/logo-vi.png'));
@endphp

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('cong_ty_thanh_vien') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $subTitle }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <a href="{{ route('subsidiaries.index') }}">{{ $langId == 2 ? 'Subsidiaries' : 'Đơn vị thành viên' }}</a> / 
            <span>{{ \Illuminate\Support\Str::limit($subTitle, 35) }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 3rem;">
            <div>
                <h2 class="inner-section-heading text-left">
                    {{ $langId == 2 ? 'ENTERPRISE PROFILE & CAPABILITIES' : 'NỘI DUNG GIỚI THIỆU ĐƠN VỊ' }}
                </h2>
                <div class="article-body" style="margin-top: 1.5rem; line-height: 1.8;">
                    {!! \App\Services\HtmlSanitizerService::clean($subDesc->description ?? $subDesc->short_intro ?? '') !!}
                </div>
            </div>

            <div>
                <div class="spec-panel">
                    @if($subsidiary->logo)
                        <img src="{{ $logoPath }}" alt="Logo" data-fallback-src="{{ asset('images/logo-vi.png') }}" style="height: 60px; object-fit: contain; margin-bottom: 1.25rem;">
                    @endif
                    <h3 class="spec-panel-title">{{ $langId == 2 ? 'CONTACT INFORMATION' : 'THÔNG TIN LIÊN HỆ' }}</h3>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Address' : 'Địa chỉ' }}</span>
                        <span class="spec-value">{{ $subsidiary->address }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Phone' : 'Điện thoại' }}</span>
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
                            <span class="spec-value"><a href="{{ $websiteUrl }}" target="_blank" rel="noopener" style="color: var(--blue-primary);">{{ $subsidiary->website }}</a></span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
