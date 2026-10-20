<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        Language::updateOrCreate(
            ['language_id' => 1],
            [
                'name' => 'Tiếng Việt',
                'code' => 'vi',
                'locale' => 'vi-VN',
                'image' => 'images/flags/vn.png',
                'directory' => 'vietnamese',
                'sort_order' => 1,
                'status' => 1,
            ]
        );

        Language::updateOrCreate(
            ['language_id' => 2],
            [
                'name' => 'English',
                'code' => 'en',
                'locale' => 'en-US',
                'image' => 'images/flags/gb.png',
                'directory' => 'english',
                'sort_order' => 2,
                'status' => 1,
            ]
        );
    }
}
