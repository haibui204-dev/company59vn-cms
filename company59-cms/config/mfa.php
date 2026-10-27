<?php

/*
|--------------------------------------------------------------------------
| Multi-factor authentication (B-10, dependency-free TOTP)
|--------------------------------------------------------------------------
|
| OD-12 (MFA policy / mandatory-for-admins) is still an owner decision, so
| this feature ships DISABLED by default. Setting MFA_ENABLED=true makes the
| enrolment pages and the login challenge active for users who have enrolled;
| it does not force enrolment. A future OD-12 approval can add the mandatory
| policy without a schema change.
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
