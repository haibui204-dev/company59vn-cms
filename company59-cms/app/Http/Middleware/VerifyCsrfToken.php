<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Only genuinely stateless public submission endpoints are CSRF-exempt.
        // Admin API routes under /api/v1/admin/* remain CSRF-protected.
        'api/v1/careers/apply',
        'api/v1/contact',
        // Online career applications are closed: the tokenless POST must reach
        // the route closure and answer 410 Gone with the email handoff instead
        // of a CSRF 419. Nothing is persisted; throttle/challenge stay off.
        'tuyen-dung/nop-ho-so',
        'vi/tuyen-dung/nop-ho-so',
        'en/tuyen-dung/nop-ho-so',
    ];
}
