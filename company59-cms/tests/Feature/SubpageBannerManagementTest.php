<?php

namespace Tests\Feature;

use App\Helpers\BannerHelper;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubpageBannerManagementTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::firstOrCreate(
            ['username' => 'admin_test_banners'],
            [
                'password' => Hash::make('password123'),
                'email'    => 'admin_test_banners@company59.vn',
                'fullname' => 'Admin Banner Test',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    public function test_guest_cannot_access_banner_manager(): void
    {
        $response = $this->get('/cpanellogin/banners');
        $response->assertRedirect('/cpanellogin/login');
    }

    public function test_admin_can_view_banner_management_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/cpanellogin/banners');
        $response->assertStatus(200);
        $response->assertSee('Quản Lý Banner Ảnh Nền');
        $response->assertSee('Giới thiệu Tổng quan');
        $response->assertSee('Công Trình Xây Dựng');
        $response->assertSee('Năng Lực Thiết Bị');
    }

    public function test_admin_can_update_subpage_banner_via_text_path(): void
    {
        $customPath = 'images/hero/hero-custom-test.jpg';

        $response = $this->actingAs($this->admin)->post('/cpanellogin/banners', [
            'page_key' => 'gioi_thieu',
            'banner_image' => $customPath,
            'subtitle_vi' => 'Phụ đề Tùy chỉnh Test',
            'title_vi' => 'TIÊU ĐỀ TÙY CHỈNH TEST',
            'badge_vi' => 'HUY HIỆU QUÂN ĐỘI TÙY CHỈNH',
            'p1_title_vi' => 'ISO 9001 TÙY BIẾN',
            'p1_desc_vi' => 'Mô tả ISO tùy biến test',
        ]);

        $response->assertRedirect('/cpanellogin/banners');
        $response->assertSessionHas('success');

        // Verify setting was saved
        $this->assertEquals($customPath, Setting::getByKey('banner_gioi_thieu_img'));
        $this->assertEquals('HUY HIỆU QUÂN ĐỘI TÙY CHỈNH', Setting::getByKey('subpage_gioi_thieu_badge_vi'));

        // Verify BannerHelper returns custom image URL and badge
        $bannerUrl = BannerHelper::getBannerUrl('gioi_thieu');
        $this->assertStringContainsString('hero-custom-test.jpg', $bannerUrl);
        $this->assertEquals('HUY HIỆU QUÂN ĐỘI TÙY CHỈNH', BannerHelper::getBadgeTag('gioi_thieu', 1));

        // Verify public page renders custom banner & badge
        $pageResponse = $this->get('/gioi-thieu');
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('hero-custom-test.jpg');
        $pageResponse->assertSee('HUY HIỆU QUÂN ĐỘI TÙY CHỈNH');
        $pageResponse->assertSee('ISO 9001 TÙY BIẾN');
    }

    public function test_admin_can_update_inpage_section_headings_and_subtitles(): void
    {
        $response = $this->actingAs($this->admin)->post('/cpanellogin/banners', [
            'page_key' => 'cong_ty_thanh_vien',
            'sec_heading_vi' => 'MẠNG LƯỚI CHI NHÁNH TÙY CHỈNH 2026',
            'sec_subtitle_vi' => 'Mô tả mạng lưới chi nhánh cập nhật từ CMS',
        ]);

        $response->assertRedirect('/cpanellogin/banners');
        $response->assertSessionHas('success');

        $this->assertEquals('MẠNG LƯỚI CHI NHÁNH TÙY CHỈNH 2026', Setting::getByKey('subpage_cong_ty_thanh_vien_sec_heading_vi'));

        // Verify public page renders updated in-page section header
        $pageResponse = $this->get('/cong-ty-thanh-vien');
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('MẠNG LƯỚI CHI NHÁNH TÙY CHỈNH 2026');
        $pageResponse->assertSee('Mô tả mạng lưới chi nhánh cập nhật từ CMS');
    }

    public function test_admin_can_upload_new_banner_image_file(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('custom_project_banner.webp', 1920, 800);

        $response = $this->actingAs($this->admin)->post('/cpanellogin/banners', [
            'page_key' => 'cong_trinh',
            'banner_file' => $file,
        ]);

        $response->assertRedirect('/cpanellogin/banners');
        $response->assertSessionHas('success');

        $savedPath = Setting::getByKey('banner_cong_trinh_img');
        $this->assertStringStartsWith('storage/uploads/banners/banner_cong_trinh_', $savedPath);
    }

    public function test_admin_can_reset_banner_to_default(): void
    {
        // First set a custom banner and section heading
        Setting::setKey('banner_lich_su_img', 'images/hero/custom-history.jpg', 'banners');
        Setting::setKey('subpage_lich_su_sec_heading_vi', 'TIÊU ĐỀ LỊCH SỬ TÙY CHỈNH', 'banners');

        $this->assertEquals('images/hero/custom-history.jpg', Setting::getByKey('banner_lich_su_img'));

        // Now reset
        $response = $this->actingAs($this->admin)->post('/cpanellogin/banners/lich_su/reset');
        $response->assertRedirect('/cpanellogin/banners');
        $response->assertSessionHas('success');

        // Verify settings are cleared
        $this->assertEmpty(Setting::getByKey('banner_lich_su_img'));
        $this->assertEmpty(Setting::getByKey('subpage_lich_su_sec_heading_vi'));

        // Verify BannerHelper falls back to authentic default
        $bannerUrl = BannerHelper::getBannerUrl('lich_su');
        $this->assertStringContainsString('hero-defense-hq.jpg', $bannerUrl);
    }

    public function test_invalid_page_key_returns_validation_error(): void
    {
        $response = $this->actingAs($this->admin)->post('/cpanellogin/banners', [
            'page_key' => 'invalid_non_existent_page',
            'banner_image' => 'some-path.jpg',
        ]);

        $response->assertSessionHasErrors('page_key');
    }

    public function test_missing_local_banner_file_falls_back_to_the_default(): void
    {
        Setting::setKey('banner_cong_trinh_img', 'storage/uploads/banners/missing-qa-banner.webp', 'banners');

        $url = BannerHelper::getBannerUrl('cong_trinh');

        $this->assertStringNotContainsString('missing-qa-banner', $url);
        $this->assertStringContainsString('images/hero/hero_banner_infrastructure.jpg', $url);

        Setting::setKey('banner_cong_trinh_img', '', 'banners');
    }

    public function test_existing_local_banner_file_is_still_used(): void
    {
        $relative = 'images/hero/hero_banner_civil_landmark.jpg';
        Setting::setKey('banner_cong_trinh_img', $relative, 'banners');

        $this->assertStringContainsString($relative, BannerHelper::getBannerUrl('cong_trinh'));

        Setting::setKey('banner_cong_trinh_img', '', 'banners');
    }
}
