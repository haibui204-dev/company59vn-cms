<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeployVerifyGateTest extends TestCase
{
    public function test_debug_mode_fails_the_deploy_gate(): void
    {
        config(['app.env' => 'production', 'app.debug' => true]);
        $this->disableFixtureAccounts();

        $this->artisan('deploy:verify')
            ->expectsOutputToContain('APP_DEBUG is true')
            ->assertExitCode(1);
    }

    public function test_non_production_environment_fails_the_deploy_gate(): void
    {
        config(['app.env' => 'local', 'app.debug' => false]);
        $this->disableFixtureAccounts();

        $this->artisan('deploy:verify')
            ->expectsOutputToContain('APP_ENV is "local"')
            ->assertExitCode(1);
    }

    public function test_active_test_account_fails_the_deploy_gate(): void
    {
        config(['app.env' => 'production', 'app.debug' => false]);
        $this->disableFixtureAccounts();

        $user = User::firstOrCreate(
            ['username' => 'deploy_gate_probe_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'deploy-gate-probe@test.vn',
                'fullname' => 'Deploy Gate Probe',
                'role'     => 'editor',
                'status'   => 1,
            ]
        );
        $user->update(['status' => 1]);

        try {
            $this->artisan('deploy:verify')
                ->expectsOutputToContain('deploy_gate_probe_test')
                ->assertExitCode(1);
        } finally {
            $user->update(['status' => 0]);
        }
    }

    public function test_active_legacy_hash_fails_the_deploy_gate(): void
    {
        config(['app.env' => 'production', 'app.debug' => false]);
        $this->disableFixtureAccounts();

        $username = 'deploy_gate_legacy_' . uniqid();
        $user = User::create([
            'username' => $username,
            'password' => md5('LegacyPassword123!'),
            'email'    => $username . '@test.vn',
            'fullname' => 'Deploy Gate Legacy',
            'role'     => 'admin',
            'status'   => 1,
        ]);

        try {
            $this->artisan('deploy:verify')
                ->expectsOutputToContain($username)
                ->assertExitCode(1);
        } finally {
            $user->delete();
        }
    }

    public function test_clean_production_shape_passes_the_deploy_gate(): void
    {
        config(['app.env' => 'production', 'app.debug' => false]);
        $this->disableFixtureAccounts();

        $this->artisan('deploy:verify')
            ->expectsOutputToContain('ALL PRODUCTION READINESS CHECKS PASSED')
            ->assertExitCode(0);
    }

    private function disableFixtureAccounts(): void
    {
        User::where('status', 1)
            ->where(function ($query) {
                $query->where('username', 'like', '%test%')
                    ->orWhere('username', 'like', 'bulk_%')
                    ->orWhere('username', 'like', '%_ui_%');
            })
            ->update(['status' => 0]);
    }
}
