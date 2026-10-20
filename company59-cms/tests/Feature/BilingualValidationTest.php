<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\HistoryTimeline;
use App\Models\News;
use App\Models\Congtrinhxaydung;
use App\Models\Duandautu;
use App\Models\Recruitment;
use App\Models\Leadership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BilingualValidationTest extends TestCase
{
    protected function getAdminUser(): User
    {
        $user = User::where('username', 'admin')->first();
        if (!$user) {
            $user = User::create([
                'username'  => 'admin',
                'email'     => 'admin@company59.vn',
                'password'  => bcrypt('admin123'),
                'user_group_id' => 1,
                'status'    => 1,
            ]);
        }
        return $user;
    }

    public function test_history_creation_fails_validation_when_english_title_is_missing()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)
            ->post('/cpanellogin/history', [
                'year' => 2026,
                'vi_title' => 'Sự kiện kỷ niệm',
                'vi_description' => 'Mô tả sự kiện tiếng Việt',
                'en_title' => '', // Missing English title
                'en_description' => '',
            ]);

        $response->assertSessionHasErrors(['en_title']);
        $this->assertDatabaseMissing('history_timeline_description', [
            'title' => 'Sự kiện kỷ niệm',
        ]);
    }

    public function test_news_creation_fails_validation_when_english_name_is_missing()
    {
        $admin = $this->getAdminUser();
        $cat = Category::first();

        $response = $this->actingAs($admin)
            ->post('/cpanellogin/news', [
                'category_id' => $cat ? $cat->category_id : 1,
                'image' => 'data/news/sample.jpg',
                'vi_name' => 'Tin tức nội bộ mới',
                'vi_intro' => 'Tóm tắt tin tức',
                'vi_description' => 'Chi tiết tin tức',
                'en_name' => '', // Missing English name
                'en_intro' => '',
                'en_description' => '',
            ]);

        $response->assertSessionHasErrors(['en_name']);
    }

    public function test_project_creation_fails_validation_when_english_name_is_missing()
    {
        $admin = $this->getAdminUser();
        $cat = Category::first();

        $response = $this->actingAs($admin)
            ->post('/cpanellogin/projects', [
                'category_id' => $cat ? $cat->category_id : 1,
                'image' => 'data/projects/sample.jpg',
                'vi_name' => 'Công trình Trụ sở Bộ Quốc Phòng',
                'vi_intro' => 'Tóm tắt công trình',
                'en_name' => '', // Missing English name
            ]);

        $response->assertSessionHasErrors(['en_name']);
    }

    public function test_investment_creation_fails_validation_when_english_name_is_missing()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)
            ->post('/cpanellogin/investments', [
                'image' => 'data/investments/sample.jpg',
                'vi_name' => 'Khu đô thị sinh thái 59',
                'en_name' => '', // Missing English name
            ]);

        $response->assertSessionHasErrors(['en_name']);
    }

    public function test_recruitment_creation_fails_validation_when_english_title_is_missing()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)
            ->post('/cpanellogin/recruitment', [
                'quantity' => 2,
                'vi_title' => 'Chỉ huy trưởng công trình',
                'en_title' => '', // Missing English title
            ]);

        $response->assertSessionHasErrors(['en_title']);
    }

    public function test_history_creation_succeeds_when_english_fields_are_provided()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)
            ->post('/cpanellogin/history', [
                'year' => 2026,
                'vi_title' => 'Cột mốc mới 2026',
                'vi_description' => 'Mô tả kỷ niệm 2026',
                'en_title' => 'New Milestone 2026',
                'en_description' => 'Description of 2026 milestone',
            ]);

        $response->assertRedirect('/cpanellogin/history');
        $this->assertDatabaseHas('history_timeline_description', [
            'title' => 'New Milestone 2026',
            'language_id' => 2,
        ]);
    }
}
