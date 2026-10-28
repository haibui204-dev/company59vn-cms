<?php

namespace App\Http\Controllers;

use App\Http\Requests\CareerApplyRequest;
use App\Http\Responses\ApiResponse;
use App\Services\CareerService;
use App\Services\LanguageService;
use App\Services\PublicFormGuard;
use App\Services\SeoPresenter;

class CareerController extends Controller
{
    public function __construct(
        protected CareerService $careerService,
        protected SeoPresenter $seoPresenter
    ) {}

    public function index()
    {
        $langId = LanguageService::getLanguageId();
        $jobs = $this->careerService->getActiveJobs();
        $seo = $this->seoPresenter->forCareers($jobs, $langId);

        return view('frontend.careers', compact('seo', 'jobs', 'langId'));
    }

    public function apply(CareerApplyRequest $request)
    {
        if (PublicFormGuard::looksAutomated($request)) {
            \Illuminate\Support\Facades\Log::info('Honeypot/time-trap triggered (career)', ['ip' => $request->ip()]);
            if ($request->wantsJson()) {
                return ApiResponse::success(['application_id' => null], ['message' => 'Hồ sơ ứng tuyển của bạn đã được gửi thành công!'], 201);
            }
            return redirect(locale_prefix().'/tuyen-dung')->with('success', 'Hồ sơ ứng tuyển của bạn đã được gửi thành công! Bộ phận Nhân sự Công ty 59 sẽ liên hệ lại với bạn.');
        }

        if (!PublicFormGuard::allowSubmission(
            'career',
            $request->ip(),
            (int) config('cms.public_forms.career_daily_limit', 5)
        )) {
            abort(429, 'Bạn đã gửi quá nhiều hồ sơ. Vui lòng thử lại sau.');
        }

        if (PublicFormGuard::cvQuotaExceeded()) {
            return redirect(locale_prefix().'/tuyen-dung')->with('error', 'Hệ thống tạm thời không nhận thêm hồ sơ. Vui lòng thử lại sau.');
        }

        $app = $this->careerService->applyJob(
            $request->validated(),
            $request->file('cv_file')
        );

        if ($request->wantsJson()) {
            return ApiResponse::success(
                ['application_id' => $app->formtuyendung_id],
                ['message' => 'Hồ sơ ứng tuyển của bạn đã được gửi thành công! Bộ phận Nhân sự Công ty 59 sẽ liên hệ lại với bạn.'],
                201
            );
        }

        return redirect(locale_prefix().'/tuyen-dung')->with('success', 'Hồ sơ ứng tuyển của bạn đã được gửi thành công! Bộ phận Nhân sự Công ty 59 sẽ liên hệ lại với bạn.');
    }
}
