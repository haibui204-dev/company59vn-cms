<?php

namespace App\Services;

/**
 * Dependency-free RFC 6238 TOTP implementation (SHA-1, configurable digits).
 *
 * This is deliberately small: generate a Base32 secret, derive a 6-digit code
 * from a 30-second counter, and verify a submitted code with a +/- window.
 * Unit tests cover the RFC 6238 SHA-1 vectors for an 8-digit truncation and
 * the RFC 4226 6-digit HOTP vector.
 */
class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes($bytes));
    }

    /**
     * Build the otpauth:// URI understood by authenticator apps.
     */
    public function provisioningUri(string $issuer, string $account, string $secret): string
    {
        $label = rawurlencode($issuer) . ':' . rawurlencode($account);

        $query = http_build_query([
            'secret'    => $secret,
            'issuer'    => $issuer,
            'algorithm' => 'SHA1',
            'digits'    => (int) config('mfa.digits', 6),
            'period'    => (int) config('mfa.period', 30),
        ], '', '&', PHP_QUERY_RFC3986);

        return 'otpauth://totp/' . $label . '?' . $query;
    }

    /**
     * Return the matched time-step, or null when the code is invalid.
     *
     * A code from a step at or before $lastUsedStep is rejected, which stops
     * replay of the same code inside the accepted drift window.
     */
    public function verify(
        string $secret,
        string $code,
        int $window = 1,
        ?int $lastUsedStep = null,
        ?int $timestamp = null
    ): ?int {
        $code = preg_replace('/\D/', '', $code) ?? '';

        if ($code === '' || strlen($code) !== (int) config('mfa.digits', 6)) {
            return null;
        }

        $period = max(1, (int) config('mfa.period', 30));
        $currentStep = intdiv($timestamp ?? time(), $period);
        $window = max(0, $window);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $step = $currentStep + $offset;

            if ($lastUsedStep !== null && $step <= $lastUsedStep) {
                continue;
            }

            if (hash_equals($this->codeForStep($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Exposed for tests and provisioning checks.
     */
    public function codeForStep(string $secret, int $step): string
    {
        $key = $this->base32Decode($secret);

        if ($key === '') {
            return '';
        }

        $counter = pack('N*', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF);
        $hash = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hash[19]) & 0x0F;

        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        $digits = max(6, (int) config('mfa.digits', 6));
        $modulo = 10 ** $digits;

        return str_pad((string) ($binary % $modulo), $digits, '0', STR_PAD_LEFT);
    }

    public function codeForTimestamp(string $secret, int $timestamp): string
    {
        $period = max(1, (int) config('mfa.period', 30));

        return $this->codeForStep($secret, intdiv($timestamp, $period));
    }

    public function base32Encode(string $binary): string
    {
        $bits = '';

        foreach (str_split($binary) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';

        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }

            $encoded .= self::ALPHABET[bindec($chunk)];
        }

        return $encoded;
    }

    public function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $encoded) ?? '');

        if ($encoded === '') {
            return '';
        }

        $bits = '';

        foreach (str_split($encoded) as $character) {
            $position = strpos(self::ALPHABET, $character);

            if ($position === false) {
                continue;
            }

            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $binary = '';

        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $binary .= chr(bindec($chunk));
            }
        }

        return $binary;
    }
}
