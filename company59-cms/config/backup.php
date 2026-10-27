<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup master switch
    |--------------------------------------------------------------------------
    |
    | Scheduled backups call `app:backup`. Disabling this is intended only for
    | short maintenance windows; it is reported as a failure by the runbook
    | checklist when backups are expected to run.
    |
    */

    'enabled' => (bool) env('BACKUP_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Local target and retention
    |--------------------------------------------------------------------------
    |
    | The path is outside the web root (storage/app/backups by default). It may
    | be absolute, or relative to the application base path.
    |
    */

    'local' => [
        'path' => env('BACKUP_LOCAL_PATH', storage_path('app/backups')),
        'retention_days' => (int) env('BACKUP_LOCAL_RETENTION_DAYS', 30),
        // Never prune below this many newest archives, regardless of age.
        'keep_minimum' => (int) env('BACKUP_LOCAL_KEEP_MINIMUM', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Archive encryption (OD-11 key custody)
    |--------------------------------------------------------------------------
    |
    | Backups are encrypted before they leave the working directory. The key
    | MUST live outside the web root (ideally off-host, escrowed offline).
    | Supported methods:
    |   - openssl-aes-256-ctr-hmac-sha256 (default, streaming, authenticated)
    |   - none (local/testing only; production requires BACKUP_ALLOW_UNENCRYPTED)
    |
    | The key file is either 32 raw bytes or base64-encoded 32 bytes. Generate
    | one with `php artisan cms:backup-key`.
    |
    */

    'encryption' => [
        'method' => env('BACKUP_ENCRYPTION_METHOD', 'openssl-aes-256-ctr-hmac-sha256'),
        'key_path' => env('BACKUP_ENCRYPTION_KEY_PATH', storage_path('backup-keys/backup.key')),
        'key_id' => env('BACKUP_ENCRYPTION_KEY_ID'),
        'chunk_size' => (int) env('BACKUP_ENCRYPTION_CHUNK_SIZE', 1048576),
        'allow_unencrypted' => (bool) env('BACKUP_ALLOW_UNENCRYPTED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Offsite copy (OD-11 provider pending)
    |--------------------------------------------------------------------------
    |
    | Disabled by default. When enabled, the encrypted archive and its SHA-256
    | sidecar are uploaded to the configured Laravel filesystem disk. Object
    | lock/immutability is a provider-side bucket policy; object_lock_days is
    | recorded in the manifest and must be enforced by the provider.
    |
    */

    'offsite' => [
        'enabled' => (bool) env('BACKUP_OFFSITE_ENABLED', false),
        'disk' => env('BACKUP_OFFSITE_DISK', 's3'),
        'path' => env('BACKUP_OFFSITE_PATH', 'company59/backups'),
        'object_lock_days' => (int) env('BACKUP_OFFSITE_OBJECT_LOCK_DAYS', 0),
        'retention_days' => (int) env('BACKUP_OFFSITE_RETENTION_DAYS', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | File sets
    |--------------------------------------------------------------------------
    |
    | Private candidate CVs are never web-served; they must be in every full
    | backup. Public uploads cover the legacy public/uploads tree plus the
    | Laravel public storage disk.
    |
    */

    'paths' => [
        'private' => [
            'cv' => env('BACKUP_PRIVATE_CV_PATH', storage_path('app/private/cv')),
        ],
        'public' => [
            'uploads' => env('BACKUP_PUBLIC_UPLOADS_PATH', public_path('uploads')),
            'storage' => env('BACKUP_PUBLIC_STORAGE_PATH', storage_path('app/public')),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database dump
    |--------------------------------------------------------------------------
    |
    | MySQL uses the native client (schema + data + routines + triggers) inside
    | a consistent single transaction. The JSON row dump is an explicit local
    | fallback only (`--json-fallback`, non-production) and is not restorable
    | with standard MySQL tooling.
    |
    */

    'database' => [
        'mysqldump_binary' => env('BACKUP_MYSQLDUMP_BINARY', 'mysqldump'),
        'mysqldump_options' => [
            '--single-transaction',
            '--routines',
            '--triggers',
            '--skip-lock-tables',
            '--no-tablespaces',
            '--hex-blob',
            '--default-character-set=utf8mb4',
        ],
        'sqlite_snapshot' => 'vacuum-into',
    ],

    /*
    |--------------------------------------------------------------------------
    | Restore drill
    |--------------------------------------------------------------------------
    |
    | The drill never restores into the configured application database. A
    | scratch SQLite file or an explicitly named empty MySQL database is used.
    |
    */

    'restore' => [
        'mysql_binary' => env('BACKUP_MYSQL_BINARY', 'mysql'),
        'scratch_database' => env('BACKUP_SCRATCH_DATABASE'),
        'temp_path' => storage_path('app/temp'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Failure alerting (B-17 wires the real receiver)
    |--------------------------------------------------------------------------
    |
    | A webhook URL is optional; when empty, failures are still logged as
    | critical and recorded in the audit trail. The payload contains no
    | credentials, environment values or candidate PII.
    |
    */

    'alerts' => [
        'webhook_url' => env('BACKUP_ALERT_WEBHOOK_URL'),
        'timeout_seconds' => (int) env('BACKUP_ALERT_TIMEOUT_SECONDS', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Schedule and objectives
    |--------------------------------------------------------------------------
    */

    'schedule' => [
        // Null falls back to config('app.timezone').
        'timezone' => env('BACKUP_SCHEDULE_TIMEZONE'),
        'database_at' => env('BACKUP_DATABASE_AT', '01:30'),
        'full_at' => env('BACKUP_FULL_AT', '02:30'),
        // 0 = Sunday ... 6 = Saturday
        'full_day' => (int) env('BACKUP_FULL_DAY', 0),
        'without_overlapping_minutes' => (int) env('BACKUP_OVERLAP_MINUTES', 180),
    ],

    'rpo_hours' => (int) env('BACKUP_RPO_HOURS', 24),
    'rto_hours' => (int) env('BACKUP_RTO_HOURS', 8),

];
