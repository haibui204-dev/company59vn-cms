<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryDescription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function getAdminUser()
    {
        return User::updateOrCreate(
            ['username' => 'admin_test_cat'],
            [
                'user_group_id' => 1,
                'email' => 'admin_test_cat@company59.vn',
                'password' => bcrypt('admin123'),
                'fullname' => 'Admin Tester',
                'role' => 'superadmin',
                'status' => 1,
            ]
        );
    }

    public function test_category_index_renders_for_authenticated_admin(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/cpanellogin/categories');
        $response->assertStatus(200);
        $response->assertSee('Danh Sách Danh Mục');
        $response->assertSee('Thêm Danh Mục Mới');
    }

    public function test_category_filtering_by_module_type(): void
    {
        $admin = $this->getAdminUser();
        $uid = uniqid();

        // Create test categories
        $catNews = Category::create([
            'parent_id' => 0,
            'module_type' => 'news',
            'slug' => 'news-' . $uid,
            'sort_order' => 10,
            'status' => 1,
        ]);
        CategoryDescription::create(['category_id' => $catNews->category_id, 'language_id' => 1, 'name' => 'Tin Tức Lọc ' . $uid]);

        $catProject = Category::create([
            'parent_id' => 0,
            'module_type' => 'congtrinhxaydung',
            'slug' => 'proj-' . $uid,
            'sort_order' => 11,
            'status' => 1,
        ]);
        CategoryDescription::create(['category_id' => $catProject->category_id, 'language_id' => 1, 'name' => 'Công Trình Lọc ' . $uid]);

        // Filter news
        $resNews = $this->actingAs($admin)->get('/cpanellogin/categories?module=news');
        $resNews->assertStatus(200);
        $resNews->assertSee('Tin Tức Lọc ' . $uid);

        // Filter project
        $resProj = $this->actingAs($admin)->get('/cpanellogin/categories?module=congtrinhxaydung');
        $resProj->assertStatus(200);
        $resProj->assertSee('Công Trình Lọc ' . $uid);
    }

    public function test_create_category_via_cms(): void
    {
        $admin = $this->getAdminUser();
        $uid = uniqid();
        $slug = 'bien-dao-' . $uid;

        $response = $this->actingAs($admin)->post('/cpanellogin/categories', [
            'module_type' => 'congtrinhxaydung',
            'vi_name' => 'Công Trình Biển Đảo ' . $uid,
            'en_name' => 'Maritime Islands Works ' . $uid,
            'slug' => $slug,
            'sort_order' => 9,
            'status' => '1',
            'vi_description' => 'Mô tả công trình biển đảo',
            'en_description' => 'Maritime works description',
        ]);

        $response->assertRedirect('/cpanellogin/categories');
        $this->assertDatabaseHas('category', ['slug' => $slug, 'module_type' => 'congtrinhxaydung']);
        $this->assertDatabaseHas('category_description', ['name' => 'Công Trình Biển Đảo ' . $uid, 'language_id' => 1]);
        $this->assertDatabaseHas('category_description', ['name' => 'Maritime Islands Works ' . $uid, 'language_id' => 2]);
    }

    public function test_update_category_via_cms(): void
    {
        $admin = $this->getAdminUser();
        $uid = uniqid();

        $cat = Category::create([
            'parent_id' => 0,
            'module_type' => 'news',
            'slug' => 'cat-orig-' . $uid,
            'sort_order' => 1,
            'status' => 1,
        ]);
        CategoryDescription::create(['category_id' => $cat->category_id, 'language_id' => 1, 'name' => 'Tên Ban Đầu ' . $uid]);

        $updatedSlug = 'cat-updated-' . $uid;
        $response = $this->actingAs($admin)->put("/cpanellogin/categories/{$cat->category_id}", [
            'module_type' => 'news',
            'vi_name' => 'Tên Đã Cập Nhật ' . $uid,
            'en_name' => 'Updated Name EN ' . $uid,
            'slug' => $updatedSlug,
            'sort_order' => 5,
            'status' => '1',
        ]);

        $response->assertRedirect('/cpanellogin/categories');
        $this->assertDatabaseHas('category', ['category_id' => $cat->category_id, 'slug' => $updatedSlug, 'sort_order' => 5]);
        $this->assertDatabaseHas('category_description', ['category_id' => $cat->category_id, 'name' => 'Tên Đã Cập Nhật ' . $uid, 'language_id' => 1]);
    }

    public function test_delete_category_via_cms(): void
    {
        $admin = $this->getAdminUser();
        $uid = uniqid();

        $cat = Category::create([
            'parent_id' => 0,
            'module_type' => 'news',
            'slug' => 'cat-del-' . $uid,
            'sort_order' => 1,
            'status' => 1,
        ]);
        CategoryDescription::create(['category_id' => $cat->category_id, 'language_id' => 1, 'name' => 'Xóa Tôi ' . $uid]);

        $response = $this->actingAs($admin)->delete("/cpanellogin/categories/{$cat->category_id}");
        $response->assertStatus(302);

        $this->assertDatabaseMissing('category', ['category_id' => $cat->category_id]);
        $this->assertDatabaseMissing('category_description', ['category_id' => $cat->category_id]);
    }
}
