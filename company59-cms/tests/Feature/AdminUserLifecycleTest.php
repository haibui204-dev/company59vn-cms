<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MfaService;
use App\Services\TotpService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminUserLifecycleTest extends TestCase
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

    public function test_superadmin_can_edit_role_and_disable_a_user_and_sessions_are_revoked(): void
    {
        $actor = $this->makeUser('b10_life_actor_', ['role' => 'superadmin']);
        $target = $this->makeUser('b10_life_target_', ['role' => 'admin']);
        $oldVersion = (int) $target->session_version;

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target->user_id), [
                'fullname' => 'B10 Target Renamed',
                'email'    => $target->email,
                'role'     => 'editor',
                'status'   => 1,
            ])
            ->assertRedirect(route('admin.users.index'));

        $target->refresh();
        $this->assertSame('editor', $target->role);
        $this->assertSame('B10 Target Renamed', $target->fullname);
        $this->assertGreaterThan($oldVersion, (int) $target->session_version);

        $this->assertDatabaseHas('audit_logs', [
            'action'    => 'user_role_changed',
            'module'    => 'users',
            'entity_id' => (string) $target->user_id,
        ]);

        // Disabling through the quick action also revokes sessions.
        $versionBeforeDisable = (int) $target->session_version;

        $this->actingAs($actor)
            ->post(route('admin.users.status', $target->user_id), ['status' => 0])
            ->assertRedirect();

        $target->refresh();
        $this->assertSame(0, (int) $target->status);
        $this->assertGreaterThan($versionBeforeDisable, (int) $target->session_version);

        $this->assertDatabaseHas('audit_logs', [
            'action'    => 'user_disabled',
            'module'    => 'users',
            'entity_id' => (string) $target->user_id,
        ]);
    }

    public function test_create_respects_the_requested_status(): void
    {
        $actor = $this->makeUser('b10_create_actor_', ['role' => 'superadmin']);

        $disabledName = 'b10_created_disabled_' . uniqid();
        $this->actingAs($actor)->post(route('admin.users.store'), [
            'username' => $disabledName,
            'password' => 'StrongPass123!',
            'fullname' => 'Created Disabled',
            'email'    => $disabledName . '@example.test',
            'role'     => 'editor',
            'status'   => 0,
        ])->assertRedirect();

        $disabled = User::where('username', $disabledName)->firstOrFail();
        $this->createdUserIds[] = $disabled->user_id;
        $this->assertSame(0, (int) $disabled->status);

        $activeName = 'b10_created_active_' . uniqid();
        $this->actingAs($actor)->post(route('admin.users.store'), [
            'username' => $activeName,
            'password' => 'StrongPass123!',
            'fullname' => 'Created Active',
            'email'    => $activeName . '@example.test',
            'role'     => 'editor',
            'status'   => 1,
        ])->assertRedirect();

        $active = User::where('username', $activeName)->firstOrFail();
        $this->createdUserIds[] = $active->user_id;
        $this->assertSame(1, (int) $active->status);
    }

    public function test_disabled_user_cannot_log_in(): void
    {
        $actor = $this->makeUser('b10_disable_actor_', ['role' => 'superadmin']);
        $target = $this->makeUser('b10_disable_target_');

        $this->actingAs($actor)
            ->post(route('admin.users.status', $target->user_id), ['status' => 0])
            ->assertRedirect();

        // Drop the actor's test session before probing the disabled target.
        $this->post('/cpanellogin/logout')->assertRedirect(route('admin.login'));

        $this->post('/cpanellogin/login', [
            'username' => $target->username,
            'password' => 'StrongPass123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_profile_only_edit_does_not_revoke_sessions(): void
    {
        $actor = $this->makeUser('b10_life_actor2_', ['role' => 'superadmin']);
        $target = $this->makeUser('b10_life_target2_', ['role' => 'admin']);
        $oldVersion = (int) $target->session_version;

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target->user_id), [
                'fullname' => 'B10 Profile Only',
                'email'    => 'b10-profile-' . uniqid() . '@example.test',
                'role'     => 'admin',
                'status'   => 1,
            ])
            ->assertRedirect(route('admin.users.index'));

        $target->refresh();
        $this->assertSame('B10 Profile Only', $target->fullname);
        $this->assertSame($oldVersion, (int) $target->session_version);
    }

    public function test_self_role_or_status_change_is_rejected(): void
    {
        $actor = $this->makeUser('b10_life_self_', ['role' => 'superadmin']);

        $this->actingAs($actor)
            ->put(route('admin.users.update', $actor->user_id), [
                'fullname' => $actor->fullname,
                'email'    => $actor->email,
                'role'     => 'editor',
                'status'   => 1,
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($actor)
            ->put(route('admin.users.update', $actor->user_id), [
                'fullname' => $actor->fullname,
                'email'    => $actor->email,
                'role'     => 'superadmin',
                'status'   => 0,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($actor)
            ->delete(route('admin.users.destroy', $actor->user_id))
            ->assertStatus(403);

        $actor->refresh();
        $this->assertSame('superadmin', $actor->role);
        $this->assertSame(1, (int) $actor->status);
    }

    public function test_last_superadmin_cannot_be_demoted_disabled_or_deleted(): void
    {
        DB::beginTransaction();

        try {
            // Make the fixture deterministic even though the shared testing DB
            // contains many historical superadmin rows.
            User::where('role', 'superadmin')->update(['role' => 'editor']);

            $target = $this->makeUser('b10_last_super_', ['role' => 'superadmin']);
            $actor = $this->makeUser('b10_last_actor_', ['role' => 'admin']);

            // Grant the actor users.manage for this test only, to exercise the
            // guard from a non-superadmin actor (the production default keeps
            // users.manage superadmin-only per B-05).
            config([
                'admin_permissions.roles.admin' => array_values(array_unique(array_merge(
                    (array) config('admin_permissions.roles.admin', []),
                    ['users.manage']
                ))),
            ]);

            $this->assertTrue($target->isLastSuperadmin());
            $this->assertTrue($target->isLastActiveSuperadmin());

            // A disabled superadmin row does not make the active one safe to
            // demote: the disabled row cannot administer the panel.
            $this->makeUser('b10_last_disabled_', [
                'role'   => 'superadmin',
                'status' => 0,
            ]);

            $this->assertFalse($target->fresh()->isLastSuperadmin());
            $this->assertTrue($target->fresh()->isLastActiveSuperadmin());

            $this->actingAs($actor)
                ->put(route('admin.users.update', $target->user_id), [
                    'fullname' => $target->fullname,
                    'email'    => $target->email,
                    'role'     => 'editor',
                    'status'   => 1,
                ])
                ->assertSessionHasErrors('role');

            $this->actingAs($actor)
                ->post(route('admin.users.status', $target->user_id), ['status' => 0])
                ->assertSessionHasErrors('status');

            $this->actingAs($actor)
                ->delete(route('admin.users.destroy', $target->user_id))
                ->assertStatus(403);

            $target->refresh();
            $this->assertSame('superadmin', $target->role);
            $this->assertSame(1, (int) $target->status);
            $this->assertDatabaseHas('user', ['user_id' => $target->user_id]);
        } finally {
            DB::rollBack();
        }
    }

    public function test_force_password_reset_sets_the_flag_revokes_sessions_and_sends_a_link(): void
    {
        Notification::fake();

        $actor = $this->makeUser('b10_force_actor_', ['role' => 'superadmin']);
        $target = $this->makeUser('b10_force_target_', ['role' => 'admin']);
        $oldVersion = (int) $target->session_version;

        $this->actingAs($actor)
            ->post(route('admin.users.force-password-reset', $target->user_id))
            ->assertRedirect();

        $target->refresh();
        $this->assertTrue((bool) $target->must_change_password);
        $this->assertGreaterThan($oldVersion, (int) $target->session_version);
        Notification::assertSentTo($target, ResetPassword::class);

        $this->assertDatabaseHas('audit_logs', [
            'action'    => 'user_force_password_reset',
            'module'    => 'users',
            'entity_id' => (string) $target->user_id,
        ]);
    }

    public function test_forced_password_change_blocks_the_panel_until_the_password_is_changed(): void
    {
        $target = $this->makeUser('b10_forced_login_');
        $target->forceFill(['must_change_password' => true])->save();

        $this->post('/cpanellogin/login', [
            'username' => $target->username,
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('admin.change-password'));

        $this->get('/cpanellogin/dashboard')->assertRedirect(route('admin.change-password'));

        $this->post('/cpanellogin/change-password', [
            'current_password'      => 'StrongPass123!',
            'password'              => 'ForcedNewPass456!',
            'password_confirmation' => 'ForcedNewPass456!',
        ])->assertRedirect(route('admin.dashboard'));

        $target->refresh();
        $this->assertFalse((bool) $target->must_change_password);

        $this->get('/cpanellogin/dashboard')->assertOk();
    }

    public function test_logout_all_and_reset_mfa_revoke_access_and_audit(): void
    {
        $actor = $this->makeUser('b10_revoke_actor_', ['role' => 'superadmin']);
        $target = $this->makeUser('b10_revoke_target_', ['role' => 'admin']);

        $totp = new TotpService();
        app(MfaService::class)->enable($target, $totp->generateSecret());

        $versionBefore = (int) $target->fresh()->session_version;

        $this->actingAs($actor)
            ->post(route('admin.users.logout-all', $target->user_id))
            ->assertRedirect();

        $this->assertGreaterThan($versionBefore, (int) $target->fresh()->session_version);
        $this->assertDatabaseHas('audit_logs', [
            'action'    => 'user_sessions_revoked',
            'module'    => 'users',
            'entity_id' => (string) $target->user_id,
        ]);

        $this->actingAs($actor)
            ->post(route('admin.users.reset-mfa', $target->user_id))
            ->assertRedirect();

        $target->refresh();
        $this->assertNull($target->mfa_enabled_at);
        $this->assertNull($target->mfaSecret());
        $this->assertDatabaseHas('audit_logs', [
            'action'    => 'user_mfa_reset',
            'module'    => 'users',
            'entity_id' => (string) $target->user_id,
        ]);
    }

    public function test_non_superadmin_cannot_reach_the_user_lifecycle_routes(): void
    {
        $admin = $this->makeUser('b10_life_denied_', ['role' => 'admin']);
        $target = $this->makeUser('b10_life_denied_target_');

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertStatus(403);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target->user_id), [
                'fullname' => $target->fullname,
                'email'    => $target->email,
                'role'     => 'editor',
                'status'   => 1,
            ])
            ->assertStatus(403);
    }

    private function makeUser(string $prefix, array $overrides = []): User
    {
        $username = $prefix . uniqid();

        $user = User::create(array_merge([
            'username' => $username,
            'password' => Hash::make('StrongPass123!'),
            'email'    => $username . '@example.test',
            'fullname' => 'B10 Lifecycle User',
            'role'     => 'admin',
            'status'   => 1,
        ], $overrides));

        $this->createdUserIds[] = $user->user_id;

        return $user;
    }
}
