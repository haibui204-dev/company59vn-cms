<?php

namespace Tests\Feature;

use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\UrlAliasDescription;
use App\Services\SlugService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * B-08 regression suite: indexed slug lookups, canonical 301s, collision
 * determinism, one-URL-per-entity SEO behaviour and the detail rate limiter.
 */
class SlugLookupAndCanonicalRedirectTest extends TestCase
{
    private const INDEXES = [
        'congtrinhxaydung' => 'uk_congtrinhxaydung_slug',
        'news' => 'uk_news_slug',
        'duandautu' => 'uk_duandautu_slug',
        'congtythanhvien' => 'uk_congtythanhvien_slug',
    ];

    public function test_slug_columns_and_unique_indexes_exist(): void
    {
        foreach (self::INDEXES as $table => $index) {
            $this->assertTrue(
                Schema::hasColumn($table, 'slug'),
                $table.' must have an indexed slug column'
            );

            $this->assertTrue(
                $this->hasIndex($table, $index),
                $table.' must have the unique index '.$index
            );
        }

        $this->assertTrue($this->hasIndex('redirects', 'idx_redirects_target_path'));
    }

    public function test_every_active_entity_has_a_backfilled_slug(): void
    {
        foreach (SlugService::TYPES as $type => $config) {
            $missing = DB::table($config['table'])
                ->where('status', 1)
                ->where(function ($query) {
                    $query->whereNull('slug')->orWhere('slug', '');
                })
                ->count();

            $this->assertSame(0, $missing, $type.' has active rows without a slug');
        }
    }

    public function test_slug_lookup_uses_the_unique_index(): void
    {
        $driver = DB::connection()->getDriverName();

        foreach (self::INDEXES as $table => $index) {
            $prefixed = DB::getTablePrefix().$table;

            if ($driver === 'sqlite') {
                $plan = DB::select(
                    'EXPLAIN QUERY PLAN SELECT * FROM '.$prefixed.' WHERE slug = ? AND status = 1 LIMIT 1',
                    ['b08-missing-slug']
                );

                $detail = strtoupper(implode(' ', array_map(
                    static fn ($row) => (string) ($row->detail ?? ''),
                    $plan
                )));

                $this->assertStringContainsString('USING INDEX', $detail, $table.' lookup must use an index');
                $this->assertStringContainsString(strtoupper($index), $detail, $table.' must use '.$index);

                continue;
            }

            $probe = DB::selectOne(
                'SELECT slug FROM `'.$prefixed.'` WHERE status = 1 AND slug IS NOT NULL LIMIT 1'
            );

            $this->assertNotNull($probe, $table.' must have at least one active slug to probe the index');

            $plan = DB::select(
                'EXPLAIN SELECT * FROM `'.$prefixed.'` WHERE slug = ? AND status = 1 LIMIT 1',
                [$probe->slug]
            );

            $this->assertSame($index, $plan[0]->key ?? null, $table.' lookup must use '.$index);
        }
    }

    public function test_unknown_slug_returns_404_with_bounded_queries_and_memory(): void
    {
        $token = uniqid('b08unknown');
        $routes = [
            '/cong-trinh/'.$token,
            '/tin-tuc/'.$token,
            '/du-an-dau-tu/'.$token,
            '/cong-ty-thanh-vien/'.$token,
        ];

        foreach ($routes as $route) {
            $before = memory_get_usage(true);
            DB::enableQueryLog();
            DB::flushQueryLog();

            $this->get($route)->assertStatus(404);

            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(
                15,
                count($queries),
                $route.' must not load content tables in a fallback loop'
            );

            $this->assertLessThan(
                64 * 1024 * 1024,
                memory_get_usage(true) - $before,
                $route.' must return 404 with bounded memory'
            );

            foreach ($queries as $query) {
                $sql = strtolower((string) ($query['query'] ?? ''));

                if (! str_contains($sql, 'oc_')) {
                    continue;
                }

                $this->assertTrue(
                    str_contains($sql, 'slug') || str_contains($sql, 'congtrinhxaydung_id')
                        || str_contains($sql, 'news_id') || str_contains($sql, 'duandautu_id')
                        || str_contains($sql, 'congtythanhvien_id') || str_contains($sql, 'url_alias')
                        || str_contains($sql, 'redirects'),
                    $route.' issued a query outside an indexed lookup: '.$sql
                );
            }
        }
    }

