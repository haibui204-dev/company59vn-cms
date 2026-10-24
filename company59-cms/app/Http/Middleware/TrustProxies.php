<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Trusted proxy list from config. Leave empty unless the app is actually
     * behind cPanel/Cloudflare/another TLS-terminating proxy.
     */
    protected $proxies = [];

    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    public function handle(Request $request, \Closure $next)
    {
        $configured = config('app.trusted_proxies');

        if ($configured === '*') {
            $this->proxies = '*';
        } elseif (!empty($configured)) {
            $this->proxies = array_values(array_filter(array_map('trim', explode(',', (string) $configured))));
        }

        return parent::handle($request, $next);
    }
}
