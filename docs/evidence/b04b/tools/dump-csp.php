<?php
/**
 * Print the raw CSP header for a couple of pages (evidence only; the nonce is
 * per-request and not a secret). Read-only.
 *
 * Run: php _tools/dump-csp.php <app-root>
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

foreach (['/', '/lien-he'] as $uri) {
    $request = Illuminate\Http\Request::create($uri, 'GET');
    $response = $kernel->handle($request);

    echo "GET $uri\n";
    echo '  header: ' . ($response->headers->has('Content-Security-Policy') ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only') . "\n";
    echo '  value : ' . ($response->headers->get('Content-Security-Policy')
        ?? $response->headers->get('Content-Security-Policy-Report-Only')) . "\n\n";

    $kernel->terminate($request, $response);
}
