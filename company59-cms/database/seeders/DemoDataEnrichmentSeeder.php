<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\NewsDescription;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\CongtrinhxaydungImage;
use App\Models\Duandautu;
use App\Models\DuandautuDescription;
use App\Models\DuandautuImage;
use App\Models\Congtythanhvien;
use App\Models\CongtythanhvienDescription;
use App\Models\CapacityReport;
use App\Models\CapacityReportDescription;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

/**
 * Demo Data Enrichment Seeder
 * Adds extra realistic records for Company 59:
 * - 12 News Articles (including 6 new stories)
 * - 15 Construction Works (including 7 new projects)
 * - 8 Investment Projects (including 3 new projects)
 * - 6 Member Subsidiaries
 * - 4 Capacity Reports
 */
class DemoDataEnrichmentSeeder extends Seeder
{
    use GuardsDemoContent;

    private string $img1 = 'images/hero/hero-defense-hq.jpg';
    private string $img2 = 'images/hero/hero-infrastructure.jpg';
    private string $img3 = 'images/hero/hero-civil-landmark.jpg';

    public function run(): void
    {
        $this->guardDemoContent();

        $this->seedMoreNews();
        $this->seedMoreProjects();
        $this->seedMoreInvestments();
        $this->seedMoreSubsidiaries();
        $this->seedMoreCapacityReports();
    }

