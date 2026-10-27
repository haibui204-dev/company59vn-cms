<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MediaPickerTest extends TestCase
{
    use DatabaseTransactions;

    protected function getAdminUser(): User
    {
        $user = User::firstOrCreate(
            ['username' => 'admin_test_mediapicker'],
            [
                'name'     => 'Test Admin Media',
                'email'    => 'admin_media@company59.vn',
                'password' => Hash::make('password123'),
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );

        // B-05: the admin matrix denies a role-less account. Keep the fixture
        // explicit even if an older test run created it without a role.
        $user->update(['role' => 'superadmin', 'status' => 1]);

        return $user;
    }

    /**
     * Test Media Controller API returns json list of items with proper URLs.
     */
    public function test_media_api_endpoint_returns_json_items_for_admin()
    {
        $admin = $this->getAdminUser();

        // Seed a test media row
        DB::table('media')->insert([
            'uuid'       => (string) Str::uuid(),
            'disk'       => 'public',
            'file_path'  => 'uploads/projects/test_bridge_hq.webp',
            'file_name'  => 'test_bridge_hq.webp',
            'mime_type'  => 'image/webp',
            'file_size'  => 102400,
            'width'      => 1920,
            'height'     => 1080,
            'alt_text'   => 'Test Bridge',
            'title'      => 'Test Bridge',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->getJson('/cpanellogin/media/api');
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data',
                     'count'
                 ])
                 ->assertJsonFragment([
                     'file_path' => 'uploads/projects/test_bridge_hq.webp',
                     'file_name' => 'test_bridge_hq.webp'
                 ]);
    }

    /**
     * Test Media API search filter and folder filter.
     */
    public function test_media_api_search_and_folder_filtering()
    {
        $admin = $this->getAdminUser();

        DB::table('media')->insert([
            'uuid'       => (string) Str::uuid(),
            'disk'       => 'public',
            'file_path'  => 'uploads/news/military_event_2026.webp',
            'file_name'  => 'military_event_2026.webp',
            'mime_type'  => 'image/webp',
            'file_size'  => 51200,
            'width'      => 1200,
            'height'     => 800,
            'alt_text'   => 'Military Event',
            'title'      => 'Military Event',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Search by query
        $resSearch = $this->actingAs($admin)->getJson('/cpanellogin/media/api?q=military_event');
        $resSearch->assertStatus(200);
        $data = $resSearch->json('data');
        $this->assertNotEmpty($data);
        $this->assertEquals('military_event_2026.webp', $data[0]['file_name']);

        // Filter by folder
        $resFolder = $this->actingAs($admin)->getJson('/cpanellogin/media/api?folder=news');
        $resFolder->assertStatus(200);
        $dataFolder = $resFolder->json('data');
        $this->assertNotEmpty($dataFolder);
        $this->assertStringContainsString('news', $dataFolder[0]['file_path']);
    }

    /**
     * Test CMS form contains Media Library picker triggers.
     */
    public function test_hero_slide_form_renders_media_library_buttons()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/cpanellogin/hero-slides/create');
        $response->assertStatus(200)
                 ->assertSee('Chọn từ Thư Viện Media')
                 ->assertSee('global-media-picker-modal');
    }
}
