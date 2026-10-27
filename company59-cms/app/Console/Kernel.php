<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $timezone = config('backup.schedule.timezone') ?: config('app.timezone');
        $overlapMinutes = max(1, (int) config('backup.schedule.without_overlapping_minutes', 180));

        $schedule->command('cms:cleanup-temp')->daily();

        // B-11: audit retention is scheduled only when an owner-approved
        // policy exists. With the default (disabled / 0 days) no evidence is
        // deleted automatically.
        if ((bool) config('audit.prune_enabled', false) && (int) config('audit.retention_days', 0) > 0) {
            $schedule->command('audit:prune', ['--force' => true])
                ->dailyAt((string) config('audit.prune_at', '03:15'))
                ->timezone($timezone)
                ->withoutOverlapping()
                ->description('Prune audit logs per configured retention policy');
        }

        // B-11: periodic integrity checks for relations that cannot carry a
        // foreign key on the legacy schema (type mismatches, OD-13 pending).
        $schedule->command('cms:data-integrity')
            ->weeklyOn(1, '04:00')
            ->timezone($timezone)
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/data-integrity.log'))
            ->description('Weekly data integrity report');

        // B-14: public-form retention is scheduled only after OD-13 and the
        // legal review approve the periods. Default is disabled.
        $retentionEnabled = (bool) config('privacy.retention.enabled', false);
        $retentionDays = max(
            (int) config('privacy.retention.candidate_days', 0),
            (int) config('privacy.retention.contact_days', 0)
        );

        if ($retentionEnabled && $retentionDays > 0) {
            $schedule->command('cms:purge-public-pii', ['--force' => true])
                ->dailyAt((string) config('privacy.retention.purge_at', '03:30'))
                ->timezone($timezone)
                ->withoutOverlapping()
                ->appendOutputTo(storage_path('logs/public-pii-purge.log'))
                ->description('Purge expired public-form PII per OD-13 policy');
        }

        $schedule->command('app:backup', ['--type' => 'database'])
            ->dailyAt((string) config('backup.schedule.database_at', '01:30'))
            ->timezone($timezone)
            ->withoutOverlapping($overlapMinutes)
            ->description('Daily database backup');

        $schedule->command('app:backup', ['--type' => 'full'])
            ->weeklyOn((int) config('backup.schedule.full_day', 0), (string) config('backup.schedule.full_at', '02:30'))
            ->timezone($timezone)
            ->withoutOverlapping($overlapMinutes)
            ->description('Weekly full backup');
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
    }
}
