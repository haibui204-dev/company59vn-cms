<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class HomepageSectionController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        return view('admin.homepage-sections.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->except(['_token', '_method']);

        $toggles = [
            'home_section_hero_enable',
            'home_section_metrics_enable',
            'home_section_capabilities_enable',
            'home_section_projects_enable',
            'home_section_video_enable',
            'home_section_compliance_enable',
            'home_section_subsidiaries_enable',
            'home_section_news_enable',
            'home_section_careers_enable',
            'home_section_contact_enable',
            'home_section_partners_enable',
        ];

        foreach ($toggles as $key) {
            if ($request->has($key)) {
                $val = $request->input($key);
                $data[$key] = (!in_array($val, [0, '0', false, null], true)) ? '1' : '0';
            } else {
                $data[$key] = '0';
            }
        }

        foreach ($data as $key => $value) {
            Setting::setKey($key, (string) $value);
        }

        Cache::forget('app_settings_dict');

        Log::info('Homepage controlled sections updated', [
            'user_id' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'Cấu hình các khối trang chủ đã được lưu thành công!');
    }
}
