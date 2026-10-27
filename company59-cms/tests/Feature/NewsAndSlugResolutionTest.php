<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Congtrinhxaydung;
use App\Models\Duandautu;
use Illuminate\Support\Str;
use Tests\TestCase;

class NewsAndSlugResolutionTest extends TestCase
{
    public function test_news_can_be_viewed_by_exact_title_slug()
    {
        $news = News::with('descriptions')->where('status', 1)->first();
        $this->assertNotNull($news);

        $viName = $news->description(1)->name;
        $slug = Str::slug($viName);

        $response = $this->get('/tin-tuc/' . $slug);
        $response->assertStatus(200);
        $response->assertSee($viName);
    }

    public function test_news_can_be_viewed_by_numeric_id()
    {
        $news = News::with('descriptions')->where('status', 1)->first();
        $this->assertNotNull($news);

        $response = $this->get('/tin-tuc/' . $news->news_id);
        if ($response->getStatusCode() === 301) {
            $response = $this->followRedirects($response);
        }
        $response->assertStatus(200);
        $response->assertSee($news->description(1)->name);
    }

    public function test_user_reported_specific_news_slug_renders_successfully()
    {
        $slug = 'cong-ty-59-to-chuc-hoi-thao-the-duc-the-thao-chao-mung-ngay-thanh-lap-quan-doi-nhan-dan-viet-nam-2212';

        $targetNews = News::where('news_id', 8)->first();
        if (!$targetNews) {
            $targetNews = News::create(['news_id' => 8, 'status' => 1]);
        }
        \App\Models\NewsDescription::updateOrCreate(
            ['news_id' => 8, 'language_id' => 1],
            ['name' => 'Công ty 59 tổ chức Hội thao thể dục thể thao chào mừng ngày thành lập Quân đội nhân dân Việt Nam 22/12']
        );
        \App\Models\UrlAliasDescription::updateOrCreate(
            ['link_than_thien' => $slug],
            ['query' => 'news_id=8', 'language_id' => 1]
        );

        $response = $this->get('/tin-tuc/' . $slug);
        $response->assertStatus(200);
    }

    public function test_project_can_be_viewed_by_slug_and_id()
    {
        $project = Congtrinhxaydung::with('descriptions')->where('status', 1)->first();
        if (!$project) {
            $project = Congtrinhxaydung::create(['status' => 1]);
            \App\Models\CongtrinhxaydungDescription::create([
                'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
                'language_id'         => 1,
                'name'                => 'Dự án mẫu Xây dựng',
            ]);
        }
        $this->assertNotNull($project);

        $project->refresh();
        $slug = $project->slug;

        $respSlug = $this->get('/cong-trinh/' . $slug);
        $respSlug->assertStatus(200);

        $respId = $this->get('/cong-trinh/' . $project->congtrinhxaydung_id);
        $respId->assertStatus(301);
        $respId->assertRedirect('/cong-trinh/' . $slug);
    }

    public function test_investment_can_be_viewed_by_slug_and_id()
    {
        $investment = Duandautu::with('descriptions')->where('status', 1)->first();
        if (!$investment) {
            $investment = Duandautu::create(['status' => 1]);
            \App\Models\DuandautuDescription::create([
                'duandautu_id' => $investment->duandautu_id,
                'language_id'  => 1,
                'name'         => 'Dự án Đầu tư mẫu',
            ]);
        }
        $this->assertNotNull($investment);

        $investment->refresh();
        $slug = $investment->slug;

        $respSlug = $this->get('/du-an-dau-tu/' . $slug);
        $respSlug->assertStatus(200);

        $respId = $this->get('/du-an-dau-tu/' . $investment->duandautu_id);
        $respId->assertStatus(301);
        $respId->assertRedirect('/du-an-dau-tu/' . $slug);
    }


    public function test_news_redirect_target_slug_resolves_cleanly()
    {
        $targetNews = News::where('news_id', 2)->first();
        if (!$targetNews) {
            $targetNews = News::create(['news_id' => 2, 'status' => 1]);
            \App\Models\NewsDescription::create([
                'news_id'     => 2,
                'language_id' => 1,
                'name'        => 'Giải Pickleball mở rộng 2026',
            ]);
        }

        \Illuminate\Support\Facades\DB::table('redirects')->updateOrInsert(
            ['source_path' => '/tin-tuc/2'],
            [
                'target_path' => '/tin-tuc/tin-tuc-tong-cong-ty-59',
                'status_code' => 301,
                'is_active'   => 1,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]
        );

        $response = $this->get('/tin-tuc/tin-tuc-tong-cong-ty-59');
        $response->assertStatus(301);

        $target = $response->headers->get('Location');
        $this->assertNotNull($target);

        $this->get($target)->assertStatus(200);
    }

    public function test_news_category_slug_redirects_to_category_filter()
    {
        $cat = \App\Models\Category::firstOrCreate(
            ['slug' => 'tin-cong-ty', 'module_type' => 'news'],
            ['status' => 1, 'sort_order' => 1]
        );

        $response = $this->get('/tin-tuc/tin-cong-ty');
        $response->assertRedirect(route('news.index', ['cat' => 'tin-cong-ty']));
    }

    public function test_project_category_slug_redirects_to_category_filter()
    {
        $cat = \App\Models\Category::firstOrCreate(
            ['slug' => 'dan-dung', 'module_type' => 'congtrinhxaydung'],
            ['status' => 1, 'sort_order' => 1]
        );

        $response = $this->get('/cong-trinh/dan-dung');
        $response->assertRedirect(route('projects.index', ['cat' => 'dan-dung']));
    }

    public function test_non_existent_news_returns_404_cleanly()
    {
        $response = $this->get('/tin-tuc/non-existent-article-slug-xyz');
        $response->assertStatus(404);
    }
}
