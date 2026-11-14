@extends('frontend.layouts.main')

@section('content')
@php $isEn = lang_is('en', $langId); @endphp
<div class="page-banner">
    <img src="{{ \App\Helpers\BannerHelper::getBannerUrl('tuyen_dung') }}" alt="" class="page-banner-bg">
    <div class="banner-overlay"></div>
    <div class="container banner-content">
        <h1>{{ \App\Helpers\BannerHelper::getTitle('tuyen_dung', $langId, $isEn ? 'CAREERS & PROFESSIONAL OPPORTUNITIES' : 'TUYỂN DỤNG & CƠ HỘI NGHỀ NGHIỆP') }}</h1>
        <p class="breadcrumbs">
            <a href="{{ route('home') }}">{{ $isEn ? 'Home' : 'Trang chủ' }}</a> /
            <span>{{ $isEn ? 'Careers' : 'Tuyển dụng' }}</span>
        </p>
    </div>
</div>

<section class="section-padding">
    <div class="container" style="max-width: 950px;">
        <h2 class="inner-section-heading text-center block mb-05">
            {{ \App\Helpers\BannerHelper::getSectionHeading('tuyen_dung', $langId, $isEn ? 'CAREER OPPORTUNITIES AT COMPANY 59' : 'CƠ HỘI NGHỀ NGHIỆP TẠI CÔNG TY 59') }}
        </h2>
        <p class="inner-section-subtitle text-center mb-2">
            {{ \App\Helpers\BannerHelper::getSectionSubtitle('tuyen_dung', $langId, $isEn ? 'Join our team of dedicated military officers, engineers and skilled construction specialists.' : 'Gia nhập đội ngũ cán bộ, kỹ sư và công nhân lành nghề của Bộ Quốc Phòng.') }}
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
                    <div class="job-card-header flex justify-between items-start mb-1 flex-wrap gap-05">
                        <h3 class="job-title text-navy fs-135 fw-800 m-0">{{ $jDesc->title }}</h3>
                        <span class="job-badge" style="background: #eff6ff; color: #1d4ed8; padding: 0.35rem 0.75rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600;">
                            <i class="fa-solid fa-location-dot"></i> {{ $j->work_location ?? 'Hà Nội' }}
                        </span>
                    </div>

                    <p class="fs-095 text-slate-500 mb-125">
                        <strong>{{ $isEn ? 'Openings:' : 'Số lượng:' }}</strong> {{ $j->quantity }} {{ $isEn ? 'positions' : 'người' }} &bull;
                        <strong>{{ $isEn ? 'Salary:' : 'Mức lương:' }}</strong> <span style="color: #c2410c; font-weight: 700;">{{ $j->salary_range ?? ($isEn ? 'Negotiable' : 'Thỏa thuận') }}</span> &bull;
                        <strong>{{ $isEn ? 'Deadline:' : 'Hạn nộp:' }}</strong> {{ $j->deadline ? \Carbon\Carbon::parse($j->deadline)->format('d/m/Y') : ($isEn ? 'Continuous recruitment' : 'Tuyển liên tục') }}
                    </p>

                    @if($jDesc->requirements)
                        <div class="mb-1">
                            <h4 class="fs-095 fw-700 text-slate-800 mb-035">{{ $isEn ? 'Job Requirements:' : 'Yêu cầu công việc:' }}</h4>
                            <div class="fs-09 text-slate-600 leading-16 m-0">{!! \App\Services\HtmlSanitizerService::clean($jDesc->requirements) !!}</div>
                        </div>
                    @endif

                    @if($jDesc->benefits)
                        <div class="mb-1">
                            <h4 class="fs-095 fw-700 text-slate-800 mb-035">{{ $isEn ? 'Benefits & Privileges:' : 'Quyền lợi được hưởng:' }}</h4>
                            <div class="fs-09 text-slate-600 leading-16 m-0">{!! \App\Services\HtmlSanitizerService::clean($jDesc->benefits) !!}</div>
                        </div>
                    @endif

                    <div class="fs-09 text-slate-600 leading-165 mb-15">
                        {!! \App\Services\HtmlSanitizerService::clean($jDesc->description ?? '') !!}
                    </div>

                    <div class="flex gap-1 flex-wrap">
                        <button type="button" class="btn btn-primary" data-csp-action="modal-open" data-csp-target="apply-modal-{{ $j->recruitment_id }}">
                            <i class="fa-solid fa-file-arrow-up"></i> {{ $isEn ? 'Apply Online' : 'Nộp Hồ Sơ Online' }}
                        </button>
                        <a href="mailto:tuyendung@company59.vn?subject=Ung tuyen {{ urlencode($jDesc->title) }}" class="btn btn-secondary inline-flex items-center gap-05">
                            <i class="fa-solid fa-envelope"></i> {{ $isEn ? 'Send via Email' : 'Gửi Qua Email' }}
                        </a>
                    </div>

                    <!-- Application Modal -->
                    <div id="apply-modal-{{ $j->recruitment_id }}" data-modal role="dialog" aria-modal="true" aria-labelledby="apply-title-{{ $j->recruitment_id }}" aria-hidden="true" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
                        <div style="background: #fff; border-radius: 12px; max-width: 550px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 2rem; position: relative;">
                            <button type="button" data-csp-action="modal-close" data-csp-target="apply-modal-{{ $j->recruitment_id }}" aria-label="Đóng biểu mẫu ứng tuyển" style="position: absolute; top: 1rem; right: 1rem; border: none; background: none; font-size: 1.5rem; cursor: pointer; color: #64748b;">&times;</button>
                            <h3 class="text-navy fs-125 fw-800 mb-05" id="apply-title-{{ $j->recruitment_id }}">{{ $isEn ? 'SUBMIT APPLICATION' : 'NỘP HỒ SƠ ỨNG TUYỂN' }}</h3>
                            <p class="text-slate-500 fs-09 mb-15">{{ $isEn ? 'Position:' : 'Vị trí:' }} <strong>{{ $jDesc->title }}</strong></p>

                            <form action="{{ route('careers.apply') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="recruitment_id" value="{{ $j->recruitment_id }}">
                                <input type="text" name="website_url" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true">
                                <input type="hidden" name="form_loaded_at" value="{{ time() }}">

                                <div class="form-group mb-1">
                                    <label class="block fs-085 fw-600 text-slate-700 mb-035" for="apply-name-{{ $j->recruitment_id }}">{{ $isEn ? 'Full Name *' : 'Họ và tên của bạn *' }}</label>
                                    <input type="text" id="apply-name-{{ $j->recruitment_id }}" name="fullname" class="form-control" autocomplete="name" required placeholder="Nguyễn Văn A" value="{{ old('fullname') }}">
                                </div>

                                <div class="form-group mb-1">
                                    <label class="block fs-085 fw-600 text-slate-700 mb-035" for="apply-email-{{ $j->recruitment_id }}">{{ $isEn ? 'Email Address *' : 'Địa chỉ Email *' }}</label>
                                    <input type="email" id="apply-email-{{ $j->recruitment_id }}" name="email" class="form-control" autocomplete="email" inputmode="email" required placeholder="email@example.com" value="{{ old('email') }}">
                                </div>

                                <div class="form-group mb-1">
                                    <label class="block fs-085 fw-600 text-slate-700 mb-035" for="apply-phone-{{ $j->recruitment_id }}">{{ $isEn ? 'Phone Number *' : 'Số điện thoại liên hệ *' }}</label>
                                    <input type="tel" id="apply-phone-{{ $j->recruitment_id }}" name="phone" class="form-control" autocomplete="tel" inputmode="tel" required placeholder="0988 123 456" value="{{ old('phone') }}">
                                </div>

                                <div class="form-group mb-1">
                                    <label class="block fs-085 fw-600 text-slate-700 mb-035" for="apply-cv-{{ $j->recruitment_id }}">{{ $isEn ? 'CV Attachment (PDF, Max 10MB) *' : 'Tệp CV đính kèm (PDF, Tối đa 10MB) *' }}</label>
                                    <input type="file" id="apply-cv-{{ $j->recruitment_id }}" name="cv_file" class="form-control" required accept=".pdf,application/pdf">
                                    <p class="fs-078 text-slate-500 mt-035">{{ $isEn ? 'Only PDF files are accepted.' : 'Hệ thống chỉ chấp nhận tệp PDF.' }}</p>
                                </div>

                                <div class="form-group mb-1">
                                    <label class="block fs-085 fw-600 text-slate-700 mb-035" for="apply-note-{{ $j->recruitment_id }}">{{ $isEn ? 'Cover Letter / Notes' : 'Thư giới thiệu / Ghi chú' }}</label>
                                    <textarea id="apply-note-{{ $j->recruitment_id }}" name="cover_letter" class="form-control" autocomplete="off" rows="3" placeholder="Tóm tắt kinh nghiệm và mong muốn ứng tuyển...">{{ old('cover_letter') }}</textarea>
                                </div>

                                @include('frontend.partials.privacy-consent', ['consentId' => 'apply-consent-' . $j->recruitment_id])
                                @include('frontend.partials.challenge')

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fa-solid fa-paper-plane"></i> {{ $isEn ? 'Submit Application' : 'Gửi Hồ Sơ Ứng Tuyển' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @empty
            <div style="text-align: center; padding: 4rem 1rem; background: #fff; border-radius: 12px; border: 1px dashed #cbd5e1;">
                <i class="fa-solid fa-briefcase" style="font-size: 3rem; color: #94a3b8; margin-bottom: 1rem;"></i>
                <h3 class="text-slate-600 fs-12">{{ $isEn ? 'No new job openings at this time.' : 'Hiện tại chưa có tin tuyển dụng mới.' }}</h3>
                <p class="text-slate-500 fs-09">{{ $isEn ? 'Candidates may send general CVs to' : 'Quý ứng viên vui lòng theo dõi website hoặc gửi CV tự ứng cử về hòm thư' }} <a href="mailto:tuyendung@company59.vn">tuyendung@company59.vn</a>.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection
