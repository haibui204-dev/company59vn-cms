{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
<!-- ================= 1. HERO SHOWCASE SECTION ================= -->
<section class="hero-section" id="hero">
    <div class="hero-slider" id="hero-slider">
        @if($slides->isEmpty())
            <h1 class="hero-title">{{ $langId == 2 ? 'COMPANY 59 - MINISTRY OF NATIONAL DEFENCE' : 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG' }}</h1>
        @endif
        @foreach($slides as $index => $slide)
            @php
                $sDesc = $slide->description($langId);
            @endphp
            <div class="hero-slide {{ $index === 0 ? 'active' : '' }}">
                <x-responsive-image
                    :src="$slide->background_image"
                    alt=""
                    class="hero-slide-media"
                    sizes="100vw"
                    :loading="$index === 0 ? 'eager' : 'lazy'"
                    decoding="async"
                    :fetchpriority="$index === 0 ? 'high' : null"
                    fallback="images/hero/hero_banner_defense_hq.jpg" />
                <div class="hero-slide-overlay"></div>
                <div class="container hero-content-wrapper">
                    <div class="hero-left-content">
                        @if($sDesc)
                            <div class="hero-badge-group">
                                @if($sDesc->badge_text_1)
                                    <span class="hero-badge">
                                        <i class="{{ $sDesc->badge_icon_1 ?? 'fa-solid fa-shield-halved' }}"></i>
                                        {{ $sDesc->badge_text_1 }}
                                    </span>
                                @endif
                                @if($sDesc->badge_text_2)
                                    <span class="hero-badge">
                                        <i class="{{ $sDesc->badge_icon_2 ?? 'fa-solid fa-medal' }}"></i>
                                        {{ $sDesc->badge_text_2 }}
                                    </span>
                                @endif
                            </div>

                            @if($index === 0)
                                <h1 class="hero-title" data-aos="fade-up" data-aos-duration="1000">{!! \App\Services\HtmlSanitizerService::clean(strip_tags($sDesc->title, '<br><br/><span><b><strong><i><em>')) !!}</h1>
                            @else
                                <h2 class="hero-title" data-aos="fade-up" data-aos-duration="1000">{!! \App\Services\HtmlSanitizerService::clean(strip_tags($sDesc->title, '<br><br/><span><b><strong><i><em>')) !!}</h2>
                            @endif
                            <p class="hero-desc" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="200">{{ $sDesc->description }}</p>

                            <div class="hero-btn-group">
                                @if($sDesc->cta_primary_text)
                                    <a href="{{ locale_url($sDesc->cta_primary_link ?? '#projects') }}" class="btn-primary">
                                        {{ $sDesc->cta_primary_text }} <i class="{{ $sDesc->cta_primary_icon ?? 'fa-solid fa-arrow-right' }}"></i>
                                    </a>
                                @endif
                                @if($sDesc->cta_secondary_text)
                                    <a href="{{ locale_url($sDesc->cta_secondary_link ?? '#about') }}" class="btn-secondary">
                                        {{ $sDesc->cta_secondary_text }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                    
                    <div class="hero-stats-panel">
                        <div class="hero-stat-item">
                            <span class="hero-stat-num">{{ $heroStats['stat_1']['num'] ?? '49' }} @if(!empty($heroStats['stat_1']['unit']))<span style="font-size: 1.2rem;">{{ $heroStats['stat_1']['unit'] }}</span>@endif</span>
                            <span class="hero-stat-lbl">{{ $heroStats['stat_1']['lbl'] ?? 'Kinh nghiệm thi công' }}</span>
                        </div>
                        <div class="hero-stat-item">
                            <span class="hero-stat-num">{{ $heroStats['stat_2']['num'] ?? '450k+' }} @if(!empty($heroStats['stat_2']['unit']))<span style="font-size: 1.2rem;">{{ $heroStats['stat_2']['unit'] }}</span>@endif</span>
                            <span class="hero-stat-lbl">{{ $heroStats['stat_2']['lbl'] ?? 'm² Sàn hoàn thành' }}</span>
                        </div>
                        <div class="hero-stat-item">
                            <span class="hero-stat-num">{{ $heroStats['stat_3']['num'] ?? '100%' }} @if(!empty($heroStats['stat_3']['unit']))<span style="font-size: 1.2rem;">{{ $heroStats['stat_3']['unit'] }}</span>@endif</span>
                            <span class="hero-stat-lbl">{{ $heroStats['stat_3']['lbl'] ?? 'Đúng & Vượt tiến độ' }}</span>
                        </div>
                        <div class="hero-stat-item">
                            <span class="hero-stat-num">{{ $heroStats['stat_4']['num'] ?? '0' }} @if(!empty($heroStats['stat_4']['unit']))<span style="font-size: 1.2rem;">{{ $heroStats['stat_4']['unit'] }}</span>@endif</span>
                            <span class="hero-stat-lbl">{{ $heroStats['stat_4']['lbl'] ?? 'An toàn lao động HSE' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Arrow Controls -->
    <div class="hero-controls">
        <button class="hero-arrow" id="hero-prev" title="Slide trước"><i class="fa-solid fa-chevron-left"></i></button>
        <button class="hero-arrow" id="hero-next" title="Slide sau"><i class="fa-solid fa-chevron-right"></i></button>
    </div>

    <!-- Floating Bottom Feature Cards Widget -->
    <div class="hero-floating-widget">
        <div class="container">
            <div class="floating-widget-inner">
                @if(isset($featuredNews[0]) && ($fnDesc = $featuredNews[0]->description($langId)))
                    @php $fnImg = $featuredNews[0]->image && file_exists(public_path($featuredNews[0]->image)) ? asset($featuredNews[0]->image) : asset('images/hero/hero-defense-hq.jpg'); @endphp
                    <div class="widget-content-item">
                        <img src="{{ $fnImg }}" alt="News" class="widget-thumb" width="75" height="52" loading="lazy" decoding="async" data-fallback-src="{{ asset('images/hero/hero-defense-hq.jpg') }}">
                        <div class="widget-info">
                            <span class="widget-tag"><i class="fa-solid fa-newspaper"></i> TIN MỚI NHẤT</span>
                            <h2 class="widget-title"><a href="{{ detail_url($featuredNews[0], 'news.show') }}">{{ $fnDesc->name }}</a></h2>
                        </div>
                    </div>
                @endif

                @if(isset($featuredProjects[0]) && ($fpDesc = $featuredProjects[0]->description($langId)))
                    @php $fpImg = $featuredProjects[0]->image && file_exists(public_path($featuredProjects[0]->image)) ? asset($featuredProjects[0]->image) : asset('images/hero/hero-civil-landmark.jpg'); @endphp
                    <div class="widget-content-item">
                        <img src="{{ $fpImg }}" alt="Project" class="widget-thumb" width="75" height="52" loading="lazy" decoding="async" data-fallback-src="{{ asset('images/hero/hero-civil-landmark.jpg') }}">
                        <div class="widget-info">
                            <span class="widget-tag" style="background: #fff3ed; color: var(--orange-text);"><i class="fa-solid fa-fire"></i> DỰ ÁN TRỌNG ĐIỂM</span>
                            <h2 class="widget-title"><a href="{{ detail_url($featuredProjects[0], 'projects.show') }}">{{ $fpDesc->name }}</a></h2>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
