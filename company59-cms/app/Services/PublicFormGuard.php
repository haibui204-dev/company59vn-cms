<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class PublicFormGuard
{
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
