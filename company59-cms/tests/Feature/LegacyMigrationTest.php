<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::table('news')->count() === 0) {
            $newsId = DB::table('news')->insertGetId([
                'category_id' => 1,
                'image'       => 'images/news/sample.jpg',
                'status'      => 1,
                'sort_order'  => 1,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            DB::table('news_description')->insertOrIgnore([
                'news_id'     => $newsId,
                'language_id' => 1,
                'name'        => 'Tin tức Tổng công ty 59',
                'intro'       => 'Giới thiệu tin tức',
                'description' => '<p>Nội dung tin tức</p>',
            ]);
        }

        Artisan::call('app:migrate-legacy-data');
    }

    public function test_target_schema_tables_are_populated_after_migration(): void
    {
        // Assert media table has records
        $this->assertGreaterThan(0, DB::table('media')->count());

        // Assert project categories and translations
        $this->assertGreaterThan(0, DB::table('project_categories')->count());
        $this->assertGreaterThan(0, DB::table('project_category_translations')->count());

        // Assert projects and translations
        $this->assertGreaterThan(0, DB::table('projects')->count());
        $this->assertGreaterThan(0, DB::table('project_translations')->count());

        // Assert news and translations
        $this->assertGreaterThan(0, DB::table('news_articles')->count());
        $this->assertGreaterThan(0, DB::table('news_article_translations')->count());

        // Assert RBAC roles
        $this->assertDatabaseHas('roles', ['name' => 'superadmin']);
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        $this->assertDatabaseHas('roles', ['name' => 'editor']);

        // Assert 301 redirects table
        $this->assertDatabaseHas('redirects', ['source_path' => '/gioi-thieu.html', 'target_path' => '/gioi-thieu']);
    }

    public function test_migration_command_runs_idempotently_without_errors(): void
    {
        $exitCode = Artisan::call('app:migrate-legacy-data');
        $this->assertEquals(0, $exitCode);
    }
}
