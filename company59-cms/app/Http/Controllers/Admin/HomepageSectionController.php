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
            $val = $request->input($key);
            $value = $request->has($key) && !in_array($val, [0, '0', false, null], true) ? '1' : '0';
            Setting::setKey($key, $value);
        }

        // Allow only known homepage content families; block dangerous tracking/embed keys.
        $blockedKeys = ['config_google_analytics', 'config_map_iframe'];
        $allowedPrefixes = [
            'hero_stat_',
            'evidence_section_',
            'stat_',
            'video_section_',
            'video_stat_',
            'compliance_',
            'iso_card_',
            'careers_',
        ];

        // Section titles keep the <span> highlight but no other markup.
        $sectionTitlePrefixes = [
            'evidence_section_title_',
            'video_section_title_',
            'compliance_title_',
        ];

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
