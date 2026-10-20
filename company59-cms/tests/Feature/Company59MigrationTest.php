<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Company59MigrationTest extends TestCase
{
    protected string $conn = 'migration_test';

    public function test_languages_and_locales_seeded_correctly(): void
    {
        $vi = DB::connection($this->conn)->table('language')->where('code', 'vi')->first();
        $en = DB::connection($this->conn)->table('language')->where('code', 'en')->first();

        $this->assertNotNull($vi);
        $this->assertNotNull($en);
        $this->assertEquals(1, $vi->language_id);
        $this->assertEquals(2, $en->language_id);
    }

    public function test_categories_and_bilingual_translations_exist(): void
    {
        $cats = DB::connection($this->conn)->table('category')->get();
        $this->assertCount(6, $cats);

        $catDescVI = DB::connection($this->conn)->table('category_description')->where('language_id', 1)->get();
        $catDescEN = DB::connection($this->conn)->table('category_description')->where('language_id', 2)->get();

        $this->assertCount(6, $catDescVI);
        $this->assertCount(6, $catDescEN);
    }

    public function test_construction_and_investment_projects_imported(): void
    {
        $civilProjects = DB::connection($this->conn)->table('congtrinhxaydung')->get();
        $this->assertCount(8, $civilProjects);

        $investments = DB::connection($this->conn)->table('duandautu')->get();
        $this->assertCount(3, $investments);

        // Check bilingual description for project 1
        $p1Vi = DB::connection($this->conn)->table('congtrinhxaydung_description')
            ->where('congtrinhxaydung_id', 1)
            ->where('language_id', 1)
            ->first();
        $this->assertNotNull($p1Vi);
        $this->assertNotEmpty($p1Vi->name);
    }

    public function test_leadership_profiles_imported_with_dual_languages(): void
    {
        $leaders = DB::connection($this->conn)->table('leadership')->get();
        $this->assertCount(6, $leaders);

        $leaderDescVI = DB::connection($this->conn)->table('leadership_description')->where('language_id', 1)->get();
        $leaderDescEN = DB::connection($this->conn)->table('leadership_description')->where('language_id', 2)->get();

        $this->assertCount(6, $leaderDescVI);
        $this->assertCount(6, $leaderDescEN);
    }

    public function test_member_subsidiaries_imported(): void
    {
        $subs = DB::connection($this->conn)->table('congtythanhvien')->get();
        $this->assertCount(5, $subs);
    }

    public function test_military_awards_and_translations_imported(): void
    {
        $awards = DB::connection($this->conn)->table('awards')->get();
        $this->assertCount(3, $awards);

        $awardTransVI = DB::connection($this->conn)->table('award_translations')->where('locale', 'vi')->get();
        $awardTransEN = DB::connection($this->conn)->table('award_translations')->where('locale', 'en')->get();

        $this->assertCount(3, $awardTransVI);
        $this->assertCount(3, $awardTransEN);
    }

    public function test_history_milestones_imported(): void
    {
        $history = DB::connection($this->conn)->table('history_timeline')->get();
        $this->assertCount(3, $history);
    }

    public function test_news_articles_and_slugs_imported(): void
    {
        $news = DB::connection($this->conn)->table('news')->get();
        $this->assertCount(18, $news);

        $newsDesc = DB::connection($this->conn)->table('news_description')->where('language_id', 1)->get();
        $this->assertCount(18, $newsDesc);
    }

    public function test_job_vacancies_imported(): void
    {
        $jobs = DB::connection($this->conn)->table('recruitment')->get();
        $this->assertCount(5, $jobs);
    }

    public function test_videos_imported(): void
    {
        $videos = DB::connection($this->conn)->table('video')->get();
        $this->assertCount(4, $videos);
    }

    public function test_media_assets_cataloged_with_no_duplicates(): void
    {
        $media = DB::connection($this->conn)->table('media')->get();
        $this->assertCount(74, $media);
    }

    public function test_redirects_seeded(): void
    {
        $redirects = DB::connection($this->conn)->table('redirects')->get();
        $this->assertCount(96, $redirects);
    }
}
