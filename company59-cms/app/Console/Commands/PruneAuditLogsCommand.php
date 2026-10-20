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
     * @var string
     */
    protected $signature = 'audit:prune 
                            {--days=90 : Number of days of audit logs to retain} 
                            {--all : Clear all audit logs} 
                            {--force : Force operation without interactive prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune old audit logs to optimize database storage and hosting footprint';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $all = $this->option('all');
        $days = (int) $this->option('days');
        $force = $this->option('force');

        if ($all) {
            $total = AuditLog::count();
            if ($total === 0) {
                $this->info('No audit logs to prune.');
                return Command::SUCCESS;
            }

            if (!$force && !$this->confirm("Are you sure you want to permanently delete ALL {$total} audit logs?")) {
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

        $cutoffDate = Carbon::now()->subDays($days);
        $count = AuditLog::where('created_at', '<', $cutoffDate)->count();

        if ($count === 0) {
            $this->info("No audit logs older than {$days} days found (cutoff: {$cutoffDate->toDateTimeString()}).");
            return Command::SUCCESS;
        }

        if (!$force && !$this->confirm("Prune {$count} audit logs older than {$days} days (before {$cutoffDate->toDateString()})?")) {
            $this->warn('Operation aborted.');
            return Command::FAILURE;
        }

        AuditLog::where('created_at', '<', $cutoffDate)->delete();

        AuditLogService::log('prune', 'audit_logs', null, [
            'deleted_count' => $count,
            'retention_days' => $days,
            'cutoff_date'   => $cutoffDate->toDateTimeString(),
            'method'        => 'cli_prune',
        ]);

        $this->info("Successfully pruned {$count} audit logs older than {$days} days.");
        return Command::SUCCESS;
    }
}
