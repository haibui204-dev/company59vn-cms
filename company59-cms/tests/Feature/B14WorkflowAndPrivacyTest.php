<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * B-14: candidate/contact workflow, consent/retention, challenge hook and
 * role-aware action visibility. The assertions run against the persisted
 * schema and the server-rendered HTML.
 */
class B14WorkflowAndPrivacyTest extends TestCase
{
    private function user(string $username, string $role): User
    {
        $user = User::firstOrCreate(
            ['username' => $username],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => $username . '@example.test',
                'fullname' => 'B14 ' . $role,
                'role'     => $role,
                'status'   => 1,
            ]
        );

        $user->update(['role' => $role, 'status' => 1]);

        return $user;
    }

    public function test_candidate_workflow_transitions_persist_and_audit_without_note_text(): void
    {
        $admin = $this->user('b14_workflow_admin', 'admin');
        $application = Formtuyendung::create([
            'fullname' => 'B14 Workflow Candidate',
            'email'    => 'b14-workflow-' . uniqid() . '@example.test',
            'phone'    => '0900000001',
            'note'     => 'Synthetic application note.',
            'status'   => Formtuyendung::STATUS_NEW,
        ]);

        try {
            $this->actingAs($admin)
                ->post(route('admin.formtuyendung.status', $application->formtuyendung_id), [
                    'status' => Formtuyendung::STATUS_REVIEWING,
                    'note'   => 'Đã gọi điện xác nhận kinh nghiệm.',
                ])
                ->assertRedirect();

            $application->refresh();
            $this->assertSame(Formtuyendung::STATUS_REVIEWING, (int) $application->status);
            $this->assertSame('Đã gọi điện xác nhận kinh nghiệm.', $application->admin_note);
            $this->assertNotNull($application->status_changed_at);
            $this->assertSame((int) $admin->user_id, (int) $application->status_changed_by);

            $this->actingAs($admin)
                ->post(route('admin.formtuyendung.status', $application->formtuyendung_id), [
                    'status' => Formtuyendung::STATUS_INTERVIEWED,
                    'note'   => 'Đã phỏng vấn vòng 1.',
                ])
                ->assertRedirect();

            $application->refresh();
            $this->assertSame(Formtuyendung::STATUS_INTERVIEWED, (int) $application->status);

            // interviewed -> reviewing is not a legal transition; the row must
            // stay at interviewed and the reviewer gets an error.
            $this->actingAs($admin)
                ->post(route('admin.formtuyendung.status', $application->formtuyendung_id), [
                    'status' => Formtuyendung::STATUS_REVIEWING,
                ])
                ->assertSessionHasErrors('status');

            $application->refresh();
            $this->assertSame(Formtuyendung::STATUS_INTERVIEWED, (int) $application->status);

            $log = AuditLog::where('action', 'workflow_status')
                ->where('module', 'formtuyendung')
                ->where('entity_id', (string) $application->formtuyendung_id)
                ->latest('id')
                ->firstOrFail();

            $details = json_encode($log->details, JSON_UNESCAPED_UNICODE);
            $this->assertStringContainsString('"from":1', $details);
            $this->assertStringContainsString('"to":2', $details);
            $this->assertStringNotContainsString('Đã phỏng vấn', $details);
            $this->assertStringNotContainsString($application->email, $details);
            $this->assertStringNotContainsString($application->fullname, $details);
        } finally {
            AuditLog::where('module', 'formtuyendung')
                ->where('entity_id', (string) $application->formtuyendung_id)
                ->delete();
            $application->delete();
            $admin->update(['status' => 0]);
        }
    }

    public function test_contact_workflow_is_pii_gated_and_persists_read_and_replied(): void
    {
        $admin = $this->user('b14_contact_admin', 'admin');
        $editor = $this->user('b14_contact_editor', 'editor');
        $contact = Contact::create([
            'fullname' => 'B14 Workflow Contact',
            'email'    => 'b14-contact-' . uniqid() . '@example.test',
            'phone'    => '0900000002',
            'subject'  => 'Synthetic workflow',
            'message'  => 'Synthetic contact message.',
            'status'   => Contact::STATUS_NEW,
        ]);

        try {
            $this->actingAs($editor)
                ->post(route('admin.contact.status', $contact->contact_id), [
                    'status' => Contact::STATUS_READ,
                ])
                ->assertStatus(403);

            $this->assertSame(Contact::STATUS_NEW, (int) $contact->fresh()->status);

            $this->actingAs($admin)
                ->post(route('admin.contact.status', $contact->contact_id), [
                    'status' => Contact::STATUS_READ,
                    'note'   => 'Đã đọc nội dung.',
                ])
                ->assertRedirect();

            $this->assertSame(Contact::STATUS_READ, (int) $contact->fresh()->status);

            $this->actingAs($admin)
                ->post(route('admin.contact.status', $contact->contact_id), [
                    'status' => Contact::STATUS_REPLIED,
                    'note'   => 'Đã trả lời qua email.',
                ])
                ->assertRedirect();

            $contact->refresh();
            $this->assertSame(Contact::STATUS_REPLIED, (int) $contact->status);
            $this->assertSame('Đã trả lời qua email.', $contact->status_note);

            $log = AuditLog::where('action', 'workflow_status')
                ->where('module', 'contact')
                ->where('entity_id', (string) $contact->contact_id)
                ->latest('id')
                ->firstOrFail();

            $details = json_encode($log->details, JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString('Đã trả lời', $details);
            $this->assertStringNotContainsString($contact->email, $details);
        } finally {
            AuditLog::where('module', 'contact')
                ->where('entity_id', (string) $contact->contact_id)
                ->delete();
            $contact->delete();
            $admin->update(['status' => 0]);
            $editor->update(['status' => 0]);
        }
    }

    public function test_privacy_consent_is_required_on_the_web_form_and_recorded(): void
    {
        RateLimiter::clear('public-form:contact:127.0.0.1');
        config(['notifications.enabled' => false]);

        $missingEmail = 'b14-no-consent-' . uniqid() . '@example.test';

        $this->post('/lien-he', [
            'fullname'       => 'B14 No Consent',
            'email'          => $missingEmail,
            'message'        => 'This must not be stored.',
            'privacy_notice' => '1',
            'form_loaded_at' => time() - 30,
        ])->assertSessionHasErrors('consent');

        $this->assertDatabaseMissing('contact', ['email' => $missingEmail]);

        $email = 'b14-consent-' . uniqid() . '@example.test';

        $this->post('/lien-he', [
            'fullname'       => 'B14 Consent',
            'email'          => $email,
            'message'        => 'Synthetic consent message.',
            'privacy_notice' => '1',
            'consent'        => '1',
            'form_loaded_at' => time() - 30,
        ])->assertSessionHas('success');

        $contact = Contact::where('email', $email)->firstOrFail();
        $this->assertNotNull($contact->consent_at);
        $this->assertSame((string) config('privacy.policy.version'), $contact->consent_version);

        $contact->delete();
        RateLimiter::clear('public-form:contact:127.0.0.1');
    }

    public function test_privacy_page_and_form_links_are_public(): void
    {
        $page = $this->get(route('privacy'));
        $page->assertOk();
        $page->assertSee('CHÍNH SÁCH BẢO MẬT');
        $page->assertSee((string) config('privacy.policy.version'));
        $page->assertSee('Bản dự thảo');
        $page->assertSee((string) config('privacy.policy.contact_email'));

        $contact = $this->get(route('contact.index'));
        $contact->assertOk();
        $contact->assertSee(route('privacy'), false);
        $contact->assertSee('name="privacy_notice"', false);
        $contact->assertSee('name="consent"', false);
        $contact->assertSee('required', false);

        $careersView = (string) file_get_contents(resource_path('views/frontend/careers.blade.php'));
        $this->assertStringContainsString("mailto:tuyendung@company59.vn", $careersView);
        $this->assertStringNotContainsString("apply-modal", $careersView);
        $this->assertStringNotContainsString("careers.apply", $careersView);
    }

    public function test_retention_purge_is_disabled_by_default_then_dry_runs_and_deletes_when_forced(): void
    {
        config([
            'privacy.retention.enabled' => false,
            'privacy.retention.candidate_days' => 365,
            'privacy.retention.contact_days' => 365,
        ]);

        $this->artisan('cms:purge-public-pii', ['--dry-run' => true])
            ->expectsOutputToContain('disabled')
            ->assertExitCode(0);

        Storage::fake('local');
        Storage::disk('local')->put('private/cv/b14-old.pdf', '%PDF-1.4 synthetic');

        $contact = Contact::create([
            'fullname' => 'B14 Retention Contact',
            'email'    => 'b14-retention-' . uniqid() . '@example.test',
            'message'  => 'Old synthetic message.',
            'status'   => 0,
        ]);
        $contact->forceFill(['created_at' => now()->subDays(400)])->save();

        $application = Formtuyendung::create([
            'fullname' => 'B14 Retention Candidate',
            'email'    => 'b14-retention-cv-' . uniqid() . '@example.test',
            'phone'    => '0900000003',
            'cv_file'  => 'private/cv/b14-old.pdf',
            'status'   => 0,
        ]);
        $application->forceFill(['created_at' => now()->subDays(400)])->save();

        try {
            config(['privacy.retention.enabled' => true]);

            $this->artisan('cms:purge-public-pii', ['--dry-run' => true])
                ->expectsOutputToContain('Dry run')
                ->assertExitCode(0);

            $this->assertDatabaseHas('contact', ['contact_id' => $contact->contact_id]);
            $this->assertDatabaseHas('formtuyendung', ['formtuyendung_id' => $application->formtuyendung_id]);

            // Without --force the command must not delete, even when enabled.
            $this->artisan('cms:purge-public-pii')->assertExitCode(0);
            $this->assertDatabaseHas('contact', ['contact_id' => $contact->contact_id]);

            $this->artisan('cms:purge-public-pii', ['--force' => true])
                ->expectsOutputToContain('Purged')
                ->assertExitCode(0);

            $this->assertDatabaseMissing('contact', ['contact_id' => $contact->contact_id]);
            $this->assertDatabaseMissing('formtuyendung', ['formtuyendung_id' => $application->formtuyendung_id]);
            $this->assertFalse(Storage::disk('local')->exists('private/cv/b14-old.pdf'));

            $this->assertDatabaseHas('audit_logs', [
                'action' => 'pii_purge',
                'module' => 'privacy',
            ]);
        } finally {
            Contact::whereKey($contact->contact_id)->delete();
            Formtuyendung::whereKey($application->formtuyendung_id)->delete();
            AuditLog::where('action', 'pii_purge')->where('module', 'privacy')->delete();
            config(['privacy.retention.enabled' => false]);
        }
    }

    public function test_challenge_hook_blocks_scripted_posts_and_allows_verified_fast_humans(): void
    {
        RateLimiter::clear('public-form:contact:127.0.0.1');
        config([
            'notifications.enabled' => false,
            'challenge.enabled' => true,
            'challenge.driver' => 'turnstile',
            'challenge.turnstile.secret_key' => 'synthetic-b14-secret',
            'challenge.turnstile.site_key' => 'synthetic-b14-site-key',
        ]);

        $verified = false;
        Http::fake(function () use (&$verified) {
            return Http::response(['success' => $verified], 200);
        });

        $blockedEmail = 'b14-challenge-blocked-' . uniqid() . '@example.test';
        $this->post('/lien-he', [
            'fullname'       => 'B14 Challenge Blocked',
            'email'          => $blockedEmail,
            'message'        => 'Must not persist without a token.',
            'privacy_notice' => '1',
            'consent'        => '1',
            'form_loaded_at' => time() - 30,
        ])->assertSessionHasErrors('challenge');

        $this->assertDatabaseMissing('contact', ['email' => $blockedEmail]);

        $apiBlocked = $this->postJson('/api/v1/contact', [
            'fullname' => 'B14 API Challenge Blocked',
            'email'    => 'b14-api-blocked-' . uniqid() . '@example.test',
            'message'  => 'Must not persist without a token.',
        ]);
        $apiBlocked->assertStatus(422);
        $apiBlocked->assertJsonPath('error.code', 'CHALLENGE_FAILED');

        $verified = true;

        // Deliberately fast render->submit: with a server-verified challenge
        // the three-second heuristic must not drop a human.
        $allowedEmail = 'b14-challenge-ok-' . uniqid() . '@example.test';
        $this->post('/lien-he', [
            'fullname'       => 'B14 Verified Human',
            'email'          => $allowedEmail,
            'message'        => 'Verified synthetic message.',
            'privacy_notice' => '1',
            'consent'        => '1',
            'form_loaded_at' => time(),
            'cf-turnstile-response' => 'synthetic-token',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('contact', ['email' => $allowedEmail]);

        $apiAllowedEmail = 'b14-api-challenge-ok-' . uniqid() . '@example.test';
        $this->postJson('/api/v1/contact', [
            'fullname' => 'B14 API Verified',
            'email'    => $apiAllowedEmail,
            'message'  => 'Verified API synthetic message.',
            'challenge_token' => 'synthetic-token',
        ])->assertStatus(201);

        Contact::whereIn('email', [$allowedEmail, $apiAllowedEmail])->delete();
        RateLimiter::clear('public-form:contact:127.0.0.1');

        // An enabled but unprovisioned provider must fail closed, never skip.
        config(['challenge.turnstile.secret_key' => '']);
        $misconfigured = \App\Services\Challenge\ChallengeManager::verify('synthetic-token');
        $this->assertFalse($misconfigured->passed);
        $this->assertSame('misconfigured', $misconfigured->reason);

        config(['challenge.enabled' => false, 'challenge.driver' => 'none']);
    }

    public function test_retention_schedule_is_registered_only_when_enabled(): void
    {
        config(['privacy.retention.enabled' => false]);

        try {
            $this->artisan('schedule:list')
                ->doesntExpectOutputToContain('cms:purge-public-pii')
                ->assertExitCode(0);

            config([
                'privacy.retention.enabled' => true,
                'privacy.retention.contact_days' => 30,
            ]);
            $this->app->forgetInstance(\Illuminate\Console\Scheduling\Schedule::class);

            $this->artisan('schedule:list')
                ->expectsOutputToContain('cms:purge-public-pii')
                ->assertExitCode(0);
        } finally {
            config(['privacy.retention.enabled' => false]);
        }
    }

    public function test_editor_content_pages_render_no_forbidden_actions_or_pii_links(): void
    {
        $editor = $this->user('b14_nav_editor', 'editor');

        $routes = [
            'admin.projects.index',
            'admin.news.index',
            'admin.investments.index',
            'admin.recruitment.index',
            'admin.categories.index',
            'admin.hero-slides.index',
            'admin.videos.index',
            'admin.media.index',
            'admin.menu.index',
            'admin.awards.index',
            'admin.equipment.index',
            'admin.subsidiaries.index',
            'admin.leadership.index',
            'admin.history.index',
            'admin.capacity-reports.index',
            'admin.homepage-sections.index',
            'admin.banners.index',
            'admin.copyright.index',
            'admin.lang.index',
            'admin.gioithieu.index',
        ];

        $forbidden = [
            route('admin.users.index'),
            route('admin.audit-logs.index'),
            route('admin.settings.index'),
            route('admin.redirects.index'),
            route('admin.contact.index'),
            route('admin.formtuyendung.index'),
            '/api/docs',
            route('admin.export.csv', 'news'),
            'bulk-action-delete',
            'name="_method" value="DELETE"',
        ];

        try {
            foreach ($routes as $routeName) {
                $response = $this->actingAs($editor)->get(route($routeName));
                $response->assertOk();

                foreach ($forbidden as $marker) {
                    $response->assertDontSee($marker, false);
                }
            }
        } finally {
            $editor->update(['status' => 0]);
        }
    }

    public function test_admin_users_index_exposes_lifecycle_actions_safely(): void
    {
        $super = $this->user('b14_lifecycle_super', 'superadmin');
        $target = $this->user('b14_lifecycle_target', 'editor');

        try {
            // The user index is paginated at 20 rows, ordered by user_id.
            $rank = User::where('user_id', '<=', $target->user_id)->count();
            $page = (int) ceil($rank / 20);

            $response = $this->actingAs($super)->get(route('admin.users.index', ['page' => $page]));
            $response->assertOk();
            $response->assertSee(route('admin.users.force-password-reset', $target->user_id), false);
            $response->assertSee(route('admin.users.logout-all', $target->user_id), false);
            $response->assertSee(route('admin.users.edit', $target->user_id), false);
            $response->assertSee('data-confirm=', false);
        } finally {
            $super->update(['status' => 0]);
            $target->update(['status' => 0]);
        }
    }
}
