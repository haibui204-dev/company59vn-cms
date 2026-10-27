<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingUpdateRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Setting;
use App\Services\SettingService;
use App\Support\AdminPermissions;
use Illuminate\Http\JsonResponse;

class SettingApiController extends Controller
{
    public function __construct(
        protected SettingService $settingService
    ) {}

    /**
     * Get public company configurations.
     */
    public function publicConfig(): JsonResponse
    {
        return ApiResponse::success([
            'hotline'   => Setting::getByKey('config_hotline', '(024) 3845 5959'),
            'fax'       => Setting::getByKey('config_fax', '(024) 3845 5960'),
            'email'     => Setting::getByKey('config_email', 'info@company59.vn'),
            'address'   => Setting::getByKey('config_address', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'),
            'facebook'  => Setting::getByKey('config_link_facebook', 'https://facebook.com/company59vn'),
            'youtube'   => Setting::getByKey('config_link_youtube', 'https://youtube.com/@company59vn'),
            'linkedin'  => Setting::getByKey('config_link_linkedin', 'https://linkedin.com/company/company59'),
        ]);
    }

    /**
     * Update settings (Authenticated Admin).
     */
    public function update(SettingUpdateRequest $request): JsonResponse
    {
        AdminPermissions::authorize('settings.update');

        $this->settingService->updateSettings($request->validated());

        return ApiResponse::success(
            null,
            ['message' => 'Cấu hình hệ thống đã được cập nhật thành công và xóa cache tức thì.']
        );
    }
}
