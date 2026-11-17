<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\CandidateAcknowledgedNotification;
use App\Notifications\CandidateReceivedNotification;
use App\Notifications\ContactAcknowledgedNotification;
use App\Notifications\ContactReceivedNotification;
use App\Services\CareerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * B-14: preloader fallback, responsive auth, language switch and accessibility
 * basics. These are server-rendered/static-asset assertions, not a browser
 * pass; browser QA is recorded as NOT RUN in B14-REPORT.md.
 */
class B14UxAccessibilityTest extends TestCase
{
    private function superadmin(string $username = 'b14_a11y_super'): User
    {
        $user = User::firstOrCreate(
            ['username' => $username],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => $username . '@example.test',
                'fullname' => 'B14 Accessibility Admin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );

        $user->update(['role' => 'superadmin', 'status' => 1]);

        return $user;
    }

    public function test_preloader_has_css_noscript_and_js_timeout_fallbacks(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('id="preloader"', false);
        $response->assertSee('aria-hidden="true"', false);
        $response->assertSee('<noscript>', false);
        $response->assertSee('#preloader{display:none!important}', false);

        $css = (string) file_get_contents(base_path('public/css/modules/components.css'));
        $this->assertStringContainsString('preloader-failsafe', $css);
        $this->assertStringContainsString('#preloader.is-hidden', $css);
        $this->assertStringContainsString('8s forwards', $css);

        $js = (string) file_get_contents(base_path('public/js/frontend-init.js'));
        $this->assertStringContainsString('setTimeout(hidePreloader, 4000)', $js);
        $this->assertStringContainsString("classList.add('is-hidden')", $js);
    }

    public function test_login_forgot_and_reset_are_responsive_and_labelled(): void
    {
        $login = $this->get(route('admin.login'));
        $login->assertOk();
        $login->assertSee('css/auth.css', false);
        $login->assertSee('for="username"', false);
        $login->assertSee('id="username"', false);
        $login->assertSee('autocomplete="username"', false);
        $login->assertSee('autocomplete="current-password"', false);
        $login->assertSee('<main class="auth-card"', false);

        $forgot = $this->get(route('admin.password.request'));
        $forgot->assertOk();
        $forgot->assertSee('for="email"', false);
        $forgot->assertSee('autocomplete="email"', false);
        $forgot->assertSee('inputmode="email"', false);

        $reset = $this->get(route('admin.password.reset', [
            'token' => 'synthetic-b14-token',
            'email' => 'synthetic@example.test',
        ]));
        $reset->assertOk();
        $reset->assertSee('for="password"', false);
        $reset->assertSee('autocomplete="new-password"', false);
        $reset->assertSee('aria-describedby="password-hint"', false);

        $css = (string) file_get_contents(base_path('public/css/auth.css'));
        $this->assertStringContainsString('max-width: 420px', $css);
        $this->assertStringContainsString('width: 100%', $css);
        $this->assertStringContainsString('@media (max-width: 360px)', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString(':focus-visible', $css);

        foreach (['login', 'forgot-password', 'reset-password'] as $view) {
            $source = (string) file_get_contents(resource_path('views/admin/' . $view . '.blade.php'));
            $this->assertStringNotContainsString('width: 420px', $source, $view . ' still has a fixed 420px card');
        }
    }

    public function test_language_switch_preserves_query_and_shows_visible_indicator(): void
    {
        $response = $this->get('/tin-tuc?page=2&cat=news');
        $response->assertOk();

        $response->assertSee('page=2&amp;cat=news&amp;lang=en', false);
        $response->assertSee('page=2&amp;cat=news&amp;lang=vi', false);
        $response->assertSee('hreflang="en"', false);
        $response->assertSee('role="group"', false);

        $english = $this->get('/tin-tuc?lang=en');
        $english->assertOk();
        $english->assertSee('aria-current="true"', false);
        $english->assertSee('ENGLISH', false);
    }

    public function test_skip_link_focus_styles_modal_semantics_and_reduced_motion(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('class="skip-link"', false);
        $home->assertSee('href="#site-main"', false);
        $home->assertSee('aria-label="Mở menu điều hướng"', false);
        $home->assertSee('aria-expanded="false"', false);
        $home->assertSee('role="dialog"', false);
        $home->assertSee('aria-modal="true"', false);

        $base = (string) file_get_contents(base_path('public/css/modules/base.css'));
        $this->assertStringContainsString('.skip-link', $base);
        $this->assertStringContainsString(':focus-visible', $base);
        $this->assertStringContainsString('prefers-reduced-motion', $base);

        $actions = (string) file_get_contents(base_path('public/js/csp-actions.js'));
        $this->assertStringContainsString('trapTab', $actions);
        $this->assertStringContainsString("event.key === 'Escape'", $actions);
        $this->assertStringContainsString('MutationObserver', $actions);

        $super = $this->superadmin();

        try {
            $admin = $this->actingAs($super)->get(route('admin.dashboard'));
            $admin->assertOk();
            $admin->assertSee('href="#admin-main"', false);
            $admin->assertSee('id="admin-main"', false);
            $admin->assertSee('aria-label="Điều hướng quản trị"', false);
            $admin->assertSee('data-modal', false);
            $admin->assertSee('aria-modal="true"', false);
        } finally {
            $super->update(['status' => 0]);
        }

        $adminCss = (string) file_get_contents(base_path('public/css/admin.css'));
        $this->assertStringContainsString('.skip-link', $adminCss);
        $this->assertStringContainsString(':focus-visible', $adminCss);
        $this->assertStringContainsString('prefers-reduced-motion', $adminCss);
    }

    public function test_all_admin_dialogs_are_declared_as_accessible_modals(): void
    {
        $modals = [
            'admin/partials/modals.blade.php' => [
                'bulk-confirm-modal',
                'bulk-category-modal',
                'command-palette-modal',
                'shortcuts-helper-modal',
                'global-media-picker-modal',
            ],
            'admin/contact/index.blade.php' => ['contact-message-modal'],
            'admin/formtuyendung/index.blade.php' => ['candidate-dossier-modal'],
            'admin/equipment/index.blade.php' => ['import-equipment-modal'],
            'admin/media/index.blade.php' => ['upload-modal'],
            'admin/redirects/index.blade.php' => ['add-redirect-modal'],
            'admin/audit_logs/index.blade.php' => ['pruneModal'],
        ];

        foreach ($modals as $view => $ids) {
            $html = (string) file_get_contents(resource_path('views/' . $view));

            foreach ($ids as $id) {
                $matched = preg_match('/<div[^>]*id="' . preg_quote($id, '/') . '"[^>]*>/', $html, $match);
                $this->assertSame(1, $matched, $view . ' is missing #' . $id);

                $tag = $match[0];
                $this->assertStringContainsString('data-modal', $tag, $id . ' must opt into the shared focus trap');
                $this->assertStringContainsString('role="dialog"', $tag, $id . ' must declare role=dialog');
                $this->assertStringContainsString('aria-modal="true"', $tag, $id . ' must declare aria-modal');
                $this->assertStringContainsString('aria-hidden="true"', $tag, $id . ' must start hidden');
            }
        }
    }

    public function test_project_zoom_buttons_have_accessible_names(): void
    {
        foreach ([
            'frontend/home/partials/featured-projects.blade.php',
            'frontend/projects/cong-trinh.blade.php',
        ] as $view) {
            $html = (string) file_get_contents(resource_path('views/' . $view));

            $this->assertMatchesRegularExpression(
                '/<button class="zoom-btn" aria-label="Xem nhanh dự án: [^"]+"/',
                $html,
                $view . ' must expose an accessible name on the icon-only zoom button'
            );
        }
    }

    public function test_contact_and_candidate_notification_hooks_are_queued_and_data_minimal(): void
    {
        config([
            'notifications.enabled' => true,
            'notifications.admin_address' => 'alerts@example.test',
        ]);

        Notification::fake();
        RateLimiter::clear('public-form:contact:127.0.0.1');

        $email = 'b14-notify-' . uniqid() . '@example.test';
        $this->post('/lien-he', [
            'fullname'       => 'B14 Notification Contact',
            'email'          => $email,
            'message'        => 'Synthetic notification test message.',
            'privacy_notice' => '1',
            'consent'        => '1',
            'form_loaded_at' => time() - 30,
        ])->assertSessionHas('success');

        $contact = Contact::where('email', $email)->firstOrFail();

        Notification::assertSentOnDemandTimes(ContactReceivedNotification::class, 1);
        Notification::assertSentOnDemandTimes(ContactAcknowledgedNotification::class, 1);

        $this->assertInstanceOf(ShouldQueue::class, new ContactReceivedNotification($contact->contact_id));
        $this->assertInstanceOf(ShouldQueue::class, new ContactAcknowledgedNotification($contact->contact_id));
        $this->assertSame(3, (new ContactReceivedNotification($contact->contact_id))->tries);
        $this->assertSame([60, 300], (new ContactReceivedNotification($contact->contact_id))->backoff);

        // The queue payload must not contain the message, name or email.
        $payload = serialize(new ContactReceivedNotification($contact->contact_id));
        $this->assertStringNotContainsString($contact->email, $payload);
        $this->assertStringNotContainsString($contact->message, $payload);
        $this->assertStringNotContainsString($contact->fullname, $payload);

        $contact->delete();
        RateLimiter::clear('public-form:contact:127.0.0.1');
    }

    public function test_candidate_notification_hooks_fire_after_the_transaction(): void
    {
        Storage::fake('local');
        config([
            'notifications.enabled' => true,
            'notifications.admin_address' => 'alerts@example.test',
        ]);
        Notification::fake();
        RateLimiter::clear('public-form:career:127.0.0.1');

        $job = Recruitment::first();
        $createdJob = false;
        if (! $job) {
            $job = Recruitment::create([
                'quantity'      => 1,
                'salary_range'  => 'Thỏa thuận',
                'work_location' => 'Hà Nội',
                'status'        => 1,
            ]);
            $createdJob = true;
        }

        $email = 'b14-candidate-' . uniqid() . '@example.test';

        $payload = [
            'recruitment_id' => $job->recruitment_id,
            'fullname'       => 'B14 Notification Candidate',
            'email'          => $email,
            'phone'          => '0900000000',
            'cover_letter'   => 'Synthetic cover letter.',
            'privacy_notice' => '1',
            'consent'        => '1',
        ];

        $this->post('/vi/tuyen-dung/nop-ho-so', array_merge($payload, [
            'cv_file'        => $this->fakePdfUpload('b14-cv.pdf'),
            'form_loaded_at' => time() - 30,
        ]))->assertStatus(410);
        $this->assertDatabaseMissing('formtuyendung', ['email' => $email]);

        $application = app(CareerService::class)->applyJob($payload, $this->fakePdfUpload('b14-cv.pdf'));
        $this->assertNotNull($application->consent_at);
        $this->assertSame((string) config('privacy.policy.version'), $application->consent_version);

        Notification::assertSentOnDemandTimes(CandidateReceivedNotification::class, 1);
        Notification::assertSentOnDemandTimes(CandidateAcknowledgedNotification::class, 1);

        $payload = serialize(new CandidateReceivedNotification((int) $application->formtuyendung_id));
        $this->assertStringNotContainsString($email, $payload);
        $this->assertStringNotContainsString('Synthetic cover letter.', $payload);

        $application->delete();
        if ($createdJob) {
            $job->delete();
        }
        RateLimiter::clear('public-form:career:127.0.0.1');
    }

    public function test_failed_queue_job_lands_in_failed_jobs_and_can_be_retried(): void
    {
        $this->requireQueueTables();

        config([
            'queue.default' => 'database',
            'queue.connections.database.table' => 'jobs',
            'queue.connections.database.queue' => 'default',
        ]);

        DB::table('jobs')->delete();
        DB::table('failed_jobs')->delete();
        Cache::forget('b14-flaky-job');

        B14FlakyNotificationJob::$shouldFail = true;
        dispatch(new B14FlakyNotificationJob('b14-flaky-job'));

        $this->artisan('queue:work', ['--once' => true, '--tries' => 1, '--queue' => 'default'])
            ->assertExitCode(0);

        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame(0, DB::table('jobs')->count());

        B14FlakyNotificationJob::$shouldFail = false;
        $this->artisan('queue:retry', ['id' => ['all']])->assertExitCode(0);
        $this->artisan('queue:work', ['--once' => true, '--tries' => 1, '--queue' => 'default'])
            ->assertExitCode(0);

        $this->assertTrue((bool) Cache::get('b14-flaky-job'));
        $this->assertSame(0, DB::table('failed_jobs')->count());

        DB::table('jobs')->delete();
        DB::table('failed_jobs')->delete();
        Cache::forget('b14-flaky-job');
    }

    private function requireQueueTables(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('jobs')) {
            $this->artisan('migrate', ['--force' => true]);
        }

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('jobs'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('failed_jobs'));
    }
}

/**
 * Minimal queued job used to prove the native retry/dead-letter path. It fails
 * on the first attempt and succeeds after `queue:retry`.
 */
class B14FlakyNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public static bool $shouldFail = true;

    public function __construct(public string $marker)
    {
    }

    public function handle(): void
    {
        if (self::$shouldFail) {
            throw new \RuntimeException('Synthetic B-14 queue failure');
        }

        Cache::put($this->marker, true, 300);
    }
}
