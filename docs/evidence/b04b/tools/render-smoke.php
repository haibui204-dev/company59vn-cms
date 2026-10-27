<?php
/**
 * B-04b render smoke (read-only). Boots the app against the copy's testing
 * SQLite database and issues kernel requests for the public pages, printing
 * status, CSP header name, nonce match and static counts. No credentials or
 * .env values are printed.
 *
 * Run: php _tools/render-smoke.php <app-root>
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

$uris = ['/', '/lien-he', '/tin-tuc', '/cong-trinh', '/tuyen-dung', '/api/docs'];

foreach ($uris as $uri) {
    $request = Illuminate\Http\Request::create($uri, 'GET');
    $response = $kernel->handle($request);
    $html = $response->getContent();

    $reportOnly = $response->headers->has('Content-Security-Policy-Report-Only');
    $enforcing = $response->headers->has('Content-Security-Policy');
    $csp = (string) ($response->headers->get('Content-Security-Policy-Report-Only')
        ?? $response->headers->get('Content-Security-Policy') ?? '');

    preg_match("/script-src[^;]*'nonce-([^']+)'/", $csp, $m);
    $nonce = $m[1] ?? '';

    $handlers = preg_match_all('/\son[a-z]+\s*=/i', $html);
    $unsafeInline = preg_match("/script-src[^;]*'unsafe-inline'/", $csp) === 1;

    preg_match_all('/<script\b[^>]*>/i', $html, $tags);
    $inline = 0;
    $inlineNonced = 0;
    foreach ($tags[0] as $tag) {
        if (preg_match('/\bsrc\s*=/i', $tag)) {
            continue;
        }
        $inline++;
        if ($nonce !== '' && str_contains($tag, 'nonce="' . $nonce . '"')) {
            $inlineNonced++;
        }
    }

    printf(
        "%-14s status=%d report_only=%s enforcing=%s script_unsafe_inline=%s nonce_len=%d inline_scripts=%d nonced=%d inline_handlers=%d\n",
        $uri,
        $response->getStatusCode(),
        $reportOnly ? 'yes' : 'no',
        $enforcing ? 'yes' : 'no',
        $unsafeInline ? 'YES' : 'no',
        strlen($nonce),
        $inline,
        $inlineNonced,
        $handlers
    );

    $kernel->terminate($request, $response);
}
