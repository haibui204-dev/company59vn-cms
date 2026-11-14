<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryDescription;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\Contact;
use App\Models\Duandautu;
use App\Models\DuandautuDescription;
use App\Models\Equipment;
use App\Models\EquipmentDescription;
use App\Models\Formtuyendung;
use App\Models\News;
use App\Models\NewsDescription;
use App\Models\Recruitment;
use App\Models\RecruitmentDescription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCollectiveOperationsTest extends TestCase
{
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'password'      => bcrypt('password123'),
                'fullname'      => 'Admin Tester',
                'email'         => 'admin@company59.vn',
                'role'          => 'admin',
                'user_group_id' => 1,
                'status'        => 1,
            ]
        );
    }

    public function test_admin_can_export_csv_for_all_modules()
    {
        $uniqueSlug = 'cat-export-' . uniqid();
        $cat = Category::create(['module_type' => 'congtrinhxaydung', 'slug' => $uniqueSlug, 'status' => 1]);
        CategoryDescription::create(['category_id' => $cat->category_id, 'language_id' => 1, 'name' => 'Danh mục mẫu Export']);

        $p = Congtrinhxaydung::create(['category_id' => $cat->category_id, 'status' => 1, 'location' => 'Hà Nội']);
        CongtrinhxaydungDescription::create(['congtrinhxaydung_id' => $p->congtrinhxaydung_id, 'language_id' => 1, 'name' => 'Dự án Export Test']);
        CongtrinhxaydungDescription::create(['congtrinhxaydung_id' => $p->congtrinhxaydung_id, 'language_id' => 2, 'name' => 'Project Export Test']);

        $news = News::create(['category_id' => $cat->category_id, 'status' => 1, 'viewed' => 50]);
        NewsDescription::create(['news_id' => $news->news_id, 'language_id' => 1, 'name' => 'Tin tức Export Test']);
        NewsDescription::create(['news_id' => $news->news_id, 'language_id' => 2, 'name' => 'News Export Test']);

        $eq = Equipment::create(['manufacturer' => 'Komatsu', 'quantity' => 3, 'capacity' => '200HP', 'status' => 1]);
        EquipmentDescription::create(['equipment_id' => $eq->equipment_id, 'language_id' => 1, 'name' => 'Máy xúc Komatsu Export']);

        $cand = Formtuyendung::create(['fullname' => 'Nguyễn Văn Export', 'email' => 'export@gmail.com', 'phone' => '0901234567']);
        $contact = Contact::create(['fullname' => 'Trần Thị Export', 'email' => 'export_b@gmail.com', 'phone' => '0912345678', 'subject' => 'Chào hỏi Export', 'message' => 'Nội dung thư']);

        $modules = ['projects', 'news', 'equipment', 'formtuyendung', 'contact', 'investments'];

        foreach ($modules as $mod) {
            $response = $this->actingAs($this->adminUser)
                ->get(route('admin.export.csv', $mod));

            $response->assertStatus(200);
            $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
            $this->assertNotEmpty($response->streamedContent());
        }

        // Cleanup
        $p->delete();
        $news->delete();
        $eq->delete();
        $cand->delete();
        $contact->delete();
        $cat->delete();
    }

    public function test_admin_can_bulk_import_equipment_from_csv()
    {
        $uniqueNameVi = 'Xe cẩu 50T ' . uniqid();
        $uniqueNameEn = 'Crane 50T ' . uniqid();
        $csvContent = "\xEF\xBB\xBF" . "Tên thiết bị (VI),Tên tiếng Anh (EN),Hãng SX,Số lượng,Thông số,Năm SX\n"
            . "{$uniqueNameVi},{$uniqueNameEn},Kato,2,50 tấn,2022\n";

        $file = UploadedFile::fake()->createWithContent('equipment.csv', $csvContent);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.equipment.import-csv'), [
                'csv_file' => $file,
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('equipment_description', ['name' => $uniqueNameVi]);
        $this->assertDatabaseHas('equipment_description', ['name' => $uniqueNameEn]);

        // Cleanup
        $importedDesc = EquipmentDescription::where('name', $uniqueNameVi)->first();
        if ($importedDesc) {
            Equipment::where('equipment_id', $importedDesc->equipment_id)->delete();
            EquipmentDescription::where('equipment_id', $importedDesc->equipment_id)->delete();
        }
    }

    public function test_admin_can_bulk_transfer_categories_for_projects_and_news()
    {
        $cat1 = Category::create(['module_type' => 'congtrinhxaydung', 'slug' => 'cat-tr-1-' . uniqid(), 'status' => 1]);
        $cat2 = Category::create(['module_type' => 'congtrinhxaydung', 'slug' => 'cat-tr-2-' . uniqid(), 'status' => 1]);

        $p1 = Congtrinhxaydung::create(['category_id' => $cat1->category_id, 'status' => 1]);
        $p2 = Congtrinhxaydung::create(['category_id' => $cat1->category_id, 'status' => 1]);

        // Bulk transfer projects to Cat 2
        $response = $this->actingAs($this->adminUser)
            ->postJson(route('admin.projects.bulk-category'), [
                'ids'         => [$p1->congtrinhxaydung_id, $p2->congtrinhxaydung_id],
                'category_id' => $cat2->category_id,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'updated' => 2]);

        $this->assertEquals($cat2->category_id, $p1->fresh()->category_id);
        $this->assertEquals($cat2->category_id, $p2->fresh()->category_id);

        // Bulk transfer news
        $n1 = News::create(['category_id' => $cat1->category_id, 'status' => 1]);
        $responseNews = $this->actingAs($this->adminUser)
            ->postJson(route('admin.news.bulk-category'), [
                'ids'         => [$n1->news_id],
                'category_id' => $cat2->category_id,
            ]);

        $responseNews->assertStatus(200);
        $responseNews->assertJson(['success' => true, 'updated' => 1]);
        $this->assertEquals($cat2->category_id, $n1->fresh()->category_id);

        // Cleanup
        $p1->delete();
        $p2->delete();
        $n1->delete();
        $cat1->delete();
        $cat2->delete();
    }

    public function test_admin_can_download_selected_cvs_as_zip_bundle()
    {
        Storage::fake('local');

        $cvPath1 = 'cv/test_applicant_1.pdf';
        $cvPath2 = 'cv/test_applicant_2.docx';
        Storage::disk('local')->put($cvPath1, 'Fake PDF Content');
        Storage::disk('local')->put($cvPath2, 'Fake Docx Content');

        $cand1 = Formtuyendung::create(['fullname' => 'Lê Văn C Zip', 'email' => 'c_zip@gmail.com', 'phone' => '0987654321', 'cv_file' => $cvPath1]);
        $cand2 = Formtuyendung::create(['fullname' => 'Phạm Thị D Zip', 'email' => 'd_zip@gmail.com', 'phone' => '0978123456', 'cv_file' => $cvPath2]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.formtuyendung.bulk-download-zip'), [
                'ids' => [$cand1->formtuyendung_id, $cand2->formtuyendung_id],
            ]);

        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-disposition'), '.zip'));

        $cand1->delete();
        $cand2->delete();
    }

    public function test_quick_search_api_returns_expected_results()
    {
        $p = Congtrinhxaydung::create(['status' => 1, 'location' => 'Đà Nẵng']);
        $descName = 'Cảng Hàng Không Quốc Tế ' . uniqid();
        CongtrinhxaydungDescription::create(['congtrinhxaydung_id' => $p->congtrinhxaydung_id, 'language_id' => 1, 'name' => $descName]);

        // Search for 'Cảng'
        $response = $this->actingAs($this->adminUser)
            ->getJson(route('admin.api.quick-search') . '?q=C%E1%BA%A3ng');

        $response->assertStatus(200);
        $response->assertJsonStructure(['results']);
        $json = $response->json();
        $this->assertNotEmpty($json['results']);

        // Search for navigation keyword 'audit'
        $responseNav = $this->actingAs($this->adminUser)
            ->getJson(route('admin.api.quick-search') . '?q=audit');

        $responseNav->assertStatus(200);
        $jsonNav = $responseNav->json();
        $this->assertNotEmpty($jsonNav['results']);

        $p->delete();
        CongtrinhxaydungDescription::where('congtrinhxaydung_id', $p->congtrinhxaydung_id)->delete();
    }

    public function test_batch_regenerate_slugs_and_clean_media_urls()
    {
        $news = News::create(['status' => 1]);
        $uniqueNewsTitle = 'Bài viết kiểm tra slug ' . uniqid();
        NewsDescription::create(['news_id' => $news->news_id, 'language_id' => 1, 'name' => $uniqueNewsTitle]);

        // Simulate a legacy row that predates canonical slugs.
        DB::table('news')->where('news_id', $news->news_id)->update(['slug' => null]);

        $responseSlug = $this->actingAs($this->adminUser)
            ->postJson(route('admin.batch.regenerate-slugs'));

        $responseSlug->assertStatus(200);
        $responseSlug->assertJson(['success' => true]);
        $this->assertDatabaseHas('news', [
            'news_id' => $news->news_id,
            'slug' => Str::slug($uniqueNewsTitle),
        ]);

        // Test media cleaner
        $p = Congtrinhxaydung::create(['status' => 1]);
        CongtrinhxaydungDescription::create([
            'congtrinhxaydung_id' => $p->congtrinhxaydung_id,
            'language_id'         => 1,
            'name'                => 'Công trình có ảnh legacy',
            'description'         => '<p><img src="https://company59.vn/pictures/projects/bridge.jpg"></p>',
        ]);

        $responseMedia = $this->actingAs($this->adminUser)
            ->postJson(route('admin.batch.clean-media-urls'));

        $responseMedia->assertStatus(200);
        $responseMedia->assertJson(['success' => true]);

        $updatedDesc = CongtrinhxaydungDescription::where('congtrinhxaydung_id', $p->congtrinhxaydung_id)->where('language_id', 1)->first();
        $this->assertStringContainsString('/uploads/migration_company59/pictures/projects/bridge.jpg', $updatedDesc->description);

        $news->delete();
        NewsDescription::where('news_id', $news->news_id)->delete();
        $p->delete();
        CongtrinhxaydungDescription::where('congtrinhxaydung_id', $p->congtrinhxaydung_id)->delete();
    }
}
