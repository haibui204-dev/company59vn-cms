<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\Duandautu;
use App\Models\DuandautuDescription;
use App\Models\News;
use App\Models\NewsDescription;
use App\Models\User;
use Tests\TestCase;

/**
 * B-16 admin content workflows: draft/publish visibility, featured/hot flags,
 * authenticated preview (noindex/no-store) and partial-update preservation.
 *
 * The suite uses the shared testing.sqlite fixture, so every row created here
 * is removed in tearDown() to keep later tests independent.
 */
class AdminContentWorkflowTest extends TestCase
{
    /** @var array<int, int> */
    private array $newsIds = [];

    /** @var array<int, int> */
    private array $projectIds = [];

    /** @var array<int, int> */
    private array $investmentIds = [];

    /** @var array<int, int> */
    private array $categoryIds = [];

    /** @var array<int, int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if ($this->newsIds !== []) {
            \App\Models\NewsImage::whereIn('news_id', $this->newsIds)->delete();
            NewsDescription::whereIn('news_id', $this->newsIds)->delete();
            News::whereIn('news_id', $this->newsIds)->delete();
        }

        if ($this->projectIds !== []) {
            \App\Models\CongtrinhxaydungImage::whereIn('congtrinhxaydung_id', $this->projectIds)->delete();
            CongtrinhxaydungDescription::whereIn('congtrinhxaydung_id', $this->projectIds)->delete();
            Congtrinhxaydung::whereIn('congtrinhxaydung_id', $this->projectIds)->delete();
        }

        if ($this->investmentIds !== []) {
            \App\Models\DuandautuImage::whereIn('duandautu_id', $this->investmentIds)->delete();
            DuandautuDescription::whereIn('duandautu_id', $this->investmentIds)->delete();
            Duandautu::whereIn('duandautu_id', $this->investmentIds)->delete();
        }

        if ($this->categoryIds !== []) {
            Category::whereIn('category_id', $this->categoryIds)->delete();
        }

        if ($this->userIds !== []) {
            User::whereIn('user_id', $this->userIds)->delete();
        }

        parent::tearDown();
    }

    private function admin(): User
    {
        return $this->makeUser('b16_workflow_admin', 'superadmin');
    }

    private function editor(): User
    {
        return $this->makeUser('b16_workflow_editor', 'editor');
    }

    private function makeUser(string $username, string $role): User
    {
        $user = User::updateOrCreate(
            ['username' => $username],
            [
                'email' => $username.'@company59.test',
                'fullname' => 'B16 Workflow Tester',
                'password' => bcrypt('StrongPass123!'),
                'role' => $role,
                'status' => 1,
            ]
        );

        if ($user->wasRecentlyCreated) {
            $this->userIds[] = $user->user_id;
        }

        return $user;
    }

    private function newsCategory(): Category
    {
        return $this->category('news', 'b16-news-category');
    }

    private function projectCategory(): Category
    {
        return $this->category('congtrinhxaydung', 'b16-project-category');
    }

    private function category(string $module, string $slug): Category
    {
        $category = Category::firstOrCreate(
            ['slug' => $slug],
            ['module_type' => $module, 'parent_id' => 0, 'sort_order' => 99, 'status' => 1]
        );

        if ($category->wasRecentlyCreated) {
            $this->categoryIds[] = $category->category_id;
        }

        return $category;
    }

    private function makeNews(string $suffix, int $status, int $hot = 0): News
    {
        $news = News::create([
            'category_id' => $this->newsCategory()->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'tinhot' => $hot,
            'sort_order' => 1,
            'status' => $status,
            'viewed' => 0,
        ]);

        $this->newsIds[] = $news->news_id;

        NewsDescription::create([
            'news_id' => $news->news_id,
            'language_id' => 1,
            'name' => 'B16 News '.$suffix,
            'intro' => 'B16 intro '.$suffix,
            'description' => '<p>B16 body '.$suffix.'</p>',
        ]);

        NewsDescription::create([
            'news_id' => $news->news_id,
            'language_id' => 2,
            'name' => 'B16 News EN '.$suffix,
            'intro' => 'B16 intro EN '.$suffix,
            'description' => '<p>B16 body EN '.$suffix.'</p>',
        ]);

        return $news->refresh();
    }

    private function makeProject(string $suffix, int $status, int $featured = 0): Congtrinhxaydung
    {
        $project = Congtrinhxaydung::create([
            'category_id' => $this->projectCategory()->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'location' => 'Hà Nội',
            'scale' => '10 ha',
            'noibat' => $featured,
            'sort_order' => 1,
            'status' => $status,
            'viewed' => 0,
        ]);

        $this->projectIds[] = $project->congtrinhxaydung_id;

        CongtrinhxaydungDescription::create([
            'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
            'language_id' => 1,
            'name' => 'B16 Project '.$suffix,
            'intro' => 'B16 project intro '.$suffix,
            'description' => '<p>B16 project body '.$suffix.'</p>',
        ]);

        CongtrinhxaydungDescription::create([
            'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
            'language_id' => 2,
            'name' => 'B16 Project EN '.$suffix,
            'intro' => 'B16 project intro EN '.$suffix,
            'description' => '<p>B16 project body EN '.$suffix.'</p>',
        ]);

        return $project->refresh();
    }

    public function test_draft_news_is_not_public_and_published_news_is_public(): void
    {
        $news = $this->makeNews('visibility', 0);
        $this->assertNotSame('', (string) $news->slug);

        $this->get('/tin-tuc/'.$news->slug)->assertNotFound();
        // Drafts must not leak through the public API or the sitemap either.
        $this->get('/api/v1/news')->assertOk()->assertDontSee($news->slug);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($news->slug);

        $news->update(['status' => 1]);

        $this->get('/tin-tuc/'.$news->slug)
            ->assertOk()
            ->assertSee('B16 News visibility');
    }

    public function test_draft_project_is_not_public_and_published_project_is_public(): void
    {
        $project = $this->makeProject('visibility', 0);
        $this->assertNotSame('', (string) $project->slug);

        $this->get('/cong-trinh/'.$project->slug)->assertNotFound();
        $this->get('/api/v1/projects')->assertOk()->assertDontSee($project->slug);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($project->slug);

        $project->update(['status' => 1]);

        $this->get('/cong-trinh/'.$project->slug)
            ->assertOk()
            ->assertSee('B16 Project visibility');
    }

    public function test_preview_requires_admin_authentication_and_never_exposes_a_draft_publicly(): void
    {
        $news = $this->makeNews('guest-preview', 0);

        $this->assertGuest();
        $this->get(route('admin.previews.news', $news->news_id))
            ->assertRedirect(route('admin.login'));

        $this->get('/tin-tuc/'.$news->slug)->assertNotFound();
    }

    public function test_admin_can_preview_a_draft_news_with_noindex_and_no_store(): void
    {
        $news = $this->makeNews('draft-preview', 0, 1);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.previews.news', $news->news_id))
            ->assertOk()
            ->assertSee('B16 News draft-preview')
            ->assertSee('Chế độ xem trước');

        $html = $response->getContent();
        $this->assertStringContainsString('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertSame(1, substr_count($html, '<link rel="canonical"'));
        $this->assertStringContainsString(
            '<link rel="canonical" href="'.route('admin.previews.news', $news->news_id).'">',
            $html
        );
        // Preview must not advertise hreflang alternates for a draft.
        $this->assertSame(0, substr_count($html, '<link rel="alternate" hreflang='));

        // Preview must not count as a public view.
        $this->assertSame(0, (int) $news->fresh()->viewed);
        // The draft remains private after the preview.
        $this->get('/tin-tuc/'.$news->slug)->assertNotFound();
    }

    public function test_editor_can_preview_a_draft_but_has_no_delete_right(): void
    {
        $news = $this->makeNews('editor-preview', 0);
        $editor = $this->editor();

        $this->actingAs($editor)
            ->get(route('admin.previews.news', $news->news_id))
            ->assertOk()
            ->assertSee('B16 News editor-preview');

        $this->actingAs($editor)
            ->delete(route('admin.news.destroy', $news->news_id))
            ->assertForbidden();
    }

    public function test_admin_can_preview_a_draft_project_with_noindex(): void
    {
        $project = $this->makeProject('draft-preview', 0, 1);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.previews.projects', $project->congtrinhxaydung_id))
            ->assertOk()
            ->assertSee('B16 Project draft-preview');

        $this->assertStringContainsString('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $response->getContent());
    }

    public function test_news_form_round_trips_draft_status_and_hot_flag(): void
    {
        $category = $this->newsCategory();
        $admin = $this->admin();

        $payload = [
            'category_id' => $category->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Form News Round Trip',
            'vi_intro' => 'B16 summary',
            'vi_description' => '<p>B16 body</p>',
            'en_name' => 'B16 Form News Round Trip EN',
            'en_intro' => 'B16 summary EN',
            'en_description' => '<p>B16 body EN</p>',
            'status' => 0,
            'tinhot' => 1,
        ];

        $this->actingAs($admin)->post(route('admin.news.store'), $payload)
            ->assertRedirect(route('admin.news.index'));

        $news = News::whereHas('descriptions', fn ($q) => $q->where('name', 'B16 Form News Round Trip'))->firstOrFail();
        $this->newsIds[] = $news->news_id;
        $this->assertSame(0, (int) $news->status);
        $this->assertSame(1, (int) $news->tinhot);

        $this->actingAs($admin)->put(route('admin.news.update', $news->news_id), [
            'category_id' => $category->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Form News Round Trip Updated',
            'en_name' => 'B16 Form News Round Trip Updated EN',
            'status' => 1,
            'tinhot' => 0,
        ])->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertSame(1, (int) $news->status);
        $this->assertSame(0, (int) $news->tinhot);
    }

    public function test_project_form_round_trips_draft_status_and_featured_flag(): void
    {
        $category = $this->projectCategory();
        $admin = $this->admin();

        $payload = [
            'category_id' => $category->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Form Project Round Trip',
            'vi_intro' => 'B16 project summary',
            'vi_description' => '<p>B16 project body</p>',
            'en_name' => 'B16 Form Project Round Trip EN',
            'en_intro' => 'B16 project summary EN',
            'en_description' => '<p>B16 project body EN</p>',
            'status' => 0,
            'noibat' => 1,
        ];

        $this->actingAs($admin)->post(route('admin.projects.store'), $payload)
            ->assertRedirect(route('admin.projects.index'));

        $project = Congtrinhxaydung::whereHas(
            'descriptions',
            fn ($q) => $q->where('name', 'B16 Form Project Round Trip')
        )->firstOrFail();
        $this->projectIds[] = $project->congtrinhxaydung_id;
        $this->assertSame(0, (int) $project->status);
        $this->assertSame(1, (int) $project->noibat);

        $this->actingAs($admin)->put(route('admin.projects.update', $project->congtrinhxaydung_id), [
            'category_id' => $category->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Form Project Round Trip Updated',
            'en_name' => 'B16 Form Project Round Trip Updated EN',
            'status' => 1,
            'noibat' => 0,
        ])->assertRedirect(route('admin.projects.index'));

        $project->refresh();
        $this->assertSame(1, (int) $project->status);
        $this->assertSame(0, (int) $project->noibat);
    }

    public function test_absent_news_workflow_fields_are_preserved_on_update(): void
    {
        $news = $this->makeNews('preserve-news', 1, 1);
        $category = $this->newsCategory();

        $this->actingAs($this->admin())->put(route('admin.news.update', $news->news_id), [
            'category_id' => $category->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Preserve News Updated',
            'en_name' => 'B16 Preserve News Updated EN',
        ])->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertSame(1, (int) $news->status);
        $this->assertSame(1, (int) $news->tinhot);
    }

    public function test_absent_project_workflow_fields_are_preserved_on_update(): void
    {
        $project = $this->makeProject('preserve-project', 1, 1);
        $category = $this->projectCategory();

        $this->actingAs($this->admin())->put(route('admin.projects.update', $project->congtrinhxaydung_id), [
            'category_id' => $category->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Preserve Project Updated',
            'en_name' => 'B16 Preserve Project Updated EN',
        ])->assertRedirect(route('admin.projects.index'));

        $project->refresh();
        $this->assertSame(1, (int) $project->status);
        $this->assertSame(1, (int) $project->noibat);
    }

    public function test_new_news_and_project_default_to_draft_when_status_is_absent(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'category_id' => $this->newsCategory()->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Default Draft News',
            'en_name' => 'B16 Default Draft News EN',
        ])->assertRedirect(route('admin.news.index'));

        $news = News::whereHas('descriptions', fn ($q) => $q->where('name', 'B16 Default Draft News'))->firstOrFail();
        $this->newsIds[] = $news->news_id;
        $this->assertSame(0, (int) $news->status);
        $this->assertSame(0, (int) $news->tinhot);

        $this->actingAs($admin)->post(route('admin.projects.store'), [
            'category_id' => $this->projectCategory()->category_id,
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Default Draft Project',
            'en_name' => 'B16 Default Draft Project EN',
        ])->assertRedirect(route('admin.projects.index'));

        $project = Congtrinhxaydung::whereHas(
            'descriptions',
            fn ($q) => $q->where('name', 'B16 Default Draft Project')
        )->firstOrFail();
        $this->projectIds[] = $project->congtrinhxaydung_id;
        $this->assertSame(0, (int) $project->status);
        $this->assertSame(0, (int) $project->noibat);
    }

    public function test_admin_edit_forms_show_publish_state_and_preview_link(): void
    {
        $news = $this->makeNews('edit-badge', 0);
        $project = $this->makeProject('edit-badge', 1);

        $this->actingAs($this->admin())
            ->get(route('admin.news.edit', $news->news_id))
            ->assertOk()
            ->assertSee('Bản nháp')
            ->assertSee(route('admin.previews.news', $news->news_id), false)
            ->assertSee('data-seo-preview', false)
            ->assertSee('name="status" value="0"', false);

        $this->actingAs($this->admin())
            ->get(route('admin.projects.edit', $project->congtrinhxaydung_id))
            ->assertOk()
            ->assertSee('Đã xuất bản')
            ->assertSee(route('admin.previews.projects', $project->congtrinhxaydung_id), false)
            ->assertSee('data-seo-preview', false);
    }

    public function test_admin_news_list_links_drafts_to_the_preview_and_published_rows_to_clean_slugs(): void
    {
        $published = $this->makeNews('list-published', 1);
        $draft = $this->makeNews('list-draft', 0);

        // Keep both rows on the first paginated page of the shared fixture.
        $published->update(['sort_order' => -1000]);
        $draft->update(['sort_order' => -999]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee(route('admin.previews.news', $draft->news_id), false)
            ->assertSee(url('/tin-tuc/'.$published->slug), false);

        // The B-13 locale default must never leak a ?locale= query into the
        // public link generated from the admin screen.
        $response->assertDontSee(url('/tin-tuc/'.$published->slug).'?locale=', false);
    }

    public function test_investment_status_is_preserved_when_absent_and_unpublishes_when_posted_zero(): void
    {
        $investment = Duandautu::create([
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'project_status' => 'Đang triển khai',
            'status' => 1,
        ]);
        $this->investmentIds[] = $investment->duandautu_id;

        DuandautuDescription::create([
            'duandautu_id' => $investment->duandautu_id,
            'language_id' => 1,
            'name' => 'B16 Investment Preserve',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.investments.update', $investment->duandautu_id), [
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Investment Preserve Updated',
            'en_name' => 'B16 Investment Preserve Updated EN',
        ])->assertRedirect(route('admin.investments.index'));

        $this->assertSame(1, (int) $investment->fresh()->status);

        $this->actingAs($admin)->put(route('admin.investments.update', $investment->duandautu_id), [
            'image' => 'images/hero/hero_banner_defense_hq.jpg',
            'vi_name' => 'B16 Investment Unpublished',
            'en_name' => 'B16 Investment Unpublished EN',
            'status' => 0,
        ])->assertRedirect(route('admin.investments.index'));

        $this->assertSame(0, (int) $investment->fresh()->status);
    }
}
