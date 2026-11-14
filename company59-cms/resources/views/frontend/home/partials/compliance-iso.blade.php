{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
<!-- ================= 5. CHỨNG CHỈ ISO, HSE & ESG ================= -->
<section class="section compliance-section" id="compliance">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-subtitle">{{ $complianceSection['subtitle'] ?? 'Tín Nhiệm & Tuân Thủ' }}</span>
            @php
                $complianceTitleParts = \App\Services\HtmlSanitizerService::sectionTitleParts(
                    $complianceSection['title'] ?? 'CHỨNG CHỈ <span>ISO, HSE & ESG BỀN VỮNG</span>'
                );
            @endphp
            <h2 class="section-title">
                @foreach($complianceTitleParts as $titlePart)
                    @if($titlePart['highlight'])
                        <span>{{ $titlePart['text'] }}</span>
                    @else
                        {{ $titlePart['text'] }}
                    @endif
                @endforeach
            </h2>
            <div class="section-divider"></div>
        </div>

        <div class="compliance-grid" data-aos="fade-up">
            <!-- Card 1 -->
            <div class="compliance-card">
                <div class="compliance-badge-icon"><i class="{{ $isoCards['card_1']['icon'] ?? 'fa-solid fa-square-check' }}"></i></div>
                <h3 class="compliance-title">{{ $isoCards['card_1']['title'] ?? 'ISO 9001:2015' }}</h3>
                <span class="compliance-tag">{{ $isoCards['card_1']['tag'] ?? 'Quản Lý Chất Lượng Tối Ưu' }}</span>
                <ul class="compliance-list">
                    @foreach($isoCards['card_1']['items'] as $item)
                        <li><i class="fa-solid fa-check"></i> {{ $item }}</li>
                    @endforeach
                </ul>
            </div>

            <!-- Card 2 -->
            <div class="compliance-card">
                <div class="compliance-badge-icon"><i class="{{ $isoCards['card_2']['icon'] ?? 'fa-solid fa-hard-hat' }}"></i></div>
                <h3 class="compliance-title">{{ $isoCards['card_2']['title'] ?? 'ISO 45001:2018 (HSE)' }}</h3>
                <span class="compliance-tag">{{ $isoCards['card_2']['tag'] ?? 'An Toàn & Sức Khỏe Nghề Nghiệp' }}</span>
                <ul class="compliance-list">
                    @foreach($isoCards['card_2']['items'] as $item)
                        <li><i class="fa-solid fa-check"></i> {{ $item }}</li>
                    @endforeach
                </ul>
            </div>

            <!-- Card 3 -->
            <div class="compliance-card">
                <div class="compliance-badge-icon"><i class="{{ $isoCards['card_3']['icon'] ?? 'fa-solid fa-leaf' }}"></i></div>
                <h3 class="compliance-title">{{ $isoCards['card_3']['title'] ?? 'Tiêu Chuẩn ESG' }}</h3>
                <span class="compliance-tag">{{ $isoCards['card_3']['tag'] ?? 'Phát Triển Bền Vững Môi Trường' }}</span>
                <ul class="compliance-list">
                    @foreach($isoCards['card_3']['items'] as $item)
                        <li><i class="fa-solid fa-check"></i> {{ $item }}</li>
                    @endforeach
                </ul>
            </div>

            <!-- Card 4 (Awards & Medals) -->
            <div class="compliance-card">
                <div class="compliance-badge-icon"><i class="{{ $isoCards['card_4']['icon'] ?? 'fa-solid fa-medal' }}"></i></div>
                <h3 class="compliance-title">{{ $isoCards['card_4']['title'] ?? ($langId == 2 ? 'Defense Honors & Awards' : 'Khen Thưởng BQP') }}</h3>
                <span class="compliance-tag">{{ $isoCards['card_4']['tag'] ?? ($langId == 2 ? 'State & Military Medals' : 'Huân Chương & Danh Hiệu') }}</span>
                @if(isset($featuredAwards) && $featuredAwards->isNotEmpty())
                    <ul class="compliance-list">
                        @foreach($featuredAwards as $fa)
                            @php 
                                $faLocale = $langId == 2 ? 'en' : 'vi';
                                $faTrans = $fa->translation($faLocale) ?? $fa->translation('vi') ?? $fa->translations->first();
                                // image_picture() resolves the file once and returns width=null when
                                // the badge is missing, so no per-row existence stat is needed.
                                $faBadge = $fa->badge_image ? image_picture($fa->badge_image) : null;
                                $hasRealBadge = $faBadge !== null && $faBadge['width'] !== null;
                            @endphp
                            @if($faTrans)
                                <li style="display: flex; align-items: flex-start; gap: 0.5rem;">
                                    @if($hasRealBadge)
                                        <img src="{{ $faBadge['fallback'] }}" alt="{{ $faTrans->title }}" style="width: 20px; height: 20px; object-fit: contain; flex-shrink: 0; margin-top: 2px;">
                                    @else
                                        <i class="fa-solid fa-medal" style="color: var(--orange-accent); flex-shrink: 0; margin-top: 3px; font-size: 1.05rem;"></i>
                                    @endif
                                    <span><strong>{{ $faTrans->title }}</strong> @if($fa->year_awarded)({{ $fa->year_awarded }})@endif</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <ul class="compliance-list">
                        <li><i class="fa-solid fa-check"></i> Huân chương Lao động Hạng Nhất, Nhì, Ba</li>
                        <li><i class="fa-solid fa-check"></i> Cờ Thi đua Xuất sắc Bộ Quốc Phòng</li>
                        <li><i class="fa-solid fa-check"></i> Danh hiệu Đơn vị Quyết thắng nhiều năm</li>
                    </ul>
                @endif
            </div>
        </div>
    </div>
</section>
