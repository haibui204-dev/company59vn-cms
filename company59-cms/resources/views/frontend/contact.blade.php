@extends('frontend.layouts.main')

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('lien_he') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('lien_he', $langId, $langId == 2 ? 'CONTACT INFORMATION & CONSULTATION' : 'THÔNG TIN LIÊN HỆ & TƯ VẤN') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'Contact' : 'Liên hệ' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        @if(session('success'))
            <div style="background: #dcfce7; color: #166534; padding: 1rem 1.25rem; border-radius: var(--radius-sm); margin-bottom: 2rem; border: 1px solid #bbf7d0; font-weight: 600;">
                <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;">
            <!-- Contact Form -->
            <div style="background: #ffffff; padding: 2.25rem; border-radius: var(--radius-md); box-shadow: var(--shadow-sm); border: 1px solid var(--border-light);">
                <h2 class="inner-section-heading text-left" style="margin-bottom: 1.5rem;">
                    <i class="fa-solid fa-paper-plane"></i> {{ $langId == 2 ? 'SEND AN INQUIRY' : 'GỬI THƯ LIÊN HỆ' }}
                </h2>
                <form action="{{ route('contact.submit') }}" method="POST">
                    @csrf
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true">
                    <input type="hidden" name="form_loaded_at" value="{{ time() }}">

                    @if($errors->any())
                        <div role="alert" style="background:#fef2f2; color:#991b1b; padding:0.8rem 1rem; border-radius:8px; margin-bottom:1rem; border-left:4px solid #ef4444; font-size:0.88rem;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <div style="margin-bottom: 1.25rem;">
                        <label class="form-label" for="contact-fullname" style="display:block; font-weight:600; margin-bottom:0.4rem; color:var(--text-main);">{{ $langId == 2 ? 'Full Name *' : 'Họ và tên *' }}</label>
                        <input type="text" id="contact-fullname" name="fullname" class="form-control" autocomplete="name" required placeholder="{{ $langId == 2 ? 'Enter your full name' : 'Nhập họ và tên đầy đủ' }}" value="{{ old('fullname') }}" @error('fullname') aria-invalid="true" @enderror>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label class="form-label" for="contact-email" style="display:block; font-weight:600; margin-bottom:0.4rem; color:var(--text-main);">Email *</label>
                            <input type="email" id="contact-email" name="email" class="form-control" autocomplete="email" inputmode="email" required placeholder="example@domain.com" value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
                        </div>
                        <div>
                            <label class="form-label" for="contact-phone" style="display:block; font-weight:600; margin-bottom:0.4rem; color:var(--text-main);">{{ $langId == 2 ? 'Phone Number' : 'Số điện thoại' }}</label>
                            <input type="tel" id="contact-phone" name="phone" class="form-control" autocomplete="tel" inputmode="tel" placeholder="0901234567" value="{{ old('phone') }}">
                        </div>
                    </div>
                    <div style="margin-bottom: 1.25rem;">
                        <label class="form-label" for="contact-subject" style="display:block; font-weight:600; margin-bottom:0.4rem; color:var(--text-main);">{{ $langId == 2 ? 'Subject' : 'Tiêu đề' }}</label>
                        <input type="text" id="contact-subject" name="subject" class="form-control" autocomplete="off" placeholder="{{ $langId == 2 ? 'Engineering consultation / Bidding inquiry' : 'Về việc thi công / tư vấn dự án' }}" value="{{ old('subject') }}">
                    </div>
                    <div style="margin-bottom: 1.25rem;">
                        <label class="form-label" for="contact-message" style="display:block; font-weight:600; margin-bottom:0.4rem; color:var(--text-main);">{{ $langId == 2 ? 'Message Content *' : 'Nội dung tin nhắn *' }}</label>
                        <textarea id="contact-message" name="message" rows="5" class="form-control" autocomplete="off" required placeholder="{{ $langId == 2 ? 'Enter details of your project or requirements...' : 'Nội dung cần liên hệ tư vấn...' }}" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                    </div>

                    @include('frontend.partials.privacy-consent', ['consentId' => 'contact-consent'])
                    @include('frontend.partials.challenge')

                    <button type="submit" class="btn btn-primary" style="padding: 0.8rem 2.25rem;">
                        <i class="fa-solid fa-paper-plane"></i> {{ $langId == 2 ? 'Send Message' : 'Gửi Tin Nhắn' }}
                    </button>
                </form>
            </div>

            <!-- Direct Contact Info & Map -->
            <div>
                <div style="background: var(--blue-dark); color: #ffffff; padding: 2.25rem; border-radius: var(--radius-md); margin-bottom: 1.75rem; box-shadow: var(--shadow-sm);">
                    <h3 style="font-family: var(--font-heading); font-size: 1.35rem; font-weight: 900; color: var(--accent-gold); margin-bottom: 1.25rem; text-transform: uppercase;">
                        {{ $langId == 2 ? 'COMPANY 59 HEADQUARTERS' : 'TRỤ SỞ CÔNG TY 59' }}
                    </h3>
                    <p style="margin-bottom: 0.85rem; font-size: 0.95rem;"><i class="fa-solid fa-location-dot" style="color: var(--accent-gold); width: 22px;"></i> {{ $address }}</p>
                    <p style="margin-bottom: 0.85rem; font-size: 0.95rem;"><i class="fa-solid fa-phone" style="color: var(--accent-gold); width: 22px;"></i> Hotline: {{ $hotline }}</p>
                    <p style="margin-bottom: 0.85rem; font-size: 0.95rem;"><i class="fa-solid fa-fax" style="color: var(--accent-gold); width: 22px;"></i> Fax: {{ $fax }}</p>
                    <p style="margin-bottom: 0.85rem; font-size: 0.95rem;"><i class="fa-solid fa-envelope" style="color: var(--accent-gold); width: 22px;"></i> Email: {{ $email }}</p>
                </div>

                @if($mapEmbedUrl)
                    <div style="border-radius: var(--radius-md); overflow: hidden; height: 280px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-light);">
                        <iframe src="{{ $mapEmbedUrl }}" title="{{ $langId == 2 ? 'Company 59 location map' : 'Bản đồ trụ sở Công ty 59' }}" width="100%" height="100%" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
