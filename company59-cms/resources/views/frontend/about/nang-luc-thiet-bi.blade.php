{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
@extends('frontend.layouts.main')

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('nang_luc_thiet_bi') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('nang_luc_thiet_bi', $langId, $langId == 2 ? 'EQUIPMENT & HEAVY MACHINERY CAPACITY' : 'NĂNG LỰC CƠ GIỚI & THIẾT BỊ THI CÔNG') }}</h1>
        <p class="breadcrumbs"><a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / <span>{{ $langId == 2 ? 'Machinery & Equipment' : 'Năng lực thiết bị' }}</span></p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <h2 class="inner-section-heading">
            {{ \App\Helpers\BannerHelper::getSectionHeading('nang_luc_thiet_bi', $langId, $langId == 2 ? 'HEAVY MACHINERY & SPECIALIZED FLEET CAPACITY' : 'TRANG THIẾT BỊ & CƠ GIỚI THI CÔNG HIỆN ĐẠI') }}
        </h2>
        <p class="inner-section-subtitle">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('nang_luc_thiet_bi', $langId, $langId == 2 ? 'Modern specialized construction machinery synchronously imported from Germany and Japan.' : 'Sở hữu hệ thống máy móc, thiết bị cơ giới thi công tiên tiến đáp ứng mọi công trình quy mô lớn của Quân đội và Dân dụng.') }}
        </p>

        <div class="equip-grid">
            @forelse($equipmentList as $eq)
                @php 
                    $eqDesc = $eq->description($langId);
                    $eqImg = image_display_url($eq->image, 'images/hero/hero-infrastructure.jpg');
                @endphp
                @if($eqDesc)
                    <div class="equip-card">
                        <x-responsive-image
                            :src="$eqImg"
                            :alt="$eqDesc->name"
                            class="equip-card-img"
                            sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 33vw"
                            loading="lazy"
                            fallback="images/hero/hero-infrastructure.jpg"
                            data-fallback-src="{{ asset('images/hero/hero-infrastructure.jpg') }}" />
                        <div class="equip-card-body">
                            <span class="equip-card-tag">{{ $eq->category }}</span>
                            <h3 class="equip-card-name">{{ $eqDesc->name }}</h3>
                            <div class="equip-card-meta">
                                <p><i class="fa-solid fa-earth-americas" style="color: var(--blue-primary); margin-right: 4px;"></i> <strong>Xuất xứ:</strong> {{ $eq->origin }} &bull; <strong>Số lượng:</strong> {{ $eq->quantity }} máy</p>
                                <p style="margin-top:0.4rem; color: var(--text-muted);"><i class="fa-solid fa-gears" style="color: var(--orange-accent); margin-right: 4px;"></i> <strong>Thông số:</strong> {{ $eqDesc->specs }}</p>
                            </div>
                        </div>
                    </div>
                @endif
            @empty
                <div style="grid-column: 1 / -1; text-align: center; color: var(--text-muted); padding: 3rem;">
                    Đang cập nhật danh mục thiết bị thi công...
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