    private function seedMoreNews(): void
    {
        $catCompany = Category::where('slug', 'tin-cong-ty')->value('category_id') ?? 5;
        $catUnion = Category::where('slug', 'hoat-dong-doan-the')->value('category_id') ?? 6;

        $newArticles = [
            [
                'id' => 4, 'cat' => $catCompany, 'img' => $this->img1, 'tinhot' => 1,
                'vi' => [
                    'name' => 'Công ty 59 vinh dự nhận Bằng khen Bộ Quốc Phòng về thành tích xây dựng công trình trọng điểm 2025',
                    'intro' => 'Với những thành tích xuất sắc trong xây dựng công trình Quốc phòng, Công ty 59 đã được Bộ Quốc Phòng trao tặng Bằng khen danh giá.',
                    'description' => 'Tại buổi lễ tổng kết năm 2025, Công ty 59 - Binh đoàn 11 - Bộ Quốc Phòng đã được Bộ Quốc Phòng trao tặng Bằng khen vì những đóng góp xuất sắc trong lĩnh vực xây dựng công trình trọng điểm Quốc phòng. Đây là sự ghi nhận xứng đáng cho những nỗ lực không mệt mỏi của tập thể cán bộ, chiến sĩ, công nhân viên toàn Công ty trong suốt năm 2025.',
                ],
                'en' => [
                    'name' => 'Company 59 Honored with Ministry of National Defense Certificate for 2025 Key Project Achievements',
                    'intro' => 'For outstanding achievements in national defense construction, Company 59 was awarded a prestigious MND Certificate.',
                ],
            ],
            [
                'id' => 5, 'cat' => $catCompany, 'img' => $this->img2, 'tinhot' => 0,
                'vi' => [
                    'name' => 'Lễ ký kết hợp đồng xây dựng Sở Chỉ Huy Quân Đoàn tại Tây Nguyên',
                    'intro' => 'Công ty 59 ký kết hợp đồng mới trị giá hơn 450 tỷ đồng cho công trình Sở Chỉ Huy Quân Đoàn tại khu vực Tây Nguyên.',
                    'description' => 'Ngày 15 tháng 3 năm 2026, Công ty 59 đã chính thức ký kết hợp đồng thi công công trình Sở Chỉ Huy Quân Đoàn tại Tây Nguyên với tổng giá trị hợp đồng lên tới hơn 450 tỷ đồng. Đây là một trong những hợp đồng lớn nhất từ trước đến nay của Công ty, khẳng định uy tín và năng lực vượt trội trong lĩnh vực xây dựng công trình quốc phòng.',
                ],
                'en' => [
                    'name' => 'Contract Signing for Central Highlands Corps Headquarters Construction',
                    'intro' => 'Company 59 signed a new VND 450 billion contract for the Central Highlands Corps HQ construction project.',
                ],
            ],
            [
                'id' => 6, 'cat' => $catUnion, 'img' => $this->img3, 'tinhot' => 0,
                'vi' => [
                    'name' => 'Đảng bộ Công ty 59 tổ chức học tập, quán triệt Nghị quyết Đại hội Đảng lần thứ XIV',
                    'intro' => 'Toàn thể cán bộ, đảng viên Công ty 59 đã tham gia học tập, quán triệt sâu sắc Nghị quyết Đại hội Đảng toàn quốc lần thứ XIV.',
                    'description' => 'Triển khai kế hoạch học tập, quán triệt Nghị quyết Đại hội Đảng toàn quốc lần thứ XIV, Đảng bộ Công ty 59 đã tổ chức 3 buổi học tập tập trung với 100% cán bộ đảng viên tham gia đầy đủ. Các nội dung trọng tâm về xây dựng Đảng vững mạnh về chính trị, tư tưởng, đạo đức, tổ chức và cán bộ được quán triệt sâu sắc.',
                ],
                'en' => [
                    'name' => 'Company 59 Party Committee Studies 14th National Party Congress Resolution',
                    'intro' => 'All Party members and officers of Company 59 participated in in-depth study of the 14th National Party Congress Resolution.',
                ],
            ],
            [
                'id' => 7, 'cat' => $catCompany, 'img' => $this->img1, 'tinhot' => 1,
                'vi' => [
                    'name' => 'Công ty 59 hoàn thành vượt tiến độ công trình Trung tâm Huấn Luyện Quân Sự tại Hà Nam',
                    'intro' => 'Vượt tiến độ 45 ngày, công trình Trung tâm Huấn Luyện Quân Sự tỉnh Hà Nam đã được Công ty 59 bàn giao đúng theo yêu cầu chất lượng của Bộ Quốc Phòng.',
                    'description' => 'Với quyết tâm hoàn thành nhiệm vụ trước thời hạn, Công ty 59 đã huy động tối đa lực lượng, phương tiện cơ giới để đẩy nhanh tiến độ thi công công trình Trung tâm Huấn Luyện Quân Sự tỉnh Hà Nam. Kết quả, công trình được bàn giao sớm hơn 45 ngày so với kế hoạch, đáp ứng đầy đủ các tiêu chuẩn chất lượng nghiêm ngặt của Bộ Quốc Phòng.',
                ],
                'en' => [
                    'name' => 'Company 59 Completes Ha Nam Military Training Center 45 Days Ahead of Schedule',
                    'intro' => 'The Ha Nam Military Training Center project was delivered 45 days early, meeting all MND quality standards.',
                ],
            ],
            [
                'id' => 8, 'cat' => $catUnion, 'img' => $this->img2, 'tinhot' => 0,
                'vi' => [
                    'name' => 'Công ty 59 tổ chức Hội thao Thể dục Thể thao chào mừng ngày thành lập Quân Đội Nhân Dân Việt Nam 22/12',
                    'intro' => 'Hơn 500 cán bộ, chiến sĩ, công nhân viên đã tham gia hội thao thể dục thể thao truyền thống kỷ niệm 82 năm Ngày thành lập QĐND Việt Nam.',
                    'description' => 'Nhân kỷ niệm 82 năm Ngày thành lập Quân Đội Nhân Dân Việt Nam (22/12/1944 - 22/12/2026), Công ty 59 đã tổ chức Hội thao Thể dục Thể thao với nhiều môn thi đấu phong phú: bóng đá, bóng chuyền, điền kinh, kéo co và bơi lội. Đây là hoạt động truyền thống quan trọng nhằm nâng cao sức khỏe và gắn kết tinh thần đoàn kết trong toàn Công ty.',
                ],
                'en' => [
                    'name' => "Company 59 Sports Festival Celebrating Vietnam People's Army 82nd Anniversary",
                    'intro' => 'Over 500 officers, soldiers, and staff participated in the traditional sports festival marking the 82nd Army anniversary.',
                ],
            ],
            [
                'id' => 9, 'cat' => $catCompany, 'img' => $this->img3, 'tinhot' => 0,
                'vi' => [
                    'name' => 'Khởi công xây dựng Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội — dự án trị giá 680 tỷ đồng',
                    'intro' => 'Công ty 59 chính thức khởi công Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội, một trong những dự án lớn nhất trong lịch sử Công ty với tổng mức đầu tư 680 tỷ đồng.',
                    'description' => 'Ngày 10 tháng 5 năm 2026, Công ty 59 đã long trọng tổ chức lễ khởi công xây dựng Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội. Dự án có tổng mức đầu tư 680 tỷ đồng, quy mô 12 tòa nhà cao tầng với hơn 1.200 căn hộ phục vụ nhu cầu ở của sĩ quan, quân nhân chuyên nghiệp đang công tác tại Hà Nội.',
                ],
                'en' => [
                    'name' => 'Groundbreaking Ceremony for Military Officer Housing Complex in Hanoi — VND 680 Billion Project',
                    'intro' => "Company 59 officially broke ground on Hanoi's Military Officer Housing Complex, one of the company's largest projects at VND 680 billion.",
                ],
            ],

            // 6 NEW STORIES ADDED FOR USER REQUEST
            [
                'id' => 10, 'cat' => $catCompany, 'img' => $this->img1, 'tinhot' => 1,
                'vi' => [
                    'name' => 'Công ty 59 đón nhận chứng nhận Công Trình Xanh LEED Gold cho Dự án Sở Chỉ Huy Quân Đoàn',
                    'intro' => 'Dự án Sở Chỉ Huy Quân Đoàn do Công ty 59 làm tổng thầu chính thức đạt chứng chỉ LEED Gold quốc tế về tiết kiệm năng lượng và công trình bền vững.',
                    'description' => 'Tại hội nghị Phát triển Bền vững ngành Xây dựng, Công ty 59 đã vinh dự đón nhận chứng nhận Công trình Xanh LEED Gold từ Hội đồng Công trình Xanh Quốc tế. Đây là công trình quốc phòng đầu tiên tại Việt Nam áp dụng trọn vẹn giải pháp pin mặt trời áp mái, thu hồi nước mưa và vật liệu bê tông xỉ không nung giảm 30% phát thải carbon.',
                ],
                'en' => [
                    'name' => 'Company 59 Receives LEED Gold Green Building Certification for Corps HQ Project',
                    'intro' => 'The Corps Headquarters Project constructed by Company 59 has officially achieved international LEED Gold certification for energy efficiency.',
                ],
            ],
            [
                'id' => 11, 'cat' => $catCompany, 'img' => $this->img2, 'tinhot' => 1,
                'vi' => [
                    'name' => 'Bàn giao công trình Bệnh viện Quân Dân Y 59 vượt tiến độ 60 ngày tại Quân khu 4',
                    'intro' => 'Bệnh viện Quân Dân Y quy mô 500 giường bệnh đạt tiêu chuẩn quốc gia đã được Công ty 59 hoàn thiện và bàn giao sớm 2 tháng.',
                    'description' => 'Công trình Bệnh viện Quân Dân Y 59 tại Quân khu 4 có tổng mức đầu tư 520 tỷ đồng, diện tích sàn 32.000 m². Nhờ áp dụng công nghệ cốp pha nhôm và quản lý chất lượng ISO 9001:2015, toàn bộ các hạng mục phòng mổ áp lực âm, khu điều trị nội trú và hạ tầng kỹ thuật đã hoàn thành xuất sắc vượt tiến độ 60 ngày.',
                ],
                'en' => [
                    'name' => 'Company 59 Delivers Military-Civilian Hospital 60 Days Ahead of Schedule in Military Region 4',
                    'intro' => 'The 500-bed Military-Civilian Hospital meeting national standards was completed and handed over 2 months early.',
                ],
            ],
            [
                'id' => 12, 'cat' => $catUnion, 'img' => $this->img3, 'tinhot' => 0,
                'vi' => [
                    'name' => 'Đoàn thanh niên Công ty 59 tổ chức chiến dịch tình nguyện Mùa hè xanh hỗ trợ xây dựng điểm trường vùng cao',
                    'intro' => 'Hơn 80 đoàn viên, kỹ sư trẻ Công ty 59 trực tiếp tham gia thiết kế và xây dựng 2 điểm trường kiên cố cho học sinh vùng cao biên giới.',
                    'description' => 'Phát huy tinh thần bộ đội Cụ Hồ, Đoàn cơ sở Công ty 59 đã vận động quyên góp và cử đội ngũ kỹ sư trẻ lên vùng cao biên giới Tây Bắc. Trong 1 tháng chiến dịch, đội ngũ đã hoàn thành 6 phòng học khang trang, 1 nhà ăn bán trú và sân chơi an toàn cho các em học sinh nghèo.',
                ],
                'en' => [
                    'name' => 'Company 59 Youth Union Organizes Green Summer Campaign to Build Mountain Schools',
                    'intro' => 'Over 80 young engineers and youth union members directly designed and built 2 solid schools for border highland students.',
                ],
            ],
            [
                'id' => 13, 'cat' => $catCompany, 'img' => $this->img1, 'tinhot' => 1,
                'vi' => [
                    'name' => 'Hội nghị ứng dụng công nghệ BIM và Trắc đạc bay không người lái (Drone 4K) trong thi công hạ tầng 2026',
                    'intro' => 'Công ty 59 đẩy mạnh số hóa toàn diện quy trình khảo sát địa hình và kiểm soát tiến độ công trường bằng mô hình 3D BIM kết hợp Drone quét Lidar.',
                    'description' => 'Tại hội thảo khoa học công nghệ, Ban Kỹ thuật Công ty 59 đã báo cáo kết quả triển khai hệ thống quản lý công trường số. Việc áp dụng flycam trắc đạc 4K và phần mềm BIM 5D giúp phát hiện sớm xung đột kết cấu, giảm 15% thời gian xử lý hiện trường và kiểm soát chi phí thi công chính xác 99.8%.',
                ],
                'en' => [
                    'name' => 'Conference on BIM Technology and 4K Drone Aerial Surveying in Infrastructure Construction 2026',
                    'intro' => 'Company 59 accelerates digital transformation with 3D BIM models and 4K Lidar Drone surveying across all major worksites.',
                ],
            ],
            [
                'id' => 14, 'cat' => $catCompany, 'img' => $this->img2, 'tinhot' => 0,
                'vi' => [
                    'name' => 'Ký kết hợp tác đào tạo và chuyển giao công nghệ vật liệu mới với Học viện Kỹ thuật Quân sự',
                    'intro' => 'Hợp tác chiến lược giữa Công ty 59 và Học viện KTQS nhằm nghiên cứu sản xuất bê tông cường độ siêu cao UHPC và vật liệu chống thấm đặc chủng.',
                    'description' => 'Biên bản ghi nhớ hợp tác chiến lược giai đoạn 2026 - 2030 tập trung vào việc nghiên cứu công nghệ vật liệu xây dựng đặc chủng cho công trình quốc phòng ven biển, công sự ngầm và cấu kiện đúc sẵn lắp ghép nhanh, nâng cao năng lực cạnh tranh của Công ty 59 trong thời kỳ công nghiệp hóa.',
                ],
                'en' => [
                    'name' => 'Strategic Agreement on Training and New Material Technology Transfer with Military Technical Academy',
                    'intro' => 'Cooperation on researching ultra-high-performance concrete (UHPC) and specialized defensive materials.',
                ],
            ],
            [
                'id' => 15, 'cat' => $catUnion, 'img' => $this->img3, 'tinhot' => 0,
                'vi' => [
                    'name' => 'Công đoàn Công ty 59 phát động đợt thi đua cao điểm 90 ngày đêm hoàn thành vượt mức kế hoạch 2026',
                    'intro' => 'Khí thế thi đua sôi nổi tại tất cả các ban chỉ huy công trường nhằm lập thành tích chào mừng các ngày lễ lớn của Quân đội.',
                    'description' => 'Công đoàn Công ty 59 đã chính thức phát động giao ước thi đua 90 ngày đêm với khẩu hiệu "Kỷ luật nghiêm - Tiến độ nhanh - An toàn tuyệt đối - Chất lượng hàng đầu". 100% các tổ đội sản xuất và kỹ sư hiện trường đã ký cam kết đảm bảo an toàn lao động và không để xảy ra sai sót kỹ thuật.',
                ],
                'en' => [
                    'name' => 'Company 59 Trade Union Launches 90-Day Peak Emulation Drive to Exceed 2026 Targets',
                    'intro' => 'High-spirited competition across all project command boards to achieve outstanding production results.',
                ],
            ],
        ];

        foreach ($newArticles as $a) {
            News::updateOrCreate(
                ['news_id' => $a['id']],
                ['category_id' => $a['cat'], 'image' => $a['img'], 'tinhot' => $a['tinhot'], 'sort_order' => $a['id'], 'status' => 1, 'viewed' => rand(150, 2200)]
            );
            NewsDescription::updateOrCreate(
                ['news_id' => $a['id'], 'language_id' => 1],
                ['name' => $a['vi']['name'], 'intro' => $a['vi']['intro'], 'description' => $a['vi']['description'] ?? $a['vi']['intro']]
            );
            NewsDescription::updateOrCreate(
                ['news_id' => $a['id'], 'language_id' => 2],
                ['name' => $a['en']['name'], 'intro' => $a['en']['intro'], 'description' => $a['en']['intro']]
            );
        }
        $this->command->info('✅ News enriched: +12 articles (total news in system: ' . News::count() . ')');
    }

