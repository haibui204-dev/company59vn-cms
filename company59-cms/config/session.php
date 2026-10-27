<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Session Driver
    |--------------------------------------------------------------------------
    |
    | `file` is the documented default for a single-server cPanel deployment.
    | `database` requires the sessions table; `redis` requires a Redis service.
    | The readiness gate requires SESSION_ENCRYPT=true in production so a
    | session file cannot be read as plaintext if storage is exposed.
    |
    */

    'driver' => env('SESSION_DRIVER', 'file'),

    'lifetime' => env('SESSION_LIFETIME', 120),

    'expire_on_close' => false,

    /*
    | Encrypt the session payload at rest. Off by default because encryption is
    | a production hardening control (B-02); production must set
    | SESSION_ENCRYPT=true and `deploy:verify --full` fails when it is false.
    */
    'encrypt' => env('SESSION_ENCRYPT', false),

    'files' => storage_path('framework/sessions'),

    'connection' => env('SESSION_CONNECTION'),

    'table' => 'sessions',

    'store' => env('SESSION_STORE'),

    'lottery' => [2, 100],

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'company59'), '_').'_session'
    ),

    'path' => '/',

    'domain' => env('SESSION_DOMAIN'),

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    | HttpOnly and SameSite are env-driven so the owner can tighten them
    | without a code change. The defaults are the safe browser defaults.
    */
    'http_only' => env('SESSION_HTTP_ONLY', true),

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

];
