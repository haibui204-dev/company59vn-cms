<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Tests\TestCase;

class DynamicHomepageComplianceTest extends TestCase
{
    /**
     * Test homepage loads dynamic ISO compliance section and careers banner.
     */
    public function test_homepage_renders_dynamic_compliance_and_careers_section()
    {
        Setting::setKey('iso_card_1_title', 'ISO 9001:2015');
        Setting::setKey('iso_card_2_title', 'ISO 45001:2018 (HSE)');
        Setting::setKey('iso_card_3_title', 'Tiêu Chuẩn ESG');
        Setting::setKey('careers_banner_title_vi', 'GIA NHẬP ĐỘI NGŨ CÔNG TY 59');

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('CHỨNG CHỈ');
        $response->assertSee('ISO 9001:2015');
        $response->assertSee('ISO 45001:2018 (HSE)');
        $response->assertSee('Tiêu Chuẩn ESG');
        $response->assertSee('GIA NHẬP ĐỘI NGŨ CÔNG TY 59');
    }

    /**
     * Test admin can update ISO/ESG compliance cards in CMS and changes reflect immediately on homepage.
     */
    public function test_admin_can_update_iso_compliance_settings()
    {
        $admin = User::where('username', 'admin')->first();

        $updateData = [
            'home_section_compliance_enable' => '1',
            'compliance_subtitle_vi'         => 'Kiểm Định & Chứng Nhận Quốc Tế',
            'compliance_title_vi'            => 'HỆ THỐNG QUẢN LÝ <span>ISO & ESG 2026</span>',
            'iso_card_1_title'               => 'ISO 9001:2015 BQP',
            'iso_card_1_tag_vi'              => 'Chất Lượng Công Trình Quân Sự',
            'iso_card_1_items_vi'            => "Kiểm định vật tư 100%\nGiám sát 3 cấp chuẩn BQP",
            'home_section_careers_enable'    => '1',
            'careers_banner_title_vi'        => 'TUYỂN DỤNG KỸ SƯ CÔNG TRÌNH 2026',
        ];

        $response = $this->actingAs($admin)
            ->post(route('admin.homepage-sections.update'), $updateData);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check homepage reflects updated settings
        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Kiểm Định & Chứng Nhận Quốc Tế');
        $homeResponse->assertSee('ISO 9001:2015 BQP');
        $homeResponse->assertSee('Chất Lượng Công Trình Quân Sự');
        $homeResponse->assertSee('TUYỂN DỤNG KỸ SƯ CÔNG TRÌNH 2026');
    }

    /**
     * Test English locale renders English translations dynamically.
     */
    public function test_english_locale_renders_dynamic_english_compliance()
    {
        Setting::setKey('compliance_subtitle_en', 'Global Trust & Standards');
        Setting::setKey('iso_card_1_tag_en', 'Supreme Quality Management');

        $homeResponse = $this->get('/?lang=en');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Global Trust & Standards');
        $homeResponse->assertSee('Supreme Quality Management');
    }
}
