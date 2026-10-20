<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\BannerHelper;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class SubpageBannerController extends Controller
{
    public function index()
    {
        $pages = BannerHelper::getPageList();
        
        // Enrich pages with current saved settings
        foreach ($pages as $key => &$page) {
            $page['current_img'] = Setting::getByKey("banner_{$key}_img", '');
            $page['effective_img_url'] = BannerHelper::getBannerUrl($key);
            $page['subtitle_vi'] = Setting::getByKey("banner_{$key}_subtitle_vi", '');
            $page['subtitle_en'] = Setting::getByKey("banner_{$key}_subtitle_en", '');
            $page['title_vi'] = Setting::getByKey("banner_{$key}_title_vi", '');
            $page['title_en'] = Setting::getByKey("banner_{$key}_title_en", '');

            // In-page section headings & subtitles
            $page['sec_heading_vi'] = Setting::getByKey("subpage_{$key}_sec_heading_vi", '');
            $page['sec_heading_en'] = Setting::getByKey("subpage_{$key}_sec_heading_en", '');
            $page['sec_subtitle_vi'] = Setting::getByKey("subpage_{$key}_sec_subtitle_vi", '');
            $page['sec_subtitle_en'] = Setting::getByKey("subpage_{$key}_sec_subtitle_en", '');

            // Special fields (for /gioi-thieu)
            if ($key === 'gioi_thieu') {
                $page['badge_vi'] = Setting::getByKey("subpage_{$key}_badge_vi", '');
                $page['badge_en'] = Setting::getByKey("subpage_{$key}_badge_en", '');
                $page['p1_title_vi'] = Setting::getByKey("subpage_{$key}_p1_title_vi", '');
                $page['p1_title_en'] = Setting::getByKey("subpage_{$key}_p1_title_en", '');
                $page['p1_desc_vi'] = Setting::getByKey("subpage_{$key}_p1_desc_vi", '');
                $page['p1_desc_en'] = Setting::getByKey("subpage_{$key}_p1_desc_en", '');
                $page['p2_title_vi'] = Setting::getByKey("subpage_{$key}_p2_title_vi", '');
                $page['p2_title_en'] = Setting::getByKey("subpage_{$key}_p2_title_en", '');
                $page['p2_desc_vi'] = Setting::getByKey("subpage_{$key}_p2_desc_vi", '');
                $page['p2_desc_en'] = Setting::getByKey("subpage_{$key}_p2_desc_en", '');
            }
        }
        unset($page);

        return view('admin.banners.index', compact('pages'));
    }

    public function update(Request $request)
    {
        $pages = BannerHelper::getPageList();

        $request->validate([
            'page_key' => 'required|string|in:' . implode(',', array_keys($pages)),
            'banner_image' => 'nullable|string|max:500',
            'banner_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'subtitle_vi' => 'nullable|string|max:255',
            'subtitle_en' => 'nullable|string|max:255',
            'title_vi' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'sec_heading_vi' => 'nullable|string|max:255',
            'sec_heading_en' => 'nullable|string|max:255',
            'sec_subtitle_vi' => 'nullable|string|max:500',
            'sec_subtitle_en' => 'nullable|string|max:500',
        ], [
            'page_key.required' => 'Mã trang không hợp lệ.',
            'banner_file.image' => 'Tệp tải lên phải là hình ảnh hợp lệ (jpg, png, webp).',
            'banner_file.max' => 'Kích thước hình ảnh tối đa là 5MB.',
        ]);

        $key = $request->input('page_key');
        $imagePath = $request->input('banner_image');

        // Guard against path traversal / injection in stored image paths.
        if ($imagePath) {
            $lower = strtolower($imagePath);
            if (str_contains($imagePath, '..') || str_contains($imagePath, '\\\\') || str_starts_with($imagePath, '/') ||
                str_starts_with($lower, 'data:') || str_starts_with($lower, 'javascript:') || str_starts_with($lower, '//') ||
                preg_match('/^[a-zA-Z]:/', $imagePath)) {
                return redirect()->back()->withErrors(['banner_image' => 'Đường dẫn hình ảnh không hợp lệ.'])->withInput();
            }
        }

        // Handle direct file upload
        if ($request->hasFile('banner_file')) {
            $file = $request->file('banner_file');
            $validated = \App\Services\UploadValidator::validate($file, \App\Services\UploadValidator::IMAGE_ALLOW);
            if (!$validated) {
                return redirect()->back()->withErrors(['banner_file' => 'Tệp hình ảnh không hợp lệ.'])->withInput();
            }
            $filename = 'banner_' . $key . '_' . time() . '.' . $validated['ext'];
            $path = $file->storeAs('uploads/banners', $filename, 'public');
            $imagePath = 'storage/' . $path;
        }

        // Save image setting
        if ($imagePath !== null) {
            Setting::setKey("banner_{$key}_img", trim($imagePath), 'banners');
        }

        // Save banner subtitles & titles
        Setting::setKey("banner_{$key}_subtitle_vi", $request->input('subtitle_vi', ''), 'banners');
        Setting::setKey("banner_{$key}_subtitle_en", $request->input('subtitle_en', ''), 'banners');
        Setting::setKey("banner_{$key}_title_vi", $request->input('title_vi', ''), 'banners');
        Setting::setKey("banner_{$key}_title_en", $request->input('title_en', ''), 'banners');

        // Save in-page section headings & subtitles
        Setting::setKey("subpage_{$key}_sec_heading_vi", $request->input('sec_heading_vi', ''), 'banners');
        Setting::setKey("subpage_{$key}_sec_heading_en", $request->input('sec_heading_en', ''), 'banners');
        Setting::setKey("subpage_{$key}_sec_subtitle_vi", $request->input('sec_subtitle_vi', ''), 'banners');
        Setting::setKey("subpage_{$key}_sec_subtitle_en", $request->input('sec_subtitle_en', ''), 'banners');

        // Special fields (for /gioi-thieu)
        if ($key === 'gioi_thieu') {
            Setting::setKey("subpage_{$key}_badge_vi", $request->input('badge_vi', ''), 'banners');
            Setting::setKey("subpage_{$key}_badge_en", $request->input('badge_en', ''), 'banners');
            Setting::setKey("subpage_{$key}_p1_title_vi", $request->input('p1_title_vi', ''), 'banners');
            Setting::setKey("subpage_{$key}_p1_title_en", $request->input('p1_title_en', ''), 'banners');
            Setting::setKey("subpage_{$key}_p1_desc_vi", $request->input('p1_desc_vi', ''), 'banners');
            Setting::setKey("subpage_{$key}_p1_desc_en", $request->input('p1_desc_en', ''), 'banners');
            Setting::setKey("subpage_{$key}_p2_title_vi", $request->input('p2_title_vi', ''), 'banners');
            Setting::setKey("subpage_{$key}_p2_title_en", $request->input('p2_title_en', ''), 'banners');
            Setting::setKey("subpage_{$key}_p2_desc_vi", $request->input('p2_desc_vi', ''), 'banners');
            Setting::setKey("subpage_{$key}_p2_desc_en", $request->input('p2_desc_en', ''), 'banners');
        }

        // Clear settings cache
        Setting::flushSettingsCache();

        // Audit Log
        AuditLogService::log('update', 'subpage_banner', $key, [
            'label' => $pages[$key]['label'],
            'image' => $imagePath,
        ]);

        return redirect()->route('admin.banners.index')->with('success', "Cập nhật banner và nội dung trang \"{$pages[$key]['label']}\" thành công!");
    }

    public function reset(Request $request, string $pageKey)
    {
        $pages = BannerHelper::getPageList();
        if (!isset($pages[$pageKey])) {
            return redirect()->back()->with('error', 'Trang không tồn tại.');
        }

        Setting::setKey("banner_{$pageKey}_img", '', 'banners');
        Setting::setKey("banner_{$pageKey}_subtitle_vi", '', 'banners');
        Setting::setKey("banner_{$pageKey}_subtitle_en", '', 'banners');
        Setting::setKey("banner_{$pageKey}_title_vi", '', 'banners');
        Setting::setKey("banner_{$pageKey}_title_en", '', 'banners');
        Setting::setKey("subpage_{$pageKey}_sec_heading_vi", '', 'banners');
        Setting::setKey("subpage_{$pageKey}_sec_heading_en", '', 'banners');
        Setting::setKey("subpage_{$pageKey}_sec_subtitle_vi", '', 'banners');
        Setting::setKey("subpage_{$pageKey}_sec_subtitle_en", '', 'banners');

        if ($pageKey === 'gioi_thieu') {
            Setting::setKey("subpage_{$pageKey}_badge_vi", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_badge_en", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p1_title_vi", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p1_title_en", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p1_desc_vi", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p1_desc_en", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p2_title_vi", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p2_title_en", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p2_desc_vi", '', 'banners');
            Setting::setKey("subpage_{$pageKey}_p2_desc_en", '', 'banners');
        }

        Setting::flushSettingsCache();

        AuditLogService::log('reset', 'subpage_banner', $pageKey, [
            'label' => $pages[$pageKey]['label'],
        ]);

        return redirect()->route('admin.banners.index')->with('success', "Đã khôi phục banner và nội dung mặc định cho trang \"{$pages[$pageKey]['label']}\"!");
    }
}
