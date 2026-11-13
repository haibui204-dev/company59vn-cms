<?php

// First-party origin from APP_URL. The API is consumed by the CMS itself, so
// only that origin is allowed in production. The wildcard is kept only for
// local/testing when APP_URL is unset; a production misconfiguration denies
// all cross-origin access instead of opening it. supports_credentials stays
// false so a wildcard can never be combined with cookies.
$appUrl = trim((string) env('APP_URL', ''));
$appOrigin = null;

if ($appUrl !== '') {
    $parts = parse_url($appUrl);

    if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
        $appOrigin = $parts['scheme'] . '://' . $parts['host']
            . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}

$allowAnyOrigin = $appOrigin === null
    && in_array(env('APP_ENV', 'production'), ['local', 'testing'], true);

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $appOrigin !== null ? [$appOrigin] : ($allowAnyOrigin ? ['*'] : []),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'Authorization', 'X-Request-ID', 'Accept', 'X-CSRF-TOKEN'],

    'exposed_headers' => ['X-Request-ID'],

    'max_age' => 86400,

    'supports_credentials' => false,

];
