<?php

namespace App\Services;

use App\Services\Challenge\ChallengeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class PublicFormGuard
{
    /**
     * B-14: one decision point for the public form's non-challenge bot checks.
     *
     * The honeypot is always authoritative. The three-second time trap is a
     * heuristic that also drops fast humans, so it is only used while no
     * server-verified challenge is enabled. When a challenge is active, the
     * middleware decides and this method never rejects a fast human.
     */
    public static function looksAutomated(Request $request): bool
    {
        if ($request->filled('website_url')) {
            return true;
        }

        if (ChallengeManager::enabled()) {
            return false;
        }

        return static::submittedTooFast($request);
    }

    /**
     * Reject bot-fast submissions when the form supplied a render timestamp.
     */
    public static function submittedTooFast(Request $request, string $field = 'form_loaded_at'): bool
    {
        $loadedAt = $request->input($field);
        if (!is_numeric($loadedAt)) {
            return false;
        }

        $minimum = max(0, (int) config('cms.public_forms.min_seconds', 3));

        return $minimum > 0 && (time() - (int) $loadedAt) < $minimum;
    }

    /**
     * Record a submission against a per-IP daily quota.
     *
     * @return bool True when the submission is allowed.
     */
    public static function allowSubmission(string $scope, ?string $ip, int $limit): bool
    {
        $ip = $ip ?: 'unknown';
        $key = "public-form:{$scope}:{$ip}";

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            Log::warning('Public form daily quota exceeded', ['scope' => $scope, 'ip' => $ip]);
            return false;
        }

        RateLimiter::hit($key, 86400);

        return true;
    }

    /**
     * Fail closed when the private CV vault exceeds its configured budget.
     */
    public static function cvQuotaExceeded(): bool
    {
        $quota = (int) config('cms.public_forms.cv_quota_bytes', 5 * 1024 * 1024 * 1024);
        if ($quota <= 0) {
            return false;
        }

        $directory = storage_path('app/private/cv');
        if (!is_dir($directory)) {
            return false;
        }

        try {
            $size = 0;
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $size += $file->getSize();
                }
            }
        } catch (\Throwable $e) {
            // Fail closed: if usage cannot be measured, do not accept more CVs.
            Log::error('Unable to measure private CV storage usage', ['error' => $e->getMessage()]);
            return true;
        }

        if ($size >= $quota) {
            Log::warning('Private CV storage quota reached', ['bytes' => $size, 'quota' => $quota]);
            return true;
        }

        return false;
    }
}
