<?php

namespace App\Console\Commands;

use App\Services\ProductionDataCheck;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class VerifyProductionReadinessCommand extends Command
{
    protected $signature = 'deploy:verify
                            {--full : Include the B-02 configuration and hardening checks}
                            {--strict : Treat warnings as failures (implies --full)}';

    protected $description = 'Verify production deployment readiness, database integrity, storage permissions, and security parameters.';

    public function handle(): int
    {
        $this->info('===============================================================');
        $this->info('  COMPANY 59 - PRODUCTION READINESS & DEPLOYMENT DIAGNOSTICS   ');
        $this->info('===============================================================');
        $this->newLine();

        $allPassed = true;
        $results = [];
        $full = (bool) $this->option('full') || (bool) $this->option('strict');
        $strict = (bool) $this->option('strict');

        // 1. Environment & Configuration Check
        $appKey = config('app.key');
        $hasKey = !empty($appKey) && str_starts_with($appKey, 'base64:');
        $results[] = [
            'Category' => 'Environment',
            'Check'    => 'Application Encryption Key (APP_KEY)',
            'Status'   => $hasKey ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $hasKey ? 'Configured (AES-256)' : 'Missing or invalid APP_KEY',
        ];
        if (!$hasKey) $allPassed = false;

        $appUrl = config('app.url');
        $results[] = [
            'Category' => 'Environment',
            'Check'    => 'Application URL (APP_URL)',
            'Status'   => !empty($appUrl) ? '<fg=green>PASS</>' : '<fg=yellow>WARN</>',
            'Details'  => $appUrl ?: 'Default unset',
        ];

        // 2. Database Connection & Critical Schema Check
        $dbConnected = false;
        try {
            DB::connection()->getPdo();
            $dbConnected = true;
        } catch (\Throwable $e) {
            // connection error
        }

        $results[] = [
            'Category' => 'Database',
            'Check'    => 'Database Connection',
            'Status'   => $dbConnected ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $dbConnected ? 'Driver: ' . DB::connection()->getDriverName() : 'Connection Failed',
        ];
        if (!$dbConnected) $allPassed = false;

        $requiredTables = [
            'user',
            'news',
            'news_description',
            'congtrinhxaydung',
            'congtrinhxaydung_description',
            'category',
            'duandautu',
            'recruitment',
            'formtuyendung',
            'audit_logs',
            'url_alias_description',
            'setting',
        ];

        $missingTables = [];
        if ($dbConnected) {
            $prefix = DB::connection()->getTablePrefix();
            foreach ($requiredTables as $table) {
                if (!Schema::hasTable($table) && !Schema::hasTable($prefix . $table)) {
                    $missingTables[] = $table;
                }
            }
        }

        $tablesPassed = empty($missingTables) && $dbConnected;
        $results[] = [
            'Category' => 'Database',
            'Check'    => 'Required Schema Tables (' . count($requiredTables) . ' tables)',
            'Status'   => $tablesPassed ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $tablesPassed ? 'All core tables verified' : 'Missing: ' . implode(', ', $missingTables),
        ];
        if (!$tablesPassed) $allPassed = false;

        // 3. Storage Permissions & Writable Paths
        $writablePaths = [
            'storage/app'                => storage_path('app'),
            'storage/framework/cache'    => storage_path('framework/cache'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/framework/views'    => storage_path('framework/views'),
            'storage/logs'               => storage_path('logs'),
            'bootstrap/cache'            => base_path('bootstrap/cache'),
        ];

        $unwritable = [];
        foreach ($writablePaths as $name => $path) {
            if (!File::isDirectory($path)) {
                File::makeDirectory($path, 0755, true, true);
            }
            if (!is_writable($path)) {
                $unwritable[] = $name;
            }
        }

        $storagePassed = empty($unwritable);
        $results[] = [
            'Category' => 'Filesystem',
            'Check'    => 'Writable Directories',
            'Status'   => $storagePassed ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $storagePassed ? 'All runtime directories writable' : 'Unwritable: ' . implode(', ', $unwritable),
        ];
        if (!$storagePassed) $allPassed = false;

        // 4. Private Storage & CV Security Isolation Check
        $privateDisk = config('filesystems.disks.private') ?? config('filesystems.disks.private_cv');
        $privatePath = $privateDisk['root'] ?? storage_path('app/private');
        $isIsolated = !empty($privatePath) && !str_contains($privatePath, public_path());

        $results[] = [
            'Category' => 'Security',
            'Check'    => 'Private CV Storage Isolation',
            'Status'   => $isIsolated ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $isIsolated ? 'Storage isolated from public webroot' : 'CV storage is exposed to webroot!',
        ];
        if (!$isIsolated) $allPassed = false;

        // 5. REST API v1 & OpenAPI Specification Check
        $openApiYaml = base_path('../docs/api/openapi.yaml');
        $openApiExists = File::exists($openApiYaml) || File::exists(base_path('docs/api/openapi.yaml'));
        $results[] = [
            'Category' => 'API Docs',
            'Check'    => 'OpenAPI 3.0 Specification',
            'Status'   => $openApiExists ? '<fg=green>PASS</>' : '<fg=yellow>WARN</>',
            'Details'  => $openApiExists ? 'Specification file found' : 'openapi.yaml missing',
        ];

        // 6. Security Headers Middleware Check
        $kernel = app()->make(\Illuminate\Contracts\Http\Kernel::class);
        $hasSecHeaders = $kernel->hasMiddleware(\App\Http\Middleware\SecurityHeaders::class)
            || in_array(\App\Http\Middleware\SecurityHeaders::class, $kernel->getMiddlewareGroups()['web'] ?? []);

        $results[] = [
            'Category' => 'Security',
            'Check'    => 'Security Headers Middleware',
            'Status'   => $hasSecHeaders ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $hasSecHeaders ? 'CSP, HSTS, X-Frame-Options active' : 'Middleware not registered',
        ];
        if (!$hasSecHeaders) $allPassed = false;

        // 7. APP_DEBUG must be false in production
        $debugOff = config('app.debug') === false;
        $results[] = [
            'Category' => 'Environment',
            'Check'    => 'Debug Mode Disabled (APP_DEBUG=false)',
            'Status'   => $debugOff ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $debugOff ? 'Debug mode is off' : 'APP_DEBUG is true — disable before deploy',
        ];
        if (!$debugOff) $allPassed = false;

        // 8. APP_ENV must be production
        $isProd = config('app.env') === 'production';
        $results[] = [
            'Category' => 'Environment',
            'Check'    => 'Environment is production (APP_ENV=production)',
            'Status'   => $isProd ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $isProd ? 'APP_ENV=production' : 'APP_ENV is "' . config('app.env') . '"',
        ];
        if (!$isProd) $allPassed = false;

        // 9. No active test/fixture accounts
        $testUsers = [];
        try {
            $testUsers = DB::table('user')
                ->where('status', 1)
                ->pluck('username')
                ->filter(fn ($username) => self::isFixtureUsername((string) $username))
                ->values()
                ->toArray();
        } catch (\Throwable $e) {
            // ignore
        }
        $noTestUsers = empty($testUsers);
        $results[] = [
            'Category' => 'Security',
            'Check'    => 'No Active Test/Fixture Accounts',
            'Status'   => $noTestUsers ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $noTestUsers ? 'No active test accounts found' : 'Active test accounts: ' . implode(', ', $testUsers),
        ];
        if (!$noTestUsers) $allPassed = false;

        // 10. Legacy MD5/SHA1 hashes must be gone before the sunset branch is removed.
        $legacyUsers = [];
        try {
            $legacyUsers = DB::table('user')
                ->where('status', 1)
                ->whereRaw('LENGTH(password) IN (32, 40)')
                ->pluck('username')
                ->toArray();
        } catch (\Throwable $e) {
            // ignore
        }
        $noLegacyHashes = empty($legacyUsers);
        $results[] = [
            'Category' => 'Security',
            'Check'    => 'No Legacy MD5/SHA1 Password Hashes',
            'Status'   => $noLegacyHashes ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
            'Details'  => $noLegacyHashes
                ? 'All active accounts use modern hashes'
                : 'Legacy hashes remain: ' . implode(', ', $legacyUsers) . ' (force reset)',
        ];
        if (!$noLegacyHashes) $allPassed = false;

        // 11. Historical contact NULL audit (legacy data-loss rows cannot be reconstructed).
        $nullContactMessages = 0;
        try {
            if (Schema::hasTable('contact')) {
                $nullContactMessages = DB::table('contact')->whereNull('message')->count();
            }
        } catch (\Throwable $e) {
            // ignore
        }
        $results[] = [
            'Category' => 'Data Integrity',
            'Check'    => 'Historical Contact Messages',
            'Status'   => $nullContactMessages === 0 ? '<fg=green>PASS</>' : '<fg=yellow>WARN</>',
            'Details'  => $nullContactMessages === 0
                ? 'No NULL message rows'
                : $nullContactMessages . ' historical NULL message row(s); review before pruning',
        ];

        // 12. B-02 full configuration and hardening checks.
        if ($full) {
            $this->appendFullChecks($results, $allPassed);
        }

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

    /**
     * B-02 configuration checks plus the B-03 demo-content gate. FAIL rows
     * block the gate. A report-only CSP is a WARN (fails under --strict);
     * script 'unsafe-inline' or a missing nonce is a hard FAIL (B-04c).
     */
    private function appendFullChecks(array &$results, bool &$allPassed): void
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

    private static function isFixtureUsername(string $username): bool
    {
        return str_starts_with($username, 'bulk_')
            || str_contains($username, '_ui_')
            || (bool) preg_match('/(^|_)test($|_)/i', $username);
    }
}
