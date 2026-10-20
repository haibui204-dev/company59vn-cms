<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\Duandautu;
use App\Models\Equipment;
use App\Models\HistoryTimeline;
use App\Models\Leadership;
use App\Models\News;
use App\Models\Recruitment;
use App\Models\User;
use Tests\TestCase;

class FormRequestAndSearchApiTest extends TestCase
{
    protected function getAdminUser(): User
    {
        $user = User::where('username', 'admin')->first();
        if (!$user) {
            $user = User::create([
                'username'      => 'admin',
                'email'         => 'admin@company59.vn',
                'password'      => bcrypt('admin123'),
                'user_group_id' => 1,
                'status'        => 1,
            ]);
        }
        return $user;
    }

    /**
     * Test Search API with valid query.
     */
    public function test_search_api_returns_structured_results()
    {
        $response = $this->getJson('/api/v1/search?q=59');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'query',
                'total_hits',
                'projects',
                'news',
                'careers',
            ],
            'meta' => [
                'timestamp',
                'version',
            ],
            'error',
        ]);
        $this->assertTrue($response->json('success'));
    }

    /**
     * Test Search API with empty query.
     */
    public function test_search_api_handles_empty_query_gracefully()
    {
        $response = $this->getJson('/api/v1/search');

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
        $this->assertEquals(0, $response->json('data.total_hits'));
    }

    /**
     * Test Investment FormRequest validation in CMS.
     */
    public function test_investment_form_request_validates_and_creates_record()
    {
        $admin = $this->getAdminUser();

        // Missing English name -> validation error
        $respInvalid = $this->actingAs($admin)->post('/cpanellogin/investments', [
            'image'   => 'pictures/test-inv.jpg',
            'vi_name' => 'Dự án đầu tư thử nghiệm',
            'en_name' => '',
        ]);
        $respInvalid->assertSessionHasErrors('en_name');

        // Valid data -> success
        $respValid = $this->actingAs($admin)->post('/cpanellogin/investments', [
            'image'          => 'pictures/test-inv.jpg',
            'vi_name'        => 'Dự án đầu tư thử nghiệm 2026',
            'en_name'        => 'Test Investment Project 2026',
            'total_capital'  => '500 tỷ VNĐ',
            'location'       => 'Hà Nội',
            'project_status' => 'Đang triển khai',
        ]);
        $respValid->assertRedirect(route('admin.investments.index'));
        $this->assertDatabaseHas('duandautu_description', [
            'name' => 'Dự án đầu tư thử nghiệm 2026',
        ]);
    }

    /**
     * Test Recruitment FormRequest validation in CMS.
     */
    public function test_recruitment_form_request_validates_and_creates_record()
    {
        $admin = $this->getAdminUser();

        // Missing English title -> validation error
        $respInvalid = $this->actingAs($admin)->post('/cpanellogin/recruitment', [
            'vi_title' => 'Kỹ sư trắc địa công trình',
            'en_title' => '',
            'quantity' => 2,
        ]);
        $respInvalid->assertSessionHasErrors('en_title');

        // Valid data -> success
        $respValid = $this->actingAs($admin)->post('/cpanellogin/recruitment', [
            'vi_title'      => 'Kỹ sư trắc địa công trình 2026',
            'en_title'      => 'Construction Geodetic Engineer 2026',
            'quantity'      => 3,
            'salary_range'  => '18 - 25 triệu',
            'work_location' => 'Hà Nội',
        ]);
        $respValid->assertRedirect(route('admin.recruitment.index'));
        $this->assertDatabaseHas('recruitment_description', [
            'title' => 'Kỹ sư trắc địa công trình 2026',
        ]);
    }

    /**
     * Test Equipment FormRequest validation in CMS.
     */
    public function test_equipment_form_request_validates_and_creates_record()
    {
        $admin = $this->getAdminUser();

        $respValid = $this->actingAs($admin)->post('/cpanellogin/equipment', [
            'image'    => 'pictures/equipment-crane.jpg',
            'vi_name'  => 'Cần cẩu tháp Potain 25 tấn',
            'en_name'  => 'Potain Tower Crane 25 Tons',
            'category' => 'Cẩu tháp & Thiết bị nâng',
            'quantity' => 2,
        ]);
        $respValid->assertRedirect(route('admin.equipment.index'));
        $this->assertDatabaseHas('equipment_description', [
            'name' => 'Cần cẩu tháp Potain 25 tấn',
        ]);
        \App\Models\Equipment::where('equipment_id', '>', 8)->delete();
        \App\Models\EquipmentDescription::where('equipment_id', '>', 8)->delete();
    }

    /**
     * Test Leadership FormRequest validation in CMS.
     */
    public function test_leadership_form_request_validates_and_creates_record()
    {
        $admin = $this->getAdminUser();

        $respValid = $this->actingAs($admin)->post('/cpanellogin/leadership', [
            'avatar'        => 'pictures/leader-sample.jpg',
            'vi_name'       => 'Đại tá Trần Văn Thắng',
            'en_name'       => 'Colonel Tran Van Thang',
            'vi_role'       => 'Phó Tổng Giám Đốc',
            'en_role'       => 'Deputy General Director',
            'military_rank' => 'Đại tá',
        ]);
        $respValid->assertRedirect(route('admin.leadership.index'));
        $this->assertDatabaseHas('leadership_description', [
            'name' => 'Đại tá Trần Văn Thắng',
        ]);
    }

    /**
     * Test Category FormRequest validation in CMS.
     */
    public function test_category_form_request_validates_and_creates_record()
    {
        $admin = $this->getAdminUser();

        $respValid = $this->actingAs($admin)->post('/cpanellogin/categories', [
            'module_type' => 'news',
            'vi_name'     => 'Tin tức chuyển đổi số 2026',
            'en_name'     => 'Digital Transformation News 2026',
            'slug'        => 'tin-tuc-chuyen-doi-so-2026',
        ]);
        $respValid->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('category', [
            'slug' => 'tin-tuc-chuyen-doi-so-2026',
        ]);
    }
}
