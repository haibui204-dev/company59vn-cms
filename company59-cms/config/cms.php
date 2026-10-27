<?php

return [
    'public_forms' => [
        // Minimum time (seconds) between form render and submission.
        'min_seconds' => (int) env('PUBLIC_FORM_MIN_SECONDS', 3),

        // Per-IP daily quotas (burst limiting is still handled by throttle:10,1).
        'contact_daily_limit' => (int) env('PUBLIC_FORM_CONTACT_DAILY_LIMIT', 20),
        'career_daily_limit'  => (int) env('PUBLIC_FORM_CAREER_DAILY_LIMIT', 5),

        // Total private CV storage budget before new applications are rejected.
        'cv_quota_bytes' => (int) env('PUBLIC_FORM_CV_QUOTA_BYTES', 5 * 1024 * 1024 * 1024),
    ],

    'search' => [
        // B-11: use MySQL FULLTEXT indexes when the driver supports them.
        // SQLite and terms shorter than 3 characters always use LIKE.
        'fulltext' => (bool) env('CONTENT_FULLTEXT_SEARCH', true),
    ],
];
