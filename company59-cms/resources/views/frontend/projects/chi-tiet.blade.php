@extends('frontend.layouts.main')

@php 
    $pDesc = $project->description($langId); 
    $pTitle = $pDesc ? $pDesc->name : ($langId == 2 ? 'Project Details' : 'Chi tiết công trình');
    $pImg = ($project->image && file_exists(public_path($project->image))) 
        ? asset($project->image) 
        : (str_starts_with($project->image ?? '', 'http') ? $project->image : asset('images/hero/hero_banner_infrastructure.jpg'));
@endphp

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('cong_trinh') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $pTitle }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <a href="{{ route('projects.index') }}">{{ $langId == 2 ? 'Projects' : 'Công trình xây dựng' }}</a> / 
            <span>{{ \Illuminate\Support\Str::limit($pTitle, 35) }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 3rem;">
            <div>
                <!-- Main Image -->
                <div style="margin-bottom: 2rem;">
                    <x-responsive-image
                        :src="$pImg"
                        :alt="$pTitle"
                        sizes="(max-width: 900px) 100vw, 900px"
                        loading="eager"
                        decoding="async"
                        fetchpriority="high"
                        fallback="images/hero/hero_banner_infrastructure.jpg"
                        data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}"
                        style="width: 100%; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);" />
                </div>

                @if($project->images && $project->images->count() > 0)
                    <h3 style="color: var(--blue-primary); font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800; margin-bottom: 1rem;">
                        <i class="fa-solid fa-images"></i> {{ $langId == 2 ? 'PROJECT PHOTO GALLERY' : 'THƯ VIỆN HÌNH ẢNH CÔNG TRÌNH' }}
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 2.5rem;">
                        @foreach($project->images as $gImg)
                            @php
                                $gPath = ($gImg->image && file_exists(public_path($gImg->image))) 
                                    ? asset($gImg->image) 
                                    : (str_starts_with($gImg->image ?? '', 'http') ? $gImg->image : asset('images/hero/hero_banner_infrastructure.jpg'));
                            @endphp
                            <a href="{{ $gPath }}" class="glightbox" data-gallery="project-gallery">
                                <img src="{{ $gPath }}" alt="Gallery Image" data-fallback-src="{{ asset('images/hero/hero_banner_infrastructure.jpg') }}" style="width: 100%; height: 130px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-light); transition: transform 0.2s; cursor: zoom-in;" class="gallery-zoom-img">
                            </a>
                        @endforeach
                    </div>
                @endif

                <h2 class="inner-section-heading text-left">
                    {{ $langId == 2 ? 'PROJECT SPECIFICATIONS & SCOPE OF WORK' : 'NỘI DUNG CHI TIẾT CÔNG TRÌNH' }}
                </h2>
                <div class="article-body" style="margin-top: 1.5rem; line-height: 1.8;">
                    {!! \App\Services\HtmlSanitizerService::clean($pDesc->description ?? $pDesc->intro ?? '') !!}
                </div>
            </div>

            <!-- Project Specs Sidebar -->
            <div>
                <div class="spec-panel">
                    <h3 class="spec-panel-title">{{ $langId == 2 ? 'PROJECT OVERVIEW' : 'THÔNG TIN DỰ ÁN' }}</h3>

                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Investor' : 'Chủ đầu tư' }}</span>
                        <span class="spec-value">{{ $project->investor }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Location' : 'Địa điểm' }}</span>
                        <span class="spec-value">{{ $project->location }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Scale' : 'Quy mô' }}</span>
                        <span class="spec-value">{{ $project->scale }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Duration' : 'Thời gian thi công' }}</span>
                        <span class="spec-value">{{ $project->execution_time }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label">{{ $langId == 2 ? 'Contractor Role' : 'Vai trò nhà thầu' }}</span>
                        <span class="spec-value">{{ $project->role }}</span>
                    </div>

                    <a href="{{ route('contact.index') }}" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-envelope"></i> {{ $langId == 2 ? 'Project Consultation Request' : 'Liên hệ tư vấn dự án' }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
