<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Services\Backup\BackupEncryptor;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    private string $workDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDirectory = storage_path('app/temp/b06-command-test-' . uniqid('', true));
        File::ensureDirectoryExists($this->workDirectory . '/backups');
        File::ensureDirectoryExists($this->workDirectory . '/cv');
        File::ensureDirectoryExists($this->workDirectory . '/public');
        File::ensureDirectoryExists($this->workDirectory . '/public-storage');

        $keyPath = $this->workDirectory . '/backup.key';
        app(BackupEncryptor::class)->generateKeyFile($keyPath);

        config([
            'backup.local.path' => $this->workDirectory . '/backups',
            'backup.local.retention_days' => 0,
            'backup.encryption.key_path' => $keyPath,
            'backup.paths.private.cv' => $this->workDirectory . '/cv',
            'backup.paths.public.uploads' => $this->workDirectory . '/public',
            'backup.paths.public.storage' => $this->workDirectory . '/public-storage',
            'backup.restore.temp_path' => $this->workDirectory . '/temp',
            'backup.offsite.enabled' => false,
            'backup.alerts.webhook_url' => null,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDirectory);

        parent::tearDown();
    }

    /**
     * Test app:backup artisan command executes cleanly and records audit trail.
     */
    public function test_backup_command_runs_successfully()
    {
        $this->artisan('app:backup', ['--type' => 'database'])
            ->expectsOutputToContain('BACKUP COMPLETED SUCCESSFULLY')
            ->assertExitCode(0);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup_created',
            'module' => 'system',
        ]);

        $audit = AuditLog::where('action', 'backup_created')->orderByDesc('id')->first();
        $this->assertTrue($audit->details['encrypted']);
        $this->assertSame(\Illuminate\Support\Facades\DB::connection()->getDriverName(), $audit->details['database_driver']);
    }
}