    public function test_legacy_numeric_urls_301_to_canonical_for_every_type(): void
    {
        foreach (SlugService::TYPES as $type => $config) {
            /** @var Model|null $entity */
            $entity = $config['model']::query()
                ->where('status', 1)
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->orderBy($config['key'])
                ->first();

            $this->assertNotNull($entity, 'fixture missing for '.$type);

            $canonical = '/'.$config['prefix'].'/'.$entity->slug;
            $response = $this->get('/'.$config['prefix'].'/'.$entity->{$config['key']});

            $response->assertStatus(301);
            $response->assertRedirect($canonical);

            $this->get($canonical)
                ->assertStatus(200)
                ->assertSee('<link rel="canonical" href="'.url($canonical).'"', false);
        }
    }

    public function test_legacy_url_alias_301s_to_canonical_without_a_loop(): void
    {
        $token = uniqid('b08alias');
        $project = $this->makeProject('B08 Alias Project '.$token);
        $aliasPath = 'b08alias-'.$token;

        $alias = UrlAliasDescription::create([
            'query' => 'congtrinhxaydung_id='.$project->congtrinhxaydung_id,
            'link_than_thien' => $aliasPath,
            'language_id' => 1,
        ]);

        // An alias for the canonical slug itself must not redirect to itself.
        $selfAlias = UrlAliasDescription::create([
            'query' => 'congtrinhxaydung_id='.$project->congtrinhxaydung_id,
            'link_than_thien' => $project->slug,
            'language_id' => 1,
        ]);

        try {
            $canonical = '/cong-trinh/'.$project->slug;

            $this->get('/'.$aliasPath)
                ->assertStatus(301)
                ->assertRedirect($canonical);

            // Prefixed legacy alias (OpenCart link used under the detail route).
            $this->get('/cong-trinh/'.$aliasPath)
                ->assertStatus(301)
                ->assertRedirect($canonical);

            // Canonical URL still returns exactly one 200.
            $this->get($canonical)->assertStatus(200);
        } finally {
            UrlAliasDescription::whereIn('url_alias_id', [$alias->url_alias_id, $selfAlias->url_alias_id])->delete();
            $this->deleteProject($project);
        }
    }

    public function test_slug_collision_suffix_is_deterministic_and_has_one_canonical(): void
    {
        $token = uniqid('b08collision');
        $name = 'B08 Collision Project '.$token;
        $first = $this->makeProject($name);
        $second = $this->makeProject($name);

        try {
            $base = \Illuminate\Support\Str::slug($name);

            $this->assertSame($base, $first->slug);
            $this->assertSame($base.'-2', $second->slug);
            $this->assertNotSame($first->slug, $second->slug);

            // One 200 per entity, each on its own canonical URL.
            $this->get('/cong-trinh/'.$first->slug)->assertStatus(200);
            $this->get('/cong-trinh/'.$second->slug)->assertStatus(200);

            // Numeric forms point at the matching canonical URL.
            $this->get('/cong-trinh/'.$first->congtrinhxaydung_id)
                ->assertStatus(301)
                ->assertRedirect('/cong-trinh/'.$first->slug);

            $this->get('/cong-trinh/'.$second->congtrinhxaydung_id)
                ->assertStatus(301)
                ->assertRedirect('/cong-trinh/'.$second->slug);

            // The suffixed slug never answers 200 for the first entity.
            $this->assertNotSame(
                $first->slug,
                $second->slug,
                'Two entities must not share a canonical URL'
            );
        } finally {
            $this->deleteProject($second);
            $this->deleteProject($first);
        }
    }

    public function test_slug_is_generated_on_create_and_stable_on_rename(): void
    {
        $token = uniqid('b08stable');
        $name = 'B08 Stable Project '.$token;
        $project = $this->makeProject($name);
        $original = $project->slug;

        $this->assertNotNull($original);
        $this->assertSame('b08-stable-project-'.strtolower($token), $original);

        CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)
            ->where('language_id', 1)
            ->update(['name' => 'B08 Renamed Project '.$token]);

        $this->assertSame(
            $original,
            Congtrinhxaydung::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->value('slug'),
            'A rename must not silently change a live canonical URL'
        );

        $this->get('/cong-trinh/'.$original)->assertStatus(200);

