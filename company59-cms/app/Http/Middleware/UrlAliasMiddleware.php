<?php

namespace App\Http\Middleware;

use App\Models\UrlAliasDescription;
use App\Services\SlugService;
use App\Support\PublicCache;
use Closure;
use Illuminate\Http\Request;

class UrlAliasMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // B-13: use the public path, not the internally rewritten /vi prefix.
        $path = trim((string) ($request->attributes->get('seo_original_path') ?: $request->getPathInfo()), '/');

        if ($path && ! str_starts_with($path, 'cpanellogin') && ! str_starts_with($path, 'api') && ! str_contains($path, '.')) {
            // B-09: cache the alias lookup per path. Alias model events and
            // admin writes invalidate the bucket.
            $alias = PublicCache::rememberHit(
                PublicCache::ALIASES,
                'path:'.sha1($path),
                max(1, (int) config('public_cache.aliases.ttl', 900)),
                static fn () => UrlAliasDescription::where('link_than_thien', $path)->first() ?: false
            );

            if ($alias) {
                // B-08: a legacy url_alias for one of the four public entities
                // is preserved as a 301 to its one canonical slug URL instead
                // of returning a duplicate 200 response. The alias lookup stays
                // cached, so repeat requests still issue no alias query.
                $canonical = SlugService::canonicalPathForAliasQuery((string) $alias->query);

                if ($canonical !== null) {
                    $requestPath = '/'.ltrim($path, '/');

                    if ($canonical === $requestPath) {
                        return $next($request);
                    }

                    return redirect(locale_prefix().$canonical, 301);
                }

                // Non-entity aliases keep the legacy query-string behaviour.
                parse_str($alias->query, $queryArr);
                foreach ($queryArr as $key => $val) {
                    $request->query->set($key, $val);
                    $request->request->set($key, $val);
                }

                if (isset($queryArr['news_id'])) {
                    return response(app(\App\Http\Controllers\NewsFrontendController::class)->show($queryArr['news_id']));
                }
                if (isset($queryArr['congtrinhxaydung_id'])) {
                    return response(app(\App\Http\Controllers\ProjectController::class)->show($queryArr['congtrinhxaydung_id']));
                }
                if (isset($queryArr['duandautu_id'])) {
                    return response(app(\App\Http\Controllers\InvestmentController::class)->show($queryArr['duandautu_id']));
                }
                if (isset($queryArr['congtythanhvien_id'])) {
                    return response(app(\App\Http\Controllers\SubsidiaryController::class)->show($queryArr['congtythanhvien_id']));
                }
            }
        }

        return $next($request);
    }
}
