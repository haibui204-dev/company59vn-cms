<?php

namespace App\Console\Commands;

use App\Support\ReadinessChecks\ReadinessCheckRunner;
use Illuminate\Console\Command;

class VerifyProductionReadinessCommand extends Command
{
    protected $signature = 'deploy:verify
                            {--full : Include the B-02 configuration and hardening checks}
                            {--strict : Treat warnings as failures (implies --full)}';

    protected $description = 'Verify production deployment readiness, database integrity, storage permissions, and security parameters.';

    public function handle(ReadinessCheckRunner $checks): int
    {
        $this->info('===============================================================');
        $this->info('  COMPANY 59 - PRODUCTION READINESS & DEPLOYMENT DIAGNOSTICS   ');
        $this->info('===============================================================');
        $this->newLine();

        $full = (bool) $this->option('full') || (bool) $this->option('strict');
        $strict = (bool) $this->option('strict');

        $report = $checks->run($full);
        $results = $report['results'];
        $allPassed = $report['allPassed'];

        // --strict turns every WARN in the table (base and full) into a failure.
        $warningCount = count(array_filter(
            $results,
            static fn (array $row): bool => str_contains((string) $row['Status'], 'WARN')
        ));

        // Render Summary Table
        $this->table(['Category', 'Check Item', 'Status', 'Diagnostic Details'], $results);
        $this->newLine();

        if ($warningCount > 0) {
            $this->warn(
                ($strict ? '⚠ STRICT MODE: ' : '⚠ ')
                . $warningCount
                . ' warning(s) detected.'
                . ($strict ? ' Warnings are treated as failures.' : ' Warnings do not fail this command unless --strict is used.')
            );
            $this->newLine();
        }

        if ($strict) {
            $allPassed = $allPassed && $warningCount === 0;
        }

        if ($allPassed) {
            $this->info('✔ ALL PRODUCTION READINESS CHECKS PASSED. Application is ready for production deployment.');
            return Command::SUCCESS;
        } else {
            $this->error(
                $strict && $warningCount > 0
                    ? '✖ STRICT MODE: warnings are treated as failures. Resolve the items above before G5-B.'
                    : '✖ SOME CHECKS FAILED. Please resolve the critical items above before deploying to production.'
            );
            return Command::FAILURE;
        }
    }
}
