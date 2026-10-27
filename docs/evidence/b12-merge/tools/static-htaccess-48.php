<?php
/**
 * B-12 merge static web-server check: the 33 checks shipped with B-12 plus 15
 * merge-time assertions (PDF response headers, handler removal, directory
 * listing, mod_php engine off, and the intentionally unchanged uploads rules).
 */
$root = dirname(__DIR__, 4);
$app = $root . '/company59-cms';
$public = $app . '/public';

$checks = [];
$check = static function (string $label, bool $ok) use (&$checks): void {
    $checks[] = [$label, $ok];
};

$htaccess = (string) file_get_contents($public . '/.htaccess');
$rootHtaccess = (string) file_get_contents($app . '/.htaccess');

$check('front controller exception (rewrite)', str_contains($htaccess, 'RewriteRule \.(?:php[0-9]?|phtml|phar|cgi|pl|py|pyc|sh|bash|asp|aspx|jsp|jspx|shtml)$ - [F,L,NC]'));
$check('front controller condition', str_contains($htaccess, 'RewriteCond %{REQUEST_URI} !/(?:public/)?index\.php$ [NC]'));
$check('FilesMatch negative lookahead', str_contains($htaccess, '<FilesMatch "(?i)^(?!(?:index\\.php)$)'));
$check('global Require all denied', str_contains($htaccess, 'Require all denied'));
$check('global Options -ExecCGI', str_contains($htaccess, 'Options -ExecCGI'));
foreach (['phtml', 'phar', 'cgi', 'pl', 'py'] as $extension) {
    $check('global deny .' . $extension, str_contains($htaccess, $extension));
}
$check('front controller rewrite preserved', str_contains($htaccess, 'RewriteRule ^ index.php [L]'));
$check('trailing slash redirect preserved', str_contains($htaccess, 'RewriteRule ^ %1 [L,R=301]'));
$check('PDF attachment header', str_contains($htaccess, 'Header set Content-Disposition "attachment"'));
$check('PDF nosniff header', str_contains($htaccess, 'Header set X-Content-Type-Options "nosniff"'));
$check('immutable CSS/JS caching preserved', str_contains($htaccess, 'Header set Cache-Control "max-age=31536000, public, immutable"'));
$check('dynamic HTML default cache is zero', str_contains($htaccess, 'ExpiresDefault "access plus 0 seconds"'));
$check('root rewrite to public preserved', str_contains($rootHtaccess, 'RewriteRule ^(.*)$ public/$1 [L]'));

$directories = ['uploads', 'images', 'pictures', 'storage'];
$contents = [];
foreach ($directories as $directory) {
    $path = $public . '/' . $directory . '/.htaccess';
    $contents[$directory] = is_file($path) ? (string) file_get_contents($path) : '';
    $check($directory . '/.htaccess exists', is_file($path));
    $check($directory . ' Require all denied', str_contains($contents[$directory], 'Require all denied'));
    $check($directory . ' RemoveHandler', str_contains($contents[$directory], 'RemoveHandler'));
    $check($directory . ' Options -ExecCGI', str_contains($contents[$directory], 'Options -ExecCGI'));
}

// --- Merge-time additions: PDF headers and handler/engine removal ----------
$pdfBlock = (string) substr($htaccess, (int) strpos($htaccess, 'FilesMatch "\\.pdf$"'));
$check('PDF restrictive CSP', str_contains($pdfBlock, 'Content-Security-Policy "default-src \'none\'; sandbox"'));
$check('PDF disposition in pdf FilesMatch', str_contains($pdfBlock, 'Content-Disposition "attachment"'));
$check('PDF nosniff in pdf FilesMatch', str_contains($pdfBlock, 'X-Content-Type-Options "nosniff"'));

foreach ($directories as $directory) {
    $check($directory . ' RemoveType', str_contains($contents[$directory], 'RemoveType'));
    $check($directory . ' directory listing off', str_contains($contents[$directory], '-Indexes'));
}

foreach (['images', 'pictures', 'storage'] as $directory) {
    $check($directory . ' php_flag engine off', str_contains($contents[$directory], 'php_flag engine off'));
}

$check(
    'uploads/.htaccess unchanged (pre-B-12 hash)',
    hash('sha256', $contents['uploads']) === 'a6983f567741c8860c91cd1bd8b459135ad8a3c80ca43557d8f8256427754fcd'
);

$failures = 0;
foreach ($checks as [$label, $ok]) {
    echo ($ok ? 'PASS' : 'FAIL') . '  ' . $label . PHP_EOL;
    if (! $ok) {
        $failures++;
    }
}

echo PHP_EOL . 'TOTAL_CHECKS: ' . count($checks) . PHP_EOL;
echo 'RESULT: ' . ($failures === 0 ? 'PASS' : 'FAIL') . " ({$failures} failure(s))" . PHP_EOL;
exit($failures === 0 ? 0 : 1);
