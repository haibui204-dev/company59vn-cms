<?php

namespace Database\Seeders;

use App\Models\Lang;
use App\Models\LangDescription;
use Illuminate\Database\Seeder;

class LangSeeder extends Seeder
{
    public function run(): void
    {
        $labels = [
            ['key' => 'btn_readmore', 'module' => 'global', 'vi' => 'Xem chi tiết', 'en' => 'Read More'],
            ['key' => 'btn_apply_now', 'module' => 'global', 'vi' => 'Ứng tuyển ngay', 'en' => 'Apply Now'],
            ['key' => 'btn_submit', 'module' => 'global', 'vi' => 'Gửi thông tin', 'en' => 'Submit'],
            ['key' => 'btn_download_profile', 'module' => 'global', 'vi' => 'Tải Hồ Sơ Năng Lực 2026', 'en' => 'Download Profile 2026'],
            ['key' => 'btn_download_form', 'module' => 'global', 'vi' => 'Tải Form Mẫu', 'en' => 'Download Form Template'],
            ['key' => 'nav_home', 'module' => 'navigation', 'vi' => 'TRANG CHỦ', 'en' => 'HOME'],
            ['key' => 'nav_about', 'module' => 'navigation', 'vi' => 'GIỚI THIỆU', 'en' => 'ABOUT US'],
            ['key' => 'nav_history', 'module' => 'navigation', 'vi' => 'Lịch sử truyền thống (1977 - 2026)', 'en' => 'Traditional History (1977 - 2026)'],
            ['key' => 'nav_capacity', 'module' => 'navigation', 'vi' => 'Báo cáo số liệu năng lực', 'en' => 'Capacity Data Report'],
            ['key' => 'nav_leadership', 'module' => 'navigation', 'vi' => 'Ban lãnh đạo', 'en' => 'Board of Directors'],
            ['key' => 'nav_equipment', 'module' => 'navigation', 'vi' => 'Năng lực cơ giới & Thiết bị', 'en' => 'Machinery & Equipment Capacity'],
            ['key' => 'nav_subsidiaries', 'module' => 'navigation', 'vi' => 'ĐƠN VỊ THÀNH VIÊN', 'en' => 'MEMBER UNITS'],
            ['key' => 'nav_projects', 'module' => 'navigation', 'vi' => 'CÔNG TRÌNH XÂY DỰNG', 'en' => 'CONSTRUCTION WORKS'],
            ['key' => 'nav_investments', 'module' => 'navigation', 'vi' => 'DỰ ÁN ĐẦU TƯ', 'en' => 'INVESTMENT PROJECTS'],
            ['key' => 'nav_news', 'module' => 'navigation', 'vi' => 'TIN TỨC & SỰ KIỆN', 'en' => 'NEWS & EVENTS'],
            ['key' => 'nav_careers', 'module' => 'navigation', 'vi' => 'TUYỂN DỤNG', 'en' => 'CAREERS'],
            ['key' => 'nav_contact', 'module' => 'navigation', 'vi' => 'LIÊN HỆ', 'en' => 'CONTACT US'],
            ['key' => 'sec_visual_title', 'module' => 'homepage', 'vi' => 'DRONE 4K & TIMELAPSE — GIÁM SÁT CÔNG TRƯỜNG', 'en' => 'DRONE 4K & TIMELAPSE — SITE MONITORING'],
            ['key' => 'sec_projects_title', 'module' => 'homepage', 'vi' => 'CÁC CÔNG TRÌNH TIÊU BIỂU', 'en' => 'FEATURED CONSTRUCTION PROJECTS'],
            ['key' => 'sec_compliance_title', 'module' => 'homepage', 'vi' => 'CHỨNG CHỈ ISO, HSE & ESG BỀN VỮNG', 'en' => 'ISO, HSE & ESG SUSTAINABILITY CERTIFICATIONS'],
            ['key' => 'sec_members_title', 'module' => 'homepage', 'vi' => 'ĐƠN VỊ THÀNH VIÊN', 'en' => 'MEMBER SUBSIDIARIES'],
            ['key' => 'sec_news_title', 'module' => 'homepage', 'vi' => 'TIN TỨC & SỰ KIỆN NỔI BẬT', 'en' => 'FEATURED NEWS & EVENTS'],
            ['key' => 'sec_contact_title', 'module' => 'homepage', 'vi' => 'LIÊN HỆ VỚI CHÚNG TÔI', 'en' => 'GET IN TOUCH WITH US'],
        ];

        foreach ($labels as $item) {
            $lang = Lang::updateOrCreate(
                ['key' => $item['key']],
                ['module' => $item['module'], 'frontend' => 1]
            );

            LangDescription::updateOrCreate(
                ['lang_id' => $lang->lang_id, 'language_id' => 1],
                ['name' => $item['vi']]
            );

            LangDescription::updateOrCreate(
                ['lang_id' => $lang->lang_id, 'language_id' => 2],
                ['name' => $item['en']]
            );
        }
    }
}
