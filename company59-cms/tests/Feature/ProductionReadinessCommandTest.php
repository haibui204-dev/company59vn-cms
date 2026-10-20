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
        $this->artisan('deploy:verify')
            ->expectsOutputToContain('ALL PRODUCTION READINESS CHECKS PASSED')
            ->assertExitCode(0);
    }
}
