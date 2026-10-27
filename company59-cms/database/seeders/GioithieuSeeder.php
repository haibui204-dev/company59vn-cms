<?php

namespace Database\Seeders;

use App\Models\Gioithieu;
use App\Models\GioithieuDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class GioithieuSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $g = Gioithieu::updateOrCreate(
            ['gioithieu_id' => 1],
            [
                'cate' => 1,
                'image_chutich' => 'images/hero/hero-defense-hq.jpg',
                'image_home' => 'images/hero/hero_banner_defense_hq.jpg',
                'ishome' => 1,
                'sort_order' => 1,
                'status' => 1,
            ]
        );

        GioithieuDescription::updateOrCreate(
            ['gioithieu_id' => 1, 'language_id' => 1],
            [
                'name' => 'Tổng Quan Công Ty TNHH MTV 59 - Bộ Quốc Phòng',
                'description' => 'Công ty TNHH MTV 59 là doanh nghiệp Quốc phòng - An ninh thuộc Bộ Quốc phòng, chuyên thi công các công trình đặc chủng, hạ tầng kỹ thuật, sở chỉ huy và nhà xưởng công nghiệp quy mô lớn. Với hơn 49 năm truyền thống (1977 - 2026), Công ty 59 khẳng định uy tín vượt trội bằng kỷ luật an toàn lao động tuyệt đối và chất lượng công trình đạt chuẩn ISO 9001 & ISO 45001.'
            ]
        );

        GioithieuDescription::updateOrCreate(
            ['gioithieu_id' => 1, 'language_id' => 2],
            [
                'name' => 'Company Overview - Company 59 (MOD)',
                'description' => 'Company 59 is a Defense & Security enterprise under the Ministry of National Defence, specializing in constructing defense works, technical infrastructure, headquarters, and large-scale industrial complexes. With over 49 years of tradition (1977 - 2026), Company 59 upholds absolute safety and ISO-certified quality standards.'
            ]
        );
    }
}
