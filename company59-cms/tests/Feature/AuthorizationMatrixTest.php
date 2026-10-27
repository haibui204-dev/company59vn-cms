<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungDescription;
use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\News;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationMatrixTest extends TestCase
{
    private User $editor;
    private User $admin;
    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->editor = $this->makeUser('matrix_editor_test', 'editor');
        $this->admin = $this->makeUser('matrix_admin_test', 'admin');
        $this->superadmin = $this->makeUser('matrix_superadmin_test', 'superadmin');
    }

    private function makeUser(string $username, ?string $role): User
    {
        $user = User::firstOrCreate(
            ['username' => $username],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => $username . '@test.vn',
                'fullname' => 'Matrix ' . ucfirst((string) $role),
                'role'     => $role,
                'status'   => 1,
            ]
        );

        $user->update(['role' => $role, 'status' => 1]);

        return $user;
    }

    private function makeProject(): Congtrinhxaydung
    {
        return Congtrinhxaydung::create([
            'category_id' => 0,
            'sort_order'  => 1,
            'status'      => 1,
        ]);
    }

    private function makeNews(): News
    {
        return News::create([
            'category_id' => 0,
            'sort_order'  => 1,
            'status'      => 1,
            'viewed'      => 0,
        ]);
    }

    private function makeCandidate(string $token = 'B05Cand'): Formtuyendung
    {
        return Formtuyendung::create([
            'fullname' => $token . ' Candidate',
            'email'    => strtolower($token) . '@example.test',
            'phone'    => '0900000059',
            'position' => 'QA',
        ]);
    }

    private function makeContact(string $token = 'B05Contact'): Contact
    {
        return Contact::create([
            'fullname' => $token . ' Contact',
            'email'    => strtolower($token) . '@example.test',
            'phone'    => '0911000059',
            'subject'  => 'Synthetic B-05 fixture',
            'message'  => 'Synthetic fixture, no real personal data.',
            'status'   => 0,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function quickSearchUrls(User $user, string $query): array
    {
        $response = $this->actingAs($user)
            ->getJson('/cpanellogin/api/quick-search?q=' . urlencode($query));

        $response->assertStatus(200);

        $urls = [];
        foreach ((array) $response->json('results') as $group) {
            foreach ((array) ($group['items'] ?? []) as $item) {
                $urls[] = $item['url'] ?? '';
            }
        }

        return $urls;
    }

    // ---------------------------------------------------------------------
    // Existing behaviour (single delete, bulk, export, CV, settings)
    // ---------------------------------------------------------------------

    public function test_editor_cannot_delete_a_single_record(): void
    {
        $category = Category::create([
            'parent_id'   => 0,
            'module_type' => 'news',
            'slug'        => 'matrix-delete-' . uniqid(),
            'sort_order'  => 1,
            'status'      => 1,
        ]);

        $this->actingAs($this->editor)
            ->delete('/cpanellogin/categories/' . $category->category_id)
            ->assertStatus(403);

        $this->assertDatabaseHas('category', ['category_id' => $category->category_id]);

        $category->delete();
    }

    public function test_editor_cannot_bulk_delete_or_bulk_status(): void
    {
        $contact = $this->makeContact('B05BulkContact');

        try {
            $this->actingAs($this->editor)
                ->post(route('admin.contact.bulk-delete'), ['ids' => [$contact->contact_id]])
                ->assertStatus(403);

            $this->assertDatabaseHas('contact', ['contact_id' => $contact->contact_id]);

            $this->actingAs($this->editor)
                ->post(route('admin.hero-slides.bulk-status'), ['ids' => [1], 'status' => 0])
                ->assertStatus(403);
        } finally {
            $contact->delete();
        }
    }

    public function test_editor_cannot_export_pii_or_audit_logs(): void
    {
        $this->actingAs($this->editor)
            ->get(route('admin.export.csv', ['module' => 'contact']))
            ->assertStatus(403);

        $this->actingAs($this->editor)
            ->get(route('admin.audit-logs.export'))
            ->assertStatus(403);

        $this->actingAs($this->editor)
            ->post(route('admin.equipment.import-csv'))
            ->assertStatus(403);
    }

    public function test_editor_cannot_download_candidate_cvs(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/cv/matrix_cv.pdf', 'pdf');

        $candidate = Formtuyendung::create([
            'fullname' => 'Matrix Candidate',
            'email'    => 'matrix-candidate-' . uniqid() . '@example.com',
            'phone'    => '0900000000',
            'cv_file'  => 'private/cv/matrix_cv.pdf',
        ]);

        try {
            $this->actingAs($this->editor)
                ->get(route('admin.formtuyendung.download', $candidate->formtuyendung_id))
                ->assertStatus(403);

            $this->actingAs($this->editor)
                ->post(route('admin.formtuyendung.bulk-download-zip'), [
                    'ids' => [$candidate->formtuyendung_id],
                ])
                ->assertStatus(403);
        } finally {
            $candidate->delete();
        }
    }

    public function test_editor_cannot_update_settings_or_write_tracking_keys(): void
    {
        $originalGa = Setting::where('key', 'config_google_analytics')->value('value');
        $originalMap = Setting::where('key', 'config_map_iframe')->value('value');

        try {
            Setting::setKey('config_google_analytics', 'original-safe-value', 'tracking');

            $this->actingAs($this->editor)
                ->post(route('admin.settings.update'), ['config_hotline' => '0999'])
                ->assertStatus(403);

            $this->actingAs($this->editor)
                ->post(route('admin.homepage-sections.update'), [
                    'home_section_hero_enable' => '1',
                    'config_google_analytics'  => '<script>alert(1)</script>',
                    'config_map_iframe'        => '<iframe src="https://evil.invalid/maps"></iframe>',
                ])
                ->assertRedirect();

            $this->assertSame(
                'original-safe-value',
                Setting::where('key', 'config_google_analytics')->value('value')
            );
            $this->assertSame(
                $originalMap,
                Setting::where('key', 'config_map_iframe')->value('value')
            );
        } finally {
            if ($originalGa === null) {
                Setting::where('key', 'config_google_analytics')->delete();
            } else {
                Setting::setKey('config_google_analytics', $originalGa, 'tracking');
            }
        }
    }

    public function test_editor_cannot_run_batch_operations_or_create_settings_keys(): void
    {
        $this->actingAs($this->editor)
            ->post(route('admin.batch.regenerate-slugs'))
            ->assertStatus(403);

        $this->actingAs($this->superadmin)
            ->post(route('admin.settings.update'), [
                'config_hotline'   => '024 3845 5959',
                'attacker_owned'   => '1',
            ])
            ->assertSessionHasErrors('settings');

        $this->assertDatabaseMissing('setting', ['key' => 'attacker_owned']);
    }

    public function test_superadmin_can_delete_single_record(): void
    {
        $category = Category::create([
            'parent_id'   => 0,
            'module_type' => 'news',
            'slug'        => 'matrix-admin-delete-' . uniqid(),
            'sort_order'  => 1,
            'status'      => 1,
        ]);

        $this->actingAs($this->superadmin)
            ->delete('/cpanellogin/categories/' . $category->category_id)
            ->assertRedirect();

        $this->assertDatabaseMissing('category', ['category_id' => $category->category_id]);
    }

    // ---------------------------------------------------------------------
    // B-05: API destructive guard (route middleware + controller check)
    // ---------------------------------------------------------------------

    public function test_editor_cannot_delete_projects_or_news_through_the_api(): void
    {
        $project = $this->makeProject();
        $news = $this->makeNews();

        try {
            $this->actingAs($this->editor)
                ->deleteJson("/api/v1/admin/projects/{$project->congtrinhxaydung_id}", [], [
                    'X-CSRF-TOKEN' => csrf_token(),
                ])
                ->assertStatus(403);

            $this->actingAs($this->editor)
                ->deleteJson("/api/v1/admin/news/{$news->news_id}", [], [
                    'X-CSRF-TOKEN' => csrf_token(),
                ])
                ->assertStatus(403);

            $this->assertDatabaseHas('congtrinhxaydung', ['congtrinhxaydung_id' => $project->congtrinhxaydung_id]);
            $this->assertDatabaseHas('news', ['news_id' => $news->news_id]);
        } finally {
            Congtrinhxaydung::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
            News::where('news_id', $news->news_id)->delete();
        }
    }

    public function test_admin_can_delete_projects_and_news_through_the_api(): void
    {
        $project = $this->makeProject();
        $news = $this->makeNews();

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/admin/projects/{$project->congtrinhxaydung_id}", [], [
                'X-CSRF-TOKEN' => csrf_token(),
            ])
            ->assertStatus(200);

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/admin/news/{$news->news_id}", [], [
                'X-CSRF-TOKEN' => csrf_token(),
            ])
            ->assertStatus(200);

        $this->assertDatabaseMissing('congtrinhxaydung', ['congtrinhxaydung_id' => $project->congtrinhxaydung_id]);
        $this->assertDatabaseMissing('news', ['news_id' => $news->news_id]);
    }

    // ---------------------------------------------------------------------
    // B-05: PII indexes
    // ---------------------------------------------------------------------

    public function test_editor_cannot_open_pii_indexes_and_no_pii_is_returned(): void
    {
        $candidate = $this->makeCandidate('B05PiiCand');
        $contact = $this->makeContact('B05PiiContact');

        try {
            $candidateResponse = $this->actingAs($this->editor)->get(route('admin.formtuyendung.index'));
            $candidateResponse->assertStatus(403);
            $candidateResponse->assertDontSee($candidate->email);
            $candidateResponse->assertDontSee($candidate->fullname);

            $contactResponse = $this->actingAs($this->editor)->get(route('admin.contact.index'));
            $contactResponse->assertStatus(403);
            $contactResponse->assertDontSee($contact->email);
            $contactResponse->assertDontSee($contact->fullname);

            $this->actingAs($this->admin)
                ->get(route('admin.formtuyendung.index'))
                ->assertStatus(200)
                ->assertSee($candidate->email);

            $this->actingAs($this->admin)
                ->get(route('admin.contact.index'))
                ->assertStatus(200)
                ->assertSee($contact->email);
        } finally {
            $candidate->delete();
            $contact->delete();
        }
    }

    // ---------------------------------------------------------------------
    // B-05: audit read/export/prune default = superadmin only
    // ---------------------------------------------------------------------

    public function test_audit_read_export_and_prune_are_superadmin_only_by_default(): void
    {
        $log = AuditLog::create([
            'user_id'    => $this->editor->user_id,
            'username'   => 'b05_audit_fixture',
            'action'     => 'b05_probe',
            'module'     => 'b05',
            'entity_id'  => '1',
            'details'    => ['synthetic' => true],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        try {
            $this->actingAs($this->editor)->get(route('admin.audit-logs.index'))->assertStatus(403);
            $this->actingAs($this->admin)->get(route('admin.audit-logs.index'))->assertStatus(403);

            $this->actingAs($this->superadmin)
                ->get(route('admin.audit-logs.index'))
                ->assertStatus(200)
                ->assertSee('b05_audit_fixture');

            $this->actingAs($this->editor)->get(route('admin.audit-logs.export'))->assertStatus(403);
            $this->actingAs($this->admin)->get(route('admin.audit-logs.export'))->assertStatus(403);
            $this->actingAs($this->superadmin)->get(route('admin.audit-logs.export'))->assertStatus(200);

            $this->actingAs($this->editor)
                ->post(route('admin.audit-logs.prune'), ['retention' => '180'])
                ->assertStatus(403);
            $this->actingAs($this->admin)
                ->post(route('admin.audit-logs.prune'), ['retention' => '180'])
                ->assertStatus(403);
            $this->actingAs($this->superadmin)
                ->post(route('admin.audit-logs.prune'), ['retention' => '180'])
                ->assertRedirect();

            // The retention window must not have removed the fresh fixture.
            $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
        } finally {
            AuditLog::where('username', 'b05_audit_fixture')->delete();
            AuditLog::where('username', 'matrix_superadmin_test')->where('module', 'audit_logs')->delete();
        }
    }

    // ---------------------------------------------------------------------
    // B-05: users / settings / tracking
    // ---------------------------------------------------------------------

    public function test_users_settings_and_tracking_follow_the_matrix(): void
    {
        $originalGa = Setting::where('key', 'config_google_analytics')->value('value');
        $originalHotline = Setting::where('key', 'config_hotline')->value('value');

        try {
            // Users: superadmin only.
            $this->actingAs($this->editor)->get(route('admin.users.index'))->assertStatus(403);
            $this->actingAs($this->admin)->get(route('admin.users.index'))->assertStatus(403);
            $this->actingAs($this->superadmin)->get(route('admin.users.index'))->assertStatus(200);

            // Settings: editor denied, admin allowed.
            $this->actingAs($this->editor)->get(route('admin.settings.index'))->assertStatus(403);
            $this->actingAs($this->editor)
                ->post(route('admin.settings.update'), ['config_hotline' => '0999'])
                ->assertStatus(403);
            $this->actingAs($this->editor)
                ->putJson('/api/v1/admin/settings', ['config_hotline' => '0999'])
                ->assertStatus(403);

            $this->actingAs($this->admin)->get(route('admin.settings.index'))->assertStatus(200);
            $this->actingAs($this->admin)
                ->post(route('admin.settings.update'), ['config_hotline' => '024 0000 0059'])
                ->assertRedirect();
            $this->assertSame('024 0000 0059', Setting::where('key', 'config_hotline')->value('value'));

            // Tracking: admin may not change it; superadmin may.
            Setting::setKey('config_google_analytics', 'G-ORIGINAL59', 'tracking');

            $this->actingAs($this->admin)
                ->post(route('admin.settings.update'), ['config_google_analytics' => 'G-ADMIN00059'])
                ->assertSessionHasErrors('config_google_analytics');
            $this->assertSame('G-ORIGINAL59', Setting::where('key', 'config_google_analytics')->value('value'));

            $this->actingAs($this->superadmin)
                ->post(route('admin.settings.update'), ['config_google_analytics' => 'G-SUPER00059'])
                ->assertRedirect();
            $this->assertSame('G-SUPER00059', Setting::where('key', 'config_google_analytics')->value('value'));
        } finally {
            if ($originalGa === null) {
                Setting::where('key', 'config_google_analytics')->delete();
            } else {
                Setting::setKey('config_google_analytics', $originalGa, 'tracking');
            }

            if ($originalHotline === null) {
                Setting::where('key', 'config_hotline')->delete();
            } else {
                Setting::setKey('config_hotline', $originalHotline, 'config');
            }
        }
    }

    // ---------------------------------------------------------------------
    // B-05: redirects and URL aliases are an admin+ SEO surface
    // ---------------------------------------------------------------------

    public function test_editor_cannot_write_redirects_or_url_aliases(): void
    {
        $suffix = uniqid();
        $source = '/b05-editor-redirect-' . $suffix;
        $alias = 'b05-editor-alias-' . $suffix;

        try {
            $this->actingAs($this->editor)->get(route('admin.redirects.index'))->assertStatus(403);
            $this->actingAs($this->editor)->get(route('admin.url-alias.index'))->assertStatus(403);

            $this->actingAs($this->editor)
                ->post(route('admin.redirects.store'), [
                    'source_path' => $source,
                    'target_path' => '/tin-tuc',
                    'status_code' => 301,
                ])
                ->assertStatus(403);

            $this->actingAs($this->editor)
                ->post(route('admin.url-alias.store'), [
                    'query'            => 'news_id=b05-editor',
                    'link_than_thien'  => $alias,
                    'language_id'      => 1,
                ])
                ->assertStatus(403);

            $this->assertDatabaseMissing('redirects', ['source_path' => $source]);
            $this->assertDatabaseMissing('url_alias_description', ['link_than_thien' => $alias]);
        } finally {
            DB::table('redirects')->where('source_path', $source)->delete();
            DB::table('url_alias_description')->where('link_than_thien', $alias)->delete();
        }
    }

    public function test_admin_can_write_redirects_and_url_aliases(): void
    {
        $suffix = uniqid();
        $source = '/b05-admin-redirect-' . $suffix;
        $alias = 'b05-admin-alias-' . $suffix;

        try {
            $this->actingAs($this->admin)->get(route('admin.redirects.index'))->assertStatus(200);
            $this->actingAs($this->admin)->get(route('admin.url-alias.index'))->assertStatus(200);

            $this->actingAs($this->admin)
                ->post(route('admin.redirects.store'), [
                    'source_path' => $source,
                    'target_path' => '/tin-tuc',
                    'status_code' => 301,
                ])
                ->assertRedirect();

            $this->assertDatabaseHas('redirects', ['source_path' => $source, 'target_path' => '/tin-tuc']);

            $this->actingAs($this->admin)
                ->post(route('admin.url-alias.store'), [
                    'query'           => 'news_id=b05-admin',
                    'link_than_thien' => $alias,
                    'language_id'     => 1,
                ])
                ->assertRedirect();

            $this->assertDatabaseHas('url_alias_description', ['link_than_thien' => $alias]);
        } finally {
            DB::table('redirects')->where('source_path', $source)->delete();
            DB::table('url_alias_description')->where('link_than_thien', $alias)->delete();
        }
    }

    // ---------------------------------------------------------------------
    // B-05: quick search filters PII by role instead of 403'ing the palette
    // ---------------------------------------------------------------------

    public function test_editor_quick_search_filters_pii_but_keeps_content_results(): void
    {
        $token = 'Zqxb05' . substr(uniqid(), -5);
        $project = $this->makeProject();
        $candidate = $this->makeCandidate($token);
        $contact = $this->makeContact($token);

        CongtrinhxaydungDescription::create([
            'congtrinhxaydung_id' => $project->congtrinhxaydung_id,
            'language_id'         => 1,
            'name'                => $token . ' Project',
        ]);

        try {
            $response = $this->actingAs($this->editor)
                ->getJson('/cpanellogin/api/quick-search?q=' . urlencode($token));

            $response->assertStatus(200);
            $body = $response->getContent();

            // Non-PII content is still returned.
            $this->assertStringContainsString($token . ' Project', $body);

            // No candidate/contact data leaked into the palette.
            $this->assertStringNotContainsString($candidate->fullname, $body);
            $this->assertStringNotContainsString($candidate->email, $body);
            $this->assertStringNotContainsString($candidate->phone, $body);
            $this->assertStringNotContainsString($contact->fullname, $body);
            $this->assertStringNotContainsString($contact->email, $body);
            $this->assertStringNotContainsString($contact->phone, $body);

            $urls = [];
            foreach ((array) $response->json('results') as $group) {
                foreach ((array) ($group['items'] ?? []) as $item) {
                    $urls[] = $item['url'] ?? '';
                }
            }

            $this->assertNotContains(route('admin.formtuyendung.index'), $urls);
            $this->assertNotContains(route('admin.contact.index'), $urls);

            // Admin sees the same PII groups.
            $adminResponse = $this->actingAs($this->admin)
                ->getJson('/cpanellogin/api/quick-search?q=' . urlencode($token));
            $adminResponse->assertStatus(200);
            $this->assertStringContainsString($candidate->fullname, $adminResponse->getContent());
            $this->assertStringContainsString($contact->fullname, $adminResponse->getContent());
        } finally {
            $candidate->delete();
            $contact->delete();
            CongtrinhxaydungDescription::where('congtrinhxaydung_id', $project->congtrinhxaydung_id)->delete();
            $project->delete();
        }
    }

    public function test_quick_search_navigation_is_hidden_by_role(): void
    {
        // Users / audit / settings / PII / SEO navigation.
        $editorUsers = $this->quickSearchUrls($this->editor, 'tài khoản');
        $adminUsers = $this->quickSearchUrls($this->admin, 'tài khoản');
        $superUsers = $this->quickSearchUrls($this->superadmin, 'tài khoản');

        $this->assertNotContains(route('admin.users.index'), $editorUsers);
        $this->assertNotContains(route('admin.users.index'), $adminUsers);
        $this->assertContains(route('admin.users.index'), $superUsers);

        $editorAudit = $this->quickSearchUrls($this->editor, 'nhật ký');
        $adminAudit = $this->quickSearchUrls($this->admin, 'nhật ký');
        $superAudit = $this->quickSearchUrls($this->superadmin, 'nhật ký');

        $this->assertNotContains(route('admin.audit-logs.index'), $editorAudit);
        $this->assertNotContains(route('admin.audit-logs.index'), $adminAudit);
        $this->assertContains(route('admin.audit-logs.index'), $superAudit);

        $editorSettings = $this->quickSearchUrls($this->editor, 'cài đặt');
        $adminSettings = $this->quickSearchUrls($this->admin, 'cài đặt');

        $this->assertNotContains(route('admin.settings.index'), $editorSettings);
        $this->assertContains(route('admin.settings.index'), $adminSettings);

        $editorPii = $this->quickSearchUrls($this->editor, 'ứng tuyển');
        $adminPii = $this->quickSearchUrls($this->admin, 'ứng tuyển');

        $this->assertNotContains(route('admin.formtuyendung.index'), $editorPii);
        $this->assertContains(route('admin.formtuyendung.index'), $adminPii);

        $editorSeo = $this->quickSearchUrls($this->editor, 'chuyển hướng');
        $adminSeo = $this->quickSearchUrls($this->admin, 'chuyển hướng');

        $this->assertNotContains(route('admin.redirects.index'), $editorSeo);
        $this->assertContains(route('admin.redirects.index'), $adminSeo);
    }

    // ---------------------------------------------------------------------
    // B-05: editors keep working
    // ---------------------------------------------------------------------

    public function test_editor_keeps_content_workspace_access(): void
    {
        $this->actingAs($this->editor)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($this->editor)->get(route('admin.projects.index'))->assertStatus(200);
        $this->actingAs($this->editor)->get(route('admin.news.create'))->assertStatus(200);
    }

    protected function tearDown(): void
    {
        DB::table('user')
            ->whereIn('username', [
                'matrix_editor_test',
                'matrix_admin_test',
                'matrix_superadmin_test',
            ])
            ->update(['status' => 0]);

        parent::tearDown();
    }
}
