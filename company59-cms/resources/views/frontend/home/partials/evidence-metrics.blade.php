{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
<!-- ================= 3. EVIDENCE-BASED METRICS ================= -->
<section class="section about-section" id="about">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-subtitle">{{ $evidenceSection['subtitle'] ?? 'Minh Bạch Năng Lực' }}</span>
            @php
                $evidenceTitleParts = \App\Services\HtmlSanitizerService::sectionTitleParts(
                    $evidenceSection['title'] ?? 'BÁO CÁO NĂNG LỰC — <span>SỐ LIỆU THỰC TẾ</span>'
                );
            @endphp
            <h2 class="section-title">
                @foreach($evidenceTitleParts as $titlePart)
                    @if($titlePart['highlight'])
                        <span>{{ $titlePart['text'] }}</span>
                    @else
                        {{ $titlePart['text'] }}
                    @endif
                @endforeach
            </h2>
            <div class="section-divider"></div>
        </div>

        <div class="evidence-grid" data-aos="fade-up">
            <div class="evidence-card">
                <div class="evidence-icon"><i class="{{ $counters['stat_1']['icon'] ?? 'fa-solid fa-ruler-combined' }}"></i></div>
                <div class="evidence-num" data-counter="450000" data-suffix=" m²" data-format="comma">{{ $counters['stat_1']['val'] ?? '450,000 m²' }}</div>
                <div class="evidence-title">{{ $counters['stat_1']['title'] ?? 'Tổng diện tích sàn đã thi công' }}</div>
                <div class="evidence-desc">{{ $counters['stat_1']['desc'] ?? 'Bao gồm các sở chỉ huy, trung tâm điều hành quốc phòng, hạ tầng KCN và nhà xưởng hiện đại.' }}</div>
            </div>

            <div class="evidence-card">
                <div class="evidence-icon"><i class="{{ $counters['stat_2']['icon'] ?? 'fa-solid fa-clock-rotate-left' }}"></i></div>
                <div class="evidence-num" data-counter="100" data-suffix="%">{{ $counters['stat_2']['val'] ?? '100%' }}</div>
                <div class="evidence-title">{{ $counters['stat_2']['title'] ?? 'Đúng & vượt tiến độ hợp đồng' }}</div>
                <div class="evidence-desc">{{ $counters['stat_2']['desc'] ?? 'Tất cả các công trình đều bàn giao đúng hoặc trước thời hạn cam kết với chất lượng kiểm định tốt nhất.' }}</div>
            </div>

            <div class="evidence-card">
                <div class="evidence-icon"><i class="{{ $counters['stat_3']['icon'] ?? 'fa-solid fa-shield-virus' }}"></i></div>
                <div class="evidence-num" data-counter="0" data-suffix="{{ $langId == 2 ? ' Incidents' : ' Sự Cố' }}">{{ $counters['stat_3']['val'] ?? ($langId == 2 ? '0 Incidents' : '0 Sự Cố') }}</div>
                <div class="evidence-title">{{ $counters['stat_3']['title'] ?? 'An toàn lao động HSE tuyệt đối' }}</div>
                <div class="evidence-desc">{{ $counters['stat_3']['desc'] ?? 'Áp dụng nghiêm ngặt quy trình quản lý ISO 45001:2018 và bảo hộ lao động tiêu chuẩn Quân đội.' }}</div>
            </div>

            <div class="evidence-card">
                <div class="evidence-icon"><i class="{{ $counters['stat_4']['icon'] ?? 'fa-solid fa-file-invoice-dollar' }}"></i></div>
                <div class="evidence-num" data-counter="99.8" data-suffix="%" data-decimals="1">{{ $counters['stat_4']['val'] ?? '99.8%' }}</div>
                <div class="evidence-title">{{ $counters['stat_4']['title'] ?? 'Tuân thủ ngân sách phê duyệt' }}</div>
                <div class="evidence-desc">{{ $counters['stat_4']['desc'] ?? 'Quản lý chi phí chặt chẽ, minh bạch tài chính và không phát sinh chi phí ngoài dự toán ban đầu.' }}</div>
            </div>
        </div>
    </div>
</section>
