<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Malware scanning for uploaded documents (B-12)
    |--------------------------------------------------------------------------
    |
    | The hook is disabled by default for local/dev because ClamAV is not
    | installed on the application host. Uploads then pass unscanned and a
    | warning is logged; production must enable the hook after the clamscan
    | binary (or a compatible command-line scanner) is deployed and its
    | signature database is updated. See docs/security/upload-scanning.md.
    |
    | The command is executed as an argument array (never through a shell), so
    | a filename cannot inject extra commands. The {file} placeholder is
    | replaced with the uploaded file's real path. With fail_closed=true a
    | missing binary, timeout or non-zero/non-1 exit is a rejection, and an
    | infected/error event also raises a PII-free OperationsAlertHook alert.
    |
    */
    'av' => [
        'enabled' => (bool) env('UPLOAD_AV_ENABLED', false),

        // Scanner binary name or absolute path; arguments below are appended.
        'command' => (string) env('UPLOAD_AV_COMMAND', 'clamscan'),

        'arguments' => [
            '--no-summary',
            '--infected',
            '--stdout',
            '{file}',
        ],

        // Seconds before the scan is killed and treated as an error.
        'timeout' => (int) env('UPLOAD_AV_TIMEOUT', 30),

        // true  = a scanner error rejects the upload (recommended, fail closed).
        // false = a scanner error is logged and the upload is accepted.
        'fail_closed' => (bool) env('UPLOAD_AV_FAIL_CLOSED', true),

        // Only these detected MIME types are scanned. Images are re-encoded by
        // UploadValidator, so PDFs are the document risk in this application.
        'scan_mimes' => [
            'application/pdf',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload abuse limits
    |--------------------------------------------------------------------------
    |
    | Per-user/IP burst limits for the admin media upload endpoint. Public CV
    | and contact endpoints keep their existing throttle:10,1 and daily quota.
    | The 10 MB file-size limit is unchanged.
    |
    */
    'rate_limits' => [
        'media_upload_per_minute' => (int) env('UPLOAD_MEDIA_RATE_LIMIT', 30),
    ],

];
