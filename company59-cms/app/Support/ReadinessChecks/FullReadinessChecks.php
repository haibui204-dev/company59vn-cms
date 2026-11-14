<?php

namespace App\Support\ReadinessChecks;

use App\Services\ProductionDataCheck;
use Illuminate\Support\Facades\Schema;

/**
 * B-02 configuration and hardening checks plus the B-03 demo-content gate.
 *
 * FAIL rows block the gate. A report-only CSP is a WARN (fails under
 * --strict); script 'unsafe-inline' or a missing nonce is a hard FAIL (B-04c).
 */
class FullReadinessChecks
{
    /**
     * @param  array<int, array{Category: string, Check: string, Status: string, Details: string}>  $results
     */
    public function append(array &$results, bool &$allPassed): void
    {
        // Mail transport. A log/array mailer cannot deliver a password reset.
        $mailDefault = config('mail.default');
        $mailers = config('mail.mailers', []);
        $mailer = is_string($mailDefault) && is_array($mailers) ? ($mailers[$mailDefault] ?? null) : null;
        $mailDriver = is_array($mailer) ? ($mailer['transport'] ?? null) : null;
        $deliveringTransports = ['smtp', 'ses', 'mailgun', 'postmark', 'sendmail', 'failover', 'roundrobin'];

        $mailPassed = is_string($mailDefault)
            && $mailDefault !== ''
            && is_array($mailer)
            && in_array($mailDriver, $deliveringTransports, true);

        if ($mailPassed && $mailDriver === 'smtp' && empty($mailer['host'])) {
            $mailPassed = false;
        }

        if ($mailPassed) {
            $mailDetails = 'Default: ' . $mailDefault . ' (transport: ' . $mailDriver . ')';
        } elseif (!is_string($mailDefault) || $mailDefault === '') {
            $mailDetails = 'mail.default is not configured; password reset cannot send';
        } elseif (!is_array($mailer)) {
            $mailDetails = 'mail.default "' . $mailDefault . '" is not defined in config/mail.php';
        } elseif (in_array($mailDriver, ['log', 'array'], true)) {
            $mailDetails = 'Default mailer "' . $mailDefault . '" uses the "' . $mailDriver . '" transport and cannot deliver (OD-09)';
        } elseif (!is_string($mailDriver) || $mailDriver === '') {
            $mailDetails = 'Default mailer "' . $mailDefault . '" has no transport configured';
        } else {
            $mailDetails = 'smtp transport has no host configured';
        }

        $results[] = [
            'Category' => 'Configuration',
            'Check'    => 'Mail Transport',
            'Status'   => $mailPassed ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $mailDetails,
        ];
        if (!$mailPassed) $allPassed = false;

        $mailFrom = config('mail.from.address');
        $fromPassed = is_string($mailFrom) && trim($mailFrom) !== '';
        $results[] = [
            'Category' => 'Configuration',
            'Check'    => 'Mail Sender Address',
            'Status'   => $fromPassed ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $fromPassed ? 'MAIL_FROM_ADDRESS is configured' : 'MAIL_FROM_ADDRESS is not configured',
        ];
        if (!$fromPassed) $allPassed = false;

        // Queue transport. sync is a deliberate, documented choice; database
        // additionally requires the jobs table from the B-02 migration.
        $queueDefault = config('queue.default');
        $queueConnections = config('queue.connections', []);
        $queueConnection = is_string($queueDefault) && is_array($queueConnections)
            ? ($queueConnections[$queueDefault] ?? null)
            : null;
        $queueDriver = is_array($queueConnection) ? ($queueConnection['driver'] ?? null) : null;
        $queueDrivers = ['sync', 'database', 'redis', 'sqs', 'beanstalkd'];

        $queuePassed = is_string($queueDefault)
            && $queueDefault !== ''
            && in_array($queueDriver, $queueDrivers, true);

        $jobsTable = 'jobs';
        if ($queuePassed && $queueDriver === 'database') {
            $jobsTable = (string) ($queueConnection['table'] ?? 'jobs');
            try {
                $queuePassed = Schema::hasTable($jobsTable);
            } catch (\Throwable $e) {
                $queuePassed = false;
            }
        }

        if ($queuePassed) {
            $queueDetails = $queueDriver === 'database'
                ? 'Default: database (jobs table present)'
                : 'Default: ' . $queueDefault . ' (' . $queueDriver . ')';
            if ($queueDriver === 'sync') {
                $queueDetails = 'Default: sync (inline execution; no worker required)';
            }
        } elseif (!is_string($queueDefault) || $queueDefault === '') {
            $queueDetails = 'queue.default is not configured; queued jobs cannot run';
        } elseif (!is_array($queueConnection)) {
            $queueDetails = 'queue.default "' . $queueDefault . '" is not a configured connection';
        } elseif (!in_array($queueDriver, $queueDrivers, true)) {
            $queueDetails = 'queue connection "' . $queueDefault . '" has an unsupported driver';
        } else {
            $queueDetails = 'database queue table "' . $jobsTable . '" is missing; run php artisan migrate';
        }

        $results[] = [
            'Category' => 'Configuration',
            'Check'    => 'Queue Connection',
            'Status'   => $queuePassed ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $queueDetails,
        ];
        if (!$queuePassed) $allPassed = false;

        // Daily log rotation.
        $daily = config('logging.channels.daily');
        $dailyDays = is_array($daily) ? (int) ($daily['days'] ?? 0) : 0;
        $dailyDefined = is_array($daily)
            && ($daily['driver'] ?? null) === 'daily'
            && $dailyDays >= 1;

        $logDefault = config('logging.default');
        $logChannels = config('logging.channels', []);
        $logDefaultExists = is_string($logDefault) && isset($logChannels[$logDefault]);

        if (!$dailyDefined) {
            $logStatus = '<fg=red>FAIL</>';
            $logDetails = 'daily channel is missing or has no retention (LOG_DAILY_DAYS)';
            $allPassed = false;
        } elseif (!$logDefaultExists) {
            $logStatus = '<fg=red>FAIL</>';
            $logDetails = 'LOG_CHANNEL "' . (string) $logDefault . '" is not defined';
            $allPassed = false;
        } elseif ($logDefault !== 'daily') {
            $logStatus = '<fg=yellow>WARN</>';
            $logDetails = 'daily channel is defined; default is "' . $logDefault . '" (set LOG_CHANNEL=daily)';
        } else {
            $logStatus = '<fg=green>PASS</>';
            $logDetails = 'daily channel with ' . $dailyDays . '-day retention';
        }

        $results[] = [
            'Category' => 'Observability',
            'Check'    => 'Daily Logging Channel',
            'Status'   => $logStatus,
            'Details'  => $logDetails,
        ];

        // Session payload encryption.
        $sessionEncrypted = config('session.encrypt') === true;
        $results[] = [
            'Category' => 'Security',
            'Check'    => 'Session Encryption (SESSION_ENCRYPT)',
            'Status'   => $sessionEncrypted ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $sessionEncrypted
                ? 'Session payloads are encrypted at rest'
                : 'SESSION_ENCRYPT is false; session payloads are plaintext',
        ];
        if (!$sessionEncrypted) $allPassed = false;

        // Trusted proxy list.
        $proxyConfig = config('app.trusted_proxies');
        $proxyList = is_string($proxyConfig)
            ? array_values(array_filter(array_map('trim', explode(',', $proxyConfig))))
            : [];

        if (empty($proxyList)) {
            $proxyStatus = '<fg=red>FAIL</>';
            $proxyDetails = 'TRUSTED_PROXIES is empty; client IPs/rate limits collapse behind a proxy';
            $allPassed = false;
        } elseif (in_array('*', $proxyList, true)) {
            $proxyStatus = '<fg=yellow>WARN</>';
            $proxyDetails = 'TRUSTED_PROXIES=*; only safe when the origin is locked to the proxy';
        } else {
            $proxyStatus = '<fg=green>PASS</>';
            $proxyDetails = count($proxyList) . ' trusted proxy/proxies configured';
        }

        $results[] = [
            'Category' => 'Security',
            'Check'    => 'Trusted Proxies',
            'Status'   => $proxyStatus,
            'Details'  => $proxyDetails,
        ];

        // Trusted hosts middleware (forged Host / password-reset poisoning).
        $kernel = app()->make(\Illuminate\Contracts\Http\Kernel::class);
        $hasTrustHosts = $kernel->hasMiddleware(\App\Http\Middleware\TrustHosts::class);
        $results[] = [
            'Category' => 'Security',
            'Check'    => 'Trusted Hosts Middleware',
            'Status'   => $hasTrustHosts ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $hasTrustHosts
                ? 'Forged Host headers are rejected (APP_URL + TRUSTED_HOSTS)'
                : 'TrustHosts is not registered; password-reset links can be host-poisoned',
        ];
        if (!$hasTrustHosts) $allPassed = false;

        // HTTPS application URL.
        $appUrl = (string) config('app.url');
        $httpsUrl = str_starts_with($appUrl, 'https://');
        $results[] = [
            'Category' => 'Environment',
            'Check'    => 'HTTPS Application URL (APP_URL)',
            'Status'   => $httpsUrl ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $httpsUrl ? 'APP_URL uses HTTPS' : 'APP_URL must use https:// in production',
        ];
        if (!$httpsUrl) $allPassed = false;

        // CSP: script 'unsafe-inline' / a missing nonce is a hard failure.
        // A report-only header with a valid nonce is a WARN, not a pass: the
        // policy is not enforced yet, so --strict must fail while
        // CSP_REPORT_ONLY=true (B-04c). style 'unsafe-inline' is a documented
        // residual for the inline style="" attributes (B-04b).
        $csp = '';
        $cspEnforced = false;
        try {
            $probeResponse = app(\App\Http\Middleware\SecurityHeaders::class)->handle(
                \Illuminate\Http\Request::create('/'),
                static fn () => new \Illuminate\Http\Response('')
            );

            $enforcing = (string) $probeResponse->headers->get('Content-Security-Policy', '');
            $reportOnly = (string) $probeResponse->headers->get('Content-Security-Policy-Report-Only', '');

            $cspEnforced = $enforcing !== '';
            $csp = $cspEnforced ? $enforcing : $reportOnly;
        } catch (\Throwable $e) {
            // A missing/unreadable header is a failure below.
        }

        $scriptUnsafe = (bool) preg_match("/script-src[^;]*'unsafe-inline'/", $csp);
        $styleUnsafe = (bool) preg_match("/style-src[^;]*'unsafe-inline'/", $csp);
        $scriptNonced = (bool) preg_match("/script-src[^;]*'nonce-[A-Za-z0-9+\/_-]{16,128}={0,2}'/", $csp);

        if ($csp === '') {
            $cspStatus = '<fg=red>FAIL</>';
            $cspDetails = 'CSP header could not be inspected';
            $allPassed = false;
        } elseif ($scriptUnsafe || !$scriptNonced) {
            $cspStatus = '<fg=red>FAIL</>';
            $cspDetails = $scriptUnsafe
                ? "script-src still allows 'unsafe-inline' (B-04)"
                : 'script-src does not use a per-request nonce (B-04)';
            $allPassed = false;
        } elseif (!$cspEnforced) {
            $cspStatus = '<fg=yellow>WARN</>';
            $cspDetails = "CSP is report-only (not enforced); set CSP_REPORT_ONLY=false after browser QA"
                . ($styleUnsafe ? " (style-src 'unsafe-inline' is a documented residual)" : '');
        } else {
            $cspStatus = '<fg=green>PASS</>';
            $cspDetails = "script-src uses a per-request nonce and no 'unsafe-inline'"
                . ($styleUnsafe ? " (style-src 'unsafe-inline' is a documented residual)" : '');
        }

        $results[] = [
            'Category' => 'Security',
            'Check'    => 'Content Security Policy',
            'Status'   => $cspStatus,
            'Details'  => $cspDetails,
        ];

        // Demo/legacy content is a hard FAIL as of B-03. CSP is a WARN while
        // the policy is report-only and a FAIL for script unsafe-inline/no nonce.
        try {
            $demoReport = app(ProductionDataCheck::class)->check();
        } catch (\Throwable $e) {
            $demoReport = [
                'ok' => false,
                'findings' => [[
                    'table' => 'n/a',
                    'marker' => 'check unavailable',
                    'label' => 'ProductionDataCheck could not run: ' . $e->getMessage(),
                ]],
            ];
        }

        if (($demoReport['ok'] ?? false) === true) {
            $demoStatus = '<fg=green>PASS</>';
            $demoDetails = 'No demo markers, seeded demo records or demo accounts detected';
        } else {
            $demoStatus = '<fg=red>FAIL</>';
            $demoDetails = count($demoReport['findings'] ?? []) . ' demo-content finding(s): ';

            $summaries = [];
            foreach (array_slice($demoReport['findings'] ?? [], 0, 3) as $finding) {
                $summaries[] = (string) ($finding['table'] ?? '?') . ' (' . (string) ($finding['marker'] ?? 'demo') . ')';
            }

            $demoDetails .= implode('; ', $summaries)
                . '. Run php artisan cms:demo-content-audit and follow docs/deployment/demo-content-cleanup.md';
            $allPassed = false;
        }

        $results[] = [
            'Category' => 'Data Integrity',
            'Check'    => 'Demo Content Markers',
            'Status'   => $demoStatus,
            'Details'  => $demoDetails,
        ];
    }
}
