<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use App\Models\HeroSlideDescription;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Database\Seeders\Concerns\GuardsDemoContent;

class HeroSlideSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $slides = [
            [
                'id' => 1,
                'bg' => 'images/hero/hero_banner_defense_hq.jpg',
                'sort' => 1,
                'vi' => [
                    'b1' => 'Đơn Vị Thi Công Trọng Điểm', 'b1_icon' => 'fa-solid fa-building-flag',
                    'b2' => 'Đạt Chuẩn ISO 9001 & 45001', 'b2_icon' => 'fa-solid fa-certificate',
                    'title' => 'AN TOÀN — HIỆU QUẢ<br><span>PHÁT TRIỂN VỮNG CHẮC</span>',
                    'desc' => 'Đạt tiêu chuẩn kỹ thuật khắt khe nhất của Quân đội và Bộ Quốc Phòng.',
                    'btn1' => 'Dự Án Đầu Tư', 'link1' => '#projects', 'icon1' => 'fa-solid fa-building-shield',
                    'btn2' => 'Liên Hệ Hợp Tác', 'link2' => '#contact'
                ],
                'en' => [
                    'b1' => 'Key Construction Unit', 'b1_icon' => 'fa-solid fa-building-flag',
                    'b2' => 'ISO 9001 & 45001 Certified', 'b2_icon' => 'fa-solid fa-certificate',
                    'title' => 'SAFETY — EFFICIENCY<br><span>STEADY DEVELOPMENT</span>',
                    'desc' => 'Meeting the most stringent military and Ministry of National Defense engineering standards.',
                    'btn1' => 'Investment Projects', 'link1' => '#projects', 'icon1' => 'fa-solid fa-building-shield',
                    'btn2' => 'Partner With Us', 'link2' => '#contact'
                ]
            ],
            [
                'id' => 2,
                'bg' => 'images/hero/hero_banner_infrastructure.jpg',
                'sort' => 2,
                'vi' => [
                    'b1' => 'Hạ Tầng Trọng Điểm Quốc Gia', 'b1_icon' => 'fa-solid fa-road-bridge',
                    'b2' => 'Tiến Độ Vượt Cam Kết', 'b2_icon' => 'fa-solid fa-circle-check',
                    'title' => 'HẠ TẦNG CHIẾN LƯỢC<br><span>KẾT NỐI TƯƠNG LAI</span>',
                    'desc' => 'Quy mô thi công hơn 450,000 m² sàn và các trục giao thông, hạ tầng kỹ thuật liên vùng hiện đại.',
                    'btn1' => 'Xem Công Trình', 'link1' => '#projects', 'icon1' => 'fa-solid fa-arrow-right',
                    'btn2' => 'Hệ Thống Thiết Bị', 'link2' => 'nang-luc-thiet-bi.html'
                ],
                'en' => [
                    'b1' => 'Key National Infrastructure', 'b1_icon' => 'fa-solid fa-road-bridge',
                    'b2' => 'Ahead of Schedule', 'b2_icon' => 'fa-solid fa-circle-check',
                    'title' => 'STRATEGIC INFRASTRUCTURE<br><span>CONNECTING THE FUTURE</span>',
                    'desc' => 'Over 450,000 m² of constructed floor area and modern inter-regional transportation networks.',
                    'btn1' => 'View Projects', 'link1' => '#projects', 'icon1' => 'fa-solid fa-arrow-right',
                    'btn2' => 'Equipment Fleet', 'link2' => 'nang-luc-thiet-bi.html'
                ]
            ],
            [
                'id' => 3,
                'bg' => 'images/hero/hero_banner_esg_safety.jpg',
                'sort' => 3,
                'vi' => [
                    'b1' => 'HSE ISO 45001:2018', 'b1_icon' => 'fa-solid fa-hard-hat',
                    'b2' => 'Chứng Nhận ESG Xanh', 'b2_icon' => 'fa-solid fa-leaf',
                    'title' => 'CÔNG NGHỆ XANH<br><span>AN TOÀN LAO ĐỘNG TUYỆT ĐỐI</span>',
                    'desc' => '0 sự cố an toàn trên toàn bộ các công trường, giảm phát thải và tối ưu hóa giải pháp vật liệu bền vững.',
                    'btn1' => 'Chứng Chỉ & An Toàn', 'link1' => '#compliance', 'icon1' => 'fa-solid fa-shield-halved',
                    'btn2' => 'Hồ Sơ Năng Lực', 'link2' => 'bao-cao-nang-luc.html'
                ],
                'en' => [
                    'b1' => 'HSE ISO 45001:2018', 'b1_icon' => 'fa-solid fa-hard-hat',
                    'b2' => 'Green ESG Certified', 'b2_icon' => 'fa-solid fa-leaf',
                    'title' => 'GREEN TECHNOLOGY<br><span>ABSOLUTE OCCUPATIONAL SAFETY</span>',
                    'desc' => 'Zero workplace incidents across all project sites with sustainable material optimization.',
                    'btn1' => 'Safety & Compliance', 'link1' => '#compliance', 'icon1' => 'fa-solid fa-shield-halved',
                    'btn2' => 'Capacity Report', 'link2' => 'bao-cao-nang-luc.html'
                ]
            ],
            [
                'id' => 4,
                'bg' => 'images/hero/hero_banner_civil_landmark.jpg',
                'sort' => 4,
                'vi' => [
                    'b1' => 'Tổng Thầu EPC Uy Tín', 'b1_icon' => 'fa-solid fa-city',
                    'b2' => 'Chất Lượng Vượt Trội', 'b2_icon' => 'fa-solid fa-medal',
                    'title' => 'KIẾN TẠO BIỂU TƯỢNG<br><span>KHẲNG ĐỊNH THƯƠNG HIỆU</span>',
                    'desc' => 'Đồng hành cùng đối tác trong nước và quốc tế tạo nên các quần thể đô thị hiện đại và bền bỉ theo thời gian.',
                    'btn1' => 'Khám Phá Dự Án', 'link1' => '#projects', 'icon1' => 'fa-solid fa-arrow-right',
                    'btn2' => 'Gửi Liên Hệ', 'link2' => '#contact'
                ],
                'en' => [
                    'b1' => 'Trusted EPC Contractor', 'b1_icon' => 'fa-solid fa-city',
                    'b2' => 'Superior Quality', 'b2_icon' => 'fa-solid fa-medal',
                    'title' => 'CREATING LANDMARKS<br><span>AFFIRMING PRESTIGE</span>',
                    'desc' => 'Partnering with domestic and international leaders to develop modern, enduring urban complexes.',
                    'btn1' => 'Explore Projects', 'link1' => '#projects', 'icon1' => 'fa-solid fa-arrow-right',
                    'btn2' => 'Contact Us', 'link2' => '#contact'
                ]
            ]
        ];

        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        HeroSlideDescription::truncate();
        HeroSlide::truncate();
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

        foreach ($slides as $s) {
            $slide = HeroSlide::create([
                'hero_slide_id' => $s['id'],
                'background_image' => $s['bg'],
                'sort_order' => $s['sort'],
                'status' => 1,
            ]);

            // VI
            HeroSlideDescription::create([
                'hero_slide_id' => $slide->hero_slide_id,
                'language_id' => 1,
                'badge_text_1' => $s['vi']['b1'],
                'badge_icon_1' => $s['vi']['b1_icon'],
                'badge_text_2' => $s['vi']['b2'],
                'badge_icon_2' => $s['vi']['b2_icon'],
                'title' => $s['vi']['title'],
                'description' => $s['vi']['desc'],
                'cta_primary_text' => $s['vi']['btn1'],
                'cta_primary_link' => $s['vi']['link1'],
                'cta_primary_icon' => $s['vi']['icon1'],
                'cta_secondary_text' => $s['vi']['btn2'],
                'cta_secondary_link' => $s['vi']['link2'],
            ]);

            // EN
            HeroSlideDescription::create([
                'hero_slide_id' => $slide->hero_slide_id,
                'language_id' => 2,
                'badge_text_1' => $s['en']['b1'],
                'badge_icon_1' => $s['en']['b1_icon'],
                'badge_text_2' => $s['en']['b2'],
                'badge_icon_2' => $s['en']['b2_icon'],
                'title' => $s['en']['title'],
                'description' => $s['en']['desc'],
                'cta_primary_text' => $s['en']['btn1'],
                'cta_primary_link' => $s['en']['link1'],
                'cta_primary_icon' => $s['en']['icon1'],
                'cta_secondary_text' => $s['en']['btn2'],
                'cta_secondary_link' => $s['en']['link2'],
            ]);
        }
    }
}
