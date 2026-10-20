@extends('frontend.layouts.main')

@section('title', ($langId == 2 ? 'Member Enterprises & Branches' : 'Đơn Vị Thành Viên & Chi Nhánh') . ' | ' . ($langId == 2 ? 'COMPANY 59 - MOD' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG'))

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('cong_ty_thanh_vien') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('cong_ty_thanh_vien', $langId, $langId == 2 ? 'MEMBER ENTERPRISES & NATIONWIDE BRANCHES' : 'HỆ THỐNG ĐƠN VỊ THÀNH VIÊN & CHI NHÁNH') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'Subsidiaries' : 'Đơn vị thành viên' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <h2 class="inner-section-heading">
            {{ \App\Helpers\BannerHelper::getSectionHeading('cong_ty_thanh_vien', $langId, $langId == 2 ? 'NATIONWIDE ENTERPRISES & OPERATIONAL NETWORK' : 'MẠNG LƯỚI ĐƠN VỊ & CHI NHÁNH TRÊN TOÀN QUỐC') }}
        </h2>
        <p class="inner-section-subtitle">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('cong_ty_thanh_vien', $langId, $langId == 2 ? 'Specialized enterprises and regional branches under Company 59 executing major engineering projects.' : 'Các xí nghiệp, chi nhánh trực thuộc Công ty 59 đảm nhiệm thi công dự án khắp các vùng miền.') }}
        </p>

        <div class="sub-grid">
            @foreach($subsidiaries as $sub)
                @php 
                    $subDesc = $sub->description($langId);
                    $logoPath = ($sub->logo && file_exists(public_path($sub->logo))) 
                        ? asset($sub->logo) 
                        : (str_starts_with($sub->logo ?? '', 'http') ? $sub->logo : asset('images/logo-vi.png'));
                @endphp
                @if($subDesc)
                    <div class="sub-card">
                        <img src="{{ $logoPath }}" alt="{{ $subDesc->name }}" class="sub-card-logo" onerror="this.onerror=null; this.src='{{ asset('images/logo-vi.png') }}';">
                        <h3 class="sub-card-name"><a href="{{ url('cong-ty-thanh-vien/' . $sub->congtythanhvien_id) }}">{{ $subDesc->name }}</a></h3>
                        <p class="sub-card-intro">{{ $subDesc->short_intro }}</p>
                        <div class="sub-card-contact">
                            <p><i class="fa-solid fa-location-dot"></i> {{ $sub->address }}</p>
                            <p style="margin-top: 0.25rem;"><i class="fa-solid fa-phone"></i> {{ $sub->phone }}</p>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endsection
