<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Database\Seeders\Concerns\GuardsDemoContent;

class EquipmentSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        DB::table('equipment_description')->truncate();
        DB::table('equipment')->truncate();

        $items = [
            [
                'id' => 1, 'img' => 'images/hero/hero_banner_infrastructure.jpg', 'cat' => 'Xe máy thi công đất',
                'qty' => 12, 'origin' => 'Nhật Bản (Komatsu)', 'status_str' => 'Hoạt động tốt 100%', 'sort' => 1,
                'vi' => ['name' => 'Máy xúc đào bánh xích Komatsu PC450-8', 'specs' => 'Dung tích gầu 2.1 m³, công suất 257 kW, trọng lượng vận hành 45 tấn.'],
                'en' => ['name' => 'Komatsu Crawler Excavator PC450-8', 'specs' => 'Bucket capacity 2.1 m³, output 257 kW, operating weight 45 tons.']
            ],
            [
                'id' => 2, 'img' => 'images/hero/hero-civil-landmark.jpg', 'cat' => 'Thiết bị nâng hạ & Cần cẩu',
                'qty' => 6, 'origin' => 'CHLB Đức (Liebherr)', 'status_str' => 'Kiểm định 100% an toàn', 'sort' => 2,
                'vi' => ['name' => 'Cần trục bánh lốp Liebherr LTM 1120', 'specs' => 'Sức nâng tối đa 120 tấn, chiều cao nâng tối đa 66m, động cơ 370 kW.'],
                'en' => ['name' => 'Liebherr Mobile Crane LTM 1120', 'specs' => 'Max capacity 120 tons, max boom height 66m, engine 370 kW.']
            ],
            [
                'id' => 3, 'img' => 'images/hero/hero-defense-hq.jpg', 'cat' => 'Thiết bị nâng hạ & Cần cẩu',
                'qty' => 8, 'origin' => 'Pháp (Manitowoc Potain)', 'status_str' => 'Hoạt động tốt 100%', 'sort' => 3,
                'vi' => ['name' => 'Cần cẩu tháp Potain MCT 385 L16', 'specs' => 'Tải trọng nâng đầu cần 3.2 tấn tại 75m, sức nâng tối đa 16 tấn, chiều cao tự đứng 65m.'],
                'en' => ['name' => 'Potain Tower Crane MCT 385 L16', 'specs' => 'Tip load 3.2 tons at 75m, max capacity 16 tons, freestanding height 65m.']
            ],
            [
                'id' => 4, 'img' => 'images/hero/hero_banner_defense_hq.jpg', 'cat' => 'Thiết bị thi công nền móng',
                'qty' => 5, 'origin' => 'CHLB Đức (Bauer)', 'status_str' => 'Sẵn sàng thi công 24/7', 'sort' => 4,
                'vi' => ['name' => 'Máy khoan cọc nhồi Bauer BG 28', 'specs' => 'Đường kính khoan tối đa 2500 mm, chiều sâu khoan tối đa 68m, lực mô-men xoắn 277 kNm.'],
                'en' => ['name' => 'Bauer Drilling Rig BG 28', 'specs' => 'Max drilling diameter 2500mm, depth 68m, torque 277 kNm.']
            ],
            [
                'id' => 5, 'img' => 'images/hero/hero_banner_esg_safety.jpg', 'cat' => 'Trạm trộn & Bê tông',
                'qty' => 4, 'origin' => 'CHLB Đức (Stetter)', 'status_str' => 'Đạt chuẩn kiểm định BQP', 'sort' => 5,
                'vi' => ['name' => 'Trạm trộn bê tông tươi tự động Schwing Stetter 120m³/h', 'specs' => 'Công suất 120 m³/h, điều khiển tự động hóa PLC Siemens, 4 silo xi măng dung tích 150 tấn.'],
                'en' => ['name' => 'Schwing Stetter Concrete Batching Plant 120m³/h', 'specs' => 'Capacity 120 m³/h, Siemens PLC automation, 4x 150-ton cement silos.']
            ],
            [
                'id' => 6, 'img' => 'images/hero/hero-infrastructure.jpg', 'cat' => 'Trạm trộn & Bê tông',
                'qty' => 8, 'origin' => 'CHLB Đức (Putzmeister)', 'status_str' => 'Hoạt động tốt 100%', 'sort' => 6,
                'vi' => ['name' => 'Xe bơm bê tông cần Putzmeister BSF 47-5', 'specs' => 'Chiều cao với cần 47m, 5 đoạn cần linh hoạt, công suất bơm 160 m³/h.'],
                'en' => ['name' => 'Putzmeister Truck-Mounted Concrete Pump BSF 47-5', 'specs' => 'Reach height 47m, 5-arm boom, output 160 m³/h.']
            ],
            [
                'id' => 7, 'img' => 'images/hero/hero_banner_infrastructure.jpg', 'cat' => 'Xe máy thi công đất',
                'qty' => 10, 'origin' => 'Hoa Kỳ (Caterpillar)', 'status_str' => 'Hoạt động tốt 100%', 'sort' => 7,
                'vi' => ['name' => 'Máy ủi bánh xích Caterpillar D8R', 'specs' => 'Công suất 240 kW (322 HP), dung tích lưỡi ủi 8.7 m³, trọng lượng vận hành 38 tấn.'],
                'en' => ['name' => 'Caterpillar Crawler Dozer D8R', 'specs' => 'Output 240 kW (322 HP), blade capacity 8.7 m³, operating weight 38 tons.']
            ],
            [
                'id' => 8, 'img' => 'images/hero/hero_banner_civil_landmark.jpg', 'cat' => 'Thiết bị thi công nền móng',
                'qty' => 4, 'origin' => 'Nhật Bản - Sunward', 'status_str' => 'Kiểm định 100% an toàn', 'sort' => 8,
                'vi' => ['name' => 'Máy ép cọc thủy lực Robot Sunward ZYJ 680', 'specs' => 'Lực ép tối đa 680 tấn, tốc độ ép cọc 2.8 - 8.5 m/phút, kích thước cọc vuông đến 600mm.'],
                'en' => ['name' => 'Sunward Hydraulic Static Pile Driver ZYJ 680', 'specs' => 'Max piling force 680 tons, piling speed 2.8 - 8.5 m/min, square pile size up to 600mm.']
            ],
        ];

        foreach ($items as $eq) {
            DB::table('equipment')->insert([
                'equipment_id'       => $eq['id'],
                'image'              => $eq['img'],
                'category'           => $eq['cat'],
                'quantity'           => $eq['qty'],
                'origin'             => $eq['origin'],
                'operational_status' => $eq['status_str'],
                'sort_order'         => $eq['sort'],
                'status'             => 1,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);

            DB::table('equipment_description')->insert([
                'equipment_id' => $eq['id'],
                'language_id'  => 1,
                'name'         => $eq['vi']['name'],
                'specs'        => $eq['vi']['specs'],
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            DB::table('equipment_description')->insert([
                'equipment_id' => $eq['id'],
                'language_id'  => 2,
                'name'         => $eq['en']['name'],
                'specs'        => $eq['en']['specs'],
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }
}
