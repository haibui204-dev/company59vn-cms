<?php

/*
|--------------------------------------------------------------------------
| Public (front-end) query bounds and cache
|--------------------------------------------------------------------------
|
| B-09 bounds the public homepage/API queries and caches read-heavy public
| fragments. Every value can be overridden per environment without a code
| change. The cache is versioned: flushing a bucket writes a new version key,
| so all entries created under the previous version expire naturally.
|
*/

return [
    'enabled' => filter_var(env('PUBLIC_CACHE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    'homepage' => [
        // Hard limit for the homepage project grid (PLAN-REVISED 6-12).
        'projects_limit' => (int) env('HOMEPAGE_PROJECTS_LIMIT', 9),
        // Fragment TTL in seconds (PLAN-REVISED 5-15 minutes).
        'ttl' => (int) env('HOMEPAGE_CACHE_TTL', 600),
    ],

    'sitemap' => [
        'ttl' => (int) env('SITEMAP_CACHE_TTL', 900),
    ],

    'redirects' => [
        'ttl' => (int) env('REDIRECT_CACHE_TTL', 900),
    ],

    'aliases' => [
        'ttl' => (int) env('ALIAS_CACHE_TTL', 900),
    ],

    'counters' => [
        'enabled'          => filter_var(env('VIEW_COUNTERS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        // One write per visitor (IP + user agent + account) per window.
        'throttle_seconds' => (int) env('VIEW_COUNTER_THROTTLE_SECONDS', 300),
        'ignore_bots'      => filter_var(env('VIEW_COUNTER_IGNORE_BOTS', true), FILTER_VALIDATE_BOOLEAN),
    ],
];
