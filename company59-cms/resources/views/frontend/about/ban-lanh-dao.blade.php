@extends('frontend.layouts.main')

@section('content')
@php $isEn = lang_is('en', $langId); @endphp
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('ban_lanh_dao') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('ban_lanh_dao', $langId, $isEn ? 'EXECUTIVE LEADERSHIP BOARD' : 'BAN LÃNH ĐẠO CÔNG TY 59') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $isEn ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ $isEn ? 'Leadership' : 'Ban lãnh đạo' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <!-- SECTION 1: BAN LÃNH ĐẠO & BAN GIÁM ĐỐC / BOARD OF DIRECTORS -->
        <div class="leadership-section-block" style="margin-bottom: 4rem;">
            <div style="text-align: center; margin-bottom: 2.5rem;">
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(245, 158, 11, 0.1); color: #d97706; padding: 0.4rem 1rem; border-radius: 50px; font-weight: 700; font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase; margin-bottom: 0.75rem; border: 1px solid rgba(245, 158, 11, 0.25);">
                    <i class="fa-solid fa-star"></i> {{ $isEn ? 'Executive Command' : 'Cơ Quan Đầu Não Lãnh Đạo' }}
                </div>
                <h2 class="inner-section-heading" style="margin-bottom: 0.5rem;">
                    {{ $isEn ? 'BOARD OF DIRECTORS & EXECUTIVE MANAGEMENT' : 'HỘI ĐỒNG THÀNH VIÊN & BAN GIÁM ĐỐC' }}
                </h2>
                <p class="inner-section-subtitle" style="margin-bottom: 0;">
                    {{ $isEn ? 'Military leadership discipline combined with modern corporate management, driving sustainable development.' : 'Bản lĩnh chỉ huy quân đội, tư duy quản trị hiện đại, dẫn dắt Công ty 59 phát triển vững chắc.' }}
                </p>
            </div>

            <div class="person-grid">
                @foreach($boardLeaders as $l)
                    @php 
                        $lDesc = $l->description($langId);
                        $avatarPath = image_display_url($l->avatar, 'images/hero/hero-defense-hq.jpg');
                    @endphp
                    @if($lDesc)
                        <div class="person-card">
                            <div class="person-card-avatar-box">
                                <x-responsive-image
                                    :src="$avatarPath"
                                    :alt="$lDesc->name"
                                    class="person-card-avatar"
                                    sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 300px"
                                    loading="lazy"
                                    fallback="images/hero/hero-defense-hq.jpg"
                                    data-fallback-src="{{ asset('images/hero/hero-defense-hq.jpg') }}" />
                                @if($l->military_rank)
                                    <span class="person-card-rank-badge"><i class="fa-solid fa-star"></i> {{ $l->military_rank }}</span>
                                @endif
                            </div>
                            <div class="person-card-body">
                                <h3 class="person-card-name">{{ $lDesc->name }}</h3>
                                <p class="person-card-role" style="color: var(--orange-accent, #e65100); font-weight: 700;">{{ $lDesc->role }}</p>

                                @if($l->experience_years || $l->projects_count || $l->awards_count)
                                    <div class="person-metrics-strip">
                                        <div class="person-metric-item">
                                            <span class="person-metric-val">{{ $l->experience_years ?? 25 }}</span>
                                            <span class="person-metric-lbl">{{ $isEn ? 'Yrs Exp' : 'Năm KN' }}</span>
                                        </div>
                                        <div class="person-metric-item">
                                            <span class="person-metric-val">{{ $l->projects_count ?? 30 }}+</span>
                                            <span class="person-metric-lbl">{{ $isEn ? 'Projects' : 'Công trình' }}</span>
                                        </div>
                                        <div class="person-metric-item">
                                            <span class="person-metric-val">{{ $l->awards_count ?? 15 }}</span>
                                            <span class="person-metric-lbl">{{ $isEn ? 'Awards' : 'Danh hiệu' }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if(!empty($lDesc->bio) && strtolower(trim($lDesc->bio)) !== 'test')
                                    <p class="person-card-bio">{{ $lDesc->bio }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- SECTION 2: CHỈ HUY CÁC PHÒNG BAN CHỨC NĂNG / DEPARTMENT HEADS -->
        @if($deptLeaders && $deptLeaders->count() > 0)
            <div class="leadership-section-block" style="padding-top: 3rem; border-top: 2px dashed var(--border-light, #e2e8f0);">
                <div style="text-align: center; margin-bottom: 2.5rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(2, 132, 199, 0.1); color: #0284c7; padding: 0.4rem 1rem; border-radius: 50px; font-weight: 700; font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase; margin-bottom: 0.75rem; border: 1px solid rgba(2, 132, 199, 0.25);">
                        <i class="fa-solid fa-building-user"></i> {{ $isEn ? 'Functional Divisions' : 'Cơ Quan Tham Mưu & Điều Hành' }}
                    </div>
                    <h2 class="inner-section-heading" style="margin-bottom: 0.5rem;">
                        {{ $isEn ? 'DEPARTMENT HEADS & FUNCTIONAL DIVISIONS' : 'CHỈ HUY CÁC PHÒNG BAN CHỨC NĂNG' }}
                    </h2>
                    <p class="inner-section-subtitle" style="margin-bottom: 0;">
                        {{ $isEn ? 'Professional, dedicated officers executing technical, administrative, and strategic operations.' : 'Đội ngũ cán bộ chỉ huy phòng ban chuyên nghiệp, mẫn cán, đảm bảo công tác tham mưu và thực thi hiệu quả.' }}
                    </p>
                </div>

                <div class="person-grid" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));">
                    @foreach($deptLeaders as $l)
                        @php 
                            $lDesc = $l->description($langId);
                            $avatarPath = image_display_url($l->avatar, 'images/hero/hero-defense-hq.jpg');
                        @endphp
                        @if($lDesc)
                            <div class="person-card" style="border-top: 3px solid #0284c7;">
                                <div class="person-card-avatar-box">
                                    <x-responsive-image
                                        :src="$avatarPath"
                                        :alt="$lDesc->name"
                                        class="person-card-avatar"
                                        sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 300px"
                                        loading="lazy"
                                        fallback="images/hero/hero-defense-hq.jpg"
                                        data-fallback-src="{{ asset('images/hero/hero-defense-hq.jpg') }}" />
                                    @if($l->military_rank)
                                        <span class="person-card-rank-badge" style="background: linear-gradient(135deg, #0c4a6e 0%, #0369a1 100%); color: #bae6fd; border-color: rgba(186, 230, 253, 0.4);">
                                            <i class="fa-solid fa-shield-halved"></i> {{ $l->military_rank }}
                                        </span>
                                    @endif
                                </div>
                                <div class="person-card-body">
                                    <h3 class="person-card-name">{{ $lDesc->name }}</h3>
                                    <p class="person-card-role" style="color: #0284c7; font-weight: 700;">{{ $lDesc->role }}</p>

                                    @if($l->experience_years || $l->projects_count || $l->awards_count)
                                        <div class="person-metrics-strip">
                                            <div class="person-metric-item">
                                                <span class="person-metric-val">{{ $l->experience_years ?? 20 }}</span>
                                                <span class="person-metric-lbl">{{ $isEn ? 'Yrs Exp' : 'Năm KN' }}</span>
                                            </div>
                                            <div class="person-metric-item">
                                                <span class="person-metric-val">{{ $l->projects_count ?? 15 }}+</span>
                                                <span class="person-metric-lbl">{{ $isEn ? 'Projects' : 'Dự án' }}</span>
                                            </div>
                                            <div class="person-metric-item">
                                                <span class="person-metric-val">{{ $l->awards_count ?? 5 }}</span>
                                                <span class="person-metric-lbl">{{ $isEn ? 'Awards' : 'Khen thưởng' }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    @if(!empty($lDesc->bio) && strtolower(trim($lDesc->bio)) !== 'test')
                                        <p class="person-card-bio">{{ $lDesc->bio }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
