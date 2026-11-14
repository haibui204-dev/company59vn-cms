{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
<!-- ================= 4. CÔNG TRÌNH & DỰ ÁN ================= -->
<section class="section projects-section" id="projects">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-subtitle">{{ $langId == 2 ? 'FEATURED PORTFOLIO' : 'Bộ Sưu Tập Công Trình' }}</span>
            <h2 class="section-title">{{ $langId == 2 ? 'FEATURED' : 'CÁC CÔNG TRÌNH' }} <span>{{ $langId == 2 ? "PROJECTS ({$featuredProjects->count()} PROJECTS)" : "TIÊU BIỂU ({$featuredProjects->count()} DỰ ÁN)" }}</span></h2>
            <div class="section-divider"></div>
        </div>

        <!-- Filter Buttons -->
        <div class="project-filter-tabs" data-aos="fade-up">
            <button class="filter-btn active" data-filter="all">{{ $langId == 2 ? 'All' : 'Tất cả' }} ({{ $featuredProjects->count() }} {{ $langId == 2 ? 'projects' : 'công trình' }})</button>
            @if(isset($projectCategories) && $projectCategories->count() > 0)
                @foreach($projectCategories as $cat)
                    @php $catDesc = $cat->description($langId); @endphp
                    @if($catDesc)
                        <button class="filter-btn" data-filter="{{ $cat->slug }}">{{ $catDesc->name }}</button>
                    @endif
                @endforeach
            @else
                <button class="filter-btn" data-filter="dan-dung">Dân dụng & Sở chỉ huy</button>
                <button class="filter-btn" data-filter="ha-tang">Hạ tầng kỹ thuật</button>
                <button class="filter-btn" data-filter="quoc-phong">Công trình Quốc phòng</button>
                <button class="filter-btn" data-filter="cong-nghiep">Công nghiệp</button>
            @endif
        </div>

        <!-- Projects Cards Grid -->
        <div class="projects-grid" data-aos="fade-up" id="projects-grid">
            @foreach($featuredProjects as $idx => $p)
                @php 
                    $pDesc = $p->description($langId);
                    $catSlug = $p->category ? $p->category->slug : 'dan-dung';
                @endphp
                @if($pDesc)
                    <div class="project-card" data-category="{{ $catSlug }}" data-index="{{ $idx }}">
                        <div class="project-thumb-box">
                            @php 
                                $projImg = $p->image && file_exists(public_path($p->image)) ? asset($p->image) : asset('images/hero/hero-civil-landmark.jpg'); 
                            @endphp
                            <x-responsive-image
                                :src="$projImg"
                                :alt="$pDesc->name"
                                sizes="(max-width: 767px) 100vw, (max-width: 1100px) 50vw, 33vw"
                                loading="lazy"
                                fallback="images/hero/hero-civil-landmark.jpg"
                                data-fallback-src="{{ asset('images/hero/hero-civil-landmark.jpg') }}" />
                            <span class="project-category-badge">{{ $p->category?->description($langId)?->name ?? 'Dân dụng' }}</span>
                            <div class="project-overlay-btn">
                                <button class="zoom-btn" aria-label="Xem nhanh dự án: {{ $pDesc->name }}" data-title="{{ $pDesc->name }}" data-image="{{ $projImg }}" data-desc="{{ $pDesc->intro }}" data-csp-action="project-modal">
                                    <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="project-details">
                            <h3 class="project-name">{{ $pDesc->name }}</h3>
                            <p class="project-snippet">{{ \Illuminate\Support\Str::limit($pDesc->intro, 90) }}</p>

                            <div class="project-metrics-strip">
                                <div class="p-metric-item">
                                    <span class="p-metric-val">{{ $p->scale ?? '22,000 m²' }}</span>
                                    <span class="p-metric-lbl">Quy mô</span>
                                </div>
                                <div class="p-metric-item">
                                    <span class="p-metric-val">{{ $p->location ?? 'Hà Nội' }}</span>
                                    <span class="p-metric-lbl">Địa điểm</span>
                                </div>
                                <div class="p-metric-item">
                                    <span class="p-metric-val">100% Đúng Hạn</span>
                                    <span class="p-metric-lbl">Tiến độ</span>
                                </div>
                            </div>
                            <a href="{{ detail_url($p, 'projects.show') }}" class="btn-detail-link">
                                Xem Chi Tiết Công Trình <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="projects-action-bar" style="display: flex; justify-content: center; align-items: center; gap: 1rem; margin-top: 2.5rem; flex-wrap: wrap;" data-aos="fade-up">
            <button type="button" id="load-more-projects-btn" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.85rem 1.85rem; font-weight: 700; cursor: pointer; transition: all var(--transition-fast);">
                <i class="fa-solid fa-angles-down"></i> <span>{{ $langId == 2 ? 'Load More Projects' : 'Xem Thêm Công Trình' }}</span>
            </button>
            <a href="{{ route('projects.index') }}" class="btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.85rem 1.85rem;">
                {{ $langId == 2 ? 'View All Portfolio' : 'Xem Toàn Bộ Portfolio' }} <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>
