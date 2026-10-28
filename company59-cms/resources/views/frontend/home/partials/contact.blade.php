<!-- ================= 9. LIÊN HỆ ================= -->
<section class="section contact-section" id="contact">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-subtitle">Thông Tin Kết Nối</span>
            <h2 class="section-title">LIÊN HỆ VỚI <span>CHÚNG TÔI</span></h2>
            <div class="section-divider"></div>
        </div>

        <div class="contact-grid">
            <div class="contact-info-card">
                <h3>{{ $contactSection['name'] ?? 'CÔNG TY TNHH MTV 59' }}</h3>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="info-text">
                        <h4>Trụ Sở Chính</h4>
                        <p>{{ $contactSection['address'] ?? 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội' }}</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="info-text">
                        <h4>Điện Thoại Contact</h4>
                        <p>{{ $contactSection['phone'] ?? '(024) 3845 5959 - Fax: (024) 3845 5960' }}</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="info-text">
                        <h4>Hòm Thư Điện Tử</h4>
                        <p>{{ $contactSection['email'] ?? 'info@company59.vn' }}</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-globe"></i></div>
                    <div class="info-text">
                        <h4>Trang Web</h4>
                        <p>{{ $contactSection['url'] ?? 'https://company59.vn' }}</p>
                    </div>
                </div>
            </div>

            <div class="contact-form">
                <h3>GỬI THÔNG TIN LIÊN HỆ</h3>
                @if(session('success'))
                    <div class="alert alert-success" style="background: #ecfdf5; color: #065f46; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; border-left: 4px solid #10b981;">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif
                <form action="{{ route('contact.submit') }}" method="POST">
                    @csrf
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true">
                    <input type="hidden" name="form_loaded_at" value="{{ time() }}">

                    @if($errors->any())
                        <div role="alert" style="background:#fef2f2; color:#991b1b; padding:0.7rem 0.9rem; border-radius:6px; margin-bottom:1rem; border-left:4px solid #ef4444; font-size:0.85rem;">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="form-group">
                        <label class="sr-only" for="home-contact-fullname">Họ và tên</label>
                        <input type="text" id="home-contact-fullname" name="fullname" class="form-control" autocomplete="name" placeholder="Họ và tên của bạn *" value="{{ old('fullname') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="home-contact-email">Email</label>
                        <input type="email" id="home-contact-email" name="email" class="form-control" autocomplete="email" inputmode="email" placeholder="Địa chỉ Email *" value="{{ old('email') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="home-contact-phone">Số điện thoại</label>
                        <input type="tel" id="home-contact-phone" name="phone" class="form-control" autocomplete="tel" inputmode="tel" placeholder="Số điện thoại liên hệ *" value="{{ old('phone') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="home-contact-message">Nội dung lời nhắn</label>
                        <textarea id="home-contact-message" name="message" class="form-control" autocomplete="off" placeholder="Nội dung lời nhắn..." rows="4" required>{{ old('message') }}</textarea>
                    </div>

                    @include('frontend.partials.privacy-consent', ['consentId' => 'home-contact-consent'])
                    @include('frontend.partials.challenge')

                    <button type="submit" class="btn-primary" style="width: 100%;">
                        Gửi Liên Hệ <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
