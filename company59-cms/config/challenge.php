<?php

/*
|--------------------------------------------------------------------------
| Public form challenge (B-14 / OD-22)
|--------------------------------------------------------------------------
|
| The public contact and CV forms previously relied on a honeypot and a
| three-second time trap. A time trap silently drops fast humans and is easy
| for a scripted client to spoof. This layer adds a *server-verified*
| challenge (Cloudflare Turnstile or hCaptcha) behind a provider-neutral
| contract.
|
| OD-22 is still open: no provider, site key or secret is configured here.
| The hook is disabled by default. Enable it only after the owner names the
| provider and puts the keys in the environment. When enabled but not fully
| configured, the middleware fails closed (no public form is accepted) rather
| than pretending the challenge ran.
|
*/

return [

    // Master switch. Disabled until OD-22 names the provider.
    'enabled' => (bool) env('CHALLENGE_ENABLED', false),

    // none | turnstile | hcaptcha
    'driver' => (string) env('CHALLENGE_DRIVER', 'none'),

    'turnstile' => [
        'site_key'   => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        'script_url' => 'https://challenges.cloudflare.com/turnstile/v0/api.js',
        'script_origin' => 'https://challenges.cloudflare.com',
        'frame_origin'  => 'https://challenges.cloudflare.com',
        'field'      => 'cf-turnstile-response',
    ],

    'hcaptcha' => [
        'site_key'   => env('HCAPTCHA_SITE_KEY'),
        'secret_key' => env('HCAPTCHA_SECRET_KEY'),
        'verify_url' => 'https://api.hcaptcha.com/siteverify',
        'script_url' => 'https://js.hcaptcha.com/1/api.js',
        'script_origin' => 'https://js.hcaptcha.com',
        'frame_origin'  => 'https://newassets.hcaptcha.com',
        'field'      => 'h-captcha-response',
    ],

    // Seconds before an outbound verification request is abandoned. A timeout
    // is a verification failure: the form fails closed.
    'timeout' => (int) env('CHALLENGE_TIMEOUT', 8),

    // Log verification failures without tokens, IP addresses or form data.
    'log_failures' => (bool) env('CHALLENGE_LOG_FAILURES', true),

];
