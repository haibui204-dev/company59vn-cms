<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PruneAuditLogsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Retention is deliberately not a hard-coded default: B-11 requires a
     * configured, owner-approved policy before evidence is deleted.
     */
    protected $signature = 'audit:prune
                            {--days= : Number of days of audit logs to retain (defaults to AUDIT_RETENTION_DAYS)}
                            {--all : Clear all audit logs (requires --force)}
                            {--force : Force operation without interactive prompt}
                            {--dry-run : Report what would be deleted without deleting}';

    /**
     * The console command description.
     */
    protected $description = 'Prune old audit logs according to the configured retention policy';

    public function handle(): int
    {
        $all = (bool) $this->option('all');
        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');
        $configuredDays = (int) config('audit.retention_days', 0);
        $explicitDays = $this->option('days');
        $days = $explicitDays !== null ? (int) $explicitDays : $configuredDays;

        if ($all) {
            return $this->pruneAll($force, $dryRun);
        }

        if ($days <= 0) {
            $this->error(
                'No audit retention policy is configured. Set AUDIT_RETENTION_DAYS '
                . 'after owner approval, or pass --days explicitly. Nothing was deleted.'
            );

            return Command::FAILURE;
        }

        $cutoffDate = Carbon::now()->subDays($days);
        $count = AuditLog::where('created_at', '<', $cutoffDate)->count();

        if ($count === 0) {
            $this->info("No audit logs older than {$days} days found (cutoff: {$cutoffDate->toDateTimeString()}).");
            return Command::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Dry run: would prune {$count} audit logs older than {$days} days (before {$cutoffDate->toDateString()}).");
            return Command::SUCCESS;
        }

        if (!$force && !$this->confirm("Prune {$count} audit logs older than {$days} days (before {$cutoffDate->toDateString()})?")) {
            $this->warn('Operation aborted.');
            return Command::FAILURE;
        }

        AuditLog::where('created_at', '<', $cutoffDate)->delete();

        AuditLogService::log('prune', 'audit_logs', null, [
            'deleted_count'  => $count,
            'retention_days' => $days,
            'cutoff_date'    => $cutoffDate->toDateTimeString(),
            'method'         => 'cli_prune',
        ]);

        $this->info("Successfully pruned {$count} audit logs older than {$days} days.");
        return Command::SUCCESS;
    }

    private function pruneAll(bool $force, bool $dryRun): int
    {
        $total = AuditLog::count();

        if ($total === 0) {
            $this->info('No audit logs to prune.');
            return Command::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Dry run: would delete all {$total} audit logs.");
            return Command::SUCCESS;
        }

        if (!$force) {
            $this->error('Refusing to delete all audit logs without --force. Nothing was deleted.');
            return Command::FAILURE;
        }

        if (!$this->confirm("Are you sure you want to permanently delete ALL {$total} audit logs?")) {
            $this->warn('Operation aborted.');
            return Command::FAILURE;
        }

        AuditLog::truncate();
        AuditLogService::log('prune_all', 'audit_logs', null, [
            'deleted_count' => $total,
            'method'        => 'cli_truncate',
        ]);

        $this->info("Successfully deleted all {$total} audit logs. Database storage reclaimed.");
        return Command::SUCCESS;
    }
}
