<?php

$appHost = parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST);

return [

    /*
    |--------------------------------------------------------------------------
    | B-15 responsive image pipeline
    |--------------------------------------------------------------------------
    |
    | Widths are CSS pixels. The command never upscales: a source narrower than
    | a requested width simply skips that candidate. When no configured width
    | fits, the source width itself is re-encoded once so small CMS images can
    | still be served as WebP/AVIF.
    |
    */
    'widths' => [480, 768, 1280],

    /*
    | Encoder priority. The first supported format becomes the first <source>;
    | JPEG stays the universal fallback.
    */
    'formats' => ['avif', 'webp', 'jpeg'],

    'quality' => [
        'avif' => 50,
        'webp' => 80,
        'jpeg' => 82,
    ],

    /*
    | Database image columns contain both relative paths and absolute
    | https://company59.vn/... URLs from the legacy import. Only these hosts
    | are treated as local for variant lookup; other external images are never
    | rewritten or proxied.
    */
    'local_hosts' => array_values(array_unique(array_filter([
        is_string($appHost) ? strtolower($appHost) : null,
        'company59.vn',
        'www.company59.vn',
    ]))),

    /*
    | Named scan groups for `php artisan images:variants --group=...`.
    | Paths are public-relative and must stay inside a media directory.
    */
    'groups' => [
        'hero' => ['images/hero'],
        'pictures' => ['pictures'],
        'uploads' => ['uploads'],
        'production_sync' => ['storage/production_sync'],
    ],

    /*
    | Public URL prefixes an image path may start with.
    |
    | `storage/...` entries are served through the public/storage link to the
    | public disk; they are resolved with realpath containment against that
    | disk (see PathContainment::publicStoragePath) instead of public/.
    */
    'allowed_prefixes' => ['images', 'pictures', 'uploads', 'storage/production_sync'],

    /*
    | Guard rails for a CLI process that may run against a large legacy tree.
    */
    'max_source_bytes' => 25 * 1024 * 1024,
    'max_source_pixels' => 40_000_000,
    'max_width' => 1920,

];
