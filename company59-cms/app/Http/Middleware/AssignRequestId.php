<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestId
{
    /**
     * Handle an incoming request by generating a unique Correlation ID.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->header('X-Request-ID', '');
        // Only trust a well-formed UUID from the client; otherwise generate.
        $requestId = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $incoming)
            ? $incoming
            : (string) Str::uuid();
        $request->headers->set('X-Request-ID', $requestId);

        // Bind request_id and client IP to structured logging context
        Log::withContext([
            'request_id' => $requestId,
            'ip'         => $request->ip(),
            'method'     => $request->method(),
            'uri'        => $request->path(),
        ]);

        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }
}
