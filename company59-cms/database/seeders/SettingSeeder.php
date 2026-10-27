<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class SettingSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $settings = [
            // Logo & Slogan variants
            ['group' => 'header', 'key' => 'config_logo', 'value' => 'https://company59.vn/pictures/logo/logo-vi.png'],
            ['group' => 'header', 'key' => 'config_logo_en', 'value' => 'https://company59.vn/pictures/logo/logo-en.png'],
            ['group' => 'header', 'key' => 'config_logo_min', 'value' => 'https://company59.vn/pictures/logo/logo-min.png'],
            ['group' => 'header', 'key' => 'config_logo_en_min', 'value' => 'https://company59.vn/pictures/logo/logo-en-min.png'],
            ['group' => 'header', 'key' => 'config_slogan', 'value' => 'AN TOÀN - HIỆU QUẢ - TỪNG BƯỚC PHÁT TRIỂN VỮNG CHẮC'],
            ['group' => 'header', 'key' => 'config_slogan_en', 'value' => 'SAFETY - EFFICIENCY - STEADY DEVELOPMENT'],

            // Contact & Topbar
            ['group' => 'contact', 'key' => 'config_address', 'value' => 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'],
            ['group' => 'contact', 'key' => 'config_address_en', 'value' => 'No. 59, Ly Nam De St, Cua Dong Ward, Hoan Kiem Dist, Hanoi'],
            ['group' => 'contact', 'key' => 'config_hotline', 'value' => '(024) 3845 5959 - 0988 595 959'],
            ['group' => 'contact', 'key' => 'config_fax', 'value' => '(024) 3845 5960'],
            ['group' => 'contact', 'key' => 'config_email', 'value' => 'info@company59.vn'],
            ['group' => 'contact', 'key' => 'config_website', 'value' => 'https://company59.vn'],
            ['group' => 'contact', 'key' => 'config_map_iframe', 'value' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3723.86385588142!2d105.843152!3d21.038133!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135aba64931a74d%3A0x6b97666d92582bf4!2zNTkgTMO9IE5hbSDEkOG6vywgQ-G7rWEgxJDDtG5nLCBIb8OgbiBLaeG6v20sIEjDoCBO4buZaQ!5e0!3m2!1svi!2svn!4v1700000000000!5m2!1svi!2svn'],

            // Social & External Links
            ['group' => 'social', 'key' => 'config_link_facebook', 'value' => 'https://facebook.com/company59vn'],
            ['group' => 'social', 'key' => 'config_link_youtube', 'value' => 'https://youtube.com/@company59vn'],
            ['group' => 'social', 'key' => 'config_link_linkedin', 'value' => 'https://linkedin.com/company/company59'],
            ['group' => 'social', 'key' => 'config_link_webmail', 'value' => 'http://mail.company59.vn/webmail/'],

            // Tracking & Scripts
            ['group' => 'tracking', 'key' => 'config_google_analytics', 'value' => "<!-- Global site tag (gtag.js) - Google Analytics -->\n<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-COMPANY59\"></script>\n<script>\n  window.dataLayer = window.dataLayer || [];\n  function gtag(){dataLayer.push(arguments);}\n  gtag('js', new Date());\n  gtag('config', 'G-COMPANY59');\n</script>"],

            // Trust Bar Strengths (4 items)
            ['group' => 'trust_bar', 'key' => 'trust_item_1_title_vi', 'value' => 'ISO 9001 & ISO 45001'],
            ['group' => 'trust_bar', 'key' => 'trust_item_1_desc_vi', 'value' => 'Chất lượng & HSE'],
            ['group' => 'trust_bar', 'key' => 'trust_item_1_title_en', 'value' => 'ISO 9001 & ISO 45001'],
            ['group' => 'trust_bar', 'key' => 'trust_item_1_desc_en', 'value' => 'Quality & HSE Certified'],
            ['group' => 'trust_bar', 'key' => 'trust_item_1_icon', 'value' => 'fa-solid fa-certificate'],

            ['group' => 'trust_bar', 'key' => 'trust_item_2_title_vi', 'value' => 'An Toàn HSE Quân Đội'],
            ['group' => 'trust_bar', 'key' => 'trust_item_2_desc_vi', 'value' => '0 Sự cố an toàn mọi dự án'],
            ['group' => 'trust_bar', 'key' => 'trust_item_2_title_en', 'value' => 'Military HSE Safety'],
            ['group' => 'trust_bar', 'key' => 'trust_item_2_desc_en', 'value' => '0 Safety Incidents'],
            ['group' => 'trust_bar', 'key' => 'trust_item_2_icon', 'value' => 'fa-solid fa-shield-halved'],

            ['group' => 'trust_bar', 'key' => 'trust_item_3_title_vi', 'value' => 'Chính Sách ESG Bền Vững'],
            ['group' => 'trust_bar', 'key' => 'trust_item_3_desc_vi', 'value' => 'Giảm 25% phát thải nhà kính'],
            ['group' => 'trust_bar', 'key' => 'trust_item_3_title_en', 'value' => 'Sustainable ESG Policy'],
            ['group' => 'trust_bar', 'key' => 'trust_item_3_desc_en', 'value' => '-25% Carbon Emission'],
            ['group' => 'trust_bar', 'key' => 'trust_item_3_icon', 'value' => 'fa-solid fa-leaf'],

            ['group' => 'trust_bar', 'key' => 'trust_item_4_title_vi', 'value' => 'Huân Chương Lao Động'],
            ['group' => 'trust_bar', 'key' => 'trust_item_4_desc_vi', 'value' => 'Đơn vị Thi đua Xuất sắc BQP'],
            ['group' => 'trust_bar', 'key' => 'trust_item_4_title_en', 'value' => 'Labor Medals'],
            ['group' => 'trust_bar', 'key' => 'trust_item_4_desc_en', 'value' => 'MOD Excellence Unit'],
            ['group' => 'trust_bar', 'key' => 'trust_item_4_icon', 'value' => 'fa-solid fa-award'],

            // Dynamic Counter Stats (Section 2 index.html)
            ['group' => 'counters', 'key' => 'evidence_section_subtitle_vi', 'value' => 'Minh Bạch Năng Lực'],
            ['group' => 'counters', 'key' => 'evidence_section_subtitle_en', 'value' => 'Capacity Transparency'],
            ['group' => 'counters', 'key' => 'evidence_section_title_vi', 'value' => 'BÁO CÁO NĂNG LỰC — SỐ LIỆU THỰC TẾ'],
            ['group' => 'counters', 'key' => 'evidence_section_title_en', 'value' => 'CAPACITY REPORT — FACTUAL METRICS'],

            ['group' => 'counters', 'key' => 'stat_1_icon', 'value' => 'fa-solid fa-ruler-combined'],
            ['group' => 'counters', 'key' => 'stat_1_val', 'value' => '450,000 m²'],
            ['group' => 'counters', 'key' => 'stat_1_title_vi', 'value' => 'Tổng diện tích sàn đã thi công'],
            ['group' => 'counters', 'key' => 'stat_1_title_en', 'value' => 'Total Floor Area Constructed'],
            ['group' => 'counters', 'key' => 'stat_1_desc_vi', 'value' => 'Bao gồm các sở chỉ huy, trung tâm điều hành quốc phòng, hạ tầng KCN và nhà xưởng hiện đại.'],
            ['group' => 'counters', 'key' => 'stat_1_desc_en', 'value' => 'Including command headquarters, national defense operations centers, industrial park infrastructure and modern workshops.'],

            ['group' => 'counters', 'key' => 'stat_2_icon', 'value' => 'fa-solid fa-clock-rotate-left'],
            ['group' => 'counters', 'key' => 'stat_2_val', 'value' => '100%'],
            ['group' => 'counters', 'key' => 'stat_2_title_vi', 'value' => 'Đúng & vượt tiến độ hợp đồng'],
            ['group' => 'counters', 'key' => 'stat_2_title_en', 'value' => 'On-Time Contract Completion'],
            ['group' => 'counters', 'key' => 'stat_2_desc_vi', 'value' => 'Tất cả các công trình đều bàn giao đúng hoặc trước thời hạn cam kết với chất lượng kiểm định tốt nhất.'],
            ['group' => 'counters', 'key' => 'stat_2_desc_en', 'value' => 'All projects handed over on or ahead of committed schedule with the highest accredited quality standards.'],

            ['group' => 'counters', 'key' => 'stat_3_icon', 'value' => 'fa-solid fa-shield-virus'],
            ['group' => 'counters', 'key' => 'stat_3_val', 'value' => '0 Sự Cố'],
            ['group' => 'counters', 'key' => 'stat_3_title_vi', 'value' => 'An toàn lao động HSE tuyệt đối'],
            ['group' => 'counters', 'key' => 'stat_3_title_en', 'value' => 'Zero HSE Safety Incidents'],
            ['group' => 'counters', 'key' => 'stat_3_desc_vi', 'value' => 'Áp dụng nghiêm ngặt quy trình quản lý ISO 45001:2018 và bảo hộ lao động tiêu chuẩn Quân đội.'],
            ['group' => 'counters', 'key' => 'stat_3_desc_en', 'value' => 'Strict implementation of ISO 45001:2018 management procedures and Military occupational safety standards.'],

            ['group' => 'counters', 'key' => 'stat_4_icon', 'value' => 'fa-solid fa-file-invoice-dollar'],
            ['group' => 'counters', 'key' => 'stat_4_val', 'value' => '99.8%'],
            ['group' => 'counters', 'key' => 'stat_4_title_vi', 'value' => 'Tuân thủ ngân sách phê duyệt'],
            ['group' => 'counters', 'key' => 'stat_4_title_en', 'value' => 'Budget Variance Accuracy'],
            ['group' => 'counters', 'key' => 'stat_4_desc_vi', 'value' => 'Quản lý chi phí chặt chẽ, minh bạch tài chính và không phát sinh chi phí ngoài dự toán ban đầu.'],
            ['group' => 'counters', 'key' => 'stat_4_desc_en', 'value' => 'Rigorous cost management, financial transparency, and zero unaccounted expenditures outside initial estimates.'],

            // Hero Floating Stats (Top Right Badges)
            ['group' => 'hero_stats', 'key' => 'hero_stat_1_num', 'value' => '49'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_1_unit_vi', 'value' => 'Năm'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_1_unit_en', 'value' => 'Years'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_1_lbl_vi', 'value' => 'Kinh nghiệm thi công'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_1_lbl_en', 'value' => 'Construction Experience'],

            ['group' => 'hero_stats', 'key' => 'hero_stat_2_num', 'value' => '450k+'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_2_unit_vi', 'value' => ''],
            ['group' => 'hero_stats', 'key' => 'hero_stat_2_unit_en', 'value' => ''],
            ['group' => 'hero_stats', 'key' => 'hero_stat_2_lbl_vi', 'value' => 'm² Sàn hoàn thành'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_2_lbl_en', 'value' => 'm² Completed Floor'],

            ['group' => 'hero_stats', 'key' => 'hero_stat_3_num', 'value' => '100%'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_3_unit_vi', 'value' => ''],
            ['group' => 'hero_stats', 'key' => 'hero_stat_3_unit_en', 'value' => ''],
            ['group' => 'hero_stats', 'key' => 'hero_stat_3_lbl_vi', 'value' => 'Đúng & Vượt tiến độ'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_3_lbl_en', 'value' => 'On & Ahead of Schedule'],

            ['group' => 'hero_stats', 'key' => 'hero_stat_4_num', 'value' => '0'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_4_unit_vi', 'value' => 'Sự cố'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_4_unit_en', 'value' => 'Incidents'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_4_lbl_vi', 'value' => 'An toàn lao động HSE'],
            ['group' => 'hero_stats', 'key' => 'hero_stat_4_lbl_en', 'value' => 'HSE Workplace Safety'],

            // Drone 4K & Timelapse Visual Showcase Section
            ['group' => 'video_showcase', 'key' => 'video_section_subtitle_vi', 'value' => 'Trực Quan Hóa Thi Công'],
            ['group' => 'video_showcase', 'key' => 'video_section_subtitle_en', 'value' => 'Visual Construction Monitoring'],
            ['group' => 'video_showcase', 'key' => 'video_section_title_vi', 'value' => 'DRONE 4K & TIMELAPSE — <span>GIÁM SÁT CÔNG TRƯỜNG</span>'],
            ['group' => 'video_showcase', 'key' => 'video_section_title_en', 'value' => 'DRONE 4K & TIMELAPSE — <span>SITE SURVEILLANCE</span>'],

            ['group' => 'video_showcase', 'key' => 'video_stat_1_icon', 'value' => 'fa-solid fa-list-check'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_title_vi', 'value' => 'Tiến Độ Dự Án Sở Chỉ Huy BQP'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_title_en', 'value' => 'MOD Command Center Project Progress'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_val', 'value' => '98.4%'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_percent', 'value' => '98.4'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_meta_left_vi', 'value' => 'Hoàn thiện kết cấu & nội thất'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_meta_left_en', 'value' => 'Structure & Interior Finishing'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_meta_right_vi', 'value' => 'Vượt 16 ngày'],
            ['group' => 'video_showcase', 'key' => 'video_stat_1_meta_right_en', 'value' => '16 Days Ahead'],

            ['group' => 'video_showcase', 'key' => 'video_stat_2_icon', 'value' => 'fa-solid fa-shield-heart'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_title_vi', 'value' => 'Chỉ Số An Toàn Lao Động (HSE)'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_title_en', 'value' => 'Occupational Safety Index (HSE)'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_val', 'value' => '100%'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_percent', 'value' => '100'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_meta_left_vi', 'value' => '360,000+ Giờ làm việc an toàn'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_meta_left_en', 'value' => '360,000+ Safe Working Hours'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_meta_right_vi', 'value' => '0 Sự cố'],
            ['group' => 'video_showcase', 'key' => 'video_stat_2_meta_right_en', 'value' => '0 Incidents'],

            ['group' => 'video_showcase', 'key' => 'video_stat_3_icon', 'value' => 'fa-solid fa-coins'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_title_vi', 'value' => 'Quản Lý Ngân Sách Định Mức'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_title_en', 'value' => 'Normative Budget Management'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_val', 'value' => '99.8%'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_percent', 'value' => '99.8'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_meta_left_vi', 'value' => 'Chuẩn kiểm toán BQP'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_meta_left_en', 'value' => 'MOD Audited Standard'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_meta_right_vi', 'value' => 'Đúng ngân sách'],
            ['group' => 'video_showcase', 'key' => 'video_stat_3_meta_right_en', 'value' => 'On Budget'],
        ];

        foreach ($settings as $item) {
            Setting::setKey($item['key'], $item['value'], $item['group']);
        }
    }
}
