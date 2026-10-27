<?php

namespace App\Services;

use App\Models\User;

/**
 * Enrolment, verification and recovery-code handling for optional MFA.
 *
 * Only SHA-256 hashes of recovery codes are stored. The plaintext codes are
 * returned exactly once (session flash) and are never written to the DB or
 * logs. The TOTP secret is stored through the User model's `encrypted` cast.
 */
class MfaService
{
    private const RECOVERY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private TotpService $totp)
    {
    }

    public function totp(): TotpService
    {
        return $this->totp;
    }

    /**
     * @return array<int, string> plaintext recovery codes (show once)
     */
    public function enable(User $user, string $secret): array
    {
        $codes = $this->generateRecoveryCodes();

        $user->forceFill([
            'mfa_secret'          => $secret,
            'mfa_enabled_at'      => now(),
            'mfa_recovery_codes'  => array_map(fn (string $code) => $this->hashRecoveryCode($code), $codes),
            'mfa_last_used_step'  => null,
        ])->save();

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'mfa_secret'         => null,
            'mfa_enabled_at'     => null,
            'mfa_recovery_codes' => null,
            'mfa_last_used_step' => null,
        ])->save();
    }

    /**
     * @return array<int, string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->generateRecoveryCodes();

        $user->forceFill([
            'mfa_recovery_codes' => array_map(fn (string $code) => $this->hashRecoveryCode($code), $codes),
        ])->save();

        return $codes;
    }

    /**
     * Verify either a 6-digit TOTP code or a one-time recovery code.
     *
     * @return string|null 'totp', 'recovery' or null
     */
    public function verifyCode(User $user, string $code): ?string
    {
        $secret = $user->mfaSecret();

        if ($secret !== null) {
            $step = $this->totp->verify(
                $secret,
                trim($code),
                (int) config('mfa.window', 1),
                $user->mfa_last_used_step !== null ? (int) $user->mfa_last_used_step : null
            );

            if ($step !== null) {
                $user->forceFill(['mfa_last_used_step' => $step])->save();

                return 'totp';
            }
        }

        if ($this->consumeRecoveryCode($user, $code)) {
            return 'recovery';
        }

        return null;
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $normalised = $this->normaliseRecoveryCode($code);

        if (strlen($normalised) !== 10) {
            return false;
        }

        $stored = array_values((array) ($user->mfa_recovery_codes ?? []));
        $candidate = $this->hashRecoveryCode($normalised);

        foreach ($stored as $index => $hash) {
            if (is_string($hash) && hash_equals($hash, $candidate)) {
                unset($stored[$index]);

                $user->forceFill(['mfa_recovery_codes' => array_values($stored)])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function generateRecoveryCodes(): array
    {
        $count = max(1, (int) config('mfa.recovery_codes', 10));
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $raw = '';

            for ($j = 0; $j < 10; $j++) {
                $raw .= self::RECOVERY_ALPHABET[random_int(0, strlen(self::RECOVERY_ALPHABET) - 1)];
            }

            $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
        }

        return $codes;
    }

    public function normaliseRecoveryCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    public function hashRecoveryCode(string $code): string
    {
        $normalised = $this->normaliseRecoveryCode($code);

        // High-entropy single-use codes, so a fast hash is appropriate; a slow
        // KDF would only add latency to every challenge attempt.
        return hash('sha256', $normalised);
    }

    /**
     * Human-friendly grouping for the enrolment view.
     */
    public function formatSecret(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }
}
