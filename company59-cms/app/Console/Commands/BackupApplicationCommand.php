<?php

namespace App\Console\Commands;

use App\Services\AuditLogService;
use App\Services\Backup\BackupAlerter;
use App\Services\Backup\BackupManager;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class BackupApplicationCommand extends Command
{
    protected $signature = 'app:backup
        {--type=full : Backup scope: full (database + private CVs + public uploads) or database}
        {--include-uploads : Legacy alias for --type=full}
        {--no-offsite : Skip the offsite upload hook for this run}
        {--no-prune : Skip local retention pruning for this run}
        {--json-fallback : Local/testing only: keep the legacy JSON row dump if the native dump fails}';

    protected $description = 'Create an encrypted disaster-recovery backup (database, private CVs, public uploads, manifest).';

    public function handle(): int
    {
        $this->info('===============================================================');
        $this->info('  COMPANY 59 - ENCRYPTED DISASTER RECOVERY BACKUP             ');
        $this->info('===============================================================');
        $this->newLine();

        $type = strtolower((string) $this->option('type'));
        if ($this->option('include-uploads')) {
            $type = 'full';
        }

        try {
            $result = app(BackupManager::class)->create(
                $type,
                [
                    'offsite' => !(bool) $this->option('no-offsite'),
                    'prune' => !(bool) $this->option('no-prune'),
                    'json_fallback' => (bool) $this->option('json-fallback'),
                ],
                fn (string $message) => $this->line($message)
            );
        } catch (Throwable $e) {
            app(BackupAlerter::class)->failure('backup', $e, ['type' => $type]);

            AuditLogService::log('backup_failed', 'system', null, [
                'type' => $type,
                'error' => Str::limit($e->getMessage(), 500),
            ]);

            $this->newLine();
            $this->error('BACKUP FAILED: ' . $e->getMessage());

            return Command::FAILURE;
        }

        AuditLogService::log('backup_created', 'system', null, [
            'type' => $result['type'],
            'path' => $result['archive'],
            'size' => $result['size_human'],
            'sha256' => $result['sha256'],
            'encrypted' => $result['encrypted'],
            'encryption_method' => $result['encryption_method'],
            'key_fingerprint' => $result['key_fingerprint'],
            'database_driver' => $result['database']['driver'],
            'database_format' => $result['database']['format'],
            'database_tables' => $result['database']['table_count'],
            'files' => $result['files'],
            'offsite' => $result['offsite'],
            'pruned' => $result['pruned'],
        ]);

        $offsiteLabel = $result['offsite']['status'] === 'uploaded'
            ? 'UPLOADED (' . ($result['offsite']['disk'] ?? 'disk') . ':' . ($result['offsite']['path'] ?? '') . ')'
            : 'SKIPPED (OD-11 pending)';

        $this->newLine();
        $this->info('BACKUP COMPLETED SUCCESSFULLY');
        $this->table(['Parameter', 'Details'], [
            ['Backup Type', $result['type']],
            ['Destination Path', $result['archive']],
            ['Archive Size', $result['size_human']],
            ['Encrypted', $result['encrypted'] ? 'YES (' . $result['encryption_method'] . ')' : 'NO - WARNING'],
            ['Key Fingerprint', $result['key_fingerprint'] ?? 'n/a'],
            ['SHA-256', $result['sha256']],
            ['Database', $result['database']['driver'] . ' / ' . $result['database']['format'] . ' / ' . $result['database']['table_count'] . ' tables'],
            ['Files Included', (string) $result['files']],
            ['Private CVs', (string) ($result['groups']['private_cv']['files'] ?? 0)],
            ['Public Uploads', (string) (($result['groups']['public_uploads']['files'] ?? 0) + ($result['groups']['public_storage']['files'] ?? 0))],
            ['Offsite Copy', $offsiteLabel],
            ['Retention Pruned', (string) $result['pruned']],
            ['Audit Log Status', 'Recorded in database audit trail'],
        ]);

        if (!$result['encrypted']) {
            $this->warn('This archive is NOT encrypted. Production deployments must set a supported encryption method and key.');
        }

        if (($result['database']['restorable'] ?? true) === false) {
            $this->warn('Database dump used the JSON row fallback and is not restorable with standard tooling.');
        }

        return Command::SUCCESS;
    }
}
