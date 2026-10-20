<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    /**
     * Test app:backup artisan command executes cleanly and records audit trail.
     */
    public function test_backup_command_runs_successfully()
    {
        $this->artisan('app:backup')
            ->expectsOutputToContain('BACKUP COMPLETED SUCCESSFULLY')
            ->assertExitCode(0);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup_created',
            'module' => 'system',
        ]);
    }
}
