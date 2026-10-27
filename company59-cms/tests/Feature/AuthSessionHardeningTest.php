<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthenticateSession;
use App\Models\User;
use App\Support\AuthSession;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthSessionHardeningTest extends TestCase
{
    /**
     * @var array<int, int>
     */
    private array $createdUserIds = [];

    protected function tearDown(): void
    {
        if ($this->createdUserIds !== []) {
            User::whereIn('user_id', $this->createdUserIds)->delete();
        }

        parent::tearDown();
    }

    public function test_authenticate_session_is_registered_in_the_web_group(): void
    {
        $groups = $this->app['router']->getMiddlewareGroups();

        $this->assertContains(AuthenticateSession::class, $groups['web']);
    }

    public function test_login_stores_the_password_hash_and_session_version(): void
    {
        $user = $this->makeUser('b10_login_');

        $response = $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        // Laravel 12 stores an HMAC of the password hash in the session
        // (SessionGuard::hashPasswordForCookie) instead of the raw hash.
        $guard = $this->app['auth']->guard('web');
        $response->assertSessionHas(
            AuthSession::PASSWORD_HASH_PREFIX . 'web',
            $guard->hashPasswordForCookie($user->password)
        );
        $response->assertSessionHas(AuthSession::versionKey('web'), (int) $user->session_version);
    }

    public function test_stolen_session_is_invalid_after_a_password_change(): void
    {
        $user = $this->makeUser('b10_pwchange_');

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/cpanellogin/dashboard')->assertOk();

        $oldHash = (string) $user->fresh()->password;

        $this->post('/cpanellogin/change-password', [
            'current_password'          => 'StrongPass123!',
            'password'                  => 'NewStrongPass456!',
            'password_confirmation'     => 'NewStrongPass456!',
        ])->assertRedirect(route('admin.dashboard'));

        // The current device survives the change...
        $this->get('/cpanellogin/dashboard')->assertOk();

        // ...while a session holding the old password hash is rejected.
        $this->actingAs($user->fresh())
            ->withSession([AuthSession::PASSWORD_HASH_PREFIX . 'web' => $oldHash])
            ->get('/cpanellogin/dashboard')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
        $this->assertFalse(Hash::check('StrongPass123!', $user->fresh()->password));
        $this->assertTrue(Hash::check('NewStrongPass456!', $user->fresh()->password));
    }

    public function test_stolen_session_is_invalid_after_a_password_reset(): void
    {
        $user = $this->makeUser('b10_pwreset_');

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/cpanellogin/dashboard')->assertOk();

        $oldHash = (string) $user->fresh()->password;
        $oldVersion = (int) $user->fresh()->session_version;
        $token = Password::broker('users')->createToken($user);

        $this->post('/cpanellogin/reset-password', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'ResetStrongPass789!',
            'password_confirmation' => 'ResetStrongPass789!',
        ])->assertRedirect(route('admin.login'));

        // The reset itself invalidates the session that was still open in
        // this browser: the stored hash/version no longer match. Forget the
        // cached guard user so the next request reloads the user from the DB,
        // exactly as a separate PHP request would.
        $this->forgetAuthGuards();
        $this->get('/cpanellogin/dashboard')->assertRedirect(route('admin.login'));

        $this->actingAs($user->fresh())
            ->withSession([AuthSession::PASSWORD_HASH_PREFIX . 'web' => $oldHash])
            ->get('/cpanellogin/dashboard')
            ->assertRedirect(route('admin.login'));

        $user->refresh();
        $this->assertTrue(Hash::check('ResetStrongPass789!', $user->password));
        $this->assertGreaterThan($oldVersion, (int) $user->session_version);
        $this->assertGuest();
    }

    public function test_session_version_bump_revokes_an_existing_session(): void
    {
        $user = $this->makeUser('b10_version_');

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/cpanellogin/dashboard')->assertOk();

        $user->fresh()->revokeSessions();

        $this->forgetAuthGuards();
        $this->get('/cpanellogin/dashboard')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_log_out_other_sessions_keeps_the_current_device(): void
    {
        $user = $this->makeUser('b10_logoutothers_');

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/cpanellogin/dashboard')->assertOk();
        $oldHash = (string) $user->fresh()->password;

        $this->post('/cpanellogin/logout-other-sessions', [
            'current_password' => 'StrongPass123!',
        ])->assertRedirect();

        $this->get('/cpanellogin/dashboard')->assertOk();

        $this->actingAs($user->fresh())
            ->withSession([AuthSession::PASSWORD_HASH_PREFIX . 'web' => $oldHash])
            ->get('/cpanellogin/dashboard')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_password_validation_caps_new_passwords_at_72_characters(): void
    {
        $superadmin = $this->makeUser('b10_max72_admin_', [
            'role' => 'superadmin',
        ]);
        $longPassword = 'Aa1!' . str_repeat('x', 69);

        $this->assertSame(73, strlen($longPassword));

        $this->actingAs($superadmin)
            ->post(route('admin.users.store'), [
                'username' => 'b10_max72_created_' . uniqid(),
                'password' => $longPassword,
                'fullname' => 'B10 Max 72',
                'email'    => 'b10-max72-' . uniqid() . '@example.test',
                'role'     => 'editor',
            ])
            ->assertSessionHasErrors('password');

        $user = $this->makeUser('b10_max72_change_');

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/cpanellogin/change-password', [
            'current_password'      => 'StrongPass123!',
            'password'              => $longPassword,
            'password_confirmation' => $longPassword,
        ])->assertSessionHasErrors('password');

        $token = Password::broker('users')->createToken($user);

        $this->post('/cpanellogin/reset-password', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => $longPassword,
            'password_confirmation' => $longPassword,
        ])->assertSessionHasErrors('password');
    }

    public function test_bcrypt_default_cost_is_twelve_and_the_configured_cost_is_applied(): void
    {
        $env = [];

        foreach (['BCRYPT_ROUNDS'] as $key) {
            $env[$key] = [$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)];
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }

        try {
            $defaults = require config_path('hashing.php');
            $this->assertSame(12, $defaults['bcrypt']['rounds']);
        } finally {
            foreach ($env as $key => [$envValue, $serverValue, $processValue]) {
                if ($envValue !== null) {
                    $_ENV[$key] = $envValue;
                }
                if ($serverValue !== null) {
                    $_SERVER[$key] = $serverValue;
                }
                if ($processValue !== false && $processValue !== null) {
                    putenv($key . '=' . $processValue);
                }
            }
        }

        $info = password_get_info(Hash::make('B10 cost probe'));
        $this->assertSame((int) config('hashing.bcrypt.rounds'), (int) $info['options']['cost']);
    }

    public function test_session_cookie_uses_http_only_and_lax_same_site(): void
    {
        $response = $this->get('/');

        $cookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_session_payload_is_encrypted_at_rest_when_enabled(): void
    {
        $directory = storage_path('framework/testing/sessions-b10');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
        \Illuminate\Support\Facades\File::cleanDirectory($directory);

        config([
            'session.driver'  => 'file',
            'session.encrypt' => true,
            'session.files'   => $directory,
        ]);

        try {
            $store = (new \Illuminate\Session\SessionManager($this->app))->driver('file');
            $store->put('b10_probe', 'B10-PLAINTEXT-MARKER');
            $store->save();

            $files = \Illuminate\Support\Facades\File::files($directory);
            $this->assertNotEmpty($files);

            $raw = \Illuminate\Support\Facades\File::get($files[0]->getPathname());
            $this->assertStringNotContainsString('B10-PLAINTEXT-MARKER', $raw);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($directory);
        }
    }

    public function test_legacy_hash_migration_is_closed_by_default(): void
    {
        $this->assertFalse(config('auth.legacy_hash_migration'));
    }

    /**
     * The test Kernel keeps the resolved guard (and its cached user) between
     * requests. Real PHP requests reload the user from the session provider,
     * so drop the cached guards before asserting a DB-side revocation.
     */
    private function forgetAuthGuards(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function makeUser(string $prefix, array $overrides = []): User
    {
        $username = $prefix . uniqid();

        $user = User::create(array_merge([
            'username' => $username,
            'password' => Hash::make('StrongPass123!'),
            'email'    => $username . '@example.test',
            'fullname' => 'B10 Test User',
            'role'     => 'admin',
            'status'   => 1,
        ], $overrides));

        $this->createdUserIds[] = $user->user_id;

        return $user;
    }
}
