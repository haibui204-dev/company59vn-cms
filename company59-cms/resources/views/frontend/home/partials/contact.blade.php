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
                        <h5>Trụ Sở Chính</h5>
                        <p>{{ $contactSection['address'] ?? 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội' }}</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="info-text">
                        <h5>Điện Thoại Contact</h5>
                        <p>{{ $contactSection['phone'] ?? '(024) 3845 5959 - Fax: (024) 3845 5960' }}</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="info-text">
                        <h5>Hòm Thư Điện Tử</h5>
                        <p>{{ $contactSection['email'] ?? 'info@company59.vn' }}</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-globe"></i></div>
                    <div class="info-text">
                        <h5>Trang Web</h5>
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
                    <div class="form-group">
                        <input type="text" name="fullname" class="form-control" placeholder="Họ và tên của bạn *" required>
                    </div>
                    <div class="form-group">
                        <input type="email" name="email" class="form-control" placeholder="Địa chỉ Email *" required>
                    </div>
                    <div class="form-group">
                        <input type="tel" name="phone" class="form-control" placeholder="Số điện thoại liên hệ *" required>
                    </div>
                    <div class="form-group">
                        <textarea name="message" class="form-control" placeholder="Nội dung lời nhắn..." rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn-primary" style="width: 100%;">
                        Gửi Liên Hệ <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
