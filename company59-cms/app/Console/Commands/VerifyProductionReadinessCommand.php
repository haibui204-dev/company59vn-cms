<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class VerifyProductionReadinessCommand extends Command
{
    protected $signature = 'deploy:verify';

    protected $description = 'Verify production deployment readiness, database integrity, storage permissions, and security parameters.';

    public function handle(): int
    {
        $this->info('===============================================================');
        $this->info('  COMPANY 59 - PRODUCTION READINESS & DEPLOYMENT DIAGNOSTICS   ');
        $this->info('===============================================================');
        $this->newLine();

        $allPassed = true;
        $results = [];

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

        // Render Summary Table
        $this->table(['Category', 'Check Item', 'Status', 'Diagnostic Details'], $results);
        $this->newLine();

        if ($allPassed) {
            $this->info('✔ ALL PRODUCTION READINESS CHECKS PASSED. Application is ready for production deployment.');
            return Command::SUCCESS;
        } else {
            $this->error('✖ SOME CHECKS FAILED. Please resolve the critical items above before deploying to production.');
            return Command::FAILURE;
        }
    }

    private static function isFixtureUsername(string $username): bool
    {
        return str_starts_with($username, 'bulk_')
            || str_contains($username, '_ui_')
            || (bool) preg_match('/(^|_)test($|_)/i', $username);
    }
}
