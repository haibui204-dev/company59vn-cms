<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionReadinessCommandTest extends TestCase
{
    /**
     * Test deploy:verify artisan command executes cleanly with exit code 0.
     */
    public function test_deploy_verify_command_runs_successfully()
    {
        config(['app.env' => 'production', 'app.debug' => false]);

        // Ensure no active test/fixture accounts in the test database.
        \App\Models\User::where('status', 1)
            ->where(function ($q) {
                $q->where('username', 'like', '%test%')
                  ->orWhere('username', 'like', 'bulk_%')
                  ->orWhere('username', 'like', '%_ui_%');
            })
            ->update(['status' => 0]);

        $this->artisan('deploy:verify')
            ->expectsOutputToContain('ALL PRODUCTION READINESS CHECKS PASSED')
            ->assertExitCode(0);
    }
}
