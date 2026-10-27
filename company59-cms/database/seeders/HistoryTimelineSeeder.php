<?php

namespace Database\Seeders;

use App\Models\HistoryTimeline;
use App\Models\HistoryTimelineDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class HistoryTimelineSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $events = [
            [
                'id' => 1, 'year' => 1977, 'img' => 'images/hero/hero-defense-hq.jpg', 'sort' => 1,
                'vi' => ['title' => 'Thành lập Đội Xây dựng 59 (07/07/1977)', 'summary' => 'Tiền thân của Công ty 59 được thành lập theo quyết định của Bộ Quốc Phòng phục vụ nhiệm vụ chiến lược.'],
                'en' => ['title' => 'Establishment of Construction Team 59 (07/07/1977)', 'summary' => 'Predecessor of Company 59 established by Ministry of National Defence decision.']
            ],
            [
                'id' => 2, 'year' => 1995, 'img' => 'images/hero/hero_banner_infrastructure.jpg', 'sort' => 2,
                'vi' => ['title' => 'Chuyển đổi thành Công ty Xây dựng 59', 'summary' => 'Mở rộng quy mô hoạt động sang thi công các dự án hạ tầng kỹ thuật, dân dụng & công nghiệp quy mô lớn.'],
                'en' => ['title' => 'Reorganization as Construction Company 59', 'summary' => 'Expanding scope into infrastructure, civil and industrial engineering projects.']
            ],
            [
                'id' => 3, 'year' => 2010, 'img' => 'images/hero/hero-civil-landmark.jpg', 'sort' => 3,
                'vi' => ['title' => 'Chuyển đổi mô hình Công ty TNHH MTV 59', 'summary' => 'Áp dụng quản trị doanh nghiệp hiện đại, đạt chứng nhận tiêu chuẩn quốc tế ISO 9001 và ISO 45001.'],
                'en' => ['title' => 'Transition to One Member LLC 59', 'summary' => 'Implementing modern corporate governance, certified ISO 9001 and ISO 45001.']
            ],
            [
                'id' => 4, 'year' => 2026, 'img' => 'images/hero/hero_banner_defense_hq.jpg', 'sort' => 4,
                'vi' => ['title' => 'Kỷ niệm 49 năm ngày Truyền thống (1977 - 2026)', 'summary' => 'Tiên phong chuyển đổi số, áp dụng công nghệ BIM, tiêu chuẩn an toàn HSE Quân đội & phát triển ESG bền vững.'],
                'en' => ['title' => '49th Anniversary of Tradition (1977 - 2026)', 'summary' => 'Pioneering digital transformation, BIM modeling, military HSE safety & ESG sustainable growth.']
            ],
        ];

        foreach ($events as $e) {
            HistoryTimeline::updateOrCreate(
                ['timeline_id' => $e['id']],
                ['year' => $e['year'], 'image' => $e['img'], 'sort_order' => $e['sort'], 'status' => 1]
            );

            HistoryTimelineDescription::updateOrCreate(
                ['timeline_id' => $e['id'], 'language_id' => 1],
                ['title' => $e['vi']['title'], 'summary' => $e['vi']['summary']]
            );

            HistoryTimelineDescription::updateOrCreate(
                ['timeline_id' => $e['id'], 'language_id' => 2],
                ['title' => $e['en']['title'], 'summary' => $e['en']['summary']]
            );
        }
    }
}
