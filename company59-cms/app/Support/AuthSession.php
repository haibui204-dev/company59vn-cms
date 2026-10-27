<?php

namespace App\Support;

/**
 * Session keys shared by the B-10 auth middleware and controllers.
 *
 * Guard-specific keys are suffixed with the guard name, matching Laravel's
 * own `password_hash_{$guard}` convention used by AuthenticateSession.
 */
final class AuthSession
{
    public const PASSWORD_HASH_PREFIX = 'password_hash_';

    public const VERSION_PREFIX = 'auth_session_version_';

    public const MFA_PENDING_ID = 'mfa_pending_user_id';

    public const MFA_PENDING_AT = 'mfa_pending_at';

    public const MFA_REMEMBER = 'mfa_remember';

    public const MFA_VERIFIED_ID = 'mfa_verified_user_id';

    public const MFA_SETUP_SECRET = 'mfa_setup_secret';

    public const RECOVERY_CODES_FLASH = 'mfa_recovery_codes';

    public static function versionKey(string $guard): string
    {
        return self::VERSION_PREFIX . $guard;
    }
}
