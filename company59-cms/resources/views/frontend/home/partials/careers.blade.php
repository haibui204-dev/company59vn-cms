{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
<!-- ================= 8. TUYỂN DỤNG BANNER ================= -->
<section class="section careers-section" id="careers">
    <div class="container">
        <div class="careers-banner">
            <div class="careers-content">
                <h3>{{ $careersBanner['title'] ?? 'GIA NHẬP ĐỘI NGŨ CÔNG TY 59' }}</h3>
                <p>{{ $careersBanner['desc'] ?? 'Chúng tôi luôn chào đón các kỹ sư, chuyên gia và công nhân lành nghề có tâm huyết, sẵn sàng cùng Công ty 59 kiến tạo nên những công trình vươn tầm.' }}</p>
                <div class="careers-list">
                    @foreach($careersBanner['items'] as $cItem)
                        <div class="career-item"><i class="fa-solid fa-circle-check"></i> {{ $cItem }}</div>
                    @endforeach
                </div>
                <a href="{{ route('careers.index') }}" class="btn-primary">{{ $langId == 2 ? 'Apply Now' : 'Ứng tuyển ngay' }} <i class="fa-solid fa-paper-plane"></i></a>
            </div>

            <div class="careers-download-box">
                <i class="fa-solid fa-file-arrow-down" style="font-size: 3rem; color: var(--orange-accent); margin-bottom: 1rem;"></i>
                <h4>{{ $careersBanner['download_title'] ?? 'Form Ứng Tuyển' }}</h4>
                <p>{{ $careersBanner['download_desc'] ?? 'Tải mẫu đơn đăng ký tuyển dụng của Công ty 59' }}</p>
                <a href="{{ route('careers.index') }}" class="btn-secondary" style="width: 100%; text-align: center;">{{ $langId == 2 ? 'Download Form Template' : 'Tải Form Mẫu' }}</a>
            </div>
        </div>
    </div>
</section>
