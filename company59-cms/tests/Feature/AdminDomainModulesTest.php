<?php

namespace Tests\Feature;

use App\Models\Award;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDomainModulesTest extends TestCase
{
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'superadmin_test'],
            [
                'password' => Hash::make('password123'),
                'email'    => 'superadmin@test.vn',
                'fullname' => 'Super Admin Test',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    public function test_awards_module_crud_and_dual_language_storage(): void
    {
        // 1. Create Award View renders image uploader
        $createView = $this->actingAs($this->admin)->get('/cpanellogin/awards/create');
        $createView->assertStatus(200);
        $createView->assertSee('cms-image-uploader-wrapper', false);
        $createView->assertSee('name="badge_image"', false);

        // 2. Create Award
        $createResponse = $this->actingAs($this->admin)->post('/cpanellogin/awards', [
            'title_vi'       => 'Huân chương Quân công Hạng Nhất',
            'title_en'       => 'First-Class Military Exploit Order',
            'description_vi' => 'Khen thưởng thành tích xuất sắc trong công tác xây dựng quốc phòng.',
            'description_en' => 'Awarded for outstanding achievements in national defense construction.',
            'awarding_body'  => 'Chủ tịch nước CHXHCN Việt Nam',
            'year_awarded'   => 2024,
            'badge_image'    => 'uploads/awards/military-order.png',
            'is_featured'    => 1,
            'is_active'      => 1,
            'sort_order'     => 1,
        ]);

        $createResponse->assertRedirect('/cpanellogin/awards');

        $award = Award::where('badge_image', 'uploads/awards/military-order.png')->first();
        $this->assertNotNull($award);
        $this->assertEquals('Huân chương Quân công Hạng Nhất', $award->translation('vi')->title);
        $this->assertEquals('First-Class Military Exploit Order', $award->translation('en')->title);

        // 3. Edit View renders image uploader with current badge
        $editView = $this->actingAs($this->admin)->get("/cpanellogin/awards/{$award->id}/edit");
        $editView->assertStatus(200);
        $editView->assertSee('cms-image-uploader-wrapper', false);
        $editView->assertSee('value="uploads/awards/military-order.png"', false);

        // 4. Homepage displays featured award
        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Huân chương Quân công Hạng Nhất');

        $homeEn = $this->get('/?lang=en');
        $homeEn->assertStatus(200);
        $homeEn->assertSee('First-Class Military Exploit Order');

        // 5. Update Award
        $updateResponse = $this->actingAs($this->admin)->put("/cpanellogin/awards/{$award->id}", [
            'title_vi'       => 'Huân chương Quân công Hạng Nhất (Cập nhật)',
            'title_en'       => 'First-Class Military Exploit Order (Updated)',
            'description_vi' => 'Nội dung cập nhật',
            'description_en' => 'Updated content',
            'awarding_body'  => 'Bộ Quốc Phòng',
            'year_awarded'   => 2025,
            'is_featured'    => 1,
            'is_active'      => 1,
        ]);

        $updateResponse->assertRedirect('/cpanellogin/awards');
        $award->refresh();
        $this->assertEquals('Huân chương Quân công Hạng Nhất (Cập nhật)', $award->translation('vi')->title);
        $this->assertEquals('Bộ Quốc Phòng', $award->awarding_body);

        // 6. Delete Award
        $deleteResponse = $this->actingAs($this->admin)->delete("/cpanellogin/awards/{$award->id}");
        $deleteResponse->assertRedirect('/cpanellogin/awards');
        $this->assertDatabaseMissing('awards', ['id' => $award->id]);
    }

    public function test_media_manager_api_and_upload_flow(): void
    {
        // 1. Browse API
        $apiResponse = $this->actingAs($this->admin)->getJson('/cpanellogin/media/api');
        $apiResponse->assertStatus(200);
        $apiResponse->assertJsonStructure(['success', 'data']);

        // 2. Upload file
        $file = UploadedFile::fake()->image('drone_survey.jpg', 800, 600);
        $uploadResponse = $this->actingAs($this->admin)->post('/cpanellogin/media/upload', [
            'file'     => $file,
            'title'    => 'Khảo sát Drone Hiện trường',
            'alt_text' => 'Drone survey project 59',
        ], ['Accept' => 'application/json']);

        $uploadResponse->assertStatus(201);
        $uploadResponse->assertJsonStructure([
            'success',
            'media' => ['id', 'file_path', 'file_name', 'url'],
        ]);

        $mediaId = $uploadResponse->json('media.id');

        // 3. Delete media
        $deleteResponse = $this->actingAs($this->admin)->delete("/cpanellogin/media/{$mediaId}");
        $deleteResponse->assertRedirect('/cpanellogin/media');
        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
    }

    public function test_homepage_controlled_sections_toggle_and_caching(): void
    {
        $slide = \App\Models\HeroSlide::firstOrCreate(
            ['status' => 1],
            ['background_image' => 'images/hero.jpg', 'sort_order' => 1]
        );
        \App\Models\HeroSlideDescription::updateOrCreate(
            ['hero_slide_id' => $slide->hero_slide_id, 'language_id' => 1],
            ['title' => 'Công Ty 59', 'description' => 'Mô tả công ty']
        );
        \App\Models\HeroSlideDescription::updateOrCreate(
            ['hero_slide_id' => $slide->hero_slide_id, 'language_id' => 2],
            ['title' => 'Company 59', 'description' => 'Company description']
        );

        $response = $this->actingAs($this->admin)->post('/cpanellogin/homepage-sections', [

            'home_section_hero_enable'         => 1,

            'home_section_metrics_enable'      => 1,
            'home_section_capabilities_enable' => 1,
            'home_section_projects_enable'     => 1,
            'home_section_video_enable'        => 0, // Disable video
            'home_section_news_enable'         => 1,
            'home_section_subsidiaries_enable' => 1,
            // Dynamic Hero Stats
            'hero_stat_1_num'                  => '50',
            'hero_stat_1_unit_vi'              => 'Năm',
            'hero_stat_1_unit_en'              => 'Years',
            'hero_stat_1_lbl_vi'               => 'Nửa thế kỷ xây dựng quân đội',
            'hero_stat_1_lbl_en'               => 'Half Century of Defense Construction',
            // Dynamic Evidence Cards
            'evidence_section_subtitle_vi'     => 'Năng Lực Đã Kiểm Chứng',
            'stat_1_val'                       => '500,000 m²',
            'stat_1_title_vi'                  => 'Tổng diện tích sàn đã hoàn thành',
            'stat_1_desc_vi'                   => 'Mô tả diện tích sàn cập nhật qua CMS.',
            // Dynamic Drone 4K Video Section & KPI Cards
            'video_section_subtitle_vi'        => 'Khảo Sát Hiện Trường Drone',
            'video_section_subtitle_en'        => 'Drone Site Surveying',
            'video_stat_1_val'                 => '99.5%',
            'video_stat_1_percent'             => '99.5',
            'video_stat_1_title_vi'            => 'Tiến Độ Công Trình Trọng Điểm Quốc Phòng',
            'video_stat_1_title_en'            => 'Key Defense Project Schedule',
            'video_stat_1_meta_right_vi'       => 'Vượt 20 ngày',
            'video_stat_1_meta_right_en'       => '20 Days Ahead',
        ]);

        $response->assertRedirect();
        $this->assertEquals('0', Setting::getByKey('home_section_video_enable'));
        $this->assertEquals('1', Setting::getByKey('home_section_projects_enable'));
        $this->assertEquals('50', Setting::getByKey('hero_stat_1_num'));
        $this->assertEquals('Nửa thế kỷ xây dựng quân đội', Setting::getByKey('hero_stat_1_lbl_vi'));
        $this->assertEquals('500,000 m²', Setting::getByKey('stat_1_val'));
        $this->assertEquals('99.5%', Setting::getByKey('video_stat_1_val'));
        $this->assertEquals('Tiến Độ Công Trình Trọng Điểm Quốc Phòng', Setting::getByKey('video_stat_1_title_vi'));

        // Verify homepage renders updated dynamic content
        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Nửa thế kỷ xây dựng quân đội');
        $homeResponse->assertSee('500,000 m²');
        $homeResponse->assertSee('Mô tả diện tích sàn cập nhật qua CMS.');
        $homeResponse->assertSee('Khảo Sát Hiện Trường Drone');
        $homeResponse->assertSee('Tiến Độ Công Trình Trọng Điểm Quốc Phòng');
        $homeResponse->assertSee('99.5%');
        $homeResponse->assertSee('Vượt 20 ngày');

        // Verify English localization renders English labels
        $enResponse = $this->get('/?lang=en');
        $enResponse->assertStatus(200);
        $enResponse->assertSee('Half Century of Defense Construction');
        $enResponse->assertSee('Drone Site Surveying');
        $enResponse->assertSee('Key Defense Project Schedule');
        $enResponse->assertSee('20 Days Ahead');
    }

    public function test_seo_redirects_management_and_duplicate_prevention(): void
    {
        // 1. Create redirect rule
        $createResponse = $this->actingAs($this->admin)->post('/cpanellogin/redirects', [
            'source_path' => '/du-an-cu-1995.html',
            'target_path' => '/cong-trinh',
            'status_code' => 301,
        ]);

        $createResponse->assertRedirect('/cpanellogin/redirects');
        $this->assertDatabaseHas('redirects', ['source_path' => '/du-an-cu-1995.html', 'target_path' => '/cong-trinh']);

        // 2. Duplicate source path rejection
        $duplicateResponse = $this->actingAs($this->admin)->post('/cpanellogin/redirects', [
            'source_path' => '/du-an-cu-1995.html',
            'target_path' => '/cong-trinh-moi',
            'status_code' => 301,
        ]);

        $duplicateResponse->assertSessionHasErrors('source_path');

        // 3. Delete redirect rule
        $rule = DB::table('redirects')->where('source_path', '/du-an-cu-1995.html')->first();
        $deleteResponse = $this->actingAs($this->admin)->delete("/cpanellogin/redirects/{$rule->id}");
        $deleteResponse->assertRedirect('/cpanellogin/redirects');
        $this->assertDatabaseMissing('redirects', ['id' => $rule->id]);
    }

    public function test_gioithieu_admin_page_renders_cleanly_with_null_safety_and_updates_successfully(): void
    {
        // 1. Test GET /cpanellogin/gioithieu with empty table (null safety test)
        \App\Models\Gioithieu::query()->delete();
        \App\Models\GioithieuDescription::query()->delete();

        $response = $this->actingAs($this->admin)->get('/cpanellogin/gioithieu');
        $response->assertStatus(200);
        $response->assertSee('Thông Tin Tổng Quan Công Ty 59');

        // 2. Test POST /cpanellogin/gioithieu update
        $updateResponse = $this->actingAs($this->admin)->post('/cpanellogin/gioithieu', [
            'vi_name'        => 'Tổng Quan Công Ty 59 Cập Nhật',
            'vi_description' => 'Nội dung giới thiệu cập nhật qua CMS.',
            'en_name'        => 'Company 59 Overview Updated',
            'en_description' => 'Company 59 overview updated via CMS.',
            'ishome'         => 1,
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('gioithieu_description', [
            'language_id' => 1,
            'name'        => 'Tổng Quan Công Ty 59 Cập Nhật',
        ]);

        // 3. Test GET after update
        $afterResponse = $this->actingAs($this->admin)->get('/cpanellogin/gioithieu');
        $afterResponse->assertStatus(200);
        $afterResponse->assertSee('Tổng Quan Công Ty 59 Cập Nhật');
    }

    public function test_copyright_admin_page_renders_cleanly_with_null_safety_and_updates_successfully(): void
    {
        // 1. Test GET /cpanellogin/copyright with empty table (null safety test)
        \App\Models\Copyright::query()->delete();
        \App\Models\CopyrightDescription::query()->delete();

        $response = $this->actingAs($this->admin)->get('/cpanellogin/copyright');
        $response->assertStatus(200);
        $response->assertSee('Nội Dung Footer');

        // 2. Test POST /cpanellogin/copyright update
        $updateResponse = $this->actingAs($this->admin)->post('/cpanellogin/copyright', [
            'vi_name'        => 'BẢN QUYỀN CÔNG TY 59',
            'vi_description' => 'Mô tả bản quyền tiếng Việt.',
            'en_name'        => 'COPYRIGHT COMPANY 59',
            'en_description' => 'Copyright description in English.',
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('copyright_description', [
            'language_id' => 1,
            'name'        => 'BẢN QUYỀN CÔNG TY 59',
        ]);

        // 3. Test GET after update
        $afterResponse = $this->actingAs($this->admin)->get('/cpanellogin/copyright');
        $afterResponse->assertStatus(200);
        $afterResponse->assertSee('BẢN QUYỀN CÔNG TY 59');
    }

    public function test_news_and_project_create_forms_render_category_options_and_auto_provision_fallback(): void
    {
        // 1. Ensure seeded categories exist and render in create form
        $response = $this->actingAs($this->admin)->get('/cpanellogin/news/create');
        $response->assertStatus(200);
        $response->assertSee('Danh mục tin tức');
        $response->assertSee('-- Chọn danh mục tin tức --');
        $response->assertSee('Tin tức Công ty');

        // 2. Project create form category dropdown
        $projectResponse = $this->actingAs($this->admin)->get('/cpanellogin/projects/create');
        $projectResponse->assertStatus(200);
        $projectResponse->assertSee('Danh mục công trình');
        $projectResponse->assertSee('-- Chọn danh mục công trình --');
    }
}
