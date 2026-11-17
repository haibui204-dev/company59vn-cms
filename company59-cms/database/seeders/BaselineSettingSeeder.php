<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Owner-supplied company settings that are safe in every environment.
 *
 * Values mirror the live production sync (company name, contact details and
 * the localised logo assets under storage/production_sync). It is insert-only:
 * demo or operator-entered values are never overwritten, and no analytics id
 * or legacy company59.vn/pictures URL is written.
 */
class BaselineSettingSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $settings = [
            ['group' => 'config', 'key' => 'config_name', 'value' => 'TỔNG CÔNG TY 59 - BỘ QUỐC PHÒNG'],
            ['group' => 'header', 'key' => 'config_logo', 'value' => 'storage/production_sync/c59-logo-vi-fc0ca1c4fac1e86e.png'],
            ['group' => 'header', 'key' => 'config_logo_en', 'value' => 'storage/production_sync/c59-logo-en-5a2d4a7ab422e42c.png'],
            ['group' => 'header', 'key' => 'config_logo_min', 'value' => 'storage/production_sync/c59-logo-vi-min-a013a671b0b23570.png'],
            ['group' => 'header', 'key' => 'config_logo_en_min', 'value' => 'storage/production_sync/c59-logo-en-min-db67d9e049dde752.png'],
            ['group' => 'contact', 'key' => 'config_email', 'value' => 'info@company59.vn'],
            ['group' => 'contact', 'key' => 'config_hotline', 'value' => '(024) 3845 5959 - 0988 595 959'],
            ['group' => 'contact', 'key' => 'config_fax', 'value' => '(024) 3845 5960'],
            ['group' => 'contact', 'key' => 'config_address', 'value' => 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội'],
            ['group' => 'contact', 'key' => 'config_address_en', 'value' => 'No. 59, Ly Nam De St, Cua Dong Ward, Hoan Kiem Dist, Hanoi'],
            ['group' => 'contact', 'key' => 'config_website', 'value' => 'https://company59.vn'],
        ];

        foreach ($settings as $setting) {
            $exists = DB::table('setting')->where('key', $setting['key'])->exists();

            if ($exists) {
                continue;
            }

            DB::table('setting')->insert($setting + [
                'serialized' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
