<?php

namespace App\Services\Challenge;

use App\Contracts\ChallengeDriver;
use Illuminate\Http\Request;

/**
 * Provider-neutral challenge entry point.
 *
 * The driver is selected from config/challenge.php. OD-22 is pending, so the
 * repository default is `enabled=false` and `driver=none`. Turning the master
 * switch on without a valid driver/secret fails closed.
 */
final class ChallengeManager
{
    public static function enabled(): bool
    {
        return (bool) config('challenge.enabled', false);
    }

    public static function driverName(): string
    {
        return strtolower(trim((string) config('challenge.driver', 'none')));
    }

    /**
     * Resolve the configured driver, or null when the hook is disabled.
     * An enabled hook with an unknown/misconfigured driver returns null and
     * callers treat that as a failure (see verify()).
     */
    public static function driver(): ?ChallengeDriver
    {
        if (! self::enabled()) {
            return null;
        }

        $name = self::driverName();
        $config = (array) config('challenge.' . $name, []);

        if (! in_array($name, ['turnstile', 'hcaptcha'], true)) {
            return null;
        }

        if (trim((string) ($config['secret_key'] ?? '')) === '') {
            return null;
        }

        return $name === 'turnstile'
            ? new TurnstileDriver($config)
            : new HcaptchaDriver($config);
    }

    public static function verify(string $token, ?string $ip = null): ChallengeResult
    {
        if (! self::enabled()) {
            return ChallengeResult::skipped();
        }

        $driver = self::driver();
        if ($driver === null) {
            return ChallengeResult::failed('misconfigured');
        }

        if (trim($token) === '') {
            return ChallengeResult::failed('missing_token');
        }

        return $driver->verify($token, $ip)
            ? ChallengeResult::passed()
            : ChallengeResult::failed('provider_rejected');
    }

    /**
     * Token field for the active driver. Falls back to a neutral field so an
     * enabled-but-misconfigured hook still reads something the test/API can
     * send.
     */
    public static function field(): string
    {
        $driver = self::driver();

        return $driver?->field() ?? 'challenge_token';
    }

    public static function tokenFrom(Request $request): string
    {
        $field = self::field();
        $token = $request->input($field);

        if (! is_string($token) || trim($token) === '') {
            $token = $request->input('challenge_token');
        }

        return is_string($token) ? trim($token) : '';
    }

    /**
     * Widget markup is rendered only when both keys are present, so the
     * public forms do not load a third-party script in the disabled default.
     */
    public static function widget(): ?array
    {
        $driver = self::driver();
        if ($driver === null) {
            return null;
        }

        $name = self::driverName();
        $config = (array) config('challenge.' . $name, []);
        $siteKey = trim((string) ($config['site_key'] ?? ''));

        if ($siteKey === '') {
            return null;
        }

        return [
            'driver'     => $name,
            'site_key'   => $siteKey,
            'field'      => $driver->field(),
            'script_url' => (string) ($config['script_url'] ?? ''),
        ];
    }
}
