<?php
/**
 * Laravel Development Router for PHP Built-in Server
 * Usage: php -S 127.0.0.1:8000 -t public public/router.php
 *
 * Document root is `public/`. When returning false, PHP serves the file
 * relative to document root (public/) automatically.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve existing static files directly (css, js, images, fonts, etc.)
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// All other requests → Laravel front controller
require_once __DIR__ . '/index.php';
