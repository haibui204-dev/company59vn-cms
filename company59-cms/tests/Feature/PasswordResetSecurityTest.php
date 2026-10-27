<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetSecurityTest extends TestCase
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

    public function test_forgot_password_response_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();

        $user = $this->makeUser('b10_reset_enum_');

        $existing = $this->post('/cpanellogin/forgot-password', ['email' => $user->email]);
        $existing->assertSessionHasNoErrors();
        $existing->assertSessionHas('success');

        $unknown = $this->post('/cpanellogin/forgot-password', [
            'email' => 'b10-unknown-' . uniqid() . '@example.test',
        ]);
        $unknown->assertSessionHasNoErrors();
        $unknown->assertSessionHas('success');

        $this->assertSame(
            $existing->getSession()->get('success'),
            $unknown->getSession()->get('success')
        );
        $this->assertStringNotContainsString('không tồn tại', strtolower($existing->getSession()->get('success')));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_route_keeps_its_throttle(): void
    {
        Notification::fake();

        $user = $this->makeUser('b10_reset_throttle_');
        $statuses = [];

        for ($i = 0; $i < 7; $i++) {
            $statuses[] = $this->post('/cpanellogin/forgot-password', ['email' => $user->email])->status();
        }

        $this->assertSame(429, end($statuses), 'The 7th request in a minute must be throttled.');
    }

    public function test_reset_token_is_one_time_and_expires_after_sixty_minutes(): void
    {
        $user = $this->makeUser('b10_reset_once_');
        $token = Password::broker('users')->createToken($user);

        $this->post('/cpanellogin/reset-password', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'OneTimePass123!',
            'password_confirmation' => 'OneTimePass123!',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('OneTimePass123!', $user->fresh()->password));

        $this->post('/cpanellogin/reset-password', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'ReplayPass456!',
            'password_confirmation' => 'ReplayPass456!',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('OneTimePass123!', $user->fresh()->password));

        $expiringUser = $this->makeUser('b10_reset_expiry_');
        $expiringToken = Password::broker('users')->createToken($expiringUser);

        $this->travel(61)->minutes();

        try {
            $this->post('/cpanellogin/reset-password', [
                'token'                 => $expiringToken,
                'email'                 => $expiringUser->email,
                'password'              => 'ExpiredPass789!',
                'password_confirmation' => 'ExpiredPass789!',
            ])->assertSessionHasErrors('email');

            $this->assertFalse(Hash::check('ExpiredPass789!', $expiringUser->fresh()->password));
        } finally {
            $this->travelBack();
        }
    }

    private function makeUser(string $prefix): User
    {
        $username = $prefix . uniqid();

        $user = User::create([
            'username' => $username,
            'password' => Hash::make('StrongPass123!'),
            'email'    => $username . '@example.test',
            'fullname' => 'B10 Reset User',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        $this->createdUserIds[] = $user->user_id;

        return $user;
    }
}
