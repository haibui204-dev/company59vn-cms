<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Edge provider (OD-21)
    |--------------------------------------------------------------------------
    |
    | The WAF/CDN provider is an owner decision (OD-21). Until it is named,
    | every edge control stays disabled and the label is null. These values are
    | documentation and readiness signals only: configuring them does not
    | create a WAF, CDN or DNS record. Apply the provider settings separately
    | in the provider console and record the evidence in the go-live checklist.
    |
    */

    'provider' => [
        // e.g. "cloudflare" or "aws-cloudfront" once OD-21 is decided.
        'label' => env('OPS_PROVIDER_LABEL'),

        // Declarative readiness flags. They do not enforce anything by
        // themselves; the edge configuration is verified by the runbook probe.
        'waf_enabled' => (bool) env('OPS_WAF_ENABLED', false),
        'cdn_enabled' => (bool) env('OPS_CDN_ENABLED', false),

        // True only when the origin accepts traffic exclusively from the
        // provider (provider IP ranges, mTLS or firewall allowlist).
        'origin_lockdown' => (bool) env('OPS_ORIGIN_LOCKDOWN', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Uptime and health monitoring
    |--------------------------------------------------------------------------
    |
    | /health is the readiness probe (app, database, cache, queue, storage).
    | /health/live is a dependency-free liveness probe. Neither endpoint needs
    | authentication; neither returns secrets or exception messages.
    |
    */

    'monitoring' => [
        'uptime_enabled' => (bool) env('OPS_UPTIME_ENABLED', false),

        // Comma-separated list for the external monitor configuration.
        'endpoints' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('OPS_UPTIME_ENDPOINTS', '/health'))
        ))),

        // Post-launch observation window before the release is declared stable.
        'review_window_hours' => (int) env('OPS_UPTIME_REVIEW_WINDOW_HOURS', 72),
    ],

    /*
    |--------------------------------------------------------------------------
    | Operations alert hook (OD-21 receiver)
    |--------------------------------------------------------------------------
    |
    | Disabled and empty by default. When OPS_ALERTS_ENABLED=true and a URL is
    | set, the hook is used for operations events, including the B-06 backup
    | failure alert. If the operations hook is disabled, the backup alert keeps
    | using BACKUP_ALERT_WEBHOOK_URL for backward compatibility.
    |
    | The webhook URL is a secret: store it in the environment/password manager,
    | never in this file, the repository, a ticket or a screenshot.
    |
    */

    'alerts' => [
        'enabled' => (bool) env('OPS_ALERTS_ENABLED', false),
        'webhook_url' => env('OPS_ALERT_WEBHOOK_URL'),
        'timeout_seconds' => (int) env('OPS_ALERT_TIMEOUT_SECONDS', 10),
        // e.g. "slack", "opsgenie", "pagerduty" — documentation only.
        'channel_label' => env('OPS_ALERT_CHANNEL'),
        'severity_floor' => env('OPS_ALERT_SEVERITY_FLOOR', 'warning'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Health probe paths and thresholds
    |--------------------------------------------------------------------------
    |
    | Storage paths are checked for existence and writability only; the probe
    | does not write files. Paths are absolute so config:cache keeps working.
    |
    */

    'health' => [
        'storage_paths' => [
            storage_path('app'),
            storage_path('framework/cache'),
            base_path('bootstrap/cache'),
        ],

        // Referenced by the documented queue-backlog alert rule. The health
        // endpoint does not count rows on every probe (it must stay cheap).
        'queue_backlog_warning' => (int) env('OPS_QUEUE_BACKLOG_WARNING', 1000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log shipping (OD-21 / B-18)
    |--------------------------------------------------------------------------
    |
    | Disabled by default. B-17 documents the requirement and the safe switch;
    | B-18 owns the SIEM/log-platform integration. No log content is shipped by
    | this configuration.
    |
    */

    'log_shipping' => [
        'enabled' => (bool) env('OPS_LOG_SHIPPING_ENABLED', false),
        'destination' => env('OPS_LOG_SHIPPING_DESTINATION'),
        'format' => env('OPS_LOG_SHIPPING_FORMAT', 'json'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit retention and offsite copy (OD-13)
    |--------------------------------------------------------------------------
    |
    | 90 days matches the existing `audit:prune --days=90` default. This is a
    | placeholder, not a legal decision: OD-13 must confirm the retention
    | period and the offsite destination before production pruning is enabled.
    |
    */

    'audit' => [
        'retention_days' => (int) env('OPS_AUDIT_RETENTION_DAYS', 90),
        'offsite' => (bool) env('OPS_AUDIT_OFFSITE', false),
        'offsite_destination' => env('OPS_AUDIT_OFFSITE_DESTINATION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database least privilege (OD-21)
    |--------------------------------------------------------------------------
    |
    | Declarative policy for the runbook and ops:check. The application never
    | reads the credentials from this file; the real grants live in MySQL.
    | User labels are names only and are safe to print.
    |
    */

    'database' => [
        'least_privilege' => [
            'require_separate_users' => (bool) env('OPS_DB_REQUIRE_SEPARATE_USERS', true),
            'app_user_label' => env('OPS_DB_APP_USER_LABEL'),
            'backup_user_label' => env('OPS_DB_BACKUP_USER_LABEL'),
            'shared_admin_account_allowed' => false,

            // Operator reference only; never put credentials here.
            'notes' => [
                'The runtime account must not be root and must not hold ALL PRIVILEGES.',
                'Runtime grants: SELECT, INSERT, UPDATE, DELETE on the application database; no DDL, FILE, SUPER or GRANT OPTION.',
                'Backups use a separate read-only account with SELECT, SHOW VIEW, TRIGGER and EVENT; add LOCK TABLES only for non-transactional tables.',
                'Migrations use a deploy-only DDL account that is disabled or rotated outside the deploy window.',
                'Verify with SHOW GRANTS and an expected-failure CREATE/DROP test; record the evidence in the runbook checklist.',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Incident contact and escalation (owner-supplied)
    |--------------------------------------------------------------------------
    |
    | Placeholders only. Do not invent an on-call rota or a phone number.
    |
    */

    'incident' => [
        'contact' => env('OPS_INCIDENT_CONTACT'),
        'escalation' => env('OPS_INCIDENT_ESCALATION'),
        'status_page' => env('OPS_STATUS_PAGE_URL'),
    ],

];
