<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use Tests\TestCase;

class FullSystemQATest extends TestCase
{
    protected function getAdminUser(): User
    {
        $user = User::where('username', 'admin')->first();
        if (!$user) {
            $user = User::create([
                'username'      => 'admin',
                'email'         => 'admin@company59.vn',
                'password'      => bcrypt('admin123'),
                'role'          => 'superadmin',
                'user_group_id' => 1,
                'status'        => 1,
            ]);
        } else {
            $user->update(['role' => 'superadmin', 'user_group_id' => 1, 'status' => 1]);
        }
        return $user;
    }



    /**
     * Test all public frontend canonical routes.
     */
    public function test_all_public_frontend_routes_render_cleanly()
    {
        $publicRoutes = [
            '/',
            '/gioi-thieu',
            '/lich-su-truyen-thong',
            '/ban-lanh-dao',
            '/bao-cao-nang-luc',
            '/nang-luc-thiet-bi',
            '/cong-trinh',
            '/cong-trinh?cat=dan-dung',
            '/cong-trinh?cat=ha-tang',
            '/cong-trinh?cat=quoc-phong',
            '/cong-trinh?cat=cong-nghiep',
            '/du-an-dau-tu',
            '/cong-ty-thanh-vien',
            '/tin-tuc',
            '/tin-tuc/cong-ty-59-to-chuc-hoi-thao-the-duc-the-thao-chao-mung-ngay-thanh-lap-quan-doi-nhan-dan-viet-nam-2212',
            '/tuyen-dung',
            '/lien-he',
            '/tim-kiem',
            '/sitemap.xml',
        ];

        foreach ($publicRoutes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }
    }

    /**
     * Test project category filtering tab responses and active states.
     */
    public function test_project_category_filters_and_counts()
    {
        $response = $this->get('/cong-trinh');
        $response->assertStatus(200);
        $response->assertSee('Tất Cả Công Trình');

        $categories = ['dan-dung', 'ha-tang', 'quoc-phong', 'cong-nghiep'];
        foreach ($categories as $slug) {
            $resp = $this->get('/cong-trinh?cat=' . $slug);
            $resp->assertStatus(200);
        }
    }

