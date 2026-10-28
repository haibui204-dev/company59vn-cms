<!-- ================= 2. VISUAL SHOWCASE ================= -->
<section class="section visual-showcase-section" id="visual-showcase">
    <div class="container">
        <div class="section-header" data-aos="fade-up" style="color: #ffffff;">
            <span class="section-subtitle">{{ $videoSection['subtitle'] ?? 'Trực Quan Hóa Thi Công' }}</span>
            @php
                $videoTitleParts = \App\Services\HtmlSanitizerService::sectionTitleParts(
                    $videoSection['title'] ?? 'DRONE 4K & TIMELAPSE — <span>GIÁM SÁT CÔNG TRƯỜNG</span>'
                );
            @endphp
            <h2 class="section-title" style="color: #ffffff;">
                @foreach($videoTitleParts as $titlePart)
                    @if($titlePart['highlight'])
                        <span>{{ $titlePart['text'] }}</span>
                    @else
                        {{ $titlePart['text'] }}
                    @endif
                @endforeach
            </h2>
            <div class="section-divider"></div>
        </div>

        <div class="visual-grid" data-aos="fade-up" data-aos-delay="200">
            <!-- Video Interactive Container -->
            <div class="video-player-container" id="video-carousel">
                @if($videos && $videos->count() > 0)
                    @foreach($videos as $index => $vid)
                        <div class="video-slide" data-index="{{ $index }}" style="{{ $index === 0 ? 'opacity: 1; z-index: 2;' : 'opacity: 0; z-index: 1; pointer-events: none;' }}">
                            @if($vid->video_type === 'youtube')
                                @php $youtubeEmbed = safe_youtube_embed($vid->youtube_script); @endphp
                                @if($youtubeEmbed !== '')
                                    <iframe src="{{ $youtubeEmbed }}" title="Company 59 Video Showcase" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="width:100%; height:100%; border-radius: var(--radius-sm);"></iframe>
                                @endif
                            @else
                                <img src="{{ safe_media_url($vid->image_poster ?? 'images/drone_construction_site.png', asset('images/drone_construction_site.png')) }}" alt="Drone Timelapse thi công" class="video-poster-img" loading="lazy" decoding="async">
                                <div class="video-overlay-badge">
                                    <i class="fa-solid fa-drone"></i> TIMELAPSE 4K - {{ $vid->descriptions->first()?->name ?? 'SỞ CHỈ HUY BQP' }}
                                </div>
                                <button class="play-pulse-btn" data-csp-action="video-placeholder">
                                    <i class="fa-solid fa-play"></i>
                                </button>
                                <div class="timelapse-progress-bar">
                                    <div class="timelapse-progress-fill"></div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                    
                    @if($videos->count() > 1)
                        <div class="video-carousel-controls">
                            <button class="video-carousel-arrow" id="video-prev-btn" title="Video trước">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                            <button class="video-carousel-arrow" id="video-next-btn" title="Video tiếp theo">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    @endif
                @else
                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: rgba(255,255,255,0.7);">
                        Đang cập nhật video...
                    </div>
                @endif
            </div>

            <!-- Real-time Interactive Progress Meters -->
            <div class="visual-stats-panel">
                @foreach($videoStats as $vStat)
                    <div class="progress-stat-card">
                        <div class="stat-header-flex">
                            <span class="stat-title"><i class="{{ $vStat['icon'] ?? 'fa-solid fa-chart-simple' }}"></i> {{ $vStat['title'] ?? '' }}</span>
                            <span class="stat-value">{{ $vStat['val'] ?? '100%' }}</span>
                        </div>
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: {{ $vStat['percent'] ?? '100' }}%;"></div>
                        </div>
                        <div class="stat-meta">
                            <span>{{ $vStat['meta_left'] ?? '' }}</span>
                            <span style="color: var(--orange-accent); font-weight: 700;">{{ $vStat['meta_right'] ?? '' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
