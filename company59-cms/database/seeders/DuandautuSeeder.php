<?php

namespace Database\Seeders;

use App\Models\Duandautu;
use App\Models\DuandautuDescription;
use App\Models\DuandautuImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Database\Seeders\Concerns\GuardsDemoContent;

class DuandautuSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $items = [
            [
                'id' => 1, 'img' => 'images/hero/hero_banner_civil_landmark.jpg', 'capital' => '1,850 Tỷ VNĐ',
                'location' => 'Hoài Đức, Hà Nội', 'area' => '25.6 Hécta', 'p_status' => 'Đang triển khai thi công', 'sort' => 1,
                'vi' => [
                    'name' => 'Khu Đô Thị Sinh Thái Quân Nhân & Dịch Vụ 59',
                    'intro' => 'Dự án quy hoạch quần thể đô thị hiện đại kết hợp không gian xanh sinh thái, trung tâm thương mại và hạ tầng tiện ích đồng bộ.'
                ],
                'en' => [
                    'name' => 'Company 59 Eco-Urban & Commercial Development',
                    'intro' => 'Modern urban master-planned development combining ecological parks, commercial complexes, and integrated smart utility systems.'
                ]
            ],
            [
                'id' => 2, 'img' => 'images/hero/hero-civil-landmark.jpg', 'capital' => '1,200 Tỷ VNĐ',
                'location' => 'Ba Đình, Hà Nội', 'area' => '1.8 Hécta', 'p_status' => 'Hoàn thiện quy hoạch 1/500', 'sort' => 2,
                'vi' => [
                    'name' => 'Tòa Nhà Văn Phòng & Dịch Vụ 59 Tower',
                    'intro' => 'Tổ hợp tháp văn phòng hạng A và trung tâm dịch vụ thương mại tọa lạc tại vị trí đắc địa trung tâm Thủ đô Hà Nội.'
                ],
                'en' => [
                    'name' => '59 Tower Office & Commercial Complex',
                    'intro' => 'Grade-A office tower and commercial service complex situated in a prime central business district location of Hanoi.'
                ]
            ],
            [
                'id' => 3, 'img' => 'images/hero/hero_banner_esg_safety.jpg', 'capital' => '2,400 Tỷ VNĐ',
                'location' => 'Quế Võ, Bắc Ninh', 'area' => '75 Hécta', 'p_status' => 'Giai đoạn 1 vận hành', 'sort' => 3,
                'vi' => [
                    'name' => 'Cụm Công Nghiệp & Logistics Xanh 59 - Bắc Ninh',
                    'intro' => 'Đầu tư xây dựng hạ tầng kỹ thuật cụm công nghiệp sinh thái, trạm điện mặt trời mái nhà và thu hút các đối tác công nghệ cao.'
                ],
                'en' => [
                    'name' => '59 Green Industrial & Logistics Hub - Bac Ninh',
                    'intro' => 'Ecological industrial cluster infrastructure investment featuring rooftop solar arrays and attracting global high-tech manufacturers.'
                ]
            ],
            [
                'id' => 4, 'img' => 'images/hero/hero_banner_defense_hq.jpg', 'capital' => '980 Tỷ VNĐ',
                'location' => 'Ngũ Hành Sơn, Đà Nẵng', 'area' => '8.2 Hécta', 'p_status' => 'Đang thi công móng cọc', 'sort' => 4,
                'vi' => [
                    'name' => 'Khu Chung Cư Cán Bộ Chiến Sĩ Quân Khu 5',
                    'intro' => 'Dự án nhà ở chính sách phục vụ cán bộ chiến sĩ lực lượng vũ trang Quân khu 5 với chất lượng xây dựng kiên cố và khuôn viên công viên.'
                ],
                'en' => [
                    'name' => 'Military Region 5 Officer Housing Community',
                    'intro' => 'Policy housing project for armed forces personnel of Military Region 5 with durable construction and public green parks.'
                ]
            ],
            [
                'id' => 5, 'img' => 'images/hero/hero-defense-hq.jpg', 'capital' => '1,650 Tỷ VNĐ',
                'location' => 'Cam Ranh, Khánh Hòa', 'area' => '18.5 Hécta', 'p_status' => 'Đang chuẩn bị đầu tư', 'sort' => 5,
                'vi' => [
                    'name' => 'Khu Nghỉ Dưỡng & Điều Dưỡng Sinh Thái Quân Đội 59',
                    'intro' => 'Quần thể điều dưỡng và nghỉ dưỡng ven biển cao cấp phục vụ phục hồi chức năng, du lịch sinh thái và hội nghị quốc phòng quốc tế.'
                ],
                'en' => [
                    'name' => '59 Cam Ranh Coastal Military Convalescent Resort',
                    'intro' => 'Premium coastal convalescent and eco-resort complex for healthcare rehabilitation, defense retreats, and international seminars.'
                ]
            ],
            [
                'id' => 6, 'img' => 'images/hero/hero_banner_infrastructure.jpg', 'capital' => '3,100 Tỷ VNĐ',
                'location' => 'Tân Uyên, Bình Dương', 'area' => '110 Hécta', 'p_status' => 'Phê duyệt chủ trương', 'sort' => 6,
                'vi' => [
                    'name' => 'Cụm Cảng Cạn ICD & Trung Tâm Tiếp Vận Phía Nam',
                    'intro' => 'Đầu tư phát triển trung tâm logistics hậu cần liên vùng, bãi container và dịch vụ kho ngoại quan hiện đại kết nối cảng Cái Mép.'
                ],
                'en' => [
                    'name' => 'Southern Inland Container Depot (ICD) Logistics Port',
                    'intro' => 'Inter-regional logistics hub development with container yards and bonded warehouses connecting Cai Mep deep-water port.'
                ]
            ],
        ];

        Schema::disableForeignKeyConstraints();
        DuandautuImage::truncate();
        DuandautuDescription::truncate();
        Duandautu::truncate();
        Schema::enableForeignKeyConstraints();

        foreach ($items as $i) {
            $duan = Duandautu::create([
                'duandautu_id' => $i['id'],
                'image' => $i['img'],
                'total_capital' => $i['capital'],
                'location' => $i['location'],
                'land_area' => $i['area'],
                'project_status' => $i['p_status'],
                'sort_order' => $i['sort'],
                'status' => 1
            ]);

            DuandautuDescription::create([
                'duandautu_id' => $i['id'],
                'language_id' => 1,
                'name' => $i['vi']['name'],
                'intro' => $i['vi']['intro'],
                'description' => $i['vi']['intro']
            ]);

            DuandautuDescription::create([
                'duandautu_id' => $i['id'],
                'language_id' => 2,
                'name' => $i['en']['name'],
                'intro' => $i['en']['intro'],
                'description' => $i['en']['intro']
            ]);

            DuandautuImage::create([
                'duandautu_id' => $i['id'],
                'image' => $i['img'],
                'image_sort_order' => 1
            ]);
        }
    }
}
