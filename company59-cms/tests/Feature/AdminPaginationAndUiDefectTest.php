<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPaginationAndUiDefectTest extends TestCase
{
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'superadmin_ui_test'],
            [
                'password' => Hash::make('password123'),
                'email'    => 'superadmin_ui@test.vn',
                'fullname' => 'Super Admin UI Test',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    public function test_lang_page_renders_clean_pagination_without_unconstrained_svgs(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            \App\Models\Lang::firstOrCreate(
                ['key' => "test_key_{$i}", 'module' => 'test'],
                ['date_added' => now(), 'date_modified' => now()]
            );
        }

        $response = $this->actingAs($this->admin)->get('/cpanellogin/lang');

        $response->assertStatus(200);
        $response->assertSee('pagination-wrapper');
        $response->assertSee('pagination-list');
        $response->assertDontSee('<svg class="w-5 h-5"', false);
    }

    public function test_projects_page_renders_clean_pagination(): void
    {
        $response = $this->actingAs($this->admin)->get('/cpanellogin/projects');

        $response->assertStatus(200);
        $response->assertDontSee('<svg class="w-5 h-5"', false);
    }

    public function test_redirects_page_renders_clean_pagination(): void
    {
        $response = $this->actingAs($this->admin)->get('/cpanellogin/redirects');

        $response->assertStatus(200);
        $response->assertDontSee('<svg class="w-5 h-5"', false);
    }

    public function test_awards_page_renders_clean_pagination(): void
    {
        $response = $this->actingAs($this->admin)->get('/cpanellogin/awards');

        $response->assertStatus(200);
        $response->assertDontSee('<svg class="w-5 h-5"', false);
    }
}
