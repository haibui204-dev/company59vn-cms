<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\CongtrinhxaydungImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Database\Seeders\Concerns\GuardsDemoContent;

class CongtrinhxaydungSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $catCivil = 1;
        $catInfra = 2;
        $catDefense = 3;
        $catIndustrial = 4;

        $projects = [
            // 1. Dân dụng & Sở chỉ huy (Category 1)
            [
                'id' => 1, 'cat' => $catCivil, 'img' => 'images/hero/hero_banner_defense_hq.jpg',
                'investor' => 'Bộ Quốc Phòng', 'location' => 'Ba Đình, Hà Nội', 'scale' => '45,000 m²',
                'time' => '18 Tháng', 'role' => 'Tổng thầu EPC', 'noibat' => 1, 'sort' => 1,
                'vi' => ['name' => 'Trụ Sở Chỉ Huy Cơ Quan BQP - Hà Nội', 'intro' => 'Dự án Nhà chỉ huy trung tâm Bộ Quốc Phòng tại Ba Đình - Hà Nội với kiến trúc hiện đại, bền vững và trang thiết bị tối tân.'],
                'en' => ['name' => 'MOD Headquarters Command Center - Hanoi', 'intro' => 'Central Command Headquarters of MOD in Ba Dinh - Hanoi with modern, sustainable architecture and high-security systems.']
            ],
            [
                'id' => 2, 'cat' => $catCivil, 'img' => 'images/hero/hero-civil-landmark.jpg',
                'investor' => 'Công ty 59 - BQP', 'location' => 'Cầu Giấy, Hà Nội', 'scale' => '35,000 m²',
                'time' => '16 Tháng', 'role' => 'Chủ đầu tư & Thi công', 'noibat' => 1, 'sort' => 2,
                'vi' => ['name' => 'Tổ Hợp Nhà Ở Quân Nhân Sĩ Quan Cấp Cao', 'intro' => 'Tổ hợp 12 tòa nhà cao tầng quy mô 35.000 m², phục vụ hơn 1.200 hộ sĩ quan quân đội với hạ tầng đồng bộ.'],
                'en' => ['name' => 'High-Ranking Military Officers Residential Complex', 'intro' => '12 high-rise residential towers serving over 1,200 military families with modern integrated amenities.']
            ],
            [
                'id' => 3, 'cat' => $catCivil, 'img' => 'images/hero/hero_banner_civil_landmark.jpg',
                'investor' => 'Bệnh viện TW Quân đội 108', 'location' => 'Hai Bà Trưng, Hà Nội', 'scale' => '32,000 m²',
                'time' => '20 Tháng', 'role' => 'Tổng thầu thi công', 'noibat' => 1, 'sort' => 3,
                'vi' => ['name' => 'Bệnh Viện Quân Y 108 - Khối Nhà Khám Mới', 'intro' => 'Xây dựng khối nhà khám bệnh và điều trị kỹ thuật cao, tiêu chuẩn y tế quốc tế và kết cấu chịu lực cấp đặc biệt.'],
                'en' => ['name' => '108 Military Central Hospital - High-Tech Wing', 'intro' => 'Construction of high-tech medical treatment center meeting international healthcare and structural standards.']
            ],
            [
                'id' => 4, 'cat' => $catCivil, 'img' => 'images/hero/hero-defense-hq.jpg',
                'investor' => 'Bộ Tư lệnh Quân khu 7', 'location' => 'Quận Phú Nhuận, TP.HCM', 'scale' => '18,000 m²',
                'time' => '12 Tháng', 'role' => 'Tổng thầu thi công', 'noibat' => 0, 'sort' => 4,
                'vi' => ['name' => 'Trung Tâm Văn Hóa Thể Thao Quân Khu 7', 'intro' => 'Cụm nhà thi đấu đa năng hiện đại, phục vụ các hoạt động thể thao & hội nghị lớn của toàn Quân khu.'],
                'en' => ['name' => 'Military Region 7 Sports & Cultural Center', 'intro' => 'Modern multi-purpose arena and conference center serving military forces and public events in Southern Vietnam.']
            ],
            [
                'id' => 14, 'cat' => $catCivil, 'img' => 'images/hero/hero-civil-landmark.jpg',
                'investor' => 'Quân Khu 5', 'location' => 'Đà Nẵng', 'scale' => '28,000 m²',
                'time' => '18 Tháng', 'role' => 'Tổng thầu thi công', 'noibat' => 1, 'sort' => 14,
                'vi' => ['name' => 'Bệnh Viện Quân Dân Y Đa Khoa Khu Vực Miền Trung', 'intro' => 'Khu khám chữa bệnh hiện đại kết hợp quân dân y kết hợp, quy mô 500 giường bệnh đạt tiêu chuẩn quốc tế.'],
                'en' => ['name' => 'Central Region Military-Civilian Hospital', 'intro' => 'Modern hospital complex combining military and civilian healthcare with 500 beds.']
            ],
            [
                'id' => 17, 'cat' => $catCivil, 'img' => 'images/hero/hero_banner_civil_landmark.jpg',
                'investor' => 'Học Viện Hậu Cần', 'location' => 'Long Biên, Hà Nội', 'scale' => '38,000 m²',
                'time' => '16 Tháng', 'role' => 'Tổng thầu xây dựng', 'noibat' => 0, 'sort' => 17,
                'vi' => ['name' => 'Học Viện Hậu Cần — Phân Viện Đào Tạo Sĩ Quan Quốc Tế', 'intro' => 'Giảng đường đa năng, khu ký túc xá sĩ quan quốc tế và tổ hợp mô phỏng huấn luyện quân sự hiện đại.'],
                'en' => ['name' => 'Logistics Academy - International Officers Training Wing', 'intro' => 'Multi-functional lecture halls, international officer dormitories, and simulation training facilities.']
            ],

            // 2. Hạ tầng kỹ thuật KCN (Category 2)
            [
                'id' => 5, 'cat' => $catInfra, 'img' => 'images/hero/hero_banner_infrastructure.jpg',
                'investor' => 'Tập đoàn VSIP', 'location' => 'Bình Dương', 'scale' => '150 Hécta',
                'time' => '24 Tháng', 'role' => 'Nhà thầu hạ tầng chính', 'noibat' => 1, 'sort' => 5,
                'vi' => ['name' => 'Cơ Sở Hạ Tầng KCN Việt Nam - Singapore', 'intro' => 'Thi công hệ thống giao thông, thoát nước, hạ tầng sinh thái tiêu chuẩn khu công nghiệp quốc tế VSIP.'],
                'en' => ['name' => 'VSIP Industrial Park Strategic Infrastructure', 'intro' => 'Construction of comprehensive road network, drainage, and ecological infrastructure for VSIP.']
            ],
            [
                'id' => 6, 'cat' => $catInfra, 'img' => 'images/hero/hero-infrastructure.jpg',
                'investor' => 'Bộ Tư lệnh Hải Quân', 'location' => 'Cam Ranh, Khánh Hòa', 'scale' => 'Tàu 30,000 DWT',
                'time' => '22 Tháng', 'role' => 'Tổng thầu EPC', 'noibat' => 1, 'sort' => 6,
                'vi' => ['name' => 'Cầu Cảng Hậu Cần Quân Sự Vùng 4', 'intro' => 'Xây dựng bến cảng quân sự nước sâu tiếp nhận tàu trọng tải đến 30.000 DWT, đê chắn sóng và kho bãi hậu cần.'],
                'en' => ['name' => 'Naval Region 4 Deep-Water Logistics Port', 'intro' => 'Deep-water naval logistics port accommodating vessels up to 30,000 DWT with breakwaters and warehouses.']
            ],
            [
                'id' => 7, 'cat' => $catInfra, 'img' => 'images/hero/hero_banner_infrastructure.jpg',
                'investor' => 'Bộ Giao Thông Vận Tải', 'location' => 'Đồng Nai', 'scale' => '36.5 Km',
                'time' => '18 Tháng', 'role' => 'Nhà thầu thi công chính', 'noibat' => 0, 'sort' => 7,
                'vi' => ['name' => 'Tuyến Trục Giao Thông Kết Nối KCN Đông Nam', 'intro' => 'Dự án đại lộ huyết mạch kết nối cụm cảng nước sâu và mạng lưới khu công nghiệp kinh tế trọng điểm phía Nam.'],
                'en' => ['name' => 'Southeastern Industrial Expressway Highway', 'intro' => 'Arterial expressway connecting deep-water seaports with key southern economic industrial clusters.']
            ],
            [
                'id' => 15, 'cat' => $catInfra, 'img' => 'images/hero/hero_banner_infrastructure.jpg',
                'investor' => 'Tổng Công Ty Tân Cảng', 'location' => 'Bà Rịa - Vũng Tàu', 'scale' => '120 Hécta',
                'time' => '20 Tháng', 'role' => 'Tổng thầu EPC', 'noibat' => 1, 'sort' => 15,
                'vi' => ['name' => 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép', 'intro' => 'San nền hạ tầng kỹ thuật, đường nội bộ tải trọng nặng và trạm xử lý nước thải công nghiệp 10.000 m³/ngày.'],
                'en' => ['name' => 'Cai Mep Port Industrial & Service Urban Complex', 'intro' => 'Land leveling, heavy-duty industrial roads, and 10,000 m3/day wastewater treatment plant.']
            ],

            // 3. Công trình Quốc phòng Đặc biệt (Category 3)
            [
                'id' => 8, 'cat' => $catDefense, 'img' => 'images/hero/hero_banner_defense_hq.jpg',
                'investor' => 'Bộ Quốc Phòng', 'location' => 'Quân Khu 2', 'scale' => '85 Hécta',
                'time' => '24 Tháng', 'role' => 'Tổng thầu quân sự đặc biệt', 'noibat' => 1, 'sort' => 8,
                'vi' => ['name' => 'Sở Chỉ Huy Tác Chiến & Căn Cứ Chiến Lược', 'intro' => 'Cụm công trình quốc phòng cấp đặc biệt, hệ thống công sự ngầm kiên cố chịu lực cao và doanh trại đồng bộ.'],
                'en' => ['name' => 'Operational Command Headquarters & Strategic Base', 'intro' => 'Special-grade national defense complex with reinforced underground facilities and modern barracks.']
            ],
            [
                'id' => 9, 'cat' => $catDefense, 'img' => 'images/hero/hero-defense-hq.jpg',
                'investor' => 'Quân Chủng PK-KQ', 'location' => 'Sơn Tây, Hà Nội', 'scale' => '28,000 m²',
                'time' => '14 Tháng', 'role' => 'Tổng thầu xây lắp', 'noibat' => 1, 'sort' => 9,
                'vi' => ['name' => 'Kho Kỹ Thuật Tổng Hợp Bộ Tư Lệnh PK-KQ', 'intro' => 'Thi công kho vũ khí khí tài quân sự thông minh, hệ thống kiểm soát vi khí hậu và phòng chống cháy nổ tuyệt đối.'],
                'en' => ['name' => 'Air Defense & Air Force Technical Storage Base', 'intro' => 'Smart military equipment storage facility with advanced microclimate and explosion containment.']
            ],
            [
                'id' => 10, 'cat' => $catDefense, 'img' => 'images/hero/hero_banner_defense_hq.jpg',
                'investor' => 'Bộ Tư Lệnh 86 - BQP', 'location' => 'Tây Hồ, Hà Nội', 'scale' => '21,000 m²',
                'time' => '15 Tháng', 'role' => 'Tổng thầu cấp đặc biệt', 'noibat' => 1, 'sort' => 10,
                'vi' => ['name' => 'Trung Tâm Tác Chiến Không Gian Mạng (BTL 86)', 'intro' => 'Tòa nhà điều hành an ninh mạng quốc gia, tích hợp trung tâm dữ liệu Tier III và phòng điều hành tác chiến.'],
                'en' => ['name' => 'National Cyberspace Operations Command Center', 'intro' => 'National cybersecurity headquarters featuring Tier III data center and tactical operations center.']
            ],
            [
                'id' => 18, 'cat' => $catDefense, 'img' => 'images/hero/hero_banner_defense_hq.jpg',
                'investor' => 'Bộ Tư Lệnh Công Binh', 'location' => 'Quân Khu 3', 'scale' => '12.5 Km ngầm',
                'time' => '28 Tháng', 'role' => 'Đơn vị thi công ngầm đặc biệt', 'noibat' => 1, 'sort' => 18,
                'vi' => ['name' => 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển', 'intro' => 'Công trình công sự hầm ngầm kiên cố, chịu được bom xuyên phá và tích hợp hệ thống hỗ trợ sự sống độc lập.'],
                'en' => ['name' => 'Coastal Defense Tunnel & Underground Command Network', 'intro' => 'Reinforced underground tunnel network with penetration-resistant shelters and life-support systems.']
            ],

            // 4. Công trình Công nghiệp Hiện đại (Category 4)
            [
                'id' => 11, 'cat' => $catIndustrial, 'img' => 'images/hero/hero_banner_esg_safety.jpg',
                'investor' => 'Công ty CP Công Nghệ Cao', 'location' => 'Yên Phong, Bắc Ninh', 'scale' => '55,000 m²',
                'time' => '12 Tháng', 'role' => 'Tổng thầu thi công', 'noibat' => 1, 'sort' => 11,
                'vi' => ['name' => 'Tổ Hợp Nhà Máy Lắp Ráp Thiết Bị Điện Tử', 'intro' => 'Xây dựng nhà xưởng quy mô lớn, khung thép tiền chế kiên cố, tiêu chuẩn phòng sạch Class 1000 và ESG xanh.'],
                'en' => ['name' => 'High-Tech Electronics Assembly Plant Complex', 'intro' => 'Large-scale industrial plant featuring heavy steel structures, Class 1000 cleanroom, and green ESG standards.']
            ],
            [
                'id' => 12, 'cat' => $catIndustrial, 'img' => 'images/hero/hero_banner_esg_safety.jpg',
                'investor' => 'Công ty TNHH MTV 59', 'location' => 'Long Thành, Đồng Nai', 'scale' => '42,000 m²',
                'time' => '10 Tháng', 'role' => 'Chủ đầu tư & Thi công', 'noibat' => 1, 'sort' => 12,
                'vi' => ['name' => 'Trung Tâm Cơ Giới & Xưởng Kỹ Thuật 59', 'intro' => 'Cụm nhà xưởng dịch vụ kỹ thuật cơ giới thi công, trang bị cầu trục 50T & dây chuyền bảo dưỡng hiện đại.'],
                'en' => ['name' => '59 Heavy Machinery & Technical Engineering Center', 'intro' => 'Heavy construction equipment service center equipped with 50-ton overhead cranes and maintenance lines.']
            ],
            [
                'id' => 13, 'cat' => $catIndustrial, 'img' => 'images/hero/hero_banner_infrastructure.jpg',
                'investor' => 'Tập đoàn Logistics Quốc Tế', 'location' => 'Đình Vũ, Hải Phòng', 'scale' => '65,000 m²',
                'time' => '14 Tháng', 'role' => 'Nhà thầu xây dựng chính', 'noibat' => 0, 'sort' => 13,
                'vi' => ['name' => 'Kho Logistics Ngoại Quan Tiêu Chuẩn Quốc Tế', 'intro' => 'Hệ thống kho bãi tự động AS/RS, mặt sàn siêu phẳng chịu tải 10 tấn/m² phục vụ chuỗi cung ứng toàn cầu.'],
                'en' => ['name' => 'International Bonded Logistics Hub', 'intro' => 'Automated AS/RS storage system with 10 ton/m² super-flat flooring serving global supply chains.']
            ],
            [
                'id' => 16, 'cat' => $catIndustrial, 'img' => 'images/hero/hero_banner_esg_safety.jpg',
                'investor' => 'Tổng Cục Công Nghiệp Quốc Phòng', 'location' => 'Hải Phòng', 'scale' => '52,000 m²',
                'time' => '18 Tháng', 'role' => 'Tổng thầu thi công', 'noibat' => 0, 'sort' => 16,
                'vi' => ['name' => 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân', 'intro' => 'Xây dựng ụ tàu cạn, phân xưởng gia công kết cấu kim loại nặng và hệ thống trạm khí nén trung tâm.'],
                'en' => ['name' => 'Naval Shipbuilding & Mechanical Repair Complex', 'intro' => 'Dry dock construction, heavy metal processing workshops, and central compressed air stations.']
            ],
            [
                'id' => 19, 'cat' => $catIndustrial, 'img' => 'images/hero/hero_banner_esg_safety.jpg',
                'investor' => 'Tập đoàn Nông nghiệp Công nghệ cao', 'location' => 'Tiền Giang', 'scale' => '30,000 m²',
                'time' => '10 Tháng', 'role' => 'Tổng thầu thi công', 'noibat' => 0, 'sort' => 19,
                'vi' => ['name' => 'Cụm Nhà Xưởng Logistics & Kho Lạnh Nông Sản Công Nghệ Cao', 'intro' => 'Hệ thống kho lạnh đa nhiệt độ từ -25°C đến +15°C, trạm năng lượng mặt trời áp mái 2MW.'],
                'en' => ['name' => 'High-Tech Agri-Logistics & Cold Storage Hub', 'intro' => 'Multi-temperature cold storage from -25C to +15C with 2MW rooftop solar system.']
            ],
        ];

        Schema::disableForeignKeyConstraints();
        CongtrinhxaydungImage::truncate();
        CongtrinhxaydungDescription::truncate();
        Congtrinhxaydung::truncate();
        Schema::enableForeignKeyConstraints();

        foreach ($projects as $p) {
            $obj = Congtrinhxaydung::create([
                'congtrinhxaydung_id' => $p['id'],
                'category_id'         => $p['cat'],
                'image'               => $p['img'],
                'investor'            => $p['investor'],
                'location'            => $p['location'],
                'scale'               => $p['scale'],
                'execution_time'      => $p['time'],
                'role'                => $p['role'],
                'noibat'              => $p['noibat'],
                'sort_order'          => $p['sort'],
                'status'              => 1
            ]);

            CongtrinhxaydungDescription::create([
                'congtrinhxaydung_id' => $p['id'],
                'language_id'         => 1,
                'name'                => $p['vi']['name'],
                'intro'               => $p['vi']['intro'],
                'description'         => $p['vi']['intro']
            ]);

            CongtrinhxaydungDescription::create([
                'congtrinhxaydung_id' => $p['id'],
                'language_id'         => 2,
                'name'                => $p['en']['name'],
                'intro'               => $p['en']['intro'],
                'description'         => $p['en']['intro']
            ]);

            CongtrinhxaydungImage::create([
                'congtrinhxaydung_id' => $p['id'],
                'image'               => $p['img'],
                'image_sort_order'    => 1
            ]);
        }
    }
}
