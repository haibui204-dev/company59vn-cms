<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\News;
use App\Models\NewsDescription;
use App\Models\NewsImage;
use App\Models\User;
use Tests\TestCase;

class NewsGalleryManagementTest extends TestCase
{
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::updateOrCreate(
            ['username' => 'admin_gallery_tester'],
            [
                'email'    => 'admin_gallery_tester@company59.vn',
                'fullname' => 'Admin Gallery Tester',
                'password' => bcrypt('Admin@123456'),
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    public function test_admin_can_create_news_with_multiple_gallery_images(): void
    {
        $cat = Category::firstOrCreate(
            ['module_type' => 'news'],
            ['slug' => 'tin-hoat-dong', 'status' => 1, 'sort_order' => 1]
        );

        $payload = [
            'category_id'    => $cat->category_id,
            'image'          => 'images/hero/hero_banner_defense_hq.jpg',
            'gallery_images' => [
                'images/news/event_photo_1.jpg',
                'images/news/event_photo_2.jpg',
                'images/news/event_photo_3.jpg',
            ],
            'vi_name'        => 'Bài Viết Sự Kiện Thử Nghiệm Gallery 2026',
            'vi_intro'       => 'Tóm tắt bài viết sự kiện có album ảnh',
            'vi_description' => '<p>Nội dung chi tiết của bài viết sự kiện với nhiều hình ảnh minh họa.</p>',
            'en_name'        => 'Test Event Article with Multi-Image Gallery 2026',
            'en_intro'       => 'Summary of test event with gallery',
            'en_description' => '<p>Full content of test event with multi-image gallery.</p>',
            'status'         => 1,
            'tinhot'         => 1,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.news.store'), $payload);
        $response->assertRedirect(route('admin.news.index'));

        $news = News::whereHas('descriptions', function ($q) {
            $q->where('name', 'Bài Viết Sự Kiện Thử Nghiệm Gallery 2026');
        })->first();

        $this->assertNotNull($news);
        $this->assertCount(3, $news->images);
        $this->assertEquals('images/news/event_photo_1.jpg', $news->images[0]->image);
        $this->assertEquals('images/news/event_photo_2.jpg', $news->images[1]->image);
        $this->assertEquals('images/news/event_photo_3.jpg', $news->images[2]->image);
    }

    public function test_admin_can_update_news_and_replace_gallery_images(): void
    {
        $cat = Category::firstOrCreate(
            ['module_type' => 'news'],
            ['slug' => 'tin-hoat-dong', 'status' => 1, 'sort_order' => 1]
        );

        $news = News::create([
            'category_id' => $cat->category_id,
            'image'       => 'images/news/old_thumb.jpg',
            'status'      => 1,
        ]);

        NewsDescription::create([
            'news_id'     => $news->news_id,
            'language_id' => 1,
            'name'        => 'Tin trước khi cập nhật gallery',
        ]);

        NewsImage::create([
            'news_id'          => $news->news_id,
            'image'            => 'images/news/old_gallery_1.jpg',
            'image_sort_order' => 1,
        ]);

        $this->assertCount(1, $news->images);

        $updatePayload = [
            'category_id'    => $cat->category_id,
            'image'          => 'images/news/new_thumb.jpg',
            'gallery_images' => [
                'images/news/updated_gallery_1.jpg',
                'images/news/updated_gallery_2.jpg',
            ],
            'vi_name'        => 'Tin sau khi cập nhật gallery',
            'en_name'        => 'News After Updating Gallery',
            'status'         => 1,
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.news.update', $news->news_id), $updatePayload);
        $response->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertCount(2, $news->images);
        $this->assertEquals('images/news/updated_gallery_1.jpg', $news->images[0]->image);
        $this->assertEquals('images/news/updated_gallery_2.jpg', $news->images[1]->image);
    }

    public function test_frontend_news_detail_page_renders_gallery_with_glightbox(): void
    {
        $cat = Category::firstOrCreate(
            ['module_type' => 'news'],
            ['slug' => 'tin-hoat-dong', 'status' => 1, 'sort_order' => 1]
        );

        $news = News::create([
            'category_id' => $cat->category_id,
            'image'       => 'images/news/featured_photo.jpg',
            'status'      => 1,
        ]);

        NewsDescription::create([
            'news_id'     => $news->news_id,
            'language_id' => 1,
            'name'        => 'Lễ Khánh Thành Công Trình Với Album Ảnh Đầy Đủ',
            'intro'       => 'Giới thiệu về lễ khánh thành',
            'description' => '<p>Chi tiết bài viết</p>',
        ]);

        NewsImage::create([
            'news_id'          => $news->news_id,
            'image'            => 'images/news/ribbon_cutting.jpg',
            'caption'          => 'Lễ cắt băng khánh thành',
            'image_sort_order' => 1,
        ]);

        NewsImage::create([
            'news_id'          => $news->news_id,
            'image'            => 'images/news/delegates_tour.jpg',
            'caption'          => 'Đại biểu tham quan dự án',
            'image_sort_order' => 2,
        ]);

        $news->refresh();
        $response = $this->get('/tin-tuc/' . $news->slug);
        $response->assertStatus(200);
        $response->assertSee('THƯ VIỆN HÌNH ẢNH SỰ KIỆN');
        $response->assertSee('glightbox');
        $response->assertSee('data-gallery="news-gallery"', false);
        $response->assertSee('ribbon_cutting.jpg');
        $response->assertSee('delegates_tour.jpg');
    }

    public function test_news_deletion_cascades_and_removes_all_gallery_images(): void
    {
        $cat = Category::firstOrCreate(
            ['module_type' => 'news'],
            ['slug' => 'tin-hoat-dong', 'status' => 1, 'sort_order' => 1]
        );

        $news = News::create([
            'category_id' => $cat->category_id,
            'image'       => 'images/news/to_be_deleted.jpg',
            'status'      => 1,
        ]);

        NewsImage::create([
            'news_id' => $news->news_id,
            'image'   => 'images/news/gallery_del_1.jpg',
        ]);
        NewsImage::create([
            'news_id' => $news->news_id,
            'image'   => 'images/news/gallery_del_2.jpg',
        ]);

        $this->assertEquals(2, NewsImage::where('news_id', $news->news_id)->count());

        $this->actingAs($this->admin)->delete(route('admin.news.destroy', $news->news_id));

        $this->assertEquals(0, NewsImage::where('news_id', $news->news_id)->count());
    }
}
