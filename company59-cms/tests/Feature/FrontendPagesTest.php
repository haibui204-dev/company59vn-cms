<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendPagesTest extends TestCase
{
    public function test_homepage_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('BÁO CÁO NĂNG LỰC');
    }

    public function test_about_page_loads_with_null_safety(): void
    {
        $responseVi = $this->get('/gioi-thieu');
        $responseVi->assertStatus(200);
        $responseVi->assertSee('THÔNG TIN CHUNG');

        // Test with English language
        $responseEn = $this->withSession(['language_id' => 2])->get('/gioi-thieu');
        $responseEn->assertStatus(200);
        $responseEn->assertSee('GENERAL INFORMATION');
    }

    public function test_projects_page_loads_successfully(): void
    {
        $response = $this->get('/cong-trinh');
        $response->assertStatus(200);
        $response->assertSee('Tất Cả Công Trình', false);
        $response->assertSee('Công trình Dân dụng', false);
        $response->assertSee('Hạ tầng Kỹ thuật', false);
        $response->assertSee('Công trình Quốc phòng', false);
        $response->assertSee('Công trình Công nghiệp', false);

        // Test filtering by category slugs
        $filterDanDung = $this->get('/cong-trinh?cat=dan-dung');
        $filterDanDung->assertStatus(200);

        $filterHaTang = $this->get('/cong-trinh?cat=ha-tang');
        $filterHaTang->assertStatus(200);

        $filterQuocPhong = $this->get('/cong-trinh?cat=quoc-phong');
        $filterQuocPhong->assertStatus(200);

        $filterCongNghiep = $this->get('/cong-trinh?cat=cong-nghiep');
        $filterCongNghiep->assertStatus(200);
    }

    public function test_news_page_loads_successfully(): void
    {
        $response = $this->get('/tin-tuc');
        $response->assertStatus(200);
    }

    public function test_careers_page_loads_successfully(): void
    {
        $response = $this->get('/tuyen-dung');
        $response->assertStatus(200);
    }

    public function test_contact_page_loads_successfully(): void
    {
        $response = $this->get('/lien-he');
        $response->assertStatus(200);
        $response->assertSee('GỬI THƯ LIÊN HỆ', false);
        $response->assertSee('TRỤ SỞ CÔNG TY 59', false);
        $response->assertSee('google.com/maps', false);
        $response->assertSee('<iframe', false);
    }

    public function test_search_endpoint_returns_results_without_404(): void
    {
        $response = $this->get('/tim-kiem?q=BQP');
        $response->assertStatus(200);
    }
}
