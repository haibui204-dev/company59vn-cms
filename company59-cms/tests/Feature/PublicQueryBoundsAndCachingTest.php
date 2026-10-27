<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\News;
use App\Models\UrlAliasDescription;
use App\Models\User;
use App\Services\NewsService;
use App\Services\ProjectService;
use App\Support\PublicCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * B-09: bounded public queries, cached public fragments and throttled counters.
 *
 * Every test asserts observable behaviour (row counts, query count, response
 * size) rather than the implementation detail of a cache key.
 */
class PublicQueryBoundsAndCachingTest extends TestCase
{
    // ---------------------------------------------------------------- helpers

    /** @return array<int, array<string, mixed>> */
    private function queriesContaining(array $needles): array
    {
        return collect(DB::getQueryLog())
            ->filter(function (array $entry) use ($needles): bool {
                foreach ($needles as $needle) {
                    if (str_contains($entry['query'], $needle)) {
                        return true;
                    }
                }

                return false;
            })
            ->values()
            ->all();
    }

    private function superadmin(): User
    {
        $admin = User::where('role', 'superadmin')->first();
        if ($admin) {
            return $admin;
        }

        return User::create([
            'username'      => 'b09_superadmin',
            'email'         => 'b09_superadmin@example.test',
            'fullname'      => 'B09 Superadmin',
            'password'      => Hash::make('B09-Test-Password!'),
            'role'          => 'superadmin',
            'user_group_id' => 1,
            'status'        => 1,
        ]);
    }

    private function makeProject(string $name, int $sortOrder = 0): Congtrinhxaydung
    {
        $category = Category::where('module_type', 'congtrinhxaydung')->where('status', 1)->first();

        $project = Congtrinhxaydung::create([
            'category_id' => $category?->category_id ?? 0,
            'sort_order'  => $sortOrder,
            'noibat'      => 1,
            'status'      => 1,
        ]);

        CongtrinhxaydungDescription::create([
            'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
            'language_id'         => 1,
            'name'                => $name,
            'intro'               => $name.' intro',
        ]);

        return $project->refresh();
    }

    private function deleteProject(Congtrinhxaydung $project): void
    {
        CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
        Congtrinhxaydung::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
    }

    // -------------------------------------------------------------- API bounds

    public function test_api_per_page_is_clamped_to_fifty_for_projects_and_news(): void
    {
        $projects = $this->getJson('/api/v1/projects?per_page=1000000');
        $projects->assertStatus(200);
        $this->assertSame(50, $projects->json('meta.per_page'));
        $this->assertLessThanOrEqual(50, count($projects->json('data')));

        $news = $this->getJson('/api/v1/news?per_page=1000000');
        $news->assertStatus(200);
        $this->assertSame(50, $news->json('meta.per_page'));
        $this->assertLessThanOrEqual(50, count($news->json('data.items')));
    }

    public function test_services_clamp_per_page_even_when_called_directly(): void
    {
        $this->assertSame(50, app(ProjectService::class)->getPublicProjects(null, 1000000)->perPage());
        $this->assertSame(50, app(NewsService::class)->getPublicNews(null, 1000000)->perPage());
        $this->assertSame(1, app(ProjectService::class)->getPublicProjects(null, 0)->perPage());
    }

    public function test_api_rejects_malformed_list_parameters(): void
    {
        $this->getJson('/api/v1/projects?per_page=abc')->assertStatus(422);
        $this->getJson('/api/v1/projects?per_page=999999999999999999999')->assertStatus(422);
        $this->getJson('/api/v1/news?category='.str_repeat('a', 101))->assertStatus(422);
    }

    // ---------------------------------------------------------------- homepage

    public function test_homepage_project_grid_and_html_size_are_bounded(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();

        $this->assertLessThanOrEqual(9, substr_count($html, 'class="project-card"'));
        $this->assertLessThan(160000, strlen($html), 'Homepage HTML is larger than the B-09 bound.');
    }

    public function test_homepage_eager_loads_category_descriptions_without_n_plus_one(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/')->assertStatus(200);

        $this->assertLessThanOrEqual(
            2,
            count($this->queriesContaining(['category_description'])),
            'Category descriptions must be eager-loaded (one query for the project cards and one for the filter tabs), never per project.'
        );
        $this->assertCount(
            1,
            $this->queriesContaining(['congtrinhxaydung_description']),
            'Project descriptions must be eager-loaded with one query.'
        );
    }

