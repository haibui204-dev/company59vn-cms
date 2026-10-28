<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Services\Backup\BackupEncryptor;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class BackupHardeningTest extends TestCase
{
    private string $workDirectory;
    private string $keyPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDirectory = storage_path('app/temp/b06-test-' . uniqid('', true));
        foreach (['backups', 'cv', 'public', 'public-storage', 'drill'] as $directory) {
            File::ensureDirectoryExists($this->workDirectory . DIRECTORY_SEPARATOR . $directory);
        }

        $this->keyPath = $this->workDirectory . DIRECTORY_SEPARATOR . 'backup.key';
        app(BackupEncryptor::class)->generateKeyFile($this->keyPath);

        config([
            'backup.local.path' => $this->workDirectory . DIRECTORY_SEPARATOR . 'backups',
            'backup.local.retention_days' => 0,
            'backup.encryption.method' => BackupEncryptor::METHOD,
            'backup.encryption.key_path' => $this->keyPath,
            'backup.paths.private.cv' => $this->workDirectory . DIRECTORY_SEPARATOR . 'cv',
            'backup.paths.public.uploads' => $this->workDirectory . DIRECTORY_SEPARATOR . 'public',
            'backup.paths.public.storage' => $this->workDirectory . DIRECTORY_SEPARATOR . 'public-storage',
            'backup.restore.temp_path' => $this->workDirectory . DIRECTORY_SEPARATOR . 'drill',
            'backup.offsite.enabled' => false,
            'backup.alerts.webhook_url' => null,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDirectory);

        parent::tearDown();
    }

    public function test_full_archive_includes_private_cvs_public_uploads_and_never_includes_env(): void
    {
        $cvName = 'b06_cv_' . uniqid('', true) . '.pdf';
        $uploadName = 'b06_upload_' . uniqid('', true) . '.txt';

        File::put($this->workDirectory . '/cv/' . $cvName, '%PDF-1.4 private candidate CV');
        File::put($this->workDirectory . '/public/' . $uploadName, 'public upload body');
        File::put($this->workDirectory . '/public/.htaccess', 'Deny from all');

        $archive = $this->runBackup('full');
        $extract = $this->workDirectory . '/extract-full';
        $this->decryptAndExtract($archive, $extract);

        $manifest = json_decode((string) File::get($extract . '/manifest.json'), true);
        $this->assertIsArray($manifest);
        $this->assertSame('c59-backup/1', $manifest['schema']);
        $this->assertFalse($manifest['environment_files']['included']);
        $this->assertSame(1, $manifest['groups']['private_cv']['files']);
        $this->assertSame(2, $manifest['groups']['public_uploads']['files']);
        $this->assertFileExists($extract . '/private/cv/' . $cvName);
        $this->assertFileExists($extract . '/uploads/' . $uploadName);
        $this->assertFileExists($extract . '/uploads/.htaccess');

        $envFiles = array_filter(
            File::allFiles($extract, true),
            static fn ($file) => str_starts_with(strtolower($file->getFilename()), '.env')
        );
        $this->assertCount(0, $envFiles, 'Backup archive must never contain .env files.');

        $textArtifacts = (string) File::get($extract . '/manifest.json') . (string) File::get($extract . '/config/runtime.json');
        foreach (['APP_KEY', 'DB_PASSWORD', 'MAIL_PASSWORD', 'AWS_SECRET_ACCESS_KEY'] as $needle) {
            $this->assertStringNotContainsString($needle, $textArtifacts);
        }

        $checksumLines = preg_split('/\r\n|\n|\r/', trim((string) File::get($extract . '/checksums.sha256'))) ?: [];
        $this->assertNotEmpty($checksumLines);
        foreach ($checksumLines as $line) {
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}  .+$/', $line);
            [$hash, $path] = explode('  ', $line, 2);
            $absolute = $extract . '/' . $path;
            $this->assertFileExists($absolute, 'Checksum entry is missing: ' . $path);
            $this->assertSame($hash, hash_file('sha256', $absolute), 'Checksum mismatch: ' . $path);
        }

        $audit = AuditLog::where('action', 'backup_created')->orderByDesc('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame('skipped', $audit->details['offsite']['status']);
    }

    public function test_encryption_round_trip_and_tamper_detection(): void
    {
        $encryptor = app(BackupEncryptor::class);
        $source = $this->workDirectory . '/plain.bin';
        $plain = str_repeat('COMPANY59-BACKUP-PAYLOAD-', 100000) . 'END';
        File::put($source, $plain);

        $encrypted = $encryptor->encryptFile($source);
        $this->assertFileExists($encrypted);
        $this->assertStringStartsWith(BackupEncryptor::MAGIC, (string) File::get($encrypted));
        $this->assertStringNotContainsString('COMPANY59-BACKUP-PAYLOAD', (string) File::get($encrypted));

        $decrypted = $this->workDirectory . '/roundtrip.bin';
        $encryptor->decryptFile($encrypted, $decrypted);
        $this->assertSame(hash('sha256', $plain), hash_file('sha256', $decrypted));

        $tampered = $this->workDirectory . '/tampered.enc';
        File::copy($encrypted, $tampered);
        $bytes = (string) File::get($tampered);
        $position = intdiv(strlen($bytes), 2);
        $bytes[$position] = chr(ord($bytes[$position]) ^ 0xFF);
        File::put($tampered, $bytes);

        $tamperedOutput = $this->workDirectory . '/tampered.out';
        try {
            $encryptor->decryptFile($tampered, $tamperedOutput);
            $this->fail('Tampered archive decrypted without an authentication failure.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('authentication failed', $e->getMessage());
        }

        $this->assertFileDoesNotExist($tamperedOutput);

        $headerTampered = $this->workDirectory . '/header-tampered.enc';
        File::copy($encrypted, $headerTampered);
        $bytes = (string) File::get($headerTampered);
        $bytes[16] = chr(ord($bytes[16]) ^ 0xFF);
        File::put($headerTampered, $bytes);

        $headerOutput = $this->workDirectory . '/header-tampered.out';
        try {
            $encryptor->decryptFile($headerTampered, $headerOutput);
            $this->fail('A modified envelope header was accepted.');
        } catch (RuntimeException $e) {
            $this->assertNotSame('', $e->getMessage());
        }

        $this->assertFileDoesNotExist($headerOutput);
    }

    public function test_restore_drill_restores_into_scratch_sqlite_only(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('The SQLite scratch restore drill is SQLite-only; MySQL uses the mysqldump path.');
        }

        $archive = $this->runBackup('database');
        $scratch = $this->workDirectory . '/scratch-restore.sqlite';

        $this->artisan('cms:restore-drill', [
            'archive' => $archive,
            '--scratch-db' => $scratch,
            '--force' => true,
        ])
            ->expectsOutputToContain('RESTORE DRILL PASSED')
            ->assertExitCode(0);

        $this->assertFileExists($scratch);

        $pdo = new PDO('sqlite:' . $scratch);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->assertSame('ok', $pdo->query('PRAGMA integrity_check')->fetchColumn());

        $expectedTables = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchColumn();
        $this->assertGreaterThan(0, $expectedTables);
    }

    public function test_backup_failure_raises_alert_and_records_audit(): void
    {
        config([
            'backup.encryption.key_path' => $this->workDirectory . '/missing.key',
            'backup.alerts.webhook_url' => 'https://alerts.test/backup',
        ]);

        Http::fake();

        $this->artisan('app:backup', ['--type' => 'database'])
            ->expectsOutputToContain('BACKUP FAILED')
            ->assertExitCode(1);

        Http::assertSent(static function ($request) {
            return $request->url() === 'https://alerts.test/backup'
                && $request['event'] === 'backup.failed'
                && $request['stage'] === 'backup';
        });

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup_failed',
            'module' => 'system',
        ]);
        $this->assertSame([], glob($this->workDirectory . '/backups/company59_backup_*'));
    }

    public function test_offsite_hook_uploads_encrypted_archive_and_sidecar_when_enabled(): void
    {
        Storage::fake('backup-offsite');
        config([
            'backup.offsite.enabled' => true,
            'backup.offsite.disk' => 'backup-offsite',
            'backup.offsite.path' => 'company59/backups',
        ]);

        $archive = $this->runBackup('database');
        $name = basename($archive);

        Storage::disk('backup-offsite')->assertExists('company59/backups/' . $name);
        Storage::disk('backup-offsite')->assertExists('company59/backups/' . $name . '.sha256');
    }

    public function test_schedule_contains_daily_database_and_weekly_full_backups(): void
    {
        $events = collect(app(Schedule::class)->events());
        $byDescription = $events->keyBy(static fn ($event) => $event->description);

        $this->assertTrue($byDescription->has('Daily database backup'));
        $this->assertTrue($byDescription->has('Weekly full backup'));

        $daily = $byDescription->get('Daily database backup');
        $weekly = $byDescription->get('Weekly full backup');

        $this->assertSame('30 1 * * *', $daily->expression);
        $this->assertSame('30 2 * * 0', $weekly->expression);
        $this->assertStringContainsString('app:backup', $daily->command);
        $this->assertMatchesRegularExpression('/--type=["\']database["\']/', $daily->command);
        $this->assertMatchesRegularExpression('/--type=["\']full["\']/', $weekly->command);
    }

    public function test_mysql_native_dump_uses_consistent_transaction_and_schema_objects(): void
    {
        $options = (array) config('backup.database.mysqldump_options');

        foreach (['--single-transaction', '--routines', '--triggers', '--hex-blob'] as $required) {
            $this->assertContains($required, $options, "mysqldump option {$required} is required.");
        }
    }

    public function test_backup_key_command_writes_outside_web_root_and_rejects_public_path(): void
    {
        $path = $this->workDirectory . '/generated.key';
        $this->artisan('cms:backup-key', ['--path' => $path])->assertExitCode(0);

        $decoded = base64_decode(trim((string) File::get($path)), true);
        $this->assertNotFalse($decoded);
        $this->assertSame(32, strlen($decoded));

        $publicKey = public_path('b06-public.key');
        $this->artisan('cms:backup-key', ['--path' => $publicKey])->assertExitCode(1);
        $this->assertFileDoesNotExist($publicKey);
    }

    private function runBackup(string $type): string
    {
        $this->artisan('app:backup', ['--type' => $type])
            ->expectsOutputToContain('BACKUP COMPLETED SUCCESSFULLY')
            ->assertExitCode(0);

        $archives = glob($this->workDirectory . '/backups/company59_backup_*.zip.enc') ?: [];
        $this->assertNotEmpty($archives, 'No encrypted backup archive was created.');

        usort($archives, static fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        return $archives[0];
    }

    private function decryptAndExtract(string $archive, string $destination): void
    {
        File::ensureDirectoryExists($destination);
        $zipPath = $this->workDirectory . '/inspect-' . uniqid('', true) . '.zip';
        app(BackupEncryptor::class)->decryptFile($archive, $zipPath);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertTrue($zip->extractTo($destination));
        $zip->close();
        File::delete($zipPath);
    }
}
