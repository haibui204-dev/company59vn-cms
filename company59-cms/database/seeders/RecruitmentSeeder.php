<?php

namespace Database\Seeders;

use App\Models\Recruitment;
use App\Models\RecruitmentDescription;
use App\Models\RecruitmentForm;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class RecruitmentSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $jobs = [
            [
                'id' => 1, 'deadline' => '2026-12-31', 'qty' => 5, 'salary' => '18 - 25 Triệu VNĐ',
                'location' => 'Hà Nội & Các công trường', 'sort' => 1,
                'vi' => ['title' => 'Kỹ sư Xây dựng Dân dụng & Công nghiệp', 'dept' => 'Phòng Kỹ thuật - Thi công', 'req' => 'Tốt nghiệp Đại học Xây dựng / Kiến trúc, 3+ năm kinh nghiệm quản lý công trường.'],
                'en' => ['title' => 'Civil & Industrial Construction Engineer', 'dept' => 'Engineering & Construction Division', 'req' => 'University degree in Civil Engineering, 3+ years experience.']
            ],
            [
                'id' => 2, 'deadline' => '2026-12-31', 'qty' => 3, 'salary' => '15 - 22 Triệu VNĐ',
                'location' => 'Hà Nội', 'sort' => 2,
                'vi' => ['title' => 'Kỹ sư Cầu đường & Hạ tầng Kỹ thuật', 'dept' => 'Phòng Hạ tầng', 'req' => 'Tốt nghiệp Đại học GTVT / Xây dựng, Am hiểu quy chuẩn thiết kế đường & thoát nước.'],
                'en' => ['title' => 'Infrastructure & Highway Engineer', 'dept' => 'Infrastructure Division', 'req' => 'Degree in Highway/Infrastructure Engineering.']
            ],
            [
                'id' => 3, 'deadline' => '2026-12-31', 'qty' => 2, 'salary' => '15 - 20 Triệu VNĐ',
                'location' => 'Hà Nội', 'sort' => 3,
                'vi' => ['title' => 'Chuyên viên An toàn Lao động HSE (ISO 45001)', 'dept' => 'Phòng Quản lý An toàn HSE', 'req' => 'Có chứng chỉ Giám sát An toàn Lao động, am hiểu tiêu chuẩn ISO 45001.'],
                'en' => ['title' => 'HSE Safety Specialist (ISO 45001)', 'dept' => 'HSE Safety Management Division', 'req' => 'Safety supervision certificate, ISO 45001 knowledge.']
            ],
        ];

        foreach ($jobs as $j) {
            Recruitment::updateOrCreate(
                ['recruitment_id' => $j['id']],
                [
                    'deadline' => $j['deadline'], 'quantity' => $j['qty'],
                    'salary_range' => $j['salary'], 'work_location' => $j['location'],
                    'sort_order' => $j['sort'], 'status' => 1
                ]
            );

            RecruitmentDescription::updateOrCreate(
                ['recruitment_id' => $j['id'], 'language_id' => 1],
                ['title' => $j['vi']['title'], 'department' => $j['vi']['dept'], 'requirements' => $j['vi']['req'], 'description' => $j['vi']['req']]
            );

            RecruitmentDescription::updateOrCreate(
                ['recruitment_id' => $j['id'], 'language_id' => 2],
                ['title' => $j['en']['title'], 'department' => $j['en']['dept'], 'requirements' => $j['en']['req'], 'description' => $j['en']['req']]
            );
        }

        // Form templates
        RecruitmentForm::updateOrCreate(
            ['recruitment_form_id' => 1],
            ['recruitment_id' => 1, 'file' => 'pdf/mau-don-ung-tuyen-59.pdf', 'title' => 'Mẫu Đơn Đăng Ký Ứng Tuyển Công Ty 59 (PDF)', 'title1' => 'Company 59 Job Application Form (PDF)', 'stt' => 1]
        );
    }
}
