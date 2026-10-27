<?php

/*
|--------------------------------------------------------------------------
| Privacy notice and public-form retention (B-14 / OD-13)
|--------------------------------------------------------------------------
|
| OD-13 (PII retention/migration and the legal review for Vietnam PDPD /
| Decree 13) is still pending. The defaults below are deliberately inert:
| automated retention is disabled, so no candidate or contact row is deleted
| by a schedule. The owner must approve the periods and publish the notice
| (remove the draft status) before `PRIVACY_RETENTION_ENABLED=true`.
|
| No personal data is stored in this file.
|
*/

return [

    'policy' => [
        // Version recorded on each consenting submission.
        'version' => (string) env('PRIVACY_POLICY_VERSION', 'draft-2026-10'),

        // draft | approved. While "draft" the public page shows a review
        // notice and the site must not claim legal approval.
        'status' => (string) env('PRIVACY_POLICY_STATUS', 'draft'),

        'updated_at' => (string) env('PRIVACY_POLICY_UPDATED_AT', '2026-10-27'),

        'controller' => (string) env(
            'PRIVACY_CONTROLLER',
            'CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG'
        ),

        'contact_email' => (string) env('PRIVACY_CONTACT_EMAIL', 'info@company59.vn'),

        // The public privacy page path. A route with this name is registered
        // in routes/web.php; the footer and both public forms link to it.
        'route' => 'privacy',
    ],

    'retention' => [
        // Master switch for the scheduled purge. Disabled until OD-13.
        'enabled' => (bool) env('PRIVACY_RETENTION_ENABLED', false),

        // Days after submission. 0 means "no automatic deletion".
        'candidate_days' => (int) env('PRIVACY_CANDIDATE_RETENTION_DAYS', 365),
        'contact_days'   => (int) env('PRIVACY_CONTACT_RETENTION_DAYS', 365),

        // Local time for the daily purge when enabled.
        'purge_at' => (string) env('PRIVACY_PURGE_AT', '03:30'),
    ],

];
