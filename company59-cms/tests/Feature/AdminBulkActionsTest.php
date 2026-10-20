<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Congtrinhxaydung;
use App\Models\Contact;
use App\Models\Duandautu;
use App\Models\Formtuyendung;
use App\Models\HeroSlide;
use App\Models\News;
use App\Models\NewsDescription;
use App\Models\UrlAliasDescription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminBulkActionsTest extends TestCase
{
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'bulk_admin_test'],
            [
                'password' => Hash::make('password123'),
                'email'    => 'bulk_admin@test.vn',
                'fullname' => 'Bulk Admin Test',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );

        Storage::fake('local');
    }

    public function test_guest_cannot_trigger_bulk_delete()
    {
        $response = $this->post(route('admin.contact.bulk-delete'), [
            'ids' => [1, 2, 3],
        ]);

        $response->assertRedirect('/cpanellogin/login');
    }

    public function test_admin_can_bulk_delete_contacts()
    {
        $c1 = Contact::create([
            'fullname'   => 'Nguyen Van A',
            'email'      => 'a@example.com',
            'phone'      => '0901234567',
            'subject'    => 'Lien he 1',
            'message'    => 'Noi dung 1',
            'ip_address' => '127.0.0.1',
        ]);

        $c2 = Contact::create([
            'fullname'   => 'Tran Van B',
            'email'      => 'b@example.com',
            'phone'      => '0907654321',
            'subject'    => 'Lien he 2',
            'message'    => 'Noi dung 2',
            'ip_address' => '127.0.0.1',
        ]);

        $c3 = Contact::create([
            'fullname'   => 'Le Van C',
            'email'      => 'c@example.com',
            'phone'      => '0909999999',
            'subject'    => 'Lien he 3 (Giữ lại)',
            'message'    => 'Noi dung 3',
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.contact.bulk-delete'), [
                'ids' => [$c1->contact_id, $c2->contact_id],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'deleted' => 2,
            ]);

        $this->assertDatabaseMissing('contact', ['contact_id' => $c1->contact_id]);
        $this->assertDatabaseMissing('contact', ['contact_id' => $c2->contact_id]);
        $this->assertDatabaseHas('contact', ['contact_id' => $c3->contact_id]);

        // Cleanup
        $c3->delete();
    }

    public function test_admin_can_bulk_delete_recruitment_submissions_and_unlinks_cv()
    {
        Storage::disk('local')->put('private/cv/cv_candidate_1.pdf', 'dummy content 1');
        Storage::disk('local')->put('private/cv/cv_candidate_2.pdf', 'dummy content 2');

        $s1 = Formtuyendung::create([
            'fullname' => 'Ung Vien 1',
            'email'    => 'uv1@gmail.com',
            'phone'    => '0912345678',
            'cv_file'  => 'private/cv/cv_candidate_1.pdf',
        ]);

        $s2 = Formtuyendung::create([
            'fullname' => 'Ung Vien 2',
            'email'    => 'uv2@gmail.com',
            'phone'    => '0918765432',
            'cv_file'  => 'private/cv/cv_candidate_2.pdf',
        ]);

        $s3 = Formtuyendung::create([
            'fullname' => 'Ung Vien 3 (Giu lai)',
            'email'    => 'uv3@gmail.com',
            'phone'    => '0919999999',
            'cv_file'  => null,
        ]);

        Storage::disk('local')->assertExists('private/cv/cv_candidate_1.pdf');
        Storage::disk('local')->assertExists('private/cv/cv_candidate_2.pdf');

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.formtuyendung.bulk-delete'), [
                'ids' => [$s1->formtuyendung_id, $s2->formtuyendung_id],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'deleted' => 2,
            ]);

        $this->assertDatabaseMissing('formtuyendung', ['formtuyendung_id' => $s1->formtuyendung_id]);
        $this->assertDatabaseMissing('formtuyendung', ['formtuyendung_id' => $s2->formtuyendung_id]);
        $this->assertDatabaseHas('formtuyendung', ['formtuyendung_id' => $s3->formtuyendung_id]);

        Storage::disk('local')->assertMissing('private/cv/cv_candidate_1.pdf');
        Storage::disk('local')->assertMissing('private/cv/cv_candidate_2.pdf');

        // Cleanup
        $s3->delete();
    }

    public function test_admin_can_bulk_delete_news_and_cascades_relations()
    {
        $news1 = News::create([
            'category_id' => 1,
            'image'       => 'images/n1.jpg',
            'status'      => 1,
        ]);

        NewsDescription::create([
            'news_id'     => $news1->news_id,
            'language_id' => 1,
            'name'        => 'Tin tuc 1',
        ]);

        UrlAliasDescription::create([
            'query'           => 'news_id=' . $news1->news_id,
            'link_than_thien' => 'tin-tuc-test-' . $news1->news_id,
            'language_id'     => 1,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.news.bulk-delete'), [
                'ids' => [$news1->news_id],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'deleted' => 1,
            ]);

        $this->assertDatabaseMissing('news', ['news_id' => $news1->news_id]);
        $this->assertDatabaseMissing('news_description', ['news_id' => $news1->news_id]);
        $this->assertDatabaseMissing('url_alias_description', ['query' => 'news_id=' . $news1->news_id]);
    }

    public function test_admin_can_bulk_delete_media_assets()
    {
        $m1Id = DB::table('media')->insertGetId([
            'uuid'      => (string) Str::uuid(),
            'file_name' => 'test_bulk_media1.jpg',
            'file_path' => 'uploads/test/test_bulk_media1.jpg',
            'file_size' => 1024,
            'mime_type' => 'image/jpeg',
            'created_at'=> now(),
            'updated_at'=> now(),
        ]);

        $m2Id = DB::table('media')->insertGetId([
            'uuid'      => (string) Str::uuid(),
            'file_name' => 'test_bulk_media2.jpg',
            'file_path' => 'uploads/test/test_bulk_media2.jpg',
            'file_size' => 2048,
            'mime_type' => 'image/jpeg',
            'created_at'=> now(),
            'updated_at'=> now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.media.bulk-delete'), [
                'ids' => [$m1Id, $m2Id],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'deleted' => 2,
            ]);

        $this->assertDatabaseMissing('media', ['id' => $m1Id]);
        $this->assertDatabaseMissing('media', ['id' => $m2Id]);
    }

    public function test_admin_can_bulk_delete_redirects()
    {
        $r1Id = DB::table('redirects')->insertGetId([
            'source_path' => '/old-bulk-test-1',
            'target_path' => '/new-bulk-test-1',
            'status_code' => 301,
            'hit_count'   => 0,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.redirects.bulk-delete'), [
                'ids' => [$r1Id],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'deleted' => 1,
            ]);

        $this->assertDatabaseMissing('redirects', ['id' => $r1Id]);
    }

    public function test_admin_can_bulk_toggle_news_status()
    {
        $n1 = News::create(['category_id' => 1, 'image' => 'img1.jpg', 'status' => 1]);
        $n2 = News::create(['category_id' => 1, 'image' => 'img2.jpg', 'status' => 1]);

        // Hide both
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.news.bulk-status'), [
                'ids'    => [$n1->news_id, $n2->news_id],
                'status' => 0,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'updated' => 2,
                'status'  => 0,
            ]);

        $this->assertDatabaseHas('news', ['news_id' => $n1->news_id, 'status' => 0]);
        $this->assertDatabaseHas('news', ['news_id' => $n2->news_id, 'status' => 0]);

        // Re-publish both
        $response2 = $this->actingAs($this->admin)
            ->postJson(route('admin.news.bulk-status'), [
                'ids'    => [$n1->news_id, $n2->news_id],
                'status' => 1,
            ]);

        $response2->assertStatus(200)
            ->assertJson([
                'success' => true,
                'updated' => 2,
                'status'  => 1,
            ]);

        $this->assertDatabaseHas('news', ['news_id' => $n1->news_id, 'status' => 1]);
        $this->assertDatabaseHas('news', ['news_id' => $n2->news_id, 'status' => 1]);

        // Cleanup
        $n1->delete();
        $n2->delete();
    }

    public function test_admin_can_bulk_toggle_hero_slides_status()
    {
        $s1 = HeroSlide::create(['background_image' => 'slide1.jpg', 'sort_order' => 1, 'status' => 1]);
        $s2 = HeroSlide::create(['background_image' => 'slide2.jpg', 'sort_order' => 2, 'status' => 1]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.hero-slides.bulk-status'), [
                'ids'    => [$s1->hero_slide_id, $s2->hero_slide_id],
                'status' => 0,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'updated' => 2,
                'status'  => 0,
            ]);

        $this->assertDatabaseHas('hero_slide', ['hero_slide_id' => $s1->hero_slide_id, 'status' => 0]);
        $this->assertDatabaseHas('hero_slide', ['hero_slide_id' => $s2->hero_slide_id, 'status' => 0]);

        // Cleanup
        $s1->delete();
        $s2->delete();
    }

    public function test_admin_can_bulk_toggle_investments_and_projects_status()
    {
        $inv = Duandautu::create(['category_id' => 1, 'image' => 'inv1.jpg', 'status' => 1]);
        $proj = Congtrinhxaydung::create(['category_id' => 1, 'image' => 'proj1.jpg', 'status' => 1]);

        $resInv = $this->actingAs($this->admin)
            ->postJson(route('admin.investments.bulk-status'), [
                'ids'    => [$inv->duandautu_id],
                'status' => 0,
            ]);

        $resInv->assertStatus(200)->assertJson(['success' => true, 'updated' => 1, 'status' => 0]);
        $this->assertDatabaseHas('duandautu', ['duandautu_id' => $inv->duandautu_id, 'status' => 0]);

        $resProj = $this->actingAs($this->admin)
            ->postJson(route('admin.projects.bulk-status'), [
                'ids'    => [$proj->congtrinhxaydung_id],
                'status' => 0,
            ]);

        $resProj->assertStatus(200)->assertJson(['success' => true, 'updated' => 1, 'status' => 0]);
        $this->assertDatabaseHas('congtrinhxaydung', ['congtrinhxaydung_id' => $proj->congtrinhxaydung_id, 'status' => 0]);

        // Cleanup
        $inv->delete();
        $proj->delete();
    }

    public function test_bulk_delete_validation_rejects_empty_ids()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.contact.bulk-delete'), [
                'ids' => [],
            ]);

        $response->assertSessionHasErrors('ids');
    }

    public function test_bulk_status_validation_rejects_invalid_status()
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.news.bulk-status'), [
                'ids'    => [1, 2],
                'status' => 99, // Invalid: must be 0 or 1
            ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('status', $response->json('error.details'));
    }

    public function test_bulk_operations_record_audit_logs()
    {
        $c = Contact::create([
            'fullname'   => 'Audit Bulk Test',
            'email'      => 'audit_bulk@test.vn',
            'phone'      => '0901112233',
            'subject'    => 'Audit bulk',
            'message'    => 'Audit msg',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.contact.bulk-delete'), [
                'ids' => [$c->contact_id],
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'bulk_delete',
            'module' => 'tin nhắn liên hệ',
        ]);
    }
}
