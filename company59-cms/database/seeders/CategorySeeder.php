<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $cats = [
            [
                'id' => 1, 'slug' => 'dan-dung', 'module' => 'congtrinhxaydung', 'sort' => 1,
                'vi' => 'Sở chỉ huy & Công trình Dân dụng', 'en' => 'HQ & Civil Works'
            ],
            [
                'id' => 2, 'slug' => 'ha-tang', 'module' => 'congtrinhxaydung', 'sort' => 2,
                'vi' => 'Hạ tầng Kỹ thuật KCN', 'en' => 'Industrial Infrastructure'
            ],
            [
                'id' => 3, 'slug' => 'quoc-phong', 'module' => 'congtrinhxaydung', 'sort' => 3,
                'vi' => 'Công trình Quốc phòng Đặc biệt', 'en' => 'Special Defense Works'
            ],
            [
                'id' => 4, 'slug' => 'cong-nghiep', 'module' => 'congtrinhxaydung', 'sort' => 4,
                'vi' => 'Công trình Công nghiệp Hiện đại', 'en' => 'Modern Industrial Projects'
            ],
            [
                'id' => 5, 'slug' => 'tin-cong-ty', 'module' => 'news', 'sort' => 1,
                'vi' => 'Tin tức Công ty', 'en' => 'Company News'
            ],
            [
                'id' => 6, 'slug' => 'tin-tuc-chuyen-doi-so-2026', 'module' => 'news', 'sort' => 2,
                'vi' => 'Tin tức chuyển đổi số 2026', 'en' => 'Digital Transformation News 2026'
            ],
        ];

        Schema::disableForeignKeyConstraints();
        DB::table('category_description')->whereIn('category_id', [1, 2, 3, 4, 5, 6])->delete();
        DB::table('category')->whereIn('category_id', [1, 2, 3, 4, 5, 6])->delete();
        DB::table('category')->whereIn('slug', array_column($cats, 'slug'))->delete();
        Schema::enableForeignKeyConstraints();

        foreach ($cats as $c) {
            DB::table('category')->insert([
                'category_id' => $c['id'],
                'parent_id'   => 0,
                'module_type' => $c['module'],
                'slug'        => $c['slug'],
                'sort_order'  => $c['sort'],
                'status'      => 1,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            DB::table('category_description')->insert([
                'category_id' => $c['id'],
                'language_id' => 1,
                'name'        => $c['vi'],
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            DB::table('category_description')->insert([
                'category_id' => $c['id'],
                'language_id' => 2,
                'name'        => $c['en'],
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }
}