    public function test_homepage_fragment_is_reused_on_repeat_requests(): void
    {
        $this->get('/')->assertStatus(200);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/')->assertStatus(200);

        $this->assertCount(
            0,
            $this->queriesContaining(['congtrinhxaydung', 'category_description']),
            'The cached homepage fragment must not re-query projects or categories.'
        );
    }

    public function test_homepage_cache_is_invalidated_when_a_project_changes(): void
    {
        $this->get('/')->assertStatus(200);

        $name = 'B09 Homepage Cache Project '.uniqid();
        $project = $this->makeProject($name, -1000);

        try {
            $this->get('/')
                ->assertStatus(200)
                ->assertSee($name);
        } finally {
            $this->deleteProject($project);
        }
    }

    // ----------------------------------------------------------------- sitemap

    public function test_sitemap_is_cached_and_sends_a_cache_header(): void
    {
        $first = $this->get('/sitemap.xml');
        $first->assertStatus(200);
        $this->assertStringContainsString(
            'max-age='.(int) config('public_cache.sitemap.ttl', 900),
            (string) $first->headers->get('Cache-Control')
        );

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/sitemap.xml')->assertStatus(200);

        $this->assertCount(
            0,
            $this->queriesContaining(['congtrinhxaydung', 'oc_news', 'duandautu', 'congtythanhvien']),
            'The cached sitemap must not rebuild its content queries.'
        );
    }

    public function test_sitemap_is_invalidated_by_a_content_change(): void
    {
        $this->get('/sitemap.xml')->assertStatus(200);

        $project = $this->makeProject('B09 Sitemap Cache Project '.uniqid(), -1000);

        try {
            $this->get('/sitemap.xml')
                ->assertStatus(200)
                ->assertSee('/cong-trinh/'.$project->slug);
        } finally {
            $this->deleteProject($project);
        }
    }

    // ------------------------------------------------------ aliases / redirects

    public function test_alias_lookup_is_cached_and_invalidated_by_an_alias_change(): void
    {
        $token = uniqid('b09alias');
        $projectA = $this->makeProject('B09 Alias Project A '.$token, -1001);
        $projectB = $this->makeProject('B09 Alias Project B '.$token, -1002);
        $projectA->refresh();
        $projectB->refresh();
        $alias = UrlAliasDescription::create([
            'query'           => 'congtrinhxaydung_id='.$projectA->congtrinhxaydung_id,
            'link_than_thien' => $token,
            'language_id'     => 1,
        ]);

        try {
            // B-08: the alias is a 301 to the one canonical slug URL, not a
            // duplicate 200 response.
            $this->get('/'.$token)
                ->assertStatus(301)
                ->assertRedirect('/cong-trinh/'.$projectA->slug);

            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get('/'.$token)->assertStatus(301);
            $this->assertCount(0, $this->queriesContaining(['url_alias_description']));

            // Model update must flush the alias bucket immediately.
            $alias->update(['query' => 'congtrinhxaydung_id='.$projectB->congtrinhxaydung_id]);

            $this->get('/'.$token)
                ->assertStatus(301)
                ->assertRedirect('/cong-trinh/'.$projectB->slug);
        } finally {
            UrlAliasDescription::where('url_alias_id', $alias->url_alias_id)->delete();
            $this->deleteProject($projectB);
            $this->deleteProject($projectA);
        }
    }

