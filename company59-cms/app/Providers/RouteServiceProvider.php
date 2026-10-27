<?php

namespace App\Providers;

use App\Http\Controllers\HealthController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = '/cpanellogin/dashboard';

    public function boot(): void
    {
        $this->configureRateLimiting();

        /*
         * B-17: health routes are registered outside the `web` group so a
         * database or cache outage cannot be converted into a 500 by session,
         * language, alias or redirect middleware before the probe runs.
         * They are public by design and expose only pass/fail statuses.
         */
        Route::get('/health', [HealthController::class, 'readiness'])->name('health');
        Route::get('/health/live', [HealthController::class, 'liveness'])->name('health.live');

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
        });
    }

    protected function configureRateLimiting(): void
    {
        // General API rate limit
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Admin login: max 5 attempts per minute per IP
        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // B-10: the MFA challenge is throttled per pending account and IP so
        // a stolen password cannot be used to brute-force a 6-digit code.
        RateLimiter::for('mfa-challenge', function (Request $request) {
            $pendingId = $request->session()->get(\App\Support\AuthSession::MFA_PENDING_ID);

            return Limit::perMinute(5)->by(($pendingId ?: 'guest') . '|' . $request->ip());
        });

        // B-12: bounded admin media uploads (size limit stays at 10 MB).
        RateLimiter::for('media-upload', function (Request $request) {
            return Limit::perMinute(
                max(1, (int) config('uploads.rate_limits.media_upload_per_minute', 30))
            )->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        // B-08: dynamic detail pages are slug-scannable. One indexed lookup is
        // cheap, but an unauthenticated loop is still a DoS vector. Edge WAF is
        // B-17; this is the application-level floor.
        RateLimiter::for('public-detail', function (Request $request) {
            return Limit::perMinute(
                max(1, (int) config('slugs.detail_rate_limit', 120))
            )->by($request->ip());
        });
    }
}

