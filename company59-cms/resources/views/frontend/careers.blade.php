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
                        <a href="mailto:tuyendung@company59.vn?subject=Ung tuyen {{ urlencode($jDesc->title) }}" class="btn btn-secondary inline-flex items-center gap-05">
                            <i class="fa-solid fa-envelope"></i> {{ $isEn ? 'Send via Email' : 'Gửi Qua Email' }}
                        </a>
                    </div>
                    <p class="fs-085 text-slate-500 mt-05 mb-0">
                        {{ $isEn ? 'Candidates please send CV to' : 'Ứng viên vui lòng gửi CV về' }} tuyendung@company59.vn
                    </p>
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
