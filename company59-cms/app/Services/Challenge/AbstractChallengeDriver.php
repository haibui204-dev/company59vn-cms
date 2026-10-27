<?php

namespace App\Services\Challenge;

use App\Contracts\ChallengeDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Shared HTTP verification for Turnstile/hCaptcha (both use the same
 * `{success: boolean}` siteverify contract). No provider SDK is required.
 */
abstract class AbstractChallengeDriver implements ChallengeDriver
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(protected array $config)
    {
    }

    public function verify(string $token, ?string $ip = null): bool
    {
        $secret = (string) ($this->config['secret_key'] ?? '');
        $url = (string) ($this->config['verify_url'] ?? '');
        $token = trim($token);

        if ($secret === '' || $url === '' || $token === '') {
            return false;
        }

        $payload = [
            'secret'   => $secret,
            'response' => $token,
        ];

        if (is_string($ip) && $ip !== '') {
            $payload['remoteip'] = $ip;
        }

        try {
            $response = Http::asForm()
                ->timeout(max(1, (int) config('challenge.timeout', 8)))
                ->acceptJson()
                ->post($url, $payload);

            if (! $response->successful()) {
                return false;
            }

            $body = $response->json();

            return is_array($body) && ($body['success'] ?? false) === true;
        } catch (\Throwable $e) {
            // Transport/parse failure is a verification failure (fail closed).
            Log::warning('Public form challenge verification failed', [
                'provider' => $this->name(),
                'reason'   => 'transport_or_parse_error',
            ]);

            return false;
        }
    }

    public function field(): string
    {
        return (string) ($this->config['field'] ?? 'challenge_token');
    }
}
