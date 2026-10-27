<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\NewsDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class NewsSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $articles = [
            [
                'id' => 1, 'cat' => 5, 'img' => 'https://company59.vn/pictures/news/company/2026/KTDL1.jpg',
                'tinhot' => 1, 'sort' => 1,
                'vi' => [
                    'name' => 'Công ty 59 tổ chức kiểm tra điều lệnh đội ngũ và quản lý bộ đội năm 2026',
                    'intro' => 'Nhằm duy trì nghiêm nền nếp chính quy, chấp hành kỷ luật Quân đội, Công ty 59 đã tiến hành kiểm tra điều lệnh định kỳ năm 2026 thành công tốt đẹp.'
                ],
                'en' => [
                    'name' => 'Company 59 Conducts 2026 Regular Military Command & Order Inspection',
                    'intro' => 'Maintaining strict military discipline and order, Company 59 successfully carried out the periodic inspection.'
                ]
            ],
            [
                'id' => 2, 'cat' => 6, 'img' => 'https://company59.vn/pictures/news/company/pick2026.jpg',
                'tinhot' => 0, 'sort' => 2,
                'vi' => [
                    'name' => 'Giải Pickleball mở rộng chào mừng 49 năm Ngày truyền thống Công ty 59 (07/07/1977 - 07/07/2026)',
                    'intro' => 'Không khí thi đua sôi nổi nhân kỷ niệm 49 năm ngày thành lập với sự tham gia của đông đảo cán bộ công nhân viên.'
                ],
                'en' => [
                    'name' => 'Open Pickleball Tournament Celebrating 49th Anniversary of Company 59',
                    'intro' => 'Enthusiastic sports competition celebrating 49 years of company tradition.'
                ]
            ],
            [
                'id' => 3, 'cat' => 6, 'img' => 'https://company59.vn/pictures/news/company/2026/teambuild2.jpg',
                'tinhot' => 0, 'sort' => 3,
                'vi' => [
                    'name' => 'Chương trình giao lưu, Teambuilding 2026 gắn kết tinh thần đồng đội',
                    'intro' => 'Chuỗi hoạt động giao lưu văn hóa thể thao tạo động lực cho cán bộ chiến sĩ, công nhân viên tiếp tục hoàn thành xuất sắc mọi nhiệm vụ.'
                ],
                'en' => [
                    'name' => 'Teambuilding 2026 Strengthening Team Spirit & Solidarity',
                    'intro' => 'Cultural and sports exchange activities creating motivation for all officers and staff.'
                ]
            ],
        ];

        foreach ($articles as $a) {
            News::updateOrCreate(
                ['news_id' => $a['id']],
                [
                    'category_id' => $a['cat'], 'image' => $a['img'], 'tinhot' => $a['tinhot'],
                    'sort_order' => $a['sort'], 'status' => 1, 'viewed' => rand(120, 950)
                ]
            );

            NewsDescription::updateOrCreate(
                ['news_id' => $a['id'], 'language_id' => 1],
                ['name' => $a['vi']['name'], 'intro' => $a['vi']['intro'], 'description' => $a['vi']['intro']]
            );

            NewsDescription::updateOrCreate(
                ['news_id' => $a['id'], 'language_id' => 2],
                ['name' => $a['en']['name'], 'intro' => $a['en']['intro'], 'description' => $a['en']['intro']]
            );
        }
    }
}
