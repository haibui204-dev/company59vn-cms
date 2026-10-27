<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Services\Challenge\ChallengeManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * B-14/OD-22: server-verified public form challenge.
 *
 * This is an additional layer, not a replacement for rate limits, quotas or
 * the honeypot. It is a no-op while `challenge.enabled=false`. Once enabled,
 * every contact/CV submission must carry a token that the provider confirms
 * server-to-server; an unreachable or misconfigured provider fails closed.
 */
class VerifyPublicChallenge
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! ChallengeManager::enabled()) {
            return $next($request);
        }

        $result = ChallengeManager::verify(
            ChallengeManager::tokenFrom($request),
            $request->ip()
        );

        if ($result->passed) {
            return $next($request);
        }

        if ((bool) config('challenge.log_failures', true)) {
            // Never log the token, form fields, email or IP.
            Log::warning('Public form challenge rejected', [
                'provider' => ChallengeManager::driverName(),
                'scope'    => $request->route()?->getName(),
                'reason'   => $result->reason,
            ]);
        }

        if ($request->expectsJson()) {
            return ApiResponse::error(
                'CHALLENGE_FAILED',
                $result->message(),
                null,
                422
            );
        }

        return back()
            ->withInput($request->except([
                'challenge_token',
                'cf-turnstile-response',
                'h-captcha-response',
                'cv_file',
            ]))
            ->withErrors(['challenge' => $result->message()]);
    }
}
