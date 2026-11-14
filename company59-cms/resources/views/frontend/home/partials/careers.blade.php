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
                <a href="{{ route('careers.index') }}" class="btn-primary">{{ lang_is('en', $langId) ? 'Apply Now' : 'Ứng tuyển ngay' }} <i class="fa-solid fa-paper-plane"></i></a>
            </div>

            <div class="careers-download-box">
                <i class="fa-solid fa-file-arrow-down fs-3 text-orange mb-1"></i>
                <h4>{{ $careersBanner['download_title'] ?? 'Form Ứng Tuyển' }}</h4>
                <p>{{ $careersBanner['download_desc'] ?? 'Tải mẫu đơn đăng ký tuyển dụng của Công ty 59' }}</p>
                <a href="{{ route('careers.index') }}" class="btn-secondary w-100 text-center">{{ lang_is('en', $langId) ? 'Download Form Template' : 'Tải Form Mẫu' }}</a>
            </div>
        </div>
    </div>
</section>
