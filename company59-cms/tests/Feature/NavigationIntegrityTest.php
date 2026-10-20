<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuDescription;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NavigationIntegrityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LanguageSeeder::class);
        $this->seed(SettingSeeder::class);
        $this->seed(MenuSeeder::class);
        Cache::flush();
    }

    public function test_main_navigation_contains_active_root_items(): void
    {
        $rootMenus = Menu::where('parent_id', 0)->where('status', 1)->get();
        $this->assertGreaterThanOrEqual(7, $rootMenus->count());

        $viTitles = $rootMenus->map(fn($m) => $m->description(1)?->name)->filter()->toArray();
        $this->assertContains('GIỚI THIỆU', $viTitles);
        $this->assertContains('ĐƠN VỊ THÀNH VIÊN', $viTitles);
        $this->assertContains('CÔNG TRÌNH XÂY DỰNG', $viTitles);
        $this->assertContains('DỰ ÁN ĐẦU TƯ', $viTitles);
        $this->assertContains('TIN TỨC', $viTitles);
        $this->assertContains('TUYỂN DỤNG', $viTitles);
        $this->assertContains('LIÊN HỆ', $viTitles);
    }

    public function test_navigation_parent_child_hierarchy_and_dropdowns(): void
    {
        $aboutMenu = Menu::with('children')->find(1);
        $this->assertNotNull($aboutMenu);
        $this->assertEquals(4, $aboutMenu->children->count());

        $constructionMenu = Menu::with('children')->find(3);
        $this->assertNotNull($constructionMenu);
        $this->assertEquals(4, $constructionMenu->children->count());
    }

    public function test_navigation_bilingual_translations(): void
    {
        $rootMenus = Menu::with('descriptions')->where('parent_id', 0)->get();

        foreach ($rootMenus as $menu) {
            $viDesc = $menu->description(1);
            $enDesc = $menu->description(2);

            $this->assertNotNull($viDesc, "Missing Vietnamese translation for menu ID {$menu->menu_id}");
            $this->assertNotEmpty($viDesc->name);
            $this->assertNotNull($enDesc, "Missing English translation for menu ID {$menu->menu_id}");
            $this->assertNotEmpty($enDesc->name);
        }
    }

    public function test_public_navigation_api_endpoint_v1(): void
    {
        $responseVi = $this->getJson('/api/v1/navigation?lang=vi');
        $responseVi->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.locale', 'vi')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'locale',
                    'count',
                    'items' => [
                        '*' => ['id', 'title', 'link', 'type', 'children']
                    ]
                ]
            ]);

        $responseEn = $this->getJson('/api/v1/navigation?lang=en');
        $responseEn->assertStatus(200)
            ->assertJsonPath('data.locale', 'en');
    }

    public function test_frontend_header_renders_navigation_items(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('class="main-nav"', false);
        $response->assertSee('GIỚI THIỆU');
        $response->assertSee('CÔNG TRÌNH XÂY DỰNG');
        $response->assertSee('ĐƠN VỊ THÀNH VIÊN');
    }

    public function test_frontend_sidemenu_drawer_renders_navigation(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('id="sidemenu-drawer"', false);
        $response->assertSee('class="drawer-nav-list"', false);
    }

    public function test_inactive_menu_items_are_hidden(): void
    {
        Menu::where('menu_id', 7)->update(['status' => 0]);
        Cache::flush();

        $response = $this->getJson('/api/v1/navigation?lang=vi');
        $response->assertStatus(200);

        $titles = collect($response->json('data.items'))->pluck('id')->toArray();
        $this->assertNotContains(7, $titles);
    }

    public function test_all_navigation_links_lead_to_valid_routes_without_broken_hashes_or_404s(): void
    {
        $allMenus = Menu::where('status', 1)->get();

        foreach ($allMenus as $menu) {
            $link = $menu->link;
            $this->assertNotEmpty($link, "Menu ID {$menu->menu_id} has an empty link");
            $this->assertFalse(str_starts_with($link, '#'), "Menu ID {$menu->menu_id} uses relative anchor '{$link}' which breaks on non-home pages");

            // Extract path without query parameters
            $path = parse_url($link, PHP_URL_PATH);
            $response = $this->get('/' . ltrim($path, '/'));

            $this->assertContains(
                $response->getStatusCode(),
                [200, 301, 302],
                "Menu ID {$menu->menu_id} link '{$link}' returned unexpected status {$response->getStatusCode()}"
            );
        }
    }
}