        $this->deleteProject($project);
    }

    public function test_redirect_targets_normalise_to_one_canonical_hop(): void
    {
        $token = uniqid('b08redirect');
        $project = $this->makeProject('B08 Redirect Project '.$token);
        $source = '/b08-old-'.$token;
        $legacyTarget = 'b08-legacy-target-'.$token;

        DB::table('redirects')->insert([
            'source_path' => $source,
            'target_path' => '/cong-trinh/'.$project->congtrinhxaydung_id,
            'status_code' => 301,
            'is_active' => 1,
            'hit_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // The old shape: numeric source -> an old, non-canonical slug target.
        DB::table('redirects')->insert([
            'source_path' => '/cong-trinh/'.$project->congtrinhxaydung_id,
            'target_path' => '/cong-trinh/'.$legacyTarget,
            'status_code' => 301,
            'is_active' => 1,
            'hit_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $canonical = '/cong-trinh/'.$project->slug;

            // Source -> canonical in one hop, not source -> numeric -> canonical.
            $this->get($source)
                ->assertStatus(301)
                ->assertRedirect($canonical);

            // Numeric source whose configured target is an old slug is also
            // normalised to the same canonical URL in one hop.
            $this->get('/cong-trinh/'.$project->congtrinhxaydung_id)
                ->assertStatus(301)
                ->assertRedirect($canonical);

            // A direct hit on the old redirect target also lands on canonical.
            $this->get('/cong-trinh/'.$legacyTarget)
                ->assertStatus(301)
                ->assertRedirect($canonical);

            $this->followingRedirects()->get($source)->assertStatus(200);
        } finally {
            DB::table('redirects')->whereIn('source_path', [$source, '/cong-trinh/'.$project->congtrinhxaydung_id])->delete();
            $this->deleteProject($project);
        }
    }

    public function test_sitemap_lists_canonical_slugs_only(): void
    {
        $response = $this->get('/sitemap.xml')->assertStatus(200);

        foreach (SlugService::TYPES as $config) {
            /** @var Model|null $entity */
            $entity = $config['model']::query()
                ->where('status', 1)
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->orderBy($config['key'])
                ->first();

            $this->assertNotNull($entity);

            $canonical = url('/'.$config['prefix'].'/'.$entity->slug);
            $numeric = url('/'.$config['prefix'].'/'.$entity->{$config['key']});

            $response->assertSee('<loc>'.$canonical.'</loc>', false);
            $response->assertDontSee('<loc>'.$numeric.'</loc>', false);
        }
    }

    public function test_detail_routes_are_rate_limited(): void
    {
        config(['slugs.detail_rate_limit' => 2]);

        $project = Congtrinhxaydung::where('status', 1)
            ->whereNotNull('slug')
            ->firstOrFail();

        $this->get('/cong-trinh/'.$project->slug)->assertStatus(200);
        $this->get('/cong-trinh/'.$project->slug)->assertStatus(200);
        $this->get('/cong-trinh/'.$project->slug)->assertStatus(429);
    }

    public function test_large_dataset_does_not_change_the_unknown_slug_cost(): void
    {
        $token = uniqid('b08bulk');
        $now = now();
        $rows = [];

        for ($i = 1; $i <= 500; $i++) {
            $rows[] = [
                'status' => 1,
                'slug' => 'b08-bulk-'.$token.'-'.$i,
                'sort_order' => 0,
                'viewed' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('congtrinhxaydung')->insert($rows);

        try {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $started = microtime(true);

            $this->get('/cong-trinh/b08-bulk-'.$token.'-missing')->assertStatus(404);

            $elapsed = microtime(true) - $started;
            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(15, count($queries));
            $this->assertLessThan(5.0, $elapsed, 'Unknown slug lookup must stay bounded with 500 rows');
        } finally {
            DB::table('congtrinhxaydung')->where('slug', 'like', 'b08-bulk-'.$token.'-%')->delete();
        }
    }

    public function test_valid_detail_routes_stay_bounded(): void
    {
        foreach (SlugService::TYPES as $config) {
            /** @var Model|null $entity */
            $entity = $config['model']::query()
                ->where('status', 1)
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->orderBy($config['key'])
                ->first();

            $this->assertNotNull($entity);

            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get('/'.$config['prefix'].'/'.$entity->slug)->assertStatus(200);
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(
                60,
                $queries,
                $config['prefix'].' canonical detail should issue a bounded query set'
            );
        }
    }

    private function makeProject(string $name): Congtrinhxaydung
    {
        $project = Congtrinhxaydung::create([
            'status' => 1,
            'sort_order' => 9999,
            'noibat' => 0,
        ]);

        CongtrinhxaydungDescription::create([
            'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
            'language_id' => 1,
            'name' => $name,
            'intro' => $name.' intro',
        ]);

        return $project->refresh();
    }

    private function deleteProject(Congtrinhxaydung $project): void
    {
        CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
        Congtrinhxaydung::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
    }

    private function hasIndex(string $table, string $index): bool
    {
        $connection = Schema::getConnection();

        if ($connection->getDriverName() === 'sqlite') {
            foreach ($connection->select("PRAGMA index_list('".$connection->getTablePrefix().$table."')") as $row) {
                if (($row->name ?? null) === $index) {
                    return true;
                }
            }

            return false;
        }

        return $connection->select('SHOW INDEX FROM `'.$connection->getTablePrefix().$table.'` WHERE Key_name = ?', [$index]) !== [];
    }
}
