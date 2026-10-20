<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CareerApplyRequest;
use App\Http\Resources\CareerResource;
use App\Http\Responses\ApiResponse;
use App\Services\CareerService;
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
