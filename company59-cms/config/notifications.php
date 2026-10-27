<?php

/*
|--------------------------------------------------------------------------
| Public form transactional notifications (B-14)
|--------------------------------------------------------------------------
|
| Contact and candidate submissions can emit transactional mail through the
| B-02 queue layer. No provider is chosen here; `config/mail.php` defaults to
| the `log` transport and OD-09 owns the real mail provider. Queued failures
| land in the standard `failed_jobs` table and are retried with
| `php artisan queue:retry`.
|
| Notifications are intentionally data-minimal: queued payloads carry record
| ids, not names, emails, phone numbers or message bodies. The notification
| reloads the row when it is rendered.
|
*/

return [

    'enabled' => (bool) env('NOTIFICATIONS_ENABLED', true),

    // Internal recipient for new submissions. Empty = no admin notification
    // (the submission is still persisted and visible in the CMS).
    'admin_address' => (string) env('NOTIFICATIONS_ADMIN_EMAIL', ''),

    // Applicant/customer acknowledgement. Disabled only if the owner does not
    // want outbound acknowledgement mail before OD-09 is resolved.
    'acknowledgements' => (bool) env('NOTIFICATIONS_ACKNOWLEDGEMENTS', true),

    'contact' => [
        'admin' => (bool) env('NOTIFICATIONS_CONTACT_ADMIN', true),
        'ack'   => (bool) env('NOTIFICATIONS_CONTACT_ACK', true),
    ],

    'career' => [
        'admin' => (bool) env('NOTIFICATIONS_CAREER_ADMIN', true),
        'ack'   => (bool) env('NOTIFICATIONS_CAREER_ACK', true),
    ],

    // Queue name used by the queued notifications. The queue connection is
    // B-02's `QUEUE_CONNECTION` (sync locally, database in production).
    'queue' => (string) env('NOTIFICATIONS_QUEUE', 'default'),

    // Delivery attempts and backoff before the job is moved to failed_jobs.
    'tries' => (int) env('NOTIFICATIONS_TRIES', 3),
    'backoff' => [60, 300],

];
