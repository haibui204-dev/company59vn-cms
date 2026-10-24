<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetAndLegacySunsetTest extends TestCase
{
    public function test_legacy_hash_cannot_login_when_migration_window_is_closed(): void
    {
        config([
            'auth.legacy_hash_migration' => false,
            'auth.legacy_hash_migration_until' => null,
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);

        $username = 'legacy_closed_' . uniqid();
        $user = User::create([
            'username' => $username,
            'password' => md5('CorrectPassword123!'),
            'email'    => $username . '@test.vn',
            'fullname' => 'Legacy Closed Test',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $response = $this->post('/cpanellogin/login', [
            'username' => $username,
            'password' => 'CorrectPassword123!',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertSame(md5('CorrectPassword123!'), $user->fresh()->password);

        $user->delete();
    }

    public function test_legacy_hash_cannot_login_after_the_dated_window(): void
    {
        config([
            'auth.legacy_hash_migration' => true,
            'auth.legacy_hash_migration_until' => now()->subDay()->toDateString(),
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);

        $username = 'legacy_expired_' . uniqid();
        $user = User::create([
            'username' => $username,
            'password' => md5('CorrectPassword123!'),
            'email'    => $username . '@test.vn',
            'fullname' => 'Legacy Expired Test',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $this->post('/cpanellogin/login', [
            'username' => $username,
            'password' => 'CorrectPassword123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
        $user->delete();
    }

    public function test_forgot_password_sends_the_reset_notification(): void
    {
        Notification::fake();

        $user = User::create([
            'username' => 'reset_mail_' . uniqid(),
            'password' => Hash::make('StrongPass123!'),
            'email'    => 'reset-' . uniqid() . '@example.com',
            'fullname' => 'Reset Mail Test',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $this->post('/cpanellogin/forgot-password', ['email' => $user->email])
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);

        $user->delete();
    }

    public function test_password_reset_round_trip_replaces_the_old_password(): void
    {
        $user = User::create([
            'username' => 'reset_roundtrip_' . uniqid(),
            'password' => Hash::make('OldStrongPass123!'),
            'email'    => 'reset-roundtrip-' . uniqid() . '@example.com',
            'fullname' => 'Reset Round Trip',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $token = Password::broker('users')->createToken($user);

        $this->post('/cpanellogin/reset-password', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'NewStrongPass456!',
            'password_confirmation' => 'NewStrongPass456!',
        ])->assertRedirect(route('admin.login'));

        $user->refresh();
        $this->assertTrue(Hash::check('NewStrongPass456!', $user->password));
        $this->assertFalse(Hash::check('OldStrongPass123!', $user->password));

        $user->delete();
    }

    public function test_password_reset_rejects_weak_password(): void
    {
        $user = User::create([
            'username' => 'reset_weak_' . uniqid(),
            'password' => Hash::make('OldStrongPass123!'),
            'email'    => 'reset-weak-' . uniqid() . '@example.com',
            'fullname' => 'Reset Weak Test',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $token = Password::broker('users')->createToken($user);

        $this->post('/cpanellogin/reset-password', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');

        $user->delete();
    }
}
