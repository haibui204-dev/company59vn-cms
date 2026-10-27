<?php

namespace Database\Seeders;

use App\Models\Copyright;
use App\Models\CopyrightDescription;
use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\GuardsDemoContent;

class CopyrightSeeder extends Seeder
{
    use GuardsDemoContent;

    public function run(): void
    {
        $this->guardDemoContent();

        $c = Copyright::updateOrCreate(
            ['copyright_id' => 1],
            ['sort_order' => 1, 'status' => 1]
        );

        CopyrightDescription::updateOrCreate(
            ['copyright_id' => 1, 'language_id' => 1],
            [
                'name' => 'Thông tin Bản quyền & Chân trang',
                'description' => 'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG<br>An toàn - Hiệu quả - Từng bước phát triển vững chắc. Đơn vị thi công uy tín cho các công trình quốc phòng và dân dụng cấp quốc gia, tuân thủ ISO 9001, ISO 45001 & ESG môi trường.'
            ]
        );

        CopyrightDescription::updateOrCreate(
            ['copyright_id' => 1, 'language_id' => 2],
            [
                'name' => 'Copyright & Footer Information',
                'description' => 'COMPANY 59 ONE MEMBER LIMITED LIABILITY COMPANY - MINISTRY OF NATIONAL DEFENCE<br>Safety - Efficiency - Steady Development. Prestigious construction contractor for national defense and civil projects complying with ISO 9001, ISO 45001 & ESG.'
            ]
        );
    }
}
