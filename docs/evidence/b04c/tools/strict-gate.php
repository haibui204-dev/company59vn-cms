<?php
/**
 * B-04c strict-gate probe. Boots the app against a throwaway clean SQLite
 * fixture (schema copied from the copy's testing.sqlite, every row removed)
 * and runs `deploy:verify` three times:
 *
 *   1. --full            with the default report-only CSP  -> exit 0 (WARN)
 *   2. --full --strict   with the default report-only CSP  -> exit 1 (gate)
 *   3. --full --strict   with CSP_REPORT_ONLY=false        -> exit 0 (PASS)
 *
 * Prints only the CSP/summary lines and the exit codes. No credentials,
 * .env values or PII are printed.
 *
 * Run: php docs/evidence/b04c/tools/strict-gate.php <app-root>
 */

$appRoot = rtrim($argv[1] ?? '.', '/\\');

putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';
putenv('DB_CONNECTION=sqlite');
$_ENV['DB_CONNECTION'] = 'sqlite';
$_SERVER['DB_CONNECTION'] = 'sqlite';
putenv('DB_DATABASE=' . $appRoot . '/database/testing.sqlite');
$_ENV['DB_DATABASE'] = $appRoot . '/database/testing.sqlite';
$_SERVER['DB_DATABASE'] = $appRoot . '/database/testing.sqlite';

require $appRoot . '/vendor/autoload.php';
$app = require $appRoot . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$clean = Tests\Support\CleanDatabaseFixture::make();

try {
    config([
        'database.connections.b03_clean' => [
            'driver' => 'sqlite',
            'database' => $clean,
            'prefix' => 'oc_',
            'foreign_key_constraints' => true,
        ],
        'database.default' => 'b03_clean',
    ]);
    Illuminate\Support\Facades\DB::purge('b03_clean');

    config([
        'app.env' => 'production',
        'app.debug' => false,
        'app.url' => 'https://cms.company59.test',
        'app.key' => 'base64:' . base64_encode(str_repeat('b', 32)),
        'app.trusted_proxies' => '127.0.0.1',
        'app.trusted_hosts' => 'cms.company59.test',
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 2525,
        'mail.from.address' => 'no-reply@company59.test',
        'queue.default' => 'database',
        'queue.connections.database.driver' => 'database',
        'queue.connections.database.table' => 'jobs',
        'logging.default' => 'daily',
        'logging.channels.daily.driver' => 'daily',
        'logging.channels.daily.days' => 14,
        'session.encrypt' => true,
    ]);

    $cases = [
        ['report-only, --full', true, ['--full' => true]],
        ['report-only, --full --strict', true, ['--full' => true, '--strict' => true]],
        ['enforcing, --full --strict', false, ['--full' => true, '--strict' => true]],
    ];

    foreach ($cases as [$label, $reportOnly, $options]) {
        config(['security.csp.report_only' => $reportOnly]);

        $exit = Illuminate\Support\Facades\Artisan::call('deploy:verify', $options);
        $output = Illuminate\Support\Facades\Artisan::output();

        $lines = array_values(array_filter(
            preg_split('/\R/', $output) ?: [],
            static fn (string $line): bool => str_contains($line, 'Content Security Policy')
                || str_contains($line, 'warning(s) detected')
                || str_contains($line, 'ALL PRODUCTION READINESS CHECKS PASSED')
                || str_contains($line, 'SOME CHECKS FAILED')
        ));

        printf("CASE: %s\nexit=%d\n%s\n\n", $label, $exit, implode("\n", $lines));
    }
} finally {
    Tests\Support\CleanDatabaseFixture::delete($clean);
}
