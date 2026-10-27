<?php

namespace Database\Seeders;

use App\Models\CapacityReport;
use App\Models\CapacityReportDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class CapacityReportSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $reports = [
            [
                'id' => 1, 'pdf' => 'pdf/ho-so-nang-luc-2026.pdf', 'size' => '18.5 MB', 'ver' => 'v2026.1', 'downloads' => 1420, 'sort' => 1,
                'vi' => ['title' => 'Báo Cáo Số Liệu Năng Lực & Hồ Sơ Công Ty 59 (Năm 2026)', 'desc' => 'Tài liệu năng lực thi công, báo cáo tài chính kiểm toán và chứng nhận ISO 9001/45001.'],
                'en' => ['title' => 'Company Profile & Technical Capacity Report (2026)', 'desc' => 'Audited financial reports, engineering capacity and ISO 9001/45001 certificates.']
            ],
            [
                'id' => 2, 'pdf' => 'pdf/chung-nhan-iso-hse-2026.pdf', 'size' => '8.2 MB', 'ver' => 'v2026.1', 'downloads' => 890, 'sort' => 2,
                'vi' => ['title' => 'Bộ Chứng Nhận Tiêu Chuẩn ISO 9001, ISO 45001 & ESG 2026', 'desc' => 'Chứng chỉ kiểm định quản lý chất lượng và an toàn lao động tiêu chuẩn BQP.'],
                'en' => ['title' => 'ISO 9001, ISO 45001 & ESG Certification Portfolio 2026', 'desc' => 'Quality management & occupational safety certificates.']
            ],
        ];

        foreach ($reports as $r) {
            CapacityReport::updateOrCreate(
                ['report_id' => $r['id']],
                [
                    'file_pdf' => $r['pdf'], 'file_size' => $r['size'], 'file_version' => $r['ver'],
                    'download_count' => $r['downloads'], 'sort_order' => $r['sort'], 'status' => 1
                ]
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
    }
}
