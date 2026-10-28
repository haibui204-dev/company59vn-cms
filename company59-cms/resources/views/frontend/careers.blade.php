@extends('frontend.layouts.main')

@section('content')
<div class="page-banner" style="background-image: url('{{ \App\Helpers\BannerHelper::getBannerUrl('tuyen_dung') }}');">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('tuyen_dung', $langId, $langId == 2 ? 'CAREERS & PROFESSIONAL OPPORTUNITIES' : 'TUYỂN DỤNG & CƠ HỘI NGHỀ NGHIỆP') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $langId == 2 ? 'Home' : 'Trang chủ' }}</a> / 
            <span>{{ $langId == 2 ? 'Careers' : 'Tuyển dụng' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container" style="max-width: 950px;">
        <h2 class="inner-section-heading" style="text-align: center; display: block; margin-bottom: 0.5rem;">
            {{ \App\Helpers\BannerHelper::getSectionHeading('tuyen_dung', $langId, $langId == 2 ? 'CAREER OPPORTUNITIES AT COMPANY 59' : 'CƠ HỘI NGHỀ NGHIỆP TẠI CÔNG TY 59') }}
        </h2>
        <p class="inner-section-subtitle" style="text-align: center; margin-bottom: 2rem;">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('tuyen_dung', $langId, $langId == 2 ? 'Join our team of dedicated military officers, engineers and skilled construction specialists.' : 'Gia nhập đội ngũ cán bộ, kỹ sư và công nhân lành nghề của Bộ Quốc Phòng.') }}
        </p>

        @if(session('success'))
            <div class="alert alert-success" style="background: #ecfdf5; color: #065f46; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border-left: 5px solid #10b981; font-weight: 600;">
                <i class="fa-solid fa-circle-check" style="font-size: 1.25rem; margin-right: 0.5rem;"></i> {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" style="background: #fef2f2; color: #991b1b; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border-left: 5px solid #ef4444;">
                <ul style="margin: 0; padding-left: 1.25rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @forelse($jobs as $j)
            @php $jDesc = $j->description($langId); @endphp
            @if($jDesc)
                <div class="job-card" style="background: #fff; border-radius: 12px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 4px 16px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                    <div class="job-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                        <h3 class="job-title" style="color: #0b2545; font-size: 1.35rem; font-weight: 800; margin: 0;">{{ $jDesc->title }}</h3>
                        <span class="job-badge" style="background: #eff6ff; color: #1d4ed8; padding: 0.35rem 0.75rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600;">
                            <i class="fa-solid fa-location-dot"></i> {{ $j->work_location ?? 'Hà Nội' }}
                        </span>
                    </div>

                    <p style="font-size: 0.95rem; color: #64748b; margin-bottom: 1.25rem;">
                        <strong>{{ $langId == 2 ? 'Openings:' : 'Số lượng:' }}</strong> {{ $j->quantity }} {{ $langId == 2 ? 'positions' : 'người' }} &bull; 
                        <strong>{{ $langId == 2 ? 'Salary:' : 'Mức lương:' }}</strong> <span style="color: #c2410c; font-weight: 700;">{{ $j->salary_range ?? ($langId == 2 ? 'Negotiable' : 'Thỏa thuận') }}</span> &bull; 
                        <strong>{{ $langId == 2 ? 'Deadline:' : 'Hạn nộp:' }}</strong> {{ $j->deadline ? \Carbon\Carbon::parse($j->deadline)->format('d/m/Y') : ($langId == 2 ? 'Continuous recruitment' : 'Tuyển liên tục') }}
                    </p>

                    @if($jDesc->requirements)
                        <div style="margin-bottom: 1rem;">
                            <h4 style="font-size: 0.95rem; font-weight: 700; color: #1e293b; margin-bottom: 0.35rem;">{{ $langId == 2 ? 'Job Requirements:' : 'Yêu cầu công việc:' }}</h4>
                            <div style="font-size: 0.9rem; color: #475569; line-height: 1.6; margin: 0;">{!! \App\Services\HtmlSanitizerService::clean($jDesc->requirements) !!}</div>
                        </div>
                    @endif

                    @if($jDesc->benefits)
                        <div style="margin-bottom: 1rem;">
                            <h4 style="font-size: 0.95rem; font-weight: 700; color: #1e293b; margin-bottom: 0.35rem;">{{ $langId == 2 ? 'Benefits & Privileges:' : 'Quyền lợi được hưởng:' }}</h4>
                            <div style="font-size: 0.9rem; color: #475569; line-height: 1.6; margin: 0;">{!! \App\Services\HtmlSanitizerService::clean($jDesc->benefits) !!}</div>
                        </div>
                    @endif

                    <div style="font-size: 0.9rem; color: #475569; line-height: 1.65; margin-bottom: 1.5rem;">
                        {!! \App\Services\HtmlSanitizerService::clean($jDesc->description ?? '') !!}
                    </div>

                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <button type="button" class="btn btn-primary" data-csp-action="modal-open" data-csp-target="apply-modal-{{ $j->recruitment_id }}">
                            <i class="fa-solid fa-file-arrow-up"></i> {{ $langId == 2 ? 'Apply Online' : 'Nộp Hồ Sơ Online' }}
                        </button>
                        <a href="mailto:tuyendung@company59.vn?subject=Ung tuyen {{ urlencode($jDesc->title) }}" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-envelope"></i> {{ $langId == 2 ? 'Send via Email' : 'Gửi Qua Email' }}
                        </a>
                    </div>

                    <!-- Application Modal -->
                    <div id="apply-modal-{{ $j->recruitment_id }}" data-modal role="dialog" aria-modal="true" aria-labelledby="apply-title-{{ $j->recruitment_id }}" aria-hidden="true" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
                        <div style="background: #fff; border-radius: 12px; max-width: 550px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 2rem; position: relative;">
                            <button type="button" data-csp-action="modal-close" data-csp-target="apply-modal-{{ $j->recruitment_id }}" aria-label="Đóng biểu mẫu ứng tuyển" style="position: absolute; top: 1rem; right: 1rem; border: none; background: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">&times;</button>
                            <h3 id="apply-title-{{ $j->recruitment_id }}" style="color: #0b2545; font-size: 1.25rem; font-weight: 800; margin-bottom: 0.5rem;">{{ $langId == 2 ? 'SUBMIT APPLICATION' : 'NỘP HỒ SƠ ỨNG TUYỂN' }}</h3>
                            <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 1.5rem;">{{ $langId == 2 ? 'Position:' : 'Vị trí:' }} <strong>{{ $jDesc->title }}</strong></p>

                            <form action="{{ route('careers.apply') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="recruitment_id" value="{{ $j->recruitment_id }}">
                                <input type="text" name="website_url" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true">
                                <input type="hidden" name="form_loaded_at" value="{{ time() }}">

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label for="apply-name-{{ $j->recruitment_id }}" style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">{{ $langId == 2 ? 'Full Name *' : 'Họ và tên của bạn *' }}</label>
                                    <input type="text" id="apply-name-{{ $j->recruitment_id }}" name="fullname" class="form-control" autocomplete="name" required placeholder="Nguyễn Văn A" value="{{ old('fullname') }}">
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label for="apply-email-{{ $j->recruitment_id }}" style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">{{ $langId == 2 ? 'Email Address *' : 'Địa chỉ Email *' }}</label>
                                    <input type="email" id="apply-email-{{ $j->recruitment_id }}" name="email" class="form-control" autocomplete="email" inputmode="email" required placeholder="email@example.com" value="{{ old('email') }}">
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label for="apply-phone-{{ $j->recruitment_id }}" style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">{{ $langId == 2 ? 'Phone Number *' : 'Số điện thoại liên hệ *' }}</label>
                                    <input type="tel" id="apply-phone-{{ $j->recruitment_id }}" name="phone" class="form-control" autocomplete="tel" inputmode="tel" required placeholder="0988 123 456" value="{{ old('phone') }}">
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label for="apply-cv-{{ $j->recruitment_id }}" style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">{{ $langId == 2 ? 'CV Attachment (PDF, Max 10MB) *' : 'Tệp CV đính kèm (PDF, Tối đa 10MB) *' }}</label>
                                    <input type="file" id="apply-cv-{{ $j->recruitment_id }}" name="cv_file" class="form-control" required accept=".pdf,application/pdf">
                                    <p style="font-size:0.78rem; color:#64748b; margin-top:0.35rem;">{{ $langId == 2 ? 'Only PDF files are accepted.' : 'Hệ thống chỉ chấp nhận tệp PDF.' }}</p>
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label for="apply-note-{{ $j->recruitment_id }}" style="display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">{{ $langId == 2 ? 'Cover Letter / Notes' : 'Thư giới thiệu / Ghi chú' }}</label>
                                    <textarea id="apply-note-{{ $j->recruitment_id }}" name="cover_letter" class="form-control" autocomplete="off" rows="3" placeholder="Tóm tắt kinh nghiệm và mong muốn ứng tuyển...">{{ old('cover_letter') }}</textarea>
                                </div>

                                @include('frontend.partials.privacy-consent', ['consentId' => 'apply-consent-' . $j->recruitment_id])
                                @include('frontend.partials.challenge')

                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    <i class="fa-solid fa-paper-plane"></i> {{ $langId == 2 ? 'Submit Application' : 'Gửi Hồ Sơ Ứng Tuyển' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @empty
            <div style="text-align: center; padding: 4rem 1rem; background: #fff; border-radius: 12px; border: 1px dashed #cbd5e1;">
                <i class="fa-solid fa-briefcase" style="font-size: 3rem; color: #94a3b8; margin-bottom: 1rem;"></i>
                <h3 style="color: #475569; font-size: 1.2rem;">{{ $langId == 2 ? 'No new job openings at this time.' : 'Hiện tại chưa có tin tuyển dụng mới.' }}</h3>
                <p style="color: #64748b; font-size: 0.9rem;">{{ $langId == 2 ? 'Candidates may send general CVs to' : 'Quý ứng viên vui lòng theo dõi website hoặc gửi CV tự ứng cử về hòm thư' }} <a href="mailto:tuyendung@company59.vn">tuyendung@company59.vn</a>.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection
