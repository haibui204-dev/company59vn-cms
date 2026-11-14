{{-- @todo Sprint 3: replace remaining $langId == 2 with lang_is('en', $langId) / LanguageService::isEnglish(). --}}
@extends('frontend.layouts.main')

@php
    $langId = $langId ?? \App\Services\LanguageService::getLanguageId();
    $isEn = $langId == 2;
    $policy = config('privacy.policy');
    $retention = config('privacy.retention');
    $candidateDays = (int) ($retention['candidate_days'] ?? 0);
    $contactDays = (int) ($retention['contact_days'] ?? 0);
    $retentionEnabled = (bool) ($retention['enabled'] ?? false);
@endphp

@section('title', ($isEn ? 'Privacy Policy' : 'Chính sách bảo mật') . ' | CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG')

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('lien_he') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ $isEn ? 'PRIVACY POLICY' : 'CHÍNH SÁCH BẢO MẬT & XỬ LÝ DỮ LIỆU CÁ NHÂN' }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $isEn ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ $isEn ? 'Privacy' : 'Chính sách bảo mật' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container" style="max-width: 900px;">
        @if(($policy['status'] ?? 'draft') !== 'approved')
            <div role="status" style="background:#fffbeb; border:1px solid #fde68a; color:#78350f; padding:1rem 1.25rem; border-radius:var(--radius-sm); margin-bottom:1.5rem;">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> {{ $isEn ? 'Draft notice' : 'Bản dự thảo' }}:</strong>
                {{ $isEn
                    ? 'This notice is awaiting legal approval (OD-13). It explains the current data practice but is not a final legal instrument.'
                    : 'Nội dung đang chờ phê duyệt pháp lý (OD-13). Trang giải thích cách xử lý dữ liệu hiện tại nhưng chưa phải văn bản pháp lý cuối cùng.' }}
            </div>
        @endif

        <article style="background:#ffffff; border:1px solid var(--border-light); border-radius:var(--radius-md); padding:2rem; box-shadow:var(--shadow-sm); line-height:1.75; color:var(--text-main);">
            <p style="margin-bottom:1rem; color:#64748b; font-size:0.9rem;">
                {{ $isEn ? 'Version' : 'Phiên bản' }}: <strong>{{ $policy['version'] }}</strong> ·
                {{ $isEn ? 'Updated' : 'Cập nhật' }}: <strong>{{ $policy['updated_at'] }}</strong>
            </p>

            <h2 style="font-size:1.2rem; color:var(--blue-primary); margin:1.5rem 0 .5rem;">1. {{ $isEn ? 'Data controller' : 'Đơn vị kiểm soát dữ liệu' }}</h2>
            <p>{{ $policy['controller'] }}. {{ $isEn ? 'Contact' : 'Liên hệ' }}: <a href="mailto:{{ $policy['contact_email'] }}">{{ $policy['contact_email'] }}</a>.</p>

            <h2 style="font-size:1.2rem; color:var(--blue-primary); margin:1.5rem 0 .5rem;">2. {{ $isEn ? 'Data we collect' : 'Dữ liệu chúng tôi thu thập' }}</h2>
            <ul style="padding-left:1.25rem; margin-bottom:1rem;">
                <li>{{ $isEn ? 'Contact form: full name, email, phone, subject and message.' : 'Biểu mẫu liên hệ: họ tên, email, số điện thoại, tiêu đề và nội dung tin nhắn.' }}</li>
                <li>{{ $isEn ? 'Job application: full name, email, phone, cover letter and the CV file you upload.' : 'Hồ sơ ứng tuyển: họ tên, email, số điện thoại, thư giới thiệu và tệp CV bạn tải lên.' }}</li>
                <li>{{ $isEn ? 'Technical data needed to protect the form (IP address and anti-abuse signals).' : 'Dữ liệu kỹ thuật cần thiết để bảo vệ biểu mẫu (địa chỉ IP và tín hiệu chống lạm dụng).' }}</li>
            </ul>

            <h2 style="font-size:1.2rem; color:var(--blue-primary); margin:1.5rem 0 .5rem;">3. {{ $isEn ? 'Purpose and legal basis' : 'Mục đích và căn cứ xử lý' }}</h2>
            <p>{{ $isEn
                ? 'We use the data only to answer your inquiry or assess your application, and to keep the form secure. We do not sell it or use it for unrelated marketing.'
                : 'Chúng tôi chỉ dùng dữ liệu để phản hồi yêu cầu của bạn hoặc đánh giá hồ sơ ứng tuyển, và để bảo đảm an toàn cho biểu mẫu. Chúng tôi không bán dữ liệu hoặc dùng cho tiếp thị không liên quan.' }}</p>

            <h2 style="font-size:1.2rem; color:var(--blue-primary); margin:1.5rem 0 .5rem;">4. {{ $isEn ? 'Retention' : 'Thời hạn lưu trữ' }}</h2>
            @if($retentionEnabled)
                <p>{{ $isEn
                    ? 'Contact messages are kept for ' . $contactDays . ' days; candidate applications and CV files for ' . $candidateDays . ' days after submission, then deleted by the scheduled purge.'
                    : 'Tin nhắn liên hệ được lưu ' . $contactDays . ' ngày; hồ sơ ứng tuyển và tệp CV được lưu ' . $candidateDays . ' ngày kể từ ngày nộp, sau đó được xóa bởi tiến trình dọn dẹp định kỳ.' }}</p>
            @else
                <p>{{ $isEn
                    ? 'The retention period is being finalised. Until it is approved, records are kept only as long as needed for the inquiry or recruitment process and are not deleted by an automated schedule.'
                    : 'Thời hạn lưu trữ đang được hoàn thiện. Trước khi được phê duyệt, dữ liệu chỉ được lưu trong thời gian cần thiết cho việc phản hồi hoặc tuyển dụng và chưa bị xóa tự động.' }}</p>
            @endif

            <h2 style="font-size:1.2rem; color:var(--blue-primary); margin:1.5rem 0 .5rem;">5. {{ $isEn ? 'Your rights' : 'Quyền của bạn' }}</h2>
            <p>{{ $isEn
                ? 'You may ask to access, correct or delete your data, or withdraw consent, by emailing the contact address above. We may need to verify your identity before acting.'
                : 'Bạn có thể yêu cầu truy cập, chỉnh sửa hoặc xóa dữ liệu, hoặc rút lại sự đồng ý, bằng cách gửi email tới địa chỉ liên hệ ở trên. Chúng tôi có thể cần xác minh danh tính trước khi thực hiện.' }}</p>

            <h2 style="font-size:1.2rem; color:var(--blue-primary); margin:1.5rem 0 .5rem;">6. {{ $isEn ? 'Consent' : 'Sự đồng ý' }}</h2>
            <p>{{ $isEn
                ? 'The contact and application forms ask you to tick a consent box. The submission time and notice version are recorded so we can show what you agreed to.'
                : 'Biểu mẫu liên hệ và ứng tuyển yêu cầu bạn đánh dấu ô đồng ý. Thời điểm gửi và phiên bản thông báo được ghi lại để chứng minh nội dung bạn đã đồng ý.' }}</p>

            <p style="margin-top:2rem;">
                <a href="{{ route('contact.index') }}" class="btn btn-primary"><i class="fa-solid fa-envelope"></i> {{ $isEn ? 'Contact us' : 'Liên hệ với chúng tôi' }}</a>
            </p>
        </article>
    </div>
</section>
@endsection