    public function test_redirect_lookup_is_cached_and_hit_count_writes_are_throttled(): void
    {
        $token = uniqid('b09redirect');
        $path = '/'.$token;

        DB::table('redirects')->insert([
            'source_path' => $path,
            'target_path' => '/gioi-thieu',
            'status_code' => 301,
            'hit_count'   => 0,
            'is_active'   => true,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $redirectId = DB::table('redirects')->where('source_path', $path)->value('id');

        try {
            $this->get($path)->assertStatus(301)->assertRedirect('/gioi-thieu');

            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($path)->assertStatus(301);
            $this->assertCount(
                0,
                collect(DB::getQueryLog())
                    ->filter(fn (array $q): bool => str_contains($q['query'], 'oc_redirects')
                        && str_starts_with(ltrim($q['query']), 'select'))
                    ->values()
                    ->all(),
                'The redirect lookup must be served from cache.'
            );

            for ($i = 0; $i < 8; $i++) {
                $this->get($path)->assertStatus(301);
            }

            $this->assertSame(1, (int) DB::table('redirects')->where('id', $redirectId)->value('hit_count'));
        } finally {
            DB::table('redirects')->where('id', $redirectId)->delete();
        }
    }

    public function test_admin_redirect_delete_invalidates_the_redirect_cache(): void
    {
        $token = uniqid('b09redirectdel');
        $path = '/'.$token;

        DB::table('redirects')->insert([
            'source_path' => $path,
            'target_path' => '/gioi-thieu',
            'status_code' => 301,
            'hit_count'   => 0,
            'is_active'   => true,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $redirectId = (int) DB::table('redirects')->where('source_path', $path)->value('id');

        try {
            $this->get($path)->assertStatus(301);

            $this->actingAs($this->superadmin())
                ->delete(route('admin.redirects.destroy', $redirectId))
                ->assertRedirect(route('admin.redirects.index'));

            $this->get($path)->assertStatus(404);
        } finally {
            DB::table('redirects')->where('id', $redirectId)->delete();
        }
    }

    // ------------------------------------------------------------ view counters

    public function test_project_view_counter_is_throttled_per_visitor(): void
    {
        $project = Congtrinhxaydung::with('descriptions')
            ->where('status', 1)
            ->whereHas('descriptions')
            ->orderBy('congtrinhxaydung_id')
            ->firstOrFail();

        $original = (int) $project->viewed;
        DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->update(['viewed' => 100]);

        try {
            for ($i = 0; $i < 6; $i++) {
                $this->get('/cong-trinh/'.$project->slug)->assertStatus(200);
            }

            $this->assertSame(
                101,
                (int) DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->value('viewed'),
                'A flood from one visitor must write viewed at most once.'
            );
        } finally {
            DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->update(['viewed' => $original]);
        }
    }

    public function test_api_news_detail_view_counter_is_throttled_and_ignores_bots(): void
    {
        $news = News::with('descriptions')
            ->where('status', 1)
            ->whereHas('descriptions')
            ->orderBy('news_id')
            ->firstOrFail();

        $original = (int) $news->viewed;
        DB::table('news')->where('news_id', $news->news_id)->update(['viewed' => 200]);

        try {
            for ($i = 0; $i < 5; $i++) {
                $this->getJson('/api/v1/news/'.$news->news_id)->assertStatus(200);
            }

            $this->assertSame(
                201,
                (int) DB::table('news')->where('news_id', $news->news_id)->value('viewed')
            );

            // A crawler user agent is not counted at all.
            $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')
                ->getJson('/api/v1/news/'.$news->news_id)
                ->assertStatus(200);

            $this->assertSame(
                201,
                (int) DB::table('news')->where('news_id', $news->news_id)->value('viewed')
            );
        } finally {
            DB::table('news')->where('news_id', $news->news_id)->update(['viewed' => $original]);
        }
    }

    // ---------------------------------------------------------- cache primitives

    public function test_public_cache_can_be_disabled_and_versioned(): void
    {
        $calls = 0;
        $callback = static function () use (&$calls): string {
            $calls++;

            return 'value-'.$calls;
        };

        config(['public_cache.enabled' => false]);
        $this->assertSame('value-1', PublicCache::remember(PublicCache::CONTENT, 'test', 60, $callback));
        $this->assertSame('value-2', PublicCache::remember(PublicCache::CONTENT, 'test', 60, $callback));

        config(['public_cache.enabled' => true]);
        $this->assertSame('value-3', PublicCache::remember(PublicCache::CONTENT, 'test', 60, $callback));
        $this->assertSame('value-3', PublicCache::remember(PublicCache::CONTENT, 'test', 60, $callback));

        PublicCache::flushContent();
        $this->assertSame('value-4', PublicCache::remember(PublicCache::CONTENT, 'test', 60, $callback));
    }
}
