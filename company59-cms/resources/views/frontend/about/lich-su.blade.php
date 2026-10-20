@extends('frontend.layouts.main')

@section('title', ($langId == 2 ? 'Traditional History (1977 - 2026)' : 'Lịch Sử Truyền Thống (1977 - 2026)') . ' | ' . ($langId == 2 ? 'COMPANY 59 - MOD' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG'))

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('lich_su') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('lich_su', $langId, $langId == 2 ? 'TRADITIONAL HISTORY & MILESTONES (1977 - 2026)' : 'LỊCH SỬ TRUYỀN THỐNG (1977 - 2026)') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'Traditional History' : 'Lịch sử truyền thống' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <h2 class="inner-section-heading" style="text-align: center; display: block; margin-bottom: 0.5rem;">
            {{ \App\Helpers\BannerHelper::getSectionHeading('lich_su', $langId, $langId == 2 ? 'HISTORICAL DEVELOPMENT MILESTONES' : 'CÁC CỘT MỐC LỊCH SỬ PHÁT TRIỂN') }}
        </h2>
        <p class="inner-section-subtitle" style="text-align: center; margin-bottom: 3rem;">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('lich_su', $langId, $langId == 2 ? 'Nearly 50 years journey of construction, devotion, and sustainable development of Company 59.' : 'Hành trình gần 50 năm xây dựng, trưởng thành và phát triển vững chắc của Công ty 59.') }}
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