    private function seedMoreProjects(): void
    {
        $catCivil = Category::where('slug', 'dan-dung')->value('category_id') ?? 1;
        $catInfra = Category::where('slug', 'ha-tang')->value('category_id') ?? 2;
        $catDefense = Category::where('slug', 'quoc-phong')->value('category_id') ?? 3;
        $catIndus = Category::where('slug', 'cong-nghiep')->value('category_id') ?? 4;

        $newProjects = [
            [
                'id' => 9, 'cat' => $catCivil, 'img' => $this->img1, 'noibat' => 1,
                'investor' => 'Quân khu 3 - Bộ Quốc Phòng', 'location' => 'Hải Phòng', 'scale' => '12.500 m²',
                'exec_time' => '2024 - 2025', 'role' => 'Tổng thầu EPC',
                'vi' => ['name' => 'Trụ sở Bộ Chỉ Huy Quân Sự Hải Phòng', 'intro' => 'Tòa nhà trụ sở Bộ Chỉ Huy Quân Sự Thành Phố Hải Phòng với quy mô 12.500 m², đạt tiêu chuẩn công trình Quốc phòng cấp I.'],
                'en' => ['name' => 'Hai Phong Military Command Headquarters', 'intro' => 'Hai Phong City Military Command headquarters building with 12,500 m² scale, meeting Grade I defense construction standards.'],
            ],
            [
                'id' => 10, 'cat' => $catDefense, 'img' => $this->img2, 'noibat' => 0,
                'investor' => 'Sư Đoàn 371 - Quân Chủng PK-KQ', 'location' => 'Vĩnh Phúc', 'scale' => '8.200 m²',
                'exec_time' => '2023 - 2024', 'role' => 'Tổng thầu xây lắp',
                'vi' => ['name' => 'Kho kỹ thuật tên lửa phòng không Sư Đoàn 371', 'intro' => 'Kho kỹ thuật bảo quản khí tài tên lửa phòng không hiện đại với các yêu cầu kỹ thuật đặc biệt về môi trường và an ninh.'],
                'en' => ['name' => 'Air Defense Division 371 Technical Missile Storage Facility', 'intro' => 'Modern air defense missile technical storage with special environmental and security requirements.'],
            ],
            [
                'id' => 11, 'cat' => $catInfra, 'img' => $this->img3, 'noibat' => 0,
                'investor' => 'Bộ Quốc Phòng', 'location' => 'Gia Lai, Tây Nguyên', 'scale' => '28.000 m²',
                'exec_time' => '2025 - 2027', 'role' => 'Tổng thầu EPC',
                'vi' => ['name' => 'Khu Nhà Ở Quân Nhân Chuyên Nghiệp Tây Nguyên', 'intro' => 'Khu nhà ở cho quân nhân chuyên nghiệp quy mô 6 tòa nhà 7 tầng, phục vụ nhu cầu ổn định cuộc sống cho lực lượng vũ trang khu vực Tây Nguyên.'],
                'en' => ['name' => 'Central Highlands Professional Military Housing Complex', 'intro' => '6-building, 7-story housing complex for professional military personnel in the Central Highlands region.'],
            ],
            [
                'id' => 12, 'cat' => $catCivil, 'img' => $this->img1, 'noibat' => 1,
                'investor' => 'Tổng Cục Hậu Cần - BQP', 'location' => 'Hà Nội', 'scale' => '35.000 m²',
                'exec_time' => '2024 - 2026', 'role' => 'Tổng thầu xây lắp',
                'vi' => ['name' => 'Tổ Hợp Nhà Ở Sĩ Quan Cấp Cao Hà Nội — 12 Tòa Cao Tầng', 'intro' => 'Tổ hợp 12 tòa nhà cao tầng quy mô 35.000 m², phục vụ hơn 1.200 hộ sĩ quan quân đội đang công tác tại Hà Nội.'],
                'en' => ['name' => 'Hanoi High-Ranking Officer Residential Complex — 12 Tower Buildings', 'intro' => '12-tower, 35,000 m² complex serving over 1,200 military officer households stationed in Hanoi.'],
            ],

            // 7 NEW CONSTRUCTION PROJECTS ADDED FOR USER REQUEST
            [
                'id' => 13, 'cat' => $catDefense, 'img' => $this->img1, 'noibat' => 1,
                'investor' => 'Bộ Tư Lệnh Tác Chiến Không Gian Mạng (BQP)', 'location' => 'Cầu Giấy, Hà Nội', 'scale' => '32.000 m²',
                'exec_time' => '16 Tháng', 'role' => 'Tổng thầu EPC Thiết Kế & Thi Công',
                'vi' => ['name' => 'Trung Tâm Chỉ Huy Tác Chiến Không Gian Mạng (BQP)', 'intro' => 'Công trình trung tâm dữ liệu và điều hành tác chiến không gian mạng đạt chuẩn an ninh quốc phòng tuyệt mật, kiến trúc bảo mật chống bức xạ điện từ.'],
                'en' => ['name' => 'Cyberspace Command Operations Center (MOD)', 'intro' => 'Top-secret defense command and data center with electromagnetic shielding architecture and high-security standards.'],
            ],
            [
                'id' => 14, 'cat' => $catCivil, 'img' => $this->img2, 'noibat' => 1,
                'investor' => 'Bộ Tư Lệnh Quân Khu 5', 'location' => 'Hải Châu, Đà Nẵng', 'scale' => '48.000 m²',
                'exec_time' => '20 Tháng', 'role' => 'Tổng thầu thi công xây lắp & Hoàn thiện',
                'vi' => ['name' => 'Bệnh Viện Quân Dân Y Đa Khoa Khu Vực Miền Trung', 'intro' => 'Bệnh viện quân y hiện đại quy mô 600 giường bệnh, đầy đủ khu hồi sức cấp cứu, trung tâm chẩn đoán hình ảnh và hệ thống phòng mổ áp lực âm tiêu chuẩn quốc tế.'],
                'en' => ['name' => 'Central Vietnam Regional Military-Civilian Hospital', 'intro' => '600-bed modern military hospital with international standard negative pressure operating rooms and diagnostic imaging center.'],
            ],
            [
                'id' => 15, 'cat' => $catInfra, 'img' => $this->img3, 'noibat' => 1,
                'investor' => 'Ban Quản Lý KCN & Cảng Quốc Tế', 'location' => 'Bà Rịa - Vũng Tàu', 'scale' => '180 Hécta',
                'exec_time' => '24 Tháng', 'role' => 'Tổng thầu thi công hạ tầng kỹ thuật',
                'vi' => ['name' => 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép', 'intro' => 'Thi công toàn bộ mạng lưới giao thông tải trọng nặng, trạm xử lý nước thải 25.000 m³/ngày đêm, hệ thống cống hộp ngầm và chiếu sáng thông minh.'],
                'en' => ['name' => 'Cai Mep International Port Industrial & Service Zone', 'intro' => 'Construction of heavy-duty road network, 25,000 m³/day wastewater treatment plant, and smart lighting infrastructure.'],
            ],
            [
                'id' => 16, 'cat' => $catIndus, 'img' => $this->img1, 'noibat' => 0,
                'investor' => 'Quân Chủng Hải Quân', 'location' => 'Thủy Nguyên, Hải Phòng', 'scale' => '65.000 m²',
                'exec_time' => '18 Tháng', 'role' => 'Tổng thầu xây lắp & Kết cấu thép siêu trường',
                'vi' => ['name' => 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân', 'intro' => 'Khu xưởng đóng tàu với kết cấu khung thép nhịp lớn 60m không cột giữa, cầu trục 100 tấn và ụ tàu sửa chữa khí tài hải quân hiện đại.'],
                'en' => ['name' => 'Naval Shipbuilding & Repair Mechanical Complex', 'intro' => 'Large-span 60m column-free steel workshop equipped with 100-ton overhead cranes and naval dry dock facilities.'],
            ],
            [
                'id' => 17, 'cat' => $catCivil, 'img' => $this->img2, 'noibat' => 0,
                'investor' => 'Học Viện Hậu Cần Quân Đội', 'location' => 'Sơn Tây, Hà Nội', 'scale' => '26.500 m²',
                'exec_time' => '14 Tháng', 'role' => 'Tổng thầu thi công xây dựng',
                'vi' => ['name' => 'Học Viện Hậu Cần — Phân Viện Đào Tạo Sĩ Quan Quốc Tế', 'intro' => 'Cụm giảng đường thông minh, ký túc xá sĩ quan quốc tế và trung tâm mô phỏng chiến thuật hậu cần với trang thiết bị giảng dạy số hóa.'],
                'en' => ['name' => 'Military Logistics Academy — International Officer Campus', 'intro' => 'Smart lecture halls, international officer dormitories, and digital tactical logistics simulation center.'],
            ],
            [
                'id' => 18, 'cat' => $catDefense, 'img' => $this->img3, 'noibat' => 1,
                'investor' => 'Bộ Tư Lệnh Vùng 3 Hải Quân', 'location' => 'Núi Thành, Quảng Nam', 'scale' => '15.2 Km & 18.000 m² ngầm',
                'exec_time' => '30 Tháng', 'role' => 'Tổng thầu thi công công trình ngầm đặc chủng',
                'vi' => ['name' => 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển', 'intro' => 'Công trình công sự ngầm kiên cố chịu được vũ khí công nghệ cao, thi công khoan nổ ngầm sâu trong lòng núi đá hoa cương bảo vệ bờ biển miền Trung.'],
                'en' => ['name' => 'Coastal Defense Tunnel & Underground Bunker System', 'intro' => 'Reinforced deep underground bunker system blasted inside granite mountains for coastal defense protection.'],
            ],
            [
                'id' => 19, 'cat' => $catIndus, 'img' => $this->img2, 'noibat' => 0,
                'investor' => 'Công Ty CP Logistics Quốc Tế', 'location' => 'Bến Lức, Long An', 'scale' => '42.000 m²',
                'exec_time' => '12 Tháng', 'role' => 'Nhà thầu xây dựng tổng thể',
                'vi' => ['name' => 'Cụm Nhà Xưởng Logistics & Kho Lạnh Nông Sản Công Nghệ Cao', 'intro' => 'Hệ thống kho lạnh âm sâu -25°C đạt chuẩn HACCP và ISO 22000 phục vụ xuất khẩu nông thủy sản sang thị trường EU và Hoa Kỳ.'],
                'en' => ['name' => 'High-Tech Agricultural Cold Storage & Logistics Facility', 'intro' => 'HACCP-certified deep freeze cold storage (-25°C) complex serving agricultural exports to EU and US markets.'],
            ],
        ];

        foreach ($newProjects as $p) {
            $proj = Congtrinhxaydung::updateOrCreate(
                ['congtrinhxaydung_id' => $p['id']],
                [
                    'category_id' => $p['cat'], 'image' => $p['img'],
                    'investor' => $p['investor'], 'location' => $p['location'],
                    'scale' => $p['scale'], 'execution_time' => $p['exec_time'],
                    'role' => $p['role'], 'noibat' => $p['noibat'],
                    'sort_order' => $p['id'], 'status' => 1,
                ]
            );
            CongtrinhxaydungDescription::updateOrCreate(
                ['congtrinhxaydung_id' => $p['id'], 'language_id' => 1],
                ['name' => $p['vi']['name'], 'intro' => $p['vi']['intro'], 'description' => $p['vi']['intro']]
            );
            CongtrinhxaydungDescription::updateOrCreate(
                ['congtrinhxaydung_id' => $p['id'], 'language_id' => 2],
                ['name' => $p['en']['name'], 'intro' => $p['en']['intro'], 'description' => $p['en']['intro']]
            );
            // Add gallery images
            CongtrinhxaydungImage::updateOrCreate(
                ['congtrinhxaydung_id' => $p['id'], 'image_sort_order' => 1],
                ['image' => $p['img'], 'caption' => $p['vi']['name'] . ' - Phối cảnh tổng thể']
            );
            CongtrinhxaydungImage::updateOrCreate(
                ['congtrinhxaydung_id' => $p['id'], 'image_sort_order' => 2],
                ['image' => $this->img2, 'caption' => $p['vi']['name'] . ' - Hình ảnh hiện trường']
            );
        }
        $this->command->info('✅ Construction Projects enriched: +11 (total projects: ' . Congtrinhxaydung::count() . ')');
    }

    private function seedMoreInvestments(): void
    {
        $newInvestments = [
            [
                'id' => 3, 'img' => $this->img3,
                'total_capital' => '850 tỷ đồng', 'location' => 'Bắc Ninh', 'land_area' => '45 ha',
                'project_status' => 'Đang triển khai',
                'vi' => ['name' => 'Khu Công Nghiệp Quốc Phòng Bắc Ninh', 'intro' => 'Khu công nghiệp tích hợp phục vụ sản xuất quốc phòng và dân sự với diện tích 45 ha tại tỉnh Bắc Ninh.', 'description' => 'Khu công nghiệp tích hợp 45 ha tại Bắc Ninh, kết hợp sản xuất công nghiệp quốc phòng và hạ tầng kỹ thuật dân sự. Tổng vốn đầu tư 850 tỷ đồng, dự kiến hoàn thành năm 2028.'],
                'en' => ['name' => 'Bac Ninh Defense Industrial Zone', 'intro' => '45-hectare integrated industrial zone for defense and civilian production in Bac Ninh province.'],
            ],
            [
                'id' => 4, 'img' => $this->img1,
                'total_capital' => '1.200 tỷ đồng', 'location' => 'Đà Nẵng', 'land_area' => '62 ha',
                'project_status' => 'Đang nghiên cứu',
                'vi' => ['name' => 'Khu Đô Thị Quân Đội Đà Nẵng — Dự Án Thế Kỷ', 'intro' => 'Khu đô thị hiện đại tích hợp nhà ở, thương mại và tiện ích xã hội phục vụ cán bộ quân đội khu vực miền Trung.', 'description' => 'Dự án khu đô thị quân đội quy mô lớn tại Đà Nẵng với diện tích 62 ha, tổng vốn đầu tư 1.200 tỷ đồng. Giai đoạn nghiên cứu khả thi hoàn thành năm 2026, dự kiến khởi công 2027.'],
                'en' => ['name' => 'Da Nang Military Urban Township — Century Project', 'intro' => 'Modern integrated urban township with housing, commercial, and social facilities for military personnel in Central Vietnam.'],
            ],
            [
                'id' => 5, 'img' => $this->img2,
                'total_capital' => '320 tỷ đồng', 'location' => 'Hưng Yên', 'land_area' => '18 ha',
                'project_status' => 'Hoàn thành',
                'vi' => ['name' => 'Trung Tâm Logistics Quốc Phòng Hưng Yên', 'intro' => 'Trung tâm kho vận và hậu cần quốc phòng hiện đại tại Hưng Yên đã hoàn thành và đưa vào khai thác năm 2025.', 'description' => 'Trung tâm Logistics Quốc Phòng 18 ha tại Hưng Yên, đã hoàn thành và bàn giao năm 2025. Tổng vốn đầu tư 320 tỷ đồng, bao gồm hệ thống kho bãi hiện đại, đường nội bộ và hạ tầng điện nước đồng bộ.'],
                'en' => ['name' => 'Hung Yen Defense Logistics Center', 'intro' => 'Modern defense logistics center in Hung Yen, completed and operational since 2025.'],
            ],

            // 3 NEW INVESTMENT PROJECTS ADDED FOR USER REQUEST
            [
                'id' => 6, 'img' => $this->img1,
                'total_capital' => '2.450 tỷ đồng', 'location' => 'Hoài Đức, Hà Nội', 'land_area' => '38.5 ha',
                'project_status' => 'Đang thi công giải phóng mặt bằng',
                'vi' => ['name' => 'Tổ Hợp Khu Đô Thị Quân Đội & Thương Mại Dịch Vụ Phía Tây Hà Nội', 'intro' => 'Dự án đầu tư khu đô thị sinh thái kết hợp nhà ở cán bộ chiến sĩ, trung tâm thương mại và trường học liên cấp quốc tế.', 'description' => 'Quy hoạch khu đô thị sinh thái 38.5 ha tại cửa ngõ phía Tây thủ đô Hà Nội. Tổng mức đầu tư 2.450 tỷ đồng, gồm 2.500 căn hộ cao cấp và 450 căn biệt thự liền kề với hệ thống công viên cây xanh 12 ha.'],
                'en' => ['name' => 'Western Hanoi Military Urban & Commercial Service Complex', 'intro' => '38.5-hectare eco-urban complex with officer residential units, commercial centers, and international schools.'],
            ],
            [
                'id' => 7, 'img' => $this->img2,
                'total_capital' => '1.680 tỷ đồng', 'location' => 'Nha Trang, Khánh Hòa', 'land_area' => '52 ha',
                'project_status' => 'Quy hoạch chi tiết 1/500',
                'vi' => ['name' => 'Khu Nghỉ Dưỡng & Điều Dưỡng Quân Nhân Biển Nha Trang', 'intro' => 'Dự án trung tâm điều dưỡng phục hồi chức năng và du lịch sinh thái biển phục vụ lực lượng vũ trang toàn quân.', 'description' => 'Tổ hợp nghỉ dưỡng 52 ha nằm trên bờ biển tuyệt đẹp vịnh Nha Trang. Dự án gồm khu điều dưỡng 400 phòng tiêu chuẩn 5 sao, trung tâm y học biển và khu thể thao dưới nước phục vụ cán bộ chiến sĩ.'],
                'en' => ['name' => 'Nha Trang Military Convalescence & Coastal Resort', 'intro' => '52-hectare rehabilitation and coastal ecological resort serving military personnel nationwide.'],
            ],
            [
                'id' => 8, 'img' => $this->img3,
                'total_capital' => '980 tỷ đồng', 'location' => 'Cái Răng, Cần Thơ', 'land_area' => '25 ha',
                'project_status' => 'Đang thi công hạ tầng',
                'vi' => ['name' => 'Cảng Hậu Cần & Kho Vận Quốc Phòng Đồng Bằng Sông Cửu Long', 'intro' => 'Trung tâm cảng cạn ICD và kho logistics kết nối vận tải thủy - bộ cho toàn bộ khu vực Tây Nam Bộ.', 'description' => 'Cảng cạn kết hợp kho vận logistics 25 ha tại Cần Thơ, tiếp nhận tàu sông biển trọng tải 5.000 DWT. Tổng mức đầu tư 980 tỷ đồng, dự kiến hoàn thành giai đoạn 1 vào quý IV/2026.'],
                'en' => ['name' => 'Mekong Delta Defense Logistics Port & Inland Container Depot', 'intro' => '25-hectare river-sea logistics port accommodating 5,000 DWT vessels in Can Tho.'],
            ],
        ];

        foreach ($newInvestments as $i) {
            $inv = Duandautu::updateOrCreate(
                ['duandautu_id' => $i['id']],
                [
                    'image' => $i['img'], 'total_capital' => $i['total_capital'],
                    'location' => $i['location'], 'land_area' => $i['land_area'],
                    'project_status' => $i['project_status'], 'sort_order' => $i['id'], 'status' => 1,
                ]
            );
            DuandautuDescription::updateOrCreate(
                ['duandautu_id' => $i['id'], 'language_id' => 1],
                ['name' => $i['vi']['name'], 'intro' => $i['vi']['intro'], 'description' => $i['vi']['description'] ?? $i['vi']['intro']]
            );
            DuandautuDescription::updateOrCreate(
                ['duandautu_id' => $i['id'], 'language_id' => 2],
                ['name' => $i['en']['name'], 'intro' => $i['en']['intro'], 'description' => $i['en']['intro']]
            );
            // Gallery images
            DuandautuImage::updateOrCreate(
                ['duandautu_id' => $i['id'], 'image_sort_order' => 1],
                ['image' => $i['img']]
            );
            DuandautuImage::updateOrCreate(
                ['duandautu_id' => $i['id'], 'image_sort_order' => 2],
                ['image' => $this->img2]
            );
        }
        $this->command->info('✅ Investments enriched: +6 (total investments: ' . Duandautu::count() . ')');
    }

    private function seedMoreSubsidiaries(): void
    {
        $newSubs = [
            [
                'id' => 5, 'logo' => $this->img1, 'image' => $this->img3, 'region' => 'mien-trung',
                'phone' => '0236.3.888.777', 'email' => 'congty59.danang@bqp.vn', 'website' => 'https://company59.vn',
                'address' => 'Số 45 đường Hoàng Diệu, Hải Châu, Đà Nẵng', 'est_year' => 1998,
                'vi' => ['name' => 'Xí Nghiệp 59 Miền Trung', 'intro' => 'Đơn vị thành viên chuyên trách thi công công trình Quốc phòng khu vực Miền Trung, phụ trách các tỉnh từ Quảng Trị đến Bình Định.', 'desc' => 'Xí nghiệp 59 Miền Trung được thành lập năm 1998, là đơn vị thành viên chiến lược của Công ty 59 tại khu vực miền Trung. Chuyên thi công các công trình quân sự, dân dụng và hạ tầng kỹ thuật với hơn 350 cán bộ, công nhân lành nghề.'],
                'en' => ['name' => 'Enterprise 59 Central Vietnam', 'intro' => 'Member enterprise specializing in national defense construction projects in Central Vietnam, covering provinces from Quang Tri to Binh Dinh.'],
            ],
            [
                'id' => 6, 'logo' => $this->img2, 'image' => $this->img1, 'region' => 'mien-nam',
                'phone' => '0283.8.555.666', 'email' => 'congty59.hcm@bqp.vn', 'website' => 'https://company59.vn',
                'address' => 'Số 12 Hoàng Hoa Thám, Bình Thạnh, Hồ Chí Minh', 'est_year' => 2002,
                'vi' => ['name' => 'Xí Nghiệp 59 Miền Nam', 'intro' => 'Đơn vị thành viên phụ trách thi công các công trình Quốc phòng và dân sự khu vực phía Nam từ Bình Thuận đến Cà Mau.', 'desc' => 'Xí nghiệp 59 Miền Nam thành lập năm 2002 tại TP. Hồ Chí Minh, chuyên thực hiện các công trình xây dựng quân sự, hạ tầng kỹ thuật và khu đô thị quân đội tại các tỉnh thành phía Nam. Với hơn 280 cán bộ, kỹ sư và công nhân có kinh nghiệm, đơn vị đã hoàn thành hàng chục công trình lớn.'],
                'en' => ['name' => 'Enterprise 59 Southern Vietnam', 'intro' => 'Member enterprise responsible for national defense and civil construction projects in Southern Vietnam from Binh Thuan to Ca Mau.'],
            ],
        ];

        foreach ($newSubs as $s) {
            Congtythanhvien::updateOrCreate(
                ['congtythanhvien_id' => $s['id']],
                [
                    'logo' => $s['logo'], 'image' => $s['image'], 'region' => $s['region'],
                    'phone' => $s['phone'], 'email' => $s['email'], 'website' => $s['website'],
                    'address' => $s['address'], 'established_year' => $s['est_year'], 'sort_order' => $s['id'], 'status' => 1,
                ]
            );
            CongtythanhvienDescription::updateOrCreate(
                ['congtythanhvien_id' => $s['id'], 'language_id' => 1],
                ['name' => $s['vi']['name'], 'short_intro' => $s['vi']['intro'], 'description' => $s['vi']['desc']]
            );
            CongtythanhvienDescription::updateOrCreate(
                ['congtythanhvien_id' => $s['id'], 'language_id' => 2],
                ['name' => $s['en']['name'], 'short_intro' => $s['en']['intro'], 'description' => $s['en']['intro']]
            );
        }
        $this->command->info('✅ Subsidiaries enriched: +2 (total: ' . Congtythanhvien::count() . ')');
    }

    private function seedMoreCapacityReports(): void
    {
        $newReports = [
            [
                'id' => 3, 'file_pdf' => '/storage/capacity/company59_ho_so_nang_luc_2024.pdf',
                'file_size' => '18 MB', 'file_version' => 'v2024.2',
                'vi' => ['title' => 'Hồ Sơ Năng Lực Thi Công Quốc Phòng 2024 — Phiên Bản Chính Thức', 'desc' => 'Hồ sơ năng lực đầy đủ của Công ty 59 trong lĩnh vực thi công công trình quốc phòng năm 2024, bao gồm danh sách công trình, chứng chỉ năng lực và hệ thống quản lý chất lượng.'],
                'en' => ['title' => 'Company 59 Defense Construction Capability Profile 2024 — Official Edition', 'desc' => 'Full capability profile including project list, certifications, and quality management systems.'],
            ],
            [
                'id' => 4, 'file_pdf' => '/storage/capacity/company59_chung_chi_iso_9001.pdf',
                'file_size' => '3.5 MB', 'file_version' => 'v2025.1',
                'vi' => ['title' => 'Chứng Chỉ ISO 9001:2015 & Chứng Nhận Năng Lực Xây Dựng Hạng 1', 'desc' => 'Bộ chứng chỉ ISO 9001:2015 hệ thống quản lý chất lượng và Chứng nhận năng lực hoạt động xây dựng hạng 1 của Bộ Xây Dựng cấp cho Công ty 59.'],
                'en' => ['title' => 'ISO 9001:2015 Certificate & Grade 1 Construction Capability Certificate', 'desc' => 'ISO 9001:2015 quality management system certificate and Grade 1 construction capability certificate from Ministry of Construction.'],
            ],
        ];

        foreach ($newReports as $r) {
            CapacityReport::updateOrCreate(
                ['report_id' => $r['id']],
                ['file_pdf' => $r['file_pdf'], 'file_size' => $r['file_size'], 'file_version' => $r['file_version'], 'sort_order' => $r['id'], 'status' => 1]
            );
            CapacityReportDescription::updateOrCreate(
                ['report_id' => $r['id'], 'language_id' => 1],
                ['title' => $r['vi']['title'], 'description' => $r['vi']['desc']]
            );
            CapacityReportDescription::updateOrCreate(
                ['report_id' => $r['id'], 'language_id' => 2],
                ['title' => $r['en']['title'], 'description' => $r['en']['desc']]
            );
        }
        $this->command->info('✅ Capacity Reports enriched: +2 (total: ' . CapacityReport::count() . ')');
    }
}
