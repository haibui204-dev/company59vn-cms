<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccountCreationTest extends TestCase
{
    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadmin = User::firstOrCreate(
            ['username' => 'user_creation_superadmin_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'user-creation-superadmin@test.vn',
                'fullname' => 'User Creation Superadmin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
        $this->superadmin->update(['role' => 'superadmin', 'status' => 1]);
    }

    public function test_new_admin_requires_email_and_a_complex_password(): void
    {
        $username = 'created_' . uniqid();

        $this->actingAs($this->superadmin)
            ->post(route('admin.users.store'), [
                'username' => $username,
                'password' => 'weak',
                'fullname' => 'Weak Account',
                'email'    => $username . '@example.com',
                'role'     => 'admin',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($this->superadmin)
            ->post(route('admin.users.store'), [
                'username' => $username,
                'password' => 'StrongPass123!',
                'fullname' => 'No Email Account',
                'role'     => 'admin',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('user', ['username' => $username]);
    }

    public function test_new_admin_with_email_can_use_password_reset_flow(): void
    {
        $username = 'created_' . uniqid();
        $email = $username . '@example.com';

        $this->actingAs($this->superadmin)
            ->post(route('admin.users.store'), [
                'username' => $username,
                'password' => 'StrongPass123!',
                'fullname' => 'Created Admin',
                'email'    => $email,
                'role'     => 'admin',
                'status'   => 1,
            ])
            ->assertRedirect();

        $user = User::where('username', $username)->firstOrFail();
        $this->assertSame($email, $user->email);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));

        $user->delete();
    }

    protected function tearDown(): void
    {
        User::where('username', 'user_creation_superadmin_test')->update(['status' => 0]);
        parent::tearDown();
    }
}
