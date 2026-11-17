<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * B-13: route every public request through the explicit locale segment.
 *
 * Vietnamese URLs stay at the root (`/tin-tuc`) and are rewritten internally
 * to `/vi/tin-tuc` before route matching. English URLs use `/en/tin-tuc`
 * directly; an explicit `/vi` prefix is treated as already localized and is
 * never rewritten (keeps the rewrite idempotent). The visible URL, canonical,
 * hreflang and OG URL never contain `/vi`, and no session cookie is needed to
 * serve the English tree.
 *
 * Assets, the sitemap, the API, the CMS and the legacy front controller are
 * excluded; they are not locale-sensitive.
 */
class LocalizeRoutes
{
    private const EXCLUDED_PREFIXES = [
        'api/',
        'media/',
        'cpanellogin/',
        'admin/',
        '_ignition',
        'index.php',
        'build/',
        'css/',
        'js/',
        'images/',
        'uploads/',
        'pictures/',
        'storage/',
        'vendor/',
    ];

    private const EXCLUDED_FILES = [
        'sitemap.xml',
        'robots.txt',
        'favicon.ico',
    ];

    public function handle(Request $request, Closure $next)
    {
        $path = '/'.ltrim($request->path(), '/');

        if ($this->isExcluded($path)) {
            return $next($request);
        }

        // A route registered outside the localized public tree (tests, error
        // probes, future admin endpoints) must keep working unchanged.
        if ($this->isAlreadyRoutable($request)) {
            return $next($request);
        }

        // An explicit /vi prefix is already the internal form. Rewriting it
        // again would build /vi/vi/... and break matching (404/405).
        if ($path === '/vi' || str_starts_with($path, '/vi/')) {
            $request->attributes->set('seo_locale', 'vi');
            $request->attributes->set('seo_original_path', $path === '/vi' ? '/' : substr($path, 3));
            return $next($request);
        }

        $isEnglish = $path === '/en' || str_starts_with($path, '/en/');
        $originalPath = $isEnglish
            ? ('/'.ltrim(substr($path, 3), '/'))
            : $path;

        if ($originalPath === '' || $originalPath === '/') {
            $originalPath = '/';
        }

        $locale = $isEnglish ? 'en' : 'vi';
        $target = $isEnglish ? $path : '/vi'.($path === '/' ? '' : $path);

        if ($target !== $path) {
            $attributes = $request->attributes->all();
            $query = $request->getQueryString();
            $content = $request->getContent();
            $server = $request->server->all();
            $server['REQUEST_URI'] = $target.($query ? '?'.$query : '');
            $server['PATH_INFO'] = $target;

            $request->initialize(
                $request->query->all(),
                $request->request->all(),
                $attributes,
                $request->cookies->all(),
                $request->files->all(),
                $server,
                $content
            );
        }

        $request->attributes->set('seo_locale', $locale);
        $request->attributes->set('seo_original_path', $originalPath);

        return $next($request);
    }

    private function isAlreadyRoutable(Request $request): bool
    {
        try {
            $route = app('router')->getRoutes()->match($request);

            return $route !== null
                && ! $route->isFallback
                && ! str_contains($route->uri(), '{locale}');
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function isExcluded(string $path): bool
    {
        $trimmed = ltrim($path, '/');

        if (in_array($trimmed, self::EXCLUDED_FILES, true)) {
            return true;
        }

        foreach (self::EXCLUDED_PREFIXES as $prefix) {
            if ($trimmed === rtrim($prefix, '/') || str_starts_with($trimmed, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