    /**
     * Test all admin CMS routes for authenticated admin.
     */
    public function test_all_admin_cms_routes_accessible_to_admin()
    {
        $admin = $this->getAdminUser();
        $sub = \App\Models\Congtythanhvien::first() ?? \App\Models\Congtythanhvien::create(['logo' => 'uploads/subsidiaries/sample.png', 'sort_order' => 1, 'status' => 1]);
        $leader = \App\Models\Leadership::first() ?? \App\Models\Leadership::create(['avatar' => 'uploads/leaders/sample.jpg', 'sort_order' => 1, 'status' => 1]);
        $cat = \App\Models\Category::first() ?? \App\Models\Category::create(['sort_order' => 1, 'status' => 1]);
        $proj = \App\Models\Congtrinhxaydung::first() ?? \App\Models\Congtrinhxaydung::create(['sort_order' => 1, 'status' => 1]);
        $inv = \App\Models\Duandautu::first() ?? \App\Models\Duandautu::create(['sort_order' => 1, 'status' => 1]);
        $news = \App\Models\News::first() ?? \App\Models\News::create(['category_id' => $cat->category_id, 'sort_order' => 1, 'status' => 1]);
        $history = \App\Models\HistoryTimeline::first() ?? \App\Models\HistoryTimeline::create(['year' => 2026, 'sort_order' => 1, 'status' => 1]);
        $job = \App\Models\Recruitment::first() ?? \App\Models\Recruitment::create(['quantity' => 1, 'status' => 1]);
        $award = \App\Models\Award::first() ?? \App\Models\Award::create(['year_awarded' => 2026, 'is_active' => 1]);
        $eq = \App\Models\Equipment::first() ?? \App\Models\Equipment::create(['quantity' => 1, 'status' => 1]);
        $slide = \App\Models\HeroSlide::first() ?? \App\Models\HeroSlide::create(['sort_order' => 1, 'status' => 1]);
        $video = \App\Models\Video::first() ?? \App\Models\Video::create(['sort_order' => 1, 'status' => 1]);
        $rep = \App\Models\CapacityReport::first() ?? \App\Models\CapacityReport::create(['file_path' => 'reports/sample.pdf', 'file_size' => '1MB', 'is_active' => 1]);

        $adminRoutes = [
            '/cpanellogin/dashboard',
            '/cpanellogin/categories',
            '/cpanellogin/categories/create',
            "/cpanellogin/categories/{$cat->category_id}/edit",
            '/cpanellogin/projects',
            '/cpanellogin/projects/create',
            "/cpanellogin/projects/{$proj->congtrinhxaydung_id}/edit",
            '/cpanellogin/investments',
            '/cpanellogin/investments/create',
            "/cpanellogin/investments/{$inv->duandautu_id}/edit",
            '/cpanellogin/news',
            '/cpanellogin/news/create',
            "/cpanellogin/news/{$news->news_id}/edit",
            '/cpanellogin/history',
            '/cpanellogin/history/create',
            "/cpanellogin/history/{$history->timeline_id}/edit",
            '/cpanellogin/recruitment',
            '/cpanellogin/recruitment/create',
            "/cpanellogin/recruitment/{$job->recruitment_id}/edit",
            '/cpanellogin/leadership',
            '/cpanellogin/leadership/create',
            "/cpanellogin/leadership/{$leader->leadership_id}/edit",
            '/cpanellogin/awards',
            '/cpanellogin/awards/create',
            "/cpanellogin/awards/{$award->id}/edit",
            '/cpanellogin/subsidiaries',
            '/cpanellogin/subsidiaries/create',
            "/cpanellogin/subsidiaries/{$sub->congtythanhvien_id}/edit",
            '/cpanellogin/equipment',
            '/cpanellogin/equipment/create',
            "/cpanellogin/equipment/{$eq->equipment_id}/edit",
            '/cpanellogin/hero-slides',
            '/cpanellogin/hero-slides/create',
            "/cpanellogin/hero-slides/{$slide->hero_slide_id}/edit",
            '/cpanellogin/videos',
            '/cpanellogin/videos/create',
            "/cpanellogin/videos/{$video->video_id}/edit",
            '/cpanellogin/capacity-reports',
            '/cpanellogin/capacity-reports/create',
            "/cpanellogin/capacity-reports/{$rep->report_id}/edit",
            '/cpanellogin/settings',
            '/cpanellogin/gioithieu',
            '/cpanellogin/copyright',
            '/cpanellogin/media',
            '/cpanellogin/redirects',
            '/cpanellogin/menu',
            '/cpanellogin/url-alias',
            '/cpanellogin/contact',
            '/cpanellogin/formtuyendung',
            '/cpanellogin/homepage-sections',
            '/cpanellogin/users',
            '/cpanellogin/audit-logs',
        ];

        foreach ($adminRoutes as $route) {
            $response = $this->actingAs($admin)->get($route);
            $this->assertEquals(200, $response->getStatusCode(), "Failed on route: {$route} with body: " . substr($response->getContent(), 0, 300));
        }
    }

    /**
     * Test global validation error banner and bilingual error messages on History creation.
     */
    public function test_admin_validation_error_banner_and_messages()
    {
        $admin = $this->getAdminUser();

        // Submit empty history form
        $response = $this->actingAs($admin)->post('/cpanellogin/history', [
            'year' => 2026,
            'vi_title' => '',
            'en_title' => '',
        ]);

        $response->assertSessionHasErrors(['vi_title', 'en_title']);
        $errors = session('errors')->all();
        $this->assertContains('Vui lòng nhập tiêu đề sự kiện tiếng Việt.', $errors);
        $this->assertContains('Vui lòng nhập tiêu đề sự kiện tiếng Anh (English Event Title) để đảm bảo tính song ngữ.', $errors);
    }

    /**
     * Test Project creation validation error messages.
     */
    public function test_project_validation_error_messages()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->post('/cpanellogin/projects', [
            'category_id' => '',
            'image' => '',
            'vi_name' => '',
            'en_name' => '',
        ]);

        $response->assertSessionHasErrors(['category_id', 'image', 'vi_name', 'en_name']);
        $errors = session('errors')->all();
        $this->assertContains('Vui lòng chọn danh mục công trình xây dựng.', $errors);
        $this->assertContains('Vui lòng tải lên ảnh đại diện công trình.', $errors);
        $this->assertContains('Vui lòng nhập tên công trình (Tiếng Việt).', $errors);
        $this->assertContains('Vui lòng nhập tên công trình tiếng Anh (English Name) để đảm bảo tính song ngữ.', $errors);
    }
}
