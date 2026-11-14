<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    protected $middleware = [
        \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\ForceHttps::class,
        \App\Http\Middleware\LocalizeRoutes::class,
        \App\Http\Middleware\AssignRequestId::class,
        \App\Http\Middleware\CspNonce::class,
        \App\Http\Middleware\SecurityHeaders::class,
        \Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \Illuminate\Foundation\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    protected $middlewareGroups = [
        'web' => [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \App\Http\Middleware\LocalizedStartSession::class,
            \App\Http\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\SetLanguage::class,
            \App\Http\Middleware\UrlAliasMiddleware::class,
            \App\Http\Middleware\UrlRedirectMiddleware::class,
        ],

        'api' => [
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    // Laravel 13 runway: this legacy `$routeMiddleware` alias list is still
    // supported in Laravel 12, but Laravel 11+ expects the aliases in
    // bootstrap/app.php via ->withMiddleware(fn (Middleware $middleware) =>
    // $middleware->alias([...])). Move it there during the upgrade; do not add
    // new aliases here.
    protected $routeMiddleware = [
        'auth'       => \Illuminate\Auth\Middleware\Authenticate::class,
        'admin.auth' => \App\Http\Middleware\AdminAuth::class,
        'admin.ability' => \App\Http\Middleware\AdminAbility::class,
        'admin.destructive' => \App\Http\Middleware\AdminDestructive::class,
        'public.cache.flush' => \App\Http\Middleware\FlushPublicCacheOnWrite::class,
        'public.challenge' => \App\Http\Middleware\VerifyPublicChallenge::class,
        'mfa' => \App\Http\Middleware\RequireMfa::class,
        'password.change' => \App\Http\Middleware\ForcePasswordChange::class,
        'guest'      => \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
        'throttle'   => \Illuminate\Routing\Middleware\ThrottleRequests::class,
    ];
}
