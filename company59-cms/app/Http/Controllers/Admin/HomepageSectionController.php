<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomepageSectionRequest;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class HomepageSectionController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        return view('admin.homepage-sections.index', compact('settings'));
    }

    public function update(HomepageSectionRequest $request)
    {
        $toggles = HomepageSectionRequest::TOGGLES;

        foreach ($toggles as $key) {
            $val = $request->input($key);
            $value = $request->has($key) && !in_array($val, [0, '0', false, null], true) ? '1' : '0';
            Setting::setKey($key, $value);
        }

        // Allow only known homepage content families; block dangerous tracking/embed keys.
        $blockedKeys = ['config_google_analytics', 'config_map_iframe'];
        $allowedPrefixes = HomepageSectionRequest::ALLOWED_PREFIXES;

        // Section titles keep the <span> highlight but no other markup.
        $sectionTitlePrefixes = HomepageSectionRequest::TITLE_PREFIXES;

        foreach ($request->except(['_token', '_method']) as $key => $value) {
            if (!is_string($key) || in_array($key, $toggles, true) || is_array($value)) {
                continue;
            }
            if (in_array($key, $blockedKeys, true)) {
                continue;
            }

            foreach ($allowedPrefixes as $prefix) {
                if (str_starts_with($key, $prefix)) {
                    $stored = (string) $value;

                    foreach ($sectionTitlePrefixes as $titlePrefix) {
                        if (str_starts_with($key, $titlePrefix)) {
                            $stored = \App\Services\HtmlSanitizerService::normalizeSectionTitle($stored);
                            break;
                        }
                    }

                    Setting::setKey($key, $stored);
                    break;
                }
            }
        }

        Cache::forget('app_settings_dict');

        Log::info('Homepage controlled sections updated', [
            'user_id' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'Cấu hình các khối trang chủ đã được lưu thành công!');
    }
}
