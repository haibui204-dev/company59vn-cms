<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Audit-log retention (B-11)
    |--------------------------------------------------------------------------
    |
    | Deleting audit evidence is only allowed when an owner-approved retention
    | policy exists. `retention_days` therefore defaults to 0 (no policy); in
    | that state `audit:prune` refuses to delete anything unless an operator
    | passes `--days` explicitly for a one-off, logged action.
    |
    | The schedule only registers the prune command when BOTH
    | `prune_enabled` is true and `retention_days` is greater than zero.
    |
    | B-17's `OPS_AUDIT_RETENTION_DAYS` is readiness metadata for the ops
    | runbook; it does NOT enable pruning. Only this file's `AUDIT_*` values do.
    |
    */

    'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 0),

    'prune_enabled' => (bool) env('AUDIT_PRUNE_ENABLED', false),

    'prune_at' => (string) env('AUDIT_PRUNE_AT', '03:15'),
];
