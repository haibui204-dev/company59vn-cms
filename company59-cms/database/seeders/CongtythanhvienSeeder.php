<?php

namespace Database\Seeders;

use App\Models\Congtythanhvien;
use App\Models\CongtythanhvienDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class CongtythanhvienSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $members = [
            [
                'id' => 1, 'logo' => 'images/logo-vi.png', 'img' => 'images/hero/hero-defense-hq.jpg',
                'region' => 'mien-bac', 'phone' => '(024) 3845 5959', 'email' => 'hanoi@company59.vn',
                'web' => 'https://company59.vn', 'addr' => 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội',
                'year' => 1977, 'sort' => 1,
                'vi' => ['name' => 'Chi Nhánh Hà Nội (Trụ Sở Chính)', 'intro' => 'Trụ sở chính quản lý và điều hành các dự án trọng điểm khu vực phía Bắc và Thủ đô Hà Nội.'],
                'en' => ['name' => 'Hanoi Branch (Headquarters)', 'intro' => 'Headquarters managing key projects in Northern Vietnam and Hanoi capital.']
            ],
            [
                'id' => 2, 'logo' => 'images/logo-vi.png', 'img' => 'images/hero/hero_banner_infrastructure.jpg',
                'region' => 'mien-nam', 'phone' => '(028) 3822 5959', 'email' => 'hcm@company59.vn',
                'web' => 'https://company59.vn', 'addr' => 'Số 15, Đường Điện Biên Phủ, Quận 1, TP. Hồ Chí Minh',
                'year' => 1998, 'sort' => 2,
                'vi' => ['name' => 'Chi Nhánh TP. Hồ Chí Minh', 'intro' => 'Phụ trách các công trình quốc phòng, hạ tầng và bất động sản khu vực Nam Bộ và Tây Nguyên.'],
                'en' => ['name' => 'Ho Chi Minh City Branch', 'intro' => 'In charge of defense works, infrastructure and investments in Southern Vietnam.']
            ],
            [
                'id' => 3, 'logo' => 'images/logo-vi.png', 'img' => 'images/hero/hero-civil-landmark.jpg',
                'region' => 'mien-bac', 'phone' => '(024) 3845 5961', 'email' => 'xn1@company59.vn',
                'web' => 'https://company59.vn', 'addr' => 'Số 59, Đường Lý Nam Đế, Hà Nội',
                'year' => 2005, 'sort' => 3,
                'vi' => ['name' => 'Xí Nghiệp Xây Dựng 1, 2, 3', 'intro' => 'Đội ngũ kỹ sư, công nhân lành nghề giàu kinh nghiệm chuyên thi công các công trình đặc chủng.'],
                'en' => ['name' => 'Construction Enterprise 1, 2, 3', 'intro' => 'Engineers and skilled workers specializing in special construction works.']
            ],
            [
                'id' => 4, 'logo' => 'images/logo-vi.png', 'img' => 'images/hero/hero_banner_esg_safety.jpg',
                'region' => 'mien-bac', 'phone' => '(024) 3845 5962', 'email' => 'cogioi@company59.vn',
                'web' => 'https://company59.vn', 'addr' => 'Cụm Công nghiệp Từ Liêm, Hà Nội',
                'year' => 2008, 'sort' => 4,
                'vi' => ['name' => 'Xí Nghiệp Cơ Giới & Thiết Bị 59', 'intro' => 'Quản lý hệ thống máy móc, xe máy chuyên dùng hiện đại đáp ứng thi công quy mô lớn.'],
                'en' => ['name' => 'Machinery & Equipment Enterprise 59', 'intro' => 'Managing heavy machinery fleet for large-scale construction.']
            ],
        ];

        foreach ($members as $m) {
            Congtythanhvien::updateOrCreate(
                ['congtythanhvien_id' => $m['id']],
                [
                    'logo' => $m['logo'], 'image' => $m['img'], 'region' => $m['region'],
                    'phone' => $m['phone'], 'email' => $m['email'], 'website' => $m['web'],
                    'address' => $m['addr'], 'established_year' => $m['year'],
                    'sort_order' => $m['sort'], 'status' => 1
                ]
            );

            CongtythanhvienDescription::updateOrCreate(
                ['congtythanhvien_id' => $m['id'], 'language_id' => 1],
                ['name' => $m['vi']['name'], 'short_intro' => $m['vi']['intro'], 'description' => $m['vi']['intro']]
            );

            CongtythanhvienDescription::updateOrCreate(
                ['congtythanhvien_id' => $m['id'], 'language_id' => 2],
                ['name' => $m['en']['name'], 'short_intro' => $m['en']['intro'], 'description' => $m['en']['intro']]
            );
        }
    }
}
