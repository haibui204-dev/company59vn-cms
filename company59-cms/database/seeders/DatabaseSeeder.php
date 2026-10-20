<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LanguageSeeder::class,
            UserSeeder::class,
            ...(app()->environment('production') ? [] : [DemoUserSeeder::class]),
            SettingSeeder::class,
            LangSeeder::class,
            MenuSeeder::class,
            HeroSlideSeeder::class,
            VideoSeeder::class,
            CopyrightSeeder::class,
            CategorySeeder::class,
            GioithieuSeeder::class,
            LeadershipSeeder::class,
            EquipmentSeeder::class,
            HistoryTimelineSeeder::class,
            CapacityReportSeeder::class,
            CongtythanhvienSeeder::class,
            CongtrinhxaydungSeeder::class,
            DuandautuSeeder::class,
            NewsSeeder::class,
            RecruitmentSeeder::class,
            AwardSeeder::class,
            DemoDataEnrichmentSeeder::class,
        ]);
    }
}
