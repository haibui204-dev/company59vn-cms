<?php

/*
|--------------------------------------------------------------------------
| Multi-factor authentication (B-10, dependency-free TOTP)
|--------------------------------------------------------------------------
|
| OD-12 (MFA policy / mandatory-for-admins) is still an owner decision. The
| feature is enabled by configuration and defaults to false for local
| development; the production template sets MFA_ENABLED=true. Enrolled
| accounts are always challenged, even if the flag is later turned off, and
| while the flag is on accounts that have not enrolled are forced through
| first-login enrolment before panel access. The IP/VPN allowlist remains
| part of OD-12. A future mandatory-for-admins policy can build on this
| without a schema change.
|
| TOTP follows RFC 6238 with SHA-1, 6 digits and 30-second steps, which is
| compatible with Google Authenticator, Microsoft Authenticator, Authy, etc.
| No Composer package is used: the algorithm is implemented in
| App\Services\TotpService and unit-tested against RFC 6238 vectors.
|
*/

return [

    'enabled' => (bool) env('MFA_ENABLED', false),

    'issuer' => (string) env('MFA_ISSUER', 'Company 59 CMS'),

    'digits' => 6,

    'period' => 30,

    // Accept the previous/next step to tolerate small clock drift.
    'window' => 1,

    // Number of one-time recovery codes generated at enrolment.
    'recovery_codes' => 10,

    // Seconds a password-verified browser may sit on the challenge page.
    'challenge_ttl' => 300,

];
