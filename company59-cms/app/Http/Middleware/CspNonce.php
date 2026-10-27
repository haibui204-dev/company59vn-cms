<?php

namespace App\Http\Middleware;

use App\Support\CspNonce as Nonce;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Issues one CSP nonce per request, before any middleware or controller can
 * render a view, so the nonce written by SecurityHeaders always matches the
 * nonce printed into the HTML.
 *
 * Registered directly before SecurityHeaders in the global middleware stack.
 */
class CspNonce
{
    public function __construct(private readonly Nonce $nonce)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        // Reset per request: a long-running worker must never reuse a nonce.
        // Resolving the value here also guarantees it exists before the view
        // layer or SecurityHeaders asks for it.
        $this->nonce->regenerate();

        return $next($request);
    }
}
