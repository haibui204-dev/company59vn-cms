<?php
/**
 * Detail-page render smoke (gallery markup that used to carry inline
 * onmouseover/onmouseout). Follows one redirect. Read-only.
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

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$newsId = $pdo->query('SELECT CAST(news_id AS TEXT) FROM oc_news LIMIT 1')->fetchColumn();
$projectId = $pdo->query('SELECT CAST(congtrinhxaydung_id AS TEXT) FROM oc_congtrinhxaydung LIMIT 1')->fetchColumn();
$investmentId = $pdo->query('SELECT CAST(duandautu_id AS TEXT) FROM oc_duandautu LIMIT 1')->fetchColumn();

$targets = array_values(array_filter([
    $newsId ? '/tin-tuc/' . $newsId : null,
    $projectId ? '/cong-trinh/' . $projectId : null,
    $investmentId ? '/du-an-dau-tu/' . $investmentId : null,
]));

function describe(string $uri, $response, bool $follow): string
{
    $html = $response->getContent();
    $csp = (string) ($response->headers->get('Content-Security-Policy-Report-Only')
        ?? $response->headers->get('Content-Security-Policy') ?? '');
    preg_match("/script-src[^;]*'nonce-([^']+)'/", $csp, $m);
    $nonce = $m[1] ?? '';

    preg_match_all('/<script\b[^>]*>/i', $html, $tags);
    $inline = 0;
    $nonced = 0;
    foreach ($tags[0] as $tag) {
        if (preg_match('/\bsrc\s*=/i', $tag)) {
            continue;
        }
        $inline++;
        if ($nonce !== '' && str_contains($tag, 'nonce="' . $nonce . '"')) {
            $nonced++;
        }
    }

    return sprintf(
        "%-32s status=%d gallery_zoom=%d fallback_attrs=%d inline_scripts=%d nonced=%d inline_handlers=%d\n",
        $uri,
        $response->getStatusCode(),
        substr_count($html, 'gallery-zoom-img'),
        substr_count($html, 'data-fallback-src'),
        $inline,
        $nonced,
        preg_match_all('/\son[a-z]+\s*=/i', $html)
    );
}

foreach ($targets as $uri) {
    $request = Illuminate\Http\Request::create($uri, 'GET');
    $response = $kernel->handle($request);
    echo describe($uri, $response, false);

    if ($response->getStatusCode() >= 300 && $response->getStatusCode() < 400) {
        $location = (string) $response->headers->get('Location', '');
        $path = parse_url($location, PHP_URL_PATH) ?: $location;
        if ($path !== '' && $path !== $uri) {
            $followRequest = Illuminate\Http\Request::create($path, 'GET');
            $followResponse = $kernel->handle($followRequest);
            echo describe('  -> ' . $path, $followResponse, true);
            $kernel->terminate($followRequest, $followResponse);
        }
    }

    $kernel->terminate($request, $response);
}
