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
    ];
}
