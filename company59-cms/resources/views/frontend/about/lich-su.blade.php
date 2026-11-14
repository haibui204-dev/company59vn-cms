@extends('frontend.layouts.main')

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('lich_su') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('lich_su', $langId, lang_is('en', $langId) ? 'TRADITIONAL HISTORY & MILESTONES (1977 - 2026)' : 'LỊCH SỬ TRUYỀN THỐNG (1977 - 2026)') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ lang_is('en', $langId) ? 'Traditional History' : 'Lịch sử truyền thống' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <h2 class="inner-section-heading text-center block mb-05">
            {{ \App\Helpers\BannerHelper::getSectionHeading('lich_su', $langId, lang_is('en', $langId) ? 'HISTORICAL DEVELOPMENT MILESTONES' : 'CÁC CỘT MỐC LỊCH SỬ PHÁT TRIỂN') }}
        </h2>
        <p class="inner-section-subtitle text-center mb-3">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('lich_su', $langId, lang_is('en', $langId) ? 'Nearly 50 years journey of construction, devotion, and sustainable development of Company 59.' : 'Hành trình gần 50 năm xây dựng, trưởng thành và phát triển vững chắc của Công ty 59.') }}
        </p>

        <div class="timeline-container">
            @foreach($events as $e)
                @php $eDesc = $e->description($langId); @endphp
                @if($eDesc)
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-card">
                            <span class="timeline-year">{{ $e->year }}</span>
                            <h3 class="timeline-title">{{ $eDesc->title }}</h3>
                            <p class="timeline-summary">{{ $eDesc->summary }}</p>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endsection
