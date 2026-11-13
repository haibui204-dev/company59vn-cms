<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MfaService;
use App\Services\TotpService;
use App\Support\AuthSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MfaTest extends TestCase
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

    public function test_mfa_is_disabled_by_default_and_enrolment_routes_are_hidden(): void
    {
        $this->assertFalse((require config_path('mfa.php'))['enabled']);
        config(['mfa.enabled' => false]);

        $user = $this->makeUser('b10_mfa_off_');

        $this->actingAs($user)->get(route('admin.mfa.setup'))->assertNotFound();

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_enrolled_users_are_challenged_even_when_flag_is_off(): void
    {
        config(['mfa.enabled' => false]);

        $user = $this->makeUser('b10_mfa_failclosed_');
        $totp = new TotpService();
        $secret = $totp->generateSecret();
        app(MfaService::class)->enable($user, $secret);

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.mfa.challenge'));

        $this->assertGuest();

        $this->post(route('admin.mfa.challenge.submit'), [
            'code' => $totp->codeForTimestamp($secret, time()),
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_admin_without_mfa_is_forced_to_enrol_when_flag_is_on(): void
    {
        config(['mfa.enabled' => true]);

        $user = $this->makeUser('b10_mfa_force_');

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.mfa.setup'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.mfa.setup'));
        $this->get(route('admin.mfa.setup'))->assertOk();
    }

    public function test_enrol_verify_with_totp_and_recovery_code(): void
    {
        config(['mfa.enabled' => true]);

        $user = $this->makeUser('b10_mfa_enrol_');
        $totp = new TotpService();

        $this->actingAs($user)->get(route('admin.mfa.setup'))
            ->assertOk()
            ->assertSee('Bắt đầu thiết lập', false);

        $this->post(route('admin.mfa.setup.begin'), [
            'current_password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.mfa.setup'));

        $secret = session(AuthSession::MFA_SETUP_SECRET);
        $this->assertIsString($secret);
        $this->assertNotSame('', $secret);

        $this->get(route('admin.mfa.setup'))
            ->assertOk()
            ->assertSee((new MfaService($totp))->formatSecret($secret), false);

        $this->post(route('admin.mfa.enable'), [
            'code' => $totp->codeForTimestamp($secret, time()),
        ])->assertRedirect(route('admin.mfa.recovery-codes'));

        $codes = session(AuthSession::RECOVERY_CODES_FLASH);
        $this->assertIsArray($codes);
        $this->assertCount(10, $codes);

        $this->get(route('admin.mfa.recovery-codes'))
            ->assertOk()
            ->assertSee($codes[0]);

        $user->refresh();
        $this->assertNotNull($user->mfa_enabled_at);
        $this->assertSame($secret, $user->mfaSecret());
        $this->assertCount(10, (array) $user->mfa_recovery_codes);

        // The secret is encrypted at rest; the raw DB value is not the secret.
        $rawSecret = DB::table('user')->where('user_id', $user->user_id)->value('mfa_secret');
        $this->assertNotSame($secret, $rawSecret);
        $this->assertNotEmpty($rawSecret);

        // Log out, then prove the password alone no longer reaches the panel.
        $this->post('/cpanellogin/logout')->assertRedirect(route('admin.login'));

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.mfa.challenge'));

        $this->assertGuest();

        $this->get(route('admin.mfa.challenge'))
            ->assertOk()
            ->assertSee($user->username);

        RateLimiter::clear('mfa-challenge:' . $user->user_id . '|127.0.0.1');

        $this->post(route('admin.mfa.challenge.submit'), [
            'code' => '000000',
        ])->assertSessionHasErrors('code');

        $this->assertGuest();

        $code = $totp->codeForTimestamp($secret, time());

        $this->post(route('admin.mfa.challenge.submit'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user->fresh());

        // Replay of the same TOTP step is rejected after a fresh login.
        $this->post('/cpanellogin/logout');
        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.mfa.challenge'));

        $this->post(route('admin.mfa.challenge.submit'), ['code' => $code])
            ->assertSessionHasErrors('code');

        // A recovery code works exactly once.
        $this->post(route('admin.mfa.challenge.submit'), ['code' => $codes[0]])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user->fresh());

        $this->post('/cpanellogin/logout');
        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.mfa.challenge'));

        $this->post(route('admin.mfa.challenge.submit'), ['code' => $codes[0]])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_unreadable_mfa_secret_fails_closed(): void
    {
        config(['mfa.enabled' => true]);

        $user = $this->makeUser('b10_mfa_corrupt_');

        DB::table('user')->where('user_id', $user->user_id)->update([
            'mfa_enabled_at' => now(),
            'mfa_secret'     => 'not-a-valid-encrypted-payload',
        ]);

        $this->assertTrue($user->fresh()->requiresMfa());
        $this->assertFalse($user->fresh()->hasMfaEnabled());

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_disable_requires_password_and_a_valid_code(): void
    {
        config(['mfa.enabled' => true]);

        $user = $this->makeUser('b10_mfa_disable_');
        $totp = new TotpService();
        $secret = $totp->generateSecret();
        app(MfaService::class)->enable($user, $secret);

        $this->actingAs($user)
            ->withSession([AuthSession::MFA_VERIFIED_ID => $user->user_id])
            ->get(route('admin.change-password'))
            ->assertOk();

        $this->post(route('admin.mfa.disable'), [
            'current_password' => 'wrong-password',
            'code'             => $totp->codeForTimestamp($secret, time()),
        ])->assertSessionHasErrors('current_password');

        $this->post(route('admin.mfa.disable'), [
            'current_password' => 'StrongPass123!',
            'code'             => '000000',
        ])->assertSessionHasErrors('code');

        $this->post(route('admin.mfa.disable'), [
            'current_password' => 'StrongPass123!',
            'code'             => $totp->codeForTimestamp($secret, time()),
        ])->assertRedirect(route('admin.change-password'));

        $this->assertNull($user->fresh()->mfa_enabled_at);
        $this->assertNull($user->fresh()->mfaSecret());
    }

    public function test_recovery_codes_can_be_regenerated_and_old_codes_stop_working(): void
    {
        config(['mfa.enabled' => true]);

        $user = $this->makeUser('b10_mfa_regen_');
        $totp = new TotpService();
        $secret = $totp->generateSecret();
        $service = app(MfaService::class);
        $oldCodes = $service->enable($user, $secret);

        $this->actingAs($user)
            ->withSession([AuthSession::MFA_VERIFIED_ID => $user->user_id]);

        $this->post(route('admin.mfa.recovery-codes.regenerate'), [
            'current_password' => 'StrongPass123!',
            'code'             => $totp->codeForTimestamp($secret, time()),
        ])->assertRedirect(route('admin.mfa.recovery-codes'));

        $newCodes = session(AuthSession::RECOVERY_CODES_FLASH);
        $this->assertIsArray($newCodes);
        $this->assertCount(10, $newCodes);
        $this->assertNotSame($oldCodes, $newCodes);

        $this->assertFalse($service->consumeRecoveryCode($user->fresh(), $oldCodes[0]));
        $this->assertTrue($service->consumeRecoveryCode($user->fresh(), $newCodes[0]));
        $this->assertFalse($service->consumeRecoveryCode($user->fresh(), $newCodes[0]));
    }

    public function test_challenge_is_rate_limited(): void
    {
        config(['mfa.enabled' => true]);

        $user = $this->makeUser('b10_mfa_throttle_');
        $totp = new TotpService();
        $secret = $totp->generateSecret();
        app(MfaService::class)->enable($user, $secret);

        $this->post('/cpanellogin/login', [
            'username' => $user->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.mfa.challenge'));

        $key = 'mfa-challenge:' . $user->user_id . '|127.0.0.1';
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.mfa.challenge.submit'), ['code' => '000000']);
        }

        $this->post(route('admin.mfa.challenge.submit'), ['code' => '000000'])
            ->assertStatus(429);

        RateLimiter::clear($key);
    }

    private function makeUser(string $prefix): User
    {
        $username = $prefix . uniqid();

        $user = User::create([
            'username' => $username,
            'password' => Hash::make('StrongPass123!'),
            'email'    => $username . '@example.test',
            'fullname' => 'B10 MFA User',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $this->createdUserIds[] = $user->user_id;

        return $user;
    }
}
