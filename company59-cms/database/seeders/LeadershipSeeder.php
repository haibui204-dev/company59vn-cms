<?php

namespace Database\Seeders;

use App\Models\Leadership;
use App\Models\LeadershipDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class LeadershipSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $leaders = [
            [
                'id' => 1, 'avatar' => 'images/hero/hero-defense-hq.jpg', 'rank' => 'Đại tá',
                'projects' => 45, 'exp' => 28, 'awards' => 12, 'sort' => 1,
                'vi' => ['name' => 'Đại tá Nguyễn Văn A', 'role' => 'Chủ Tịch Hội Đồng Thành Viên', 'bio' => 'Chỉ đạo trực tiếp các dự án quốc phòng trọng điểm quốc gia, định hướng chiến lược phát triển toàn diện.'],
                'en' => ['name' => 'Col. Nguyen Van A', 'role' => 'Chairman of the Member Board', 'bio' => 'Directing national key defense construction projects and comprehensive strategic roadmap.']
            ],
            [
                'id' => 2, 'avatar' => 'images/hero/hero-defense-hq.jpg', 'rank' => 'Thượng tá',
                'projects' => 38, 'exp' => 22, 'awards' => 9, 'sort' => 2,
                'vi' => ['name' => 'Thượng tá Trần Văn B', 'role' => 'Tổng Giám Đốc Công Ty 59', 'bio' => 'Điều hành toàn bộ hoạt động sản xuất kinh doanh, chỉ đạo thi công các công trình đặc chủng trên toàn quốc.'],
                'en' => ['name' => 'Lt. Col. Tran Van B', 'role' => 'General Director', 'bio' => 'Managing company business operations and nationwide engineering execution.']
            ],
            [
                'id' => 3, 'avatar' => 'images/hero/hero-defense-hq.jpg', 'rank' => 'Thượng tá',
                'projects' => 30, 'exp' => 20, 'awards' => 7, 'sort' => 3,
                'vi' => ['name' => 'Thượng tá Lê Thị C', 'role' => 'Phó Tổng Giám Đốc Kỹ Thuật & HSE', 'bio' => 'Chịu trách nhiệm về kiểm soát chất lượng ISO 9001 và hệ thống an toàn lao động ISO 45001 tuyệt đối.'],
                'en' => ['name' => 'Lt. Col. Le Thi C', 'role' => 'Deputy General Director (Engineering & HSE)', 'bio' => 'Responsible for ISO 9001 quality management and absolute ISO 45001 safety compliance.']
            ],
            [
                'id' => 4, 'avatar' => 'images/hero/hero-defense-hq.jpg', 'rank' => 'Thiếu tá',
                'projects' => 25, 'exp' => 16, 'awards' => 5, 'sort' => 4,
                'vi' => ['name' => 'Thiếu tá Phạm Văn D', 'role' => 'Phó Tổng Giám Đốc Đầu Tư & Dự Án', 'bio' => 'Phụ trách chiến lược mở rộng dự án đầu tư hạ tầng KCN, bất động sản và quan hệ đối tác quốc tế.'],
                'en' => ['name' => 'Maj. Pham Van D', 'role' => 'Deputy General Director (Investment & Projects)', 'bio' => 'In charge of investment expansion, industrial park infrastructure and strategic partnerships.']
            ],
        ];

        foreach ($leaders as $l) {
            Leadership::updateOrCreate(
                ['leadership_id' => $l['id']],
                [
                    'avatar' => $l['avatar'], 'military_rank' => $l['rank'],
                    'projects_count' => $l['projects'], 'experience_years' => $l['exp'],
                    'awards_count' => $l['awards'], 'sort_order' => $l['sort'], 'status' => 1
                ]
            );

            LeadershipDescription::updateOrCreate(
                ['leadership_id' => $l['id'], 'language_id' => 1],
                ['name' => $l['vi']['name'], 'role' => $l['vi']['role'], 'bio' => $l['vi']['bio']]
            );

            LeadershipDescription::updateOrCreate(
                ['leadership_id' => $l['id'], 'language_id' => 2],
                ['name' => $l['en']['name'], 'role' => $l['en']['role'], 'bio' => $l['en']['bio']]
            );
        }
    }
}
