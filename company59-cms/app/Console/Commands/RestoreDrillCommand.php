<?php

namespace App\Console\Commands;

use App\Services\AuditLogService;
use App\Services\Backup\RestoreDrill;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class RestoreDrillCommand extends Command
{
    protected $signature = 'cms:restore-drill
        {archive? : Backup archive path; defaults to the newest local archive}
        {--key= : Override the backup encryption key path for this drill}
        {--scratch-db= : Scratch SQLite file path, or explicitly named empty MySQL database}
        {--extract-to= : Copy the verified extraction to this directory for inspection}
        {--keep : Keep the temporary extraction and scratch files}
        {--force : Overwrite a non-empty scratch target}
        {--require-db-restore : Treat a skipped database restore as a failure}
        {--require-encryption : Treat an unencrypted archive as a failure}
        {--json : Emit machine-readable JSON}';

    protected $description = 'Restore a backup into a scratch database and verify checksums without touching the application database.';

    public function handle(): int
    {
        try {
            $result = app(RestoreDrill::class)->run(
                $this->argument('archive'),
                [
                    'key' => $this->option('key'),
                    'scratch_db' => $this->option('scratch-db'),
                    'extract_to' => $this->option('extract-to'),
                    'keep' => (bool) $this->option('keep'),
                    'force' => (bool) $this->option('force'),
                    'require_db_restore' => (bool) $this->option('require-db-restore'),
                    'require_encryption' => (bool) $this->option('require-encryption'),
                ],
                fn (string $message) => $this->line($message)
            );
        } catch (Throwable $e) {
            if ($this->option('json')) {
                $this->line(json_encode([
                    'passed' => false,
                    'error' => $e->getMessage(),
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            } else {
                $this->error('RESTORE DRILL FAILED: ' . $e->getMessage());
            }

            return Command::FAILURE;
        }

        AuditLogService::log('restore_drill_completed', 'system', null, [
            'archive' => basename($result['archive']),
            'encrypted' => $result['encrypted'],
            'passed' => $result['passed'],
            'summary' => $result['summary'],
        ]);

        if ($this->option('json')) {
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->newLine();
            $this->table(
                ['Check', 'Status', 'Detail'],
                array_map(
                    static fn (array $check) => [$check['name'], $check['status'], Str::limit($check['detail'], 120)],
                    $result['checks']
                )
            );

            $this->newLine();
            $this->line(sprintf(
                'RPO %d h / RTO %d h. Scratch restore only; the application database was not modified.',
                (int) config('backup.rpo_hours', 24),
                (int) config('backup.rto_hours', 8)
            ));

            if ($result['passed']) {
                $this->info('RESTORE DRILL PASSED');
            } else {
                $this->error('RESTORE DRILL FAILED');
            }
        }

        return $result['passed'] ? Command::SUCCESS : Command::FAILURE;
    }
}
