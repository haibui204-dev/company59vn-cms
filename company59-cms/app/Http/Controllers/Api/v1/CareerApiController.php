<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CareerApplyRequest;
use App\Http\Resources\CareerResource;
use App\Http\Responses\ApiResponse;
use App\Services\CareerService;
use App\Services\PublicFormGuard;
use Illuminate\Http\JsonResponse;

class CareerApiController extends Controller
{
    public function __construct(
        protected CareerService $careerService
    ) {}

    /**
     * List open job opportunities.
     */
    public function index(): JsonResponse
    {
        $jobs = $this->careerService->getActiveJobs();

        return ApiResponse::success(
            CareerResource::collection($jobs),
            ['total' => $jobs->count()]
        );
    }

    /**
     * Submit candidate application with CV.
     */
    public function apply(CareerApplyRequest $request): JsonResponse
    {
        if ($request->filled('website_url') || PublicFormGuard::submittedTooFast($request)) {
            return ApiResponse::success(
                ['application_id' => null, 'status' => 'RECEIVED'],
                ['message' => 'Hồ sơ ứng tuyển của bạn đã được gửi thành công!'],
                201
            );
        }

        if (!PublicFormGuard::allowSubmission(
            'career',
            $request->ip(),
            (int) config('cms.public_forms.career_daily_limit', 5)
        )) {
            return ApiResponse::error('RATE_LIMITED', 'Bạn đã gửi quá nhiều hồ sơ. Vui lòng thử lại sau.', null, 429);
        }

        if (PublicFormGuard::cvQuotaExceeded()) {
            return ApiResponse::error('STORAGE_FULL', 'Hệ thống tạm thời không nhận thêm hồ sơ. Vui lòng thử lại sau.', null, 503);
        }

        $application = $this->careerService->applyJob(
            $request->validated(),
            $request->file('cv_file')
        );

        return ApiResponse::success(
            [
                'application_id' => $application->formtuyendung_id,
                'status'         => 'RECEIVED',
            ],
            ['message' => 'Hồ sơ ứng tuyển của bạn đã được tiếp nhận an toàn và chuyển tới Ban Nhân sự.'],
            201
        );
    }
}
