<?php

namespace App\Http\Middleware;

use App\Services\SlugService;
use App\Services\ViewCounterService;
use App\Support\PublicCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class UrlRedirectMiddleware
{
    public function __construct(
        protected ViewCounterService $viewCounter
    ) {}

    /**
     * Handle incoming request and execute a permanent (301) redirect for
     * legacy URLs.
     *
     * B-08: the target of a content redirect is normalised to the entity's
     * canonical slug, so an old `/tin-tuc/2 -> /tin-tuc/old-slug` row is a
     * single hop to the current canonical URL instead of a chain. A target
     * that resolves to the current path falls through to the router, which
     * prevents a redirect loop.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // LocalizeRoutes rewrites the internal path to /vi/... before routing;
        // redirect/alias rows keep the public root path.
        $path = (string) ($request->attributes->get('seo_original_path') ?: '/'.ltrim($request->path(), '/'));

        // 1. Direct match in redirects table. The per-path lookup is cached;
        // admin writes flush the redirect bucket.
        $redirect = PublicCache::rememberHit(
            PublicCache::REDIRECTS,
            'path:'.sha1($path),
            max(1, (int) config('public_cache.redirects.ttl', 900)),
            function () use ($path) {
                if (! Schema::hasTable('redirects')) {
                    return false;
                }

                return DB::table('redirects')
                    ->where('source_path', $path)
                    ->where('is_active', true)
                    ->first() ?: false;
            }
        );

        if ($redirect) {
            $target = SlugService::normalizeTargetPath((string) $redirect->target_path);

            // B-13: keep a legacy redirect inside /en when it was requested
            // from the English tree.
            if (locale_prefix() === '/en' && ! str_starts_with($target, '/en/') && ! str_starts_with($target, '/en')) {
                $target = '/en'.$target;
            }

            if ($target !== $path) {
                // B-09: one hit_count write per visitor/window, not per request.
                if ($this->viewCounter->shouldCount('redirect', (string) $redirect->id)) {
                    DB::table('redirects')->where('id', $redirect->id)->increment('hit_count');
                }

                return redirect($target, (int) $redirect->status_code);
            }
        }

        // 2. Legacy OpenCart entry points. Both the old front controller
        //    (`/index.php?route=...`) and its path-info form
        //    (`/index.php/tin-tuc/1`) must normalize in one 301 hop. The
        //    previous check only accepted path `/`, so the real reproducer
        //    produced the malformed `/index.php/tin-tuc/1` target.
        $rawPath = ltrim($path, '/');
        $isLegacyEntry = $rawPath === ''
            || $rawPath === 'index.php'
            || str_starts_with($rawPath, 'index.php/');

        if ($isLegacyEntry) {
            $route = (string) $request->query->get('route', '');

            if ($route !== '') {
                $idMap = [
                    'congtrinhxaydung' => [SlugService::PROJECT, 'congtrinhxaydung_id', '/cong-trinh/'],
                    'news' => [SlugService::NEWS, 'news_id', '/tin-tuc/'],
                    'duandautu' => [SlugService::INVESTMENT, 'duandautu_id', '/du-an-dau-tu/'],
                    'congtythanhvien' => [SlugService::SUBSIDIARY, 'congtythanhvien_id', '/cong-ty-thanh-vien/'],
                ];

                foreach ($idMap as $needle => [$type, $parameter, $fallbackPrefix]) {
                    if (! str_contains($route, $needle) || ! $request->query->has($parameter)) {
                        continue;
                    }

                    $id = (int) $request->query->get($parameter);
                    $target = SlugService::canonicalPathById($type, $id) ?? $fallbackPrefix.$id;

                    return redirect($target, 301);
                }

                if ($route === 'common/home') {
                    return redirect('/', 301);
                }

                // B-13 follow-up: legacy OpenCart routes with no CMS entity
                // equivalent must not fall through and render the homepage as a
                // 200 duplicate. Map the known static pages, then 301 the rest
                // to the canonical home page.
                $staticMap = [
                    'information/contact' => '/lien-he',
                    'information/about' => '/gioi-thieu',
                    'product/search' => '/tim-kiem',
                    'news/news' => '/tin-tuc',
                ];

                if (isset($staticMap[$route])) {
                    return redirect($staticMap[$route], 301);
                }

                return redirect('/', 301);
            }

            if (str_starts_with($rawPath, 'index.php/')) {
                $legacyPath = '/'.ltrim(substr($rawPath, strlen('index.php')), '/');

                return redirect(SlugService::normalizeTargetPath($legacyPath), 301);
            }

            if ($rawPath === 'index.php') {
                return redirect('/', 301);
            }
        }

        return $next($request);
    }
}
