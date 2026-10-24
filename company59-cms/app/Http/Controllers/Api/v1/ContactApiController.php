<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Http\Resources\ContactResource;
use App\Http\Responses\ApiResponse;
use App\Services\ContactService;
use App\Services\PublicFormGuard;
use Illuminate\Http\JsonResponse;

class ContactApiController extends Controller
{
    public function __construct(
        protected ContactService $contactService
    ) {}

    /**
     * Submit public contact message.
     */
    public function submit(ContactRequest $request): JsonResponse
    {
        if ($request->filled('website_url') || PublicFormGuard::submittedTooFast($request)) {
            return ApiResponse::success(
                ['contact_id' => null],
                ['message' => 'Cảm ơn bạn đã gửi liên hệ!'],
                201
            );
        }

        if (!PublicFormGuard::allowSubmission(
            'contact',
            $request->ip(),
            (int) config('cms.public_forms.contact_daily_limit', 20)
        )) {
            return ApiResponse::error('RATE_LIMITED', 'Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau.', null, 429);
        }

        $contact = $this->contactService->submitContact(
            $request->validated(),
            $request->ip()
        );

        return ApiResponse::success(
            new ContactResource($contact),
            ['message' => 'Cảm ơn bạn đã gửi liên hệ! Ban Giám đốc Công ty 59 sẽ phản hồi lại trong thời gian sớm nhất.'],
            201
        );
    }
}
