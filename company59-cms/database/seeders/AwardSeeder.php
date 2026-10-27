<?php

namespace Database\Seeders;

use App\Models\Award;
use App\Models\AwardTranslation;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class AwardSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $awards = [
            [
                'id' => 1,
                'badge_image' => 'uploads/migration_company59/0051_hc_chien_cong2.jpg',
                'awarding_body' => 'Chủ tịch nước CHXHCN Việt Nam',
                'year_awarded' => 2024,
                'sort_order' => 1,
                'is_featured' => true,
                'is_active' => true,
                'vi' => [
                    'title' => 'Huân chương Lao động Hạng Nhất, Nhì, Ba',
                    'description' => 'Thành tích xuất sắc trong công tác xây lắp các công trình quân sự và dân dụng trọng điểm.'
                ],
                'en' => [
                    'title' => 'First, Second & Third-Class Labor Orders',
                    'description' => 'Outstanding achievements in defense and national key construction projects.'
                ]
            ],
            [
                'id' => 2,
                'badge_image' => 'uploads/migration_company59/0037_hc_bao_ve_to_quoc3.jpg',
                'awarding_body' => 'Bộ Quốc Phòng',
                'year_awarded' => 2025,
                'sort_order' => 2,
                'is_featured' => true,
                'is_active' => true,
                'vi' => [
                    'title' => 'Cờ Thi đua Xuất sắc Bộ Quốc Phòng',
                    'description' => 'Đơn vị dẫn đầu phong trào thi đua quyết thắng toàn quân.'
                ],
                'en' => [
                    'title' => 'Ministry of National Defense Emulation Flag',
                    'description' => 'Leading unit in military-wide construction emulation movement.'
                ]
            ],
            [
                'id' => 3,
                'badge_image' => 'uploads/migration_company59/0019_hc_chien_cong3.jpg',
                'awarding_body' => 'Thủ tướng Chính phủ',
                'year_awarded' => 2023,
                'sort_order' => 3,
                'is_featured' => true,
                'is_active' => true,
                'vi' => [
                    'title' => 'Bằng khen của Thủ tướng Chính phủ',
                    'description' => 'Đóng góp xuất sắc trong nhiệm vụ phát triển kinh tế kết hợp củng cố quốc phòng.'
                ],
                'en' => [
                    'title' => 'Prime Minister Certificate of Merit',
                    'description' => 'Exceptional contribution to economic development and national defense.'
                ]
            ],
        ];

        foreach ($awards as $a) {
            $award = Award::updateOrCreate(
                ['id' => $a['id']],
                [
                    'badge_image'   => $a['badge_image'],
                    'awarding_body' => $a['awarding_body'],
                    'year_awarded'  => $a['year_awarded'],
                    'sort_order'    => $a['sort_order'],
                    'is_featured'   => $a['is_featured'],
                    'is_active'     => $a['is_active'],
                ]
            );

            AwardTranslation::updateOrCreate(
                ['award_id' => $award->id, 'locale' => 'vi'],
                ['title' => $a['vi']['title'], 'description' => $a['vi']['description']]
            );

            AwardTranslation::updateOrCreate(
                ['award_id' => $award->id, 'locale' => 'en'],
                ['title' => $a['en']['title'], 'description' => $a['en']['description']]
            );
        }
    }
}
