<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    /**
     * Redirect insecure requests to HTTPS when APP_URL is HTTPS.
     *
     * Registered globally immediately after TrustProxies, so X-Forwarded-Proto
     * is only trusted when the caller is listed in TRUSTED_PROXIES, and so the
     * redirect happens before LocalizeRoutes rewrites the visible path. Local
     * development keeps working because no redirect is issued when APP_URL is
     * http.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isSecure() && str_starts_with((string) config('app.url'), 'https://')) {
            // Safe methods keep the conventional 301. Non-safe methods use 308
            // so the browser preserves the method and body across the upgrade.
            $status = in_array($request->getMethod(), ['GET', 'HEAD'], true) ? 301 : 308;

            // Build from the request host instead of the URL generator root:
            // tests and multi-host deployments must keep the requested host.
            $target = 'https://' . $request->getHttpHost() . $request->getRequestUri();

            return redirect()->to($target, $status);
        }

        return $next($request);
    }
}
