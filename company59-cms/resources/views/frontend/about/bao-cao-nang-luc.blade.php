@extends('frontend.layouts.main')

@section('title', ($langId == 2 ? 'Capacity & Financial Report 2026' : 'Báo Cáo Số Liệu Năng Lực 2026') . ' | ' . ($langId == 2 ? 'COMPANY 59 - MOD' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG'))

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('bao_cao_nang_luc') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('bao_cao_nang_luc', $langId, $langId == 2 ? 'CAPACITY & FINANCIAL REPORT 2026' : 'BÁO CÁO SỐ LIỆU NĂNG LỰC 2026') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'Capacity Report' : 'Báo cáo năng lực' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container" style="max-width: 950px;">
        <h2 class="inner-section-heading" style="text-align: center; display: block; margin-bottom: 0.5rem;">
            {{ \App\Helpers\BannerHelper::getSectionHeading('bao_cao_nang_luc', $langId, $langId == 2 ? 'CAPACITY PROFILE & AUDITED FINANCIAL REPORTS' : 'HỒ SƠ NĂNG LỰC & BÁO CÁO TÀI CHÍNH') }}
        </h2>
        <p class="inner-section-subtitle" style="text-align: center; margin-bottom: 3rem;">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('bao_cao_nang_luc', $langId, $langId == 2 ? 'Download official documentation on engineering capacity, financial standing and ISO quality audits of Company 59.' : 'Tải xuống tài liệu chính thức về năng lực thi công, tài chính và kiểm định chất lượng Công ty 59.') }}
        </p>

        @foreach($reports as $r)
            @php $rDesc = $r->description($langId); @endphp
            @if($rDesc)
                <div class="job-card" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem;">
                    <div style="display: flex; align-items: center; gap: 1.25rem;">
                        <div style="width: 55px; height: 55px; background: #fee2e2; color: #dc2626; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; font-size: 1.8rem; flex-shrink: 0;">
                            <i class="fa-solid fa-file-pdf"></i>
                        </div>
                        <div>
                            <h3 class="job-title" style="font-size: 1.15rem; margin-bottom: 0.25rem;">{{ $rDesc->title }}</h3>
                            <p style="font-size: 0.875rem; color: var(--text-muted);">
                                {{ $rDesc->description }} &bull; {{ $langId == 2 ? 'Size:' : 'Dung lượng:' }} {{ $r->file_size }} &bull; Version: {{ $r->file_version }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ asset($r->file_pdf) }}" target="_blank" download class="btn-primary">
                        <i class="fa-solid fa-download"></i> {{ $langId == 2 ? 'Download PDF' : 'Tải Báo Cáo PDF' }}
                    </a>
                </div>
            @endif
        @endforeach
    </div>
</section>
@endsection
