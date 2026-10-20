<?php

namespace Tests\Feature;

use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCmsCompositeKeyTest extends TestCase
{
    public function test_project_update_does_not_trigger_where_id_is_null_error(): void
    {
        $admin = User::first();
        if (!$admin) {
            $admin = User::create([
                'username' => 'admin_test_composite',
                'password' => Hash::make('password123'),
                'fullname' => 'Admin Test',
                'role'     => 'superadmin',
                'status'   => 1
            ]);
        }

        $category = \App\Models\Category::where('module_type', 'congtrinhxaydung')->first();
        if (!$category) {
            $category = \App\Models\Category::create([
                'slug'        => 'du-an-cong-trinh-test',
                'module_type' => 'congtrinhxaydung',
                'sort_order'  => 1,
                'status'      => 1
            ]);
        }

        $project = Congtrinhxaydung::first();
        if (!$project) {
            $project = Congtrinhxaydung::create([
                'category_id' => $category->category_id,
                'image'       => 'images/test.jpg',
                'status'      => 1
            ]);
        }

        DB::enableQueryLog();

        $response = $this->actingAs($admin)->put("/cpanellogin/projects/{$project->congtrinhxaydung_id}", [
            'category_id' => $category->category_id,
            'image'       => $project->image,
            'vi_name'     => 'Cong Trinh Test Update 2026',
            'vi_intro'    => 'Intro test cong trinh cap nhat',
            'en_name'     => 'Project Test Update 2026',
            'en_intro'    => 'English intro test'
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $queries = DB::getQueryLog();
        $hasWhereIdIsNull = false;
        foreach ($queries as $q) {
            if (str_contains(strtolower($q['query']), 'where "id" is null') || str_contains(strtolower($q['query']), 'where `id` is null')) {
                $hasWhereIdIsNull = true;
                break;
            }
        }

        $this->assertFalse($hasWhereIdIsNull, 'Query should never contain WHERE id IS NULL on composite key descriptions');

        $descVi = CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->where('language_id', 1)->first();
        $this->assertNotNull($descVi);
        $this->assertEquals('Cong Trinh Test Update 2026', $descVi->name);
    }
}
