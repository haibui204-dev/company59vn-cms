<?php

namespace App\Http\Middleware;

use App\Support\PublicCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * B-09: any successful admin write invalidates the public content, alias and
 * redirect caches. This is the single seam for content paths that use query
 * builder mass updates/deletes, which do not fire Eloquent model events.
 */
class FlushPublicCacheOnWrite
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe() && $response->getStatusCode() < 400) {
            PublicCache::flushAll();
        }

        return $response;
    }
}
