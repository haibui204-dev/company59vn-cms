@extends('frontend.layouts.main')

@section('content')
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('bao_cao_nang_luc') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('bao_cao_nang_luc', $langId, lang_is('en', $langId) ? 'CAPACITY & FINANCIAL REPORT 2026' : 'BÁO CÁO SỐ LIỆU NĂNG LỰC 2026') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ lang_is('en', $langId) ? 'Capacity Report' : 'Báo cáo năng lực' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container" style="max-width: 950px;">
        <h2 class="inner-section-heading text-center block mb-05">
            {{ \App\Helpers\BannerHelper::getSectionHeading('bao_cao_nang_luc', $langId, lang_is('en', $langId) ? 'CAPACITY PROFILE & AUDITED FINANCIAL REPORTS' : 'HỒ SƠ NĂNG LỰC & BÁO CÁO TÀI CHÍNH') }}
        </h2>
        <p class="inner-section-subtitle text-center mb-3">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('bao_cao_nang_luc', $langId, lang_is('en', $langId) ? 'Download official documentation on engineering capacity, financial standing and ISO quality audits of Company 59.' : 'Tải xuống tài liệu chính thức về năng lực thi công, tài chính và kiểm định chất lượng Công ty 59.') }}
        </p>

        @foreach($reports as $r)
            @php $rDesc = $r->description($langId); @endphp
            @if($rDesc)
                <div class="job-card flex items-center justify-between flex-wrap gap-125">
                    <div class="flex items-center gap-125">
                        <div style="width: 55px; height: 55px; background: #fee2e2; color: #dc2626; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 1.8rem; flex-shrink: 0;">
                            <i class="fa-solid fa-file-pdf"></i>
                        </div>
                        <div>
                            <h3 class="job-title" style="font-size: 1.15rem; margin-bottom: 0.25rem;">{{ $rDesc->title }}</h3>
                            <p style="font-size: 0.875rem; color: var(--text-muted);">
                                {{ $rDesc->description }} &bull; {{ lang_is('en', $langId) ? 'Size:' : 'Dung lượng:' }} {{ $r->file_size }} &bull; Version: {{ $r->file_version }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ safe_image_url($r->file_pdf, '#') }}" target="_blank" rel="noopener" download class="btn-primary">
                        <i class="fa-solid fa-download"></i> {{ lang_is('en', $langId) ? 'Download PDF' : 'Tải Báo Cáo PDF' }}
                    </a>
                </div>
            @endif
        @endforeach
    </div>
</section>
@endsection
