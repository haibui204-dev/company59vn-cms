<?php

namespace App\Console\Commands;

use App\Services\Operations\HealthChecker;
use App\Services\Operations\OperationsAlertHook;
use Illuminate\Console\Command;

/**
 * Runtime readiness and operations-control check.
 *
 * This does not replace `deploy:verify`: that command validates production
 * configuration and schema. `ops:check` exercises the running application
 * (database, cache, queue, storage) and reports which operations controls are
 * configured. It is safe to run on every host and prints no secrets.
 */
class OperationsCheckCommand extends Command
{
    protected $signature = 'ops:check
                            {--json : Output a machine-readable JSON document}';

    protected $description = 'Run runtime health probes and report operations control status (B-17).';

    public function handle(HealthChecker $checker, OperationsAlertHook $alertHook): int
    {
        $result = $checker->run();

        $operations = [
            'edge_provider' => $this->label(config('operations.provider.label'), 'not configured (OD-21)'),
            'waf_enabled' => (bool) config('operations.provider.waf_enabled', false),
            'cdn_enabled' => (bool) config('operations.provider.cdn_enabled', false),
            'origin_lockdown' => (bool) config('operations.provider.origin_lockdown', false),
            'uptime_monitoring' => (bool) config('operations.monitoring.uptime_enabled', false),
            'alert_hook' => $alertHook->enabled() ? 'configured' : 'disabled',
            'log_shipping' => (bool) config('operations.log_shipping.enabled', false)
                ? 'enabled: ' . $this->label(config('operations.log_shipping.destination'), 'destination not set')
                : 'disabled',
            'audit_retention_days' => (int) config('operations.audit.retention_days', 0),
            'audit_offsite' => (bool) config('operations.audit.offsite', false),
            'database_separate_users_required' => (bool) config(
                'operations.database.least_privilege.require_separate_users',
                true
            ),
            'database_app_user' => $this->label(
                config('operations.database.least_privilege.app_user_label'),
                'not configured'
            ),
            'database_backup_user' => $this->label(
                config('operations.database.least_privilege.backup_user_label'),
                'not configured'
            ),
            'incident_contact' => $this->label(config('operations.incident.contact'), 'not configured'),
        ];

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'health' => $result,
                'operations' => $operations,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $result['status'] === HealthChecker::STATUS_OK
                ? self::SUCCESS
                : self::FAILURE;
        }

        $this->info('Company 59 runtime health');
        $this->newLine();

        $rows = [];

        foreach ($result['checks'] as $name => $check) {
            $rows[] = [
                'Check' => $name,
                'Status' => strtoupper($check['status']),
                'Detail' => $check['detail'],
            ];
        }

        $this->table(['Check', 'Status', 'Detail'], $rows);

        $this->newLine();
        $this->info('Operations controls');
        $this->newLine();

        $operationsRows = [];

        foreach ($operations as $name => $value) {
            $operationsRows[] = [
                'Control' => $name,
                'Value' => is_bool($value) ? ($value ? 'enabled' : 'disabled') : (string) $value,
            ];
        }

        $this->table(['Control', 'Value'], $operationsRows);

        if ($result['status'] !== HealthChecker::STATUS_OK) {
            $this->error('OPS CHECK FAILED');
            $this->line('deploy:verify --full remains the configuration gate; see docs/deployment/production-runbook.md.');

            return self::FAILURE;
        }

        $this->info('OPS CHECK PASSED');

        return self::SUCCESS;
    }

    /**
     * @param mixed $value
     */
    private function label($value, string $fallback): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value !== '' ? $value : $fallback;
    }
}
