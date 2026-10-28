<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UrlRedirectMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::table('redirects')->updateOrInsert(['source_path' => '/gioi-thieu.html'], ['target_path' => '/gioi-thieu', 'status_code' => 301, 'is_active' => 1, 'hit_count' => 0]);
        DB::table('redirects')->updateOrInsert(['source_path' => '/tuyen-dung.html'], ['target_path' => '/tuyen-dung', 'status_code' => 301, 'is_active' => 1, 'hit_count' => 0]);
        DB::table('redirects')->updateOrInsert(['source_path' => '/lien-he.html'], ['target_path' => '/lien-he', 'status_code' => 301, 'is_active' => 1, 'hit_count' => 0]);
    }

    public function test_legacy_html_url_redirects_with_301(): void
    {
        $response = $this->get('/gioi-thieu.html');
        $response->assertStatus(301);
        $response->assertRedirect('/gioi-thieu');
    }

    public function test_legacy_careers_html_url_redirects_with_301(): void
    {
        $response = $this->get('/tuyen-dung.html');
        $response->assertStatus(301);
        $response->assertRedirect('/tuyen-dung');
    }

    public function test_legacy_contact_html_url_redirects_with_301(): void
    {
        $response = $this->get('/lien-he.html');
        $response->assertStatus(301);
        $response->assertRedirect('/lien-he');
    }

    public function test_legacy_opencart_query_string_redirects_with_301(): void
    {
        $response = $this->get('/?route=information/congtrinhxaydung&congtrinhxaydung_id=5');
        $response->assertStatus(301);

        $project = \App\Models\Congtrinhxaydung::where('congtrinhxaydung_id', 5)->first();
        $this->assertNotNull($project);
        $this->assertNotNull($project->slug);
        $response->assertRedirect('/cong-trinh/'.$project->slug);
    }

    public function test_redirect_hit_counter_increments(): void
    {
        $initialHit = DB::table('redirects')->where('source_path', '/gioi-thieu.html')->value('hit_count') ?? 0;

        $this->get('/gioi-thieu.html');

        $updatedHit = DB::table('redirects')->where('source_path', '/gioi-thieu.html')->value('hit_count');
        $this->assertGreaterThan($initialHit, $updatedHit);
    }

    public function test_unmapped_legacy_opencart_route_redirects_home_instead_of_rendering_a_duplicate(): void
    {
        $this->get('/?route=product/product&product_id=1')
            ->assertStatus(301)
            ->assertRedirect('/');

        $this->get('/index.php?route=product/product&product_id=1')
            ->assertStatus(301)
            ->assertRedirect('/');
    }

    public function test_legacy_static_opencart_routes_map_to_canonical_pages(): void
    {
        $this->get('/?route=information/contact')->assertStatus(301)->assertRedirect('/lien-he');
        $this->get('/?route=product/search')->assertStatus(301)->assertRedirect('/tim-kiem');
        $this->get('/?route=news/news')->assertStatus(301)->assertRedirect('/tin-tuc');
    }
}
