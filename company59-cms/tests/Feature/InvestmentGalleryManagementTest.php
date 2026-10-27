<?php

namespace Tests\Feature;

use App\Models\Duandautu;
use App\Models\DuandautuDescription;
use App\Models\DuandautuImage;
use App\Models\User;
use Tests\TestCase;

class InvestmentGalleryManagementTest extends TestCase
{
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::updateOrCreate(
            ['username' => 'admin_inv_tester'],
            [
                'email'    => 'admin_inv_tester@company59.vn',
                'fullname' => 'Admin Investment Tester',
                'password' => bcrypt('Admin@123456'),
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    public function test_admin_can_create_investment_with_gallery_images(): void
    {
        $payload = [
            'image'          => 'images/investments/primary_thumb.jpg',
            'gallery_images' => [
                'images/investments/inv_photo_1.jpg',
                'images/investments/inv_photo_2.jpg',
            ],
            'total_capital'  => '2,500 Tỷ VNĐ',
            'location'       => 'Hà Nội',
            'land_area'      => '25 Hécta',
            'project_status' => 'Đang triển khai',
            'vi_name'        => 'Dự Án Khu Đô Thị Sinh Thái Thử Nghiệm 2026',
            'vi_intro'       => 'Giới thiệu dự án đầu tư sinh thái',
            'vi_description' => '<p>Chi tiết quy mô dự án đầu tư sinh thái.</p>',
            'en_name'        => 'Test Eco-Urban Investment Project 2026',
            'en_intro'       => 'Summary of eco-urban project',
            'en_description' => '<p>Full details of eco-urban project.</p>',
            'status'         => 1,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.investments.store'), $payload);
        $response->assertRedirect(route('admin.investments.index'));

        $inv = Duandautu::whereHas('descriptions', function ($q) {
            $q->where('name', 'Dự Án Khu Đô Thị Sinh Thái Thử Nghiệm 2026');
        })->first();

        $this->assertNotNull($inv);
        $this->assertCount(2, $inv->images);
        $this->assertEquals('images/investments/inv_photo_1.jpg', $inv->images[0]->image);
        $this->assertEquals('images/investments/inv_photo_2.jpg', $inv->images[1]->image);
    }

    public function test_admin_can_update_investment_and_sync_gallery_images(): void
    {
        $inv = Duandautu::create([
            'image'          => 'images/investments/old_thumb.jpg',
            'total_capital'  => '1,000 Tỷ',
            'location'       => 'Bắc Ninh',
            'land_area'      => '10 Ha',
            'project_status' => 'Đang triển khai',
            'status'         => 1,
        ]);

        DuandautuDescription::create([
            'duandautu_id' => $inv->duandautu_id,
            'language_id'  => 1,
            'name'         => 'Dự án trước update',
        ]);

        DuandautuImage::create([
            'duandautu_id'     => $inv->duandautu_id,
            'image'            => 'images/investments/old_gallery_1.jpg',
            'image_sort_order' => 1,
        ]);

        $this->assertCount(1, $inv->images);

        $updatePayload = [
            'image'          => 'images/investments/new_thumb.jpg',
            'gallery_images' => [
                'images/investments/new_gallery_1.jpg',
                'images/investments/new_gallery_2.jpg',
                'images/investments/new_gallery_3.jpg',
            ],
            'vi_name'        => 'Dự án sau update',
            'en_name'        => 'Project after update',
            'status'         => 1,
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.investments.update', $inv->duandautu_id), $updatePayload);
        $response->assertRedirect(route('admin.investments.index'));

        $inv->refresh();
        $this->assertCount(3, $inv->images);
        $this->assertEquals('images/investments/new_gallery_1.jpg', $inv->images[0]->image);
        $this->assertEquals('images/investments/new_gallery_2.jpg', $inv->images[1]->image);
        $this->assertEquals('images/investments/new_gallery_3.jpg', $inv->images[2]->image);
    }

    public function test_frontend_investment_detail_page_renders_gallery_with_glightbox(): void
    {
        $inv = Duandautu::create([
            'image'          => 'images/investments/main_hero.jpg',
            'total_capital'  => '3,000 Tỷ VNĐ',
            'location'       => 'Hải Phòng',
            'land_area'      => '50 Ha',
            'project_status' => 'Đang triển khai',
            'status'         => 1,
        ]);

        DuandautuDescription::create([
            'duandautu_id' => $inv->duandautu_id,
            'language_id'  => 1,
            'name'         => 'Khu Công Nghiệp & Logistics 59',
            'intro'        => 'Quy mô dự án KCN 59',
            'description'  => '<p>Hạ tầng kỹ thuật đồng bộ</p>',
        ]);

        DuandautuImage::create([
            'duandautu_id'     => $inv->duandautu_id,
            'image'            => 'images/investments/gallery_view_1.jpg',
            'caption'          => 'Toàn cảnh flycam dự án',
            'image_sort_order' => 1,
        ]);

        $inv->refresh();
        $response = $this->get('/du-an-dau-tu/' . $inv->slug);
        $response->assertStatus(200);
        $response->assertSee('THƯ VIỆN HÌNH ẢNH DỰ ÁN ĐẦU TƯ');
        $response->assertSee('glightbox');
        $response->assertSee('data-gallery="investment-gallery"', false);
        $response->assertSee('gallery_view_1.jpg');
    }

    public function test_investment_deletion_cascades_gallery_images(): void
    {
        $inv = Duandautu::create([
            'image'  => 'images/investments/temp.jpg',
            'status' => 1,
        ]);

        DuandautuImage::create([
            'duandautu_id' => $inv->duandautu_id,
            'image'        => 'images/investments/del_g1.jpg',
        ]);
        DuandautuImage::create([
            'duandautu_id' => $inv->duandautu_id,
            'image'        => 'images/investments/del_g2.jpg',
        ]);

        $this->assertEquals(2, DuandautuImage::where('duandautu_id', $inv->duandautu_id)->count());

        $this->actingAs($this->admin)->delete(route('admin.investments.destroy', $inv->duandautu_id));

        $this->assertEquals(0, DuandautuImage::where('duandautu_id', $inv->duandautu_id)->count());
    }
}
