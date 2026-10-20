<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingUpdateRequest;
use App\Models\Setting;
use App\Services\SettingService;

class SettingController extends Controller
{
    public function __construct(
        protected SettingService $settingService
    ) {}

    public function index()
    {
        $this->authorize('viewAny', Setting::class);
        $settings = Setting::all()->pluck('value', 'key');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(SettingUpdateRequest $request)
    {
        $this->authorize('update', Setting::class);
        $data = $request->except(['_token', '_method']);
        $this->settingService->updateSettings($data);

        return redirect()->back()->with('success', 'Cấu hình hệ thống đã được cập nhật thành công!');
    }
}
