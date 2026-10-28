<?php

return [
    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy Hash Migration (MD5/SHA1 -> Bcrypt)
    |--------------------------------------------------------------------------
    | Disabled by default. Enable only during a dated migration window via
    | LEGACY_HASH_MIGRATION=true and LEGACY_HASH_MIGRATION_UNTIL=YYYY-MM-DD.
    | After the window, legacy hashes must use the password-reset flow.
    */
    'legacy_hash_migration' => env('LEGACY_HASH_MIGRATION', false),
    'legacy_hash_migration_until' => env('LEGACY_HASH_MIGRATION_UNTIL') ?: null,

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,
];
