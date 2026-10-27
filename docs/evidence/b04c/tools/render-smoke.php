<?php
/**
 * B-04c CSP render smoke (read-only). Boots the app against the copy's testing
 * SQLite database and prints the CSP header mode, unpkg scoping and script
 * source facts for the home page and /api/docs. No credentials or .env values
 * are printed.
 *
 * Run: php docs/evidence/b04c/tools/render-smoke.php <app-root>
 */

$appRoot = rtrim($argv[1] ?? '.', '/\\');

putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';
putenv('DB_CONNECTION=sqlite');
$_ENV['DB_CONNECTION'] = 'sqlite';
$_SERVER['DB_CONNECTION'] = 'sqlite';
$dbPath = $appRoot . '/database/testing.sqlite';
putenv('DB_DATABASE=' . $dbPath);
$_ENV['DB_DATABASE'] = $dbPath;
$_SERVER['DB_DATABASE'] = $dbPath;

require $appRoot . '/vendor/autoload.php';
$app = require $appRoot . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

foreach (['/', '/api/docs'] as $uri) {
    $request = Illuminate\Http\Request::create($uri, 'GET');
    $response = $kernel->handle($request);

    $reportOnly = $response->headers->has('Content-Security-Policy-Report-Only');
    $enforcing = $response->headers->has('Content-Security-Policy');
    $csp = (string) ($response->headers->get('Content-Security-Policy-Report-Only')
        ?? $response->headers->get('Content-Security-Policy') ?? '');

    $scriptUnsafeInline = preg_match("/script-src[^;]*'unsafe-inline'/", $csp) === 1;
    $scriptUnsafeEval = str_contains($csp, "'unsafe-eval'");
    $scriptNonced = preg_match("/script-src[^;]*'nonce-[A-Za-z0-9+\/_-]{16,128}={0,2}'/", $csp) === 1;
    $unpkg = str_contains($csp, 'https://unpkg.com');

    printf(
        "%-10s status=%d report_only=%s enforcing=%s script_unsafe_inline=%s script_unsafe_eval=%s nonce=%s unpkg=%s\n",
        $uri,
        $response->getStatusCode(),
        $reportOnly ? 'yes' : 'no',
        $enforcing ? 'yes' : 'no',
        $scriptUnsafeInline ? 'YES' : 'no',
        $scriptUnsafeEval ? 'YES' : 'no',
        $scriptNonced ? 'yes' : 'no',
        $unpkg ? 'yes' : 'no'
    );

    $kernel->terminate($request, $response);
}
