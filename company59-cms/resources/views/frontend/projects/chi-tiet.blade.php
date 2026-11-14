@extends('frontend.layouts.main')

@php 
    $pDesc = $project->description($langId); 
    $pTitle = $pDesc ? $pDesc->name : (lang_is('en', $langId) ? 'Project Details' : 'Chi tiết công trình');
    $pImg = safe_image_url($project->image, asset('images/hero/hero_banner_infrastructure.jpg'));
@endphp

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('cong_trinh') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $pTitle }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ lang_is('en', $langId) ? 'Home' : 'Trang chủ' }}</a> /
            <a href="{{ route('projects.index') }}">{{ lang_is('en', $langId) ? 'Projects' : 'Công trình xây dựng' }}</a> /
            <span>{{ \Illuminate\Support\Str::limit($pTitle, 35) }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="grid grid-21 gap-3">
            <div>
                <!-- Main Image -->
                <div class="mb-2">
                    <x-responsive-image class="w-100 rounded-md shadow-sm"
                        :src="$pImg"
                        :alt="$pTitle"
                        sizes="(max-width: 900px) 100vw, 900px"
                        loading="eager"
                        decoding="async"
                        fetchpriority="high"
                        fallback="images/hero/hero_banner_infrastructure.jpg"
                        data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}"
                        />
                </div>

                @if($project->images && $project->images->count() > 0)
                    <h2 class="text-blue font-heading fs-125 fw-800 mb-1">
                        <i class="fa-solid fa-images"></i> {{ lang_is('en', $langId) ? 'PROJECT PHOTO GALLERY' : 'THƯ VIỆN HÌNH ẢNH CÔNG TRÌNH' }}
                    </h2>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 2.5rem;">
                        @foreach($project->images as $gImg)
                            @php
                                $gPath = safe_image_url($gImg->image, asset('images/hero/hero_banner_infrastructure.jpg'));
                            @endphp
                            <a href="{{ $gPath }}" class="glightbox" data-gallery="project-gallery">
                                <img src="{{ $gPath }}" alt="Gallery Image" data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}" style="width: 100%; height: 130px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-light); transition: transform 0.2s; cursor: zoom-in;" class="gallery-zoom-img">
                            </a>
                        @endforeach
                    </div>
                @endif

                <h2 class="inner-section-heading text-left">
                    {{ lang_is('en', $langId) ? 'PROJECT SPECIFICATIONS & SCOPE OF WORK' : 'NỘI DUNG CHI TIẾT CÔNG TRÌNH' }}
                </h2>
                <div class="article-body mt-15 leading-18">
                    {!! \App\Services\HtmlSanitizerService::clean($pDesc->description ?? $pDesc->intro ?? '') !!}
                </div>
            </div>

            <!-- Project Specs Sidebar -->
            <div>
                <div class="spec-panel">
                    <h3 class="spec-panel-title">{{ lang_is('en', $langId) ? 'PROJECT OVERVIEW' : 'THÔNG TIN DỰ ÁN' }}</h3>

                    <div class="spec-row">
                        <span class="spec-label">{{ lang_is('en', $langId) ? 'Investor' : 'Chủ đầu tư' }}</span>
                        <span class="spec-value">{{ $project->investor }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ lang_is('en', $langId) ? 'Location' : 'Địa điểm' }}</span>
                        <span class="spec-value">{{ $project->location }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ lang_is('en', $langId) ? 'Scale' : 'Quy mô' }}</span>
                        <span class="spec-value">{{ $project->scale }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ lang_is('en', $langId) ? 'Duration' : 'Thời gian thi công' }}</span>
                        <span class="spec-value">{{ $project->execution_time }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ lang_is('en', $langId) ? 'Contractor Role' : 'Vai trò nhà thầu' }}</span>
                        <span class="spec-value">{{ $project->role }}</span>
                    </div>

                    <a href="{{ route('contact.index') }}" class="btn btn-primary w-100 justify-center mt-15 flex items-center gap-05">
                        <i class="fa-solid fa-envelope"></i> {{ lang_is('en', $langId) ? 'Project Consultation Request' : 'Liên hệ tư vấn dự án' }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
