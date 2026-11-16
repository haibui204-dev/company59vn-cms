<?php

use App\Support\AdminPermissions;
use App\Support\AssetVersion;
use App\Support\CspNonce;

if (! function_exists('asset_versioned')) {
    /**
     * Public asset URL with a ?v=<filemtime> cache-buster.
     *
     * Use for local CSS/JS (and replaced images). Missing files fall back to
     * the normal asset URL, so a forgotten file cannot break a page.
     */
    function asset_versioned(string $path): string
    {
        return AssetVersion::url($path);
    }
}

if (! function_exists('asset_srcset')) {
    /**
     * Responsive srcset when sibling width variants exist, otherwise null.
     *
     * Example: asset_srcset('images/hero/hero.jpg', [640, 1280]).
     */
    function asset_srcset(string $path, array $widths = [640, 1280]): ?string
    {
        return AssetVersion::srcset($path, $widths);
    }
}

if (! function_exists('image_picture')) {
    /**
     * B-15: <picture> sources for a local image (AVIF/WebP/JPEG where variants
     * exist). Returns an empty sources array when the source is missing or
     * external, so the caller can render a plain <img> fallback.
     *
     * @return array{fallback: string, sources: array<int, array{type: string, srcset: string}>, width: ?int, height: ?int}
     */
    function image_picture(string $path, ?array $widths = null, ?array $formats = null): array
    {
        try {
            return app(\App\Services\Images\ImageVariantService::class)->picture($path, $widths, $formats);
        } catch (\Throwable $e) {
            return [
                'fallback' => $path === '' ? '' : \App\Support\AssetVersion::url($path),
                'sources' => [],
                'width' => null,
                'height' => null,
            ];
        }
    }
}

if (! function_exists('image_display_url')) {
    /**
     * B-15: display URL for a CMS image, or a local fallback when the stored
     * path is missing/external. Keeps absolute legacy https://company59.vn
     * values intact instead of rewriting the database.
     */
    function image_display_url($path, string $fallback = ''): string
    {
        $path = trim((string) ($path ?? ''));

        // The production sync writes to the public storage disk (served through
        // the public/storage symlink). The variant resolver is intentionally
        // limited to public/ prefixes, so resolve this contract directly.
        if (str_starts_with($path, 'storage/')) {
            return safe_image_url($path, $fallback === '' ? '' : asset($fallback));
        }

        try {
            $url = app(\App\Services\Images\ImageVariantService::class)->displayUrl($path);
        } catch (\Throwable $e) {
            $url = null;
        }

        if (is_string($url) && $url !== '') {
            return $url;
        }

        $fallback = trim($fallback);

        return $fallback === '' ? (string) ($path ?? '') : asset($fallback);
    }
}

if (! function_exists('csp_nonce')) {
    /**
     * Current request's CSP nonce, or an empty string when the container has
     * not registered it (for example inside a raw CLI script).
     *
     * Usage in Blade: <script nonce="{{ csp_nonce() }}"> or <script @cspNonce>.
     */
    function csp_nonce(): string
    {
        try {
            if (! function_exists('app') || ! app()->bound(CspNonce::class)) {
                return '';
            }

            return app(CspNonce::class)->value();
        } catch (\Throwable $e) {
            return '';
        }
    }
}

if (! function_exists('admin_can')) {
    /**
     * Matrix check for Blade (navigation/action visibility).
     *
     * Usage: @if(admin_can('content.delete')) ... @endif
     */
    function admin_can(string $ability): bool
    {
        return AdminPermissions::allows(auth()->user(), $ability);
    }
}

if (! function_exists('locale_prefix')) {
    /**
     * B-13: /en when the current request came through the English route
     * prefix, otherwise an empty string. Used for path-based 301 targets.
     */
    function locale_prefix(): string
    {
        return request()->route('locale') === 'en' ? '/en' : '';
    }
}

if (! function_exists('lang_is')) {
    /**
     * Sprint 2: Blade helper for locale checks that used to be `$langId == 2`.
     *
     * lang_is('en') uses the current request language; pass the controller's
     * $langId as the second argument when the view already carries it.
     */
    function lang_is(string $code, ?int $langId = null): bool
    {
        return match (strtolower(trim($code))) {
            'en' => \App\Services\LanguageService::isEnglish($langId),
            'vi' => \App\Services\LanguageService::isVietnamese($langId),
            default => false,
        };
    }
}

if (! function_exists('safe_url')) {
    /**
     * B-04a/B-05 follow-up: allow only safe link targets from editor data.
     *
     * Accepts relative paths, fragments, query strings, http(s), mailto and
     * tel. Rejects control characters, protocol-relative URLs and every other
     * scheme (javascript:, data:, vbscript:, file:, ...). Use for every
     * editor-controlled href.
     */
    function safe_url(?string $value, string $fallback = '#'): string
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return $fallback;
        }

        if (str_starts_with($value, '#') || str_starts_with($value, '?')) {
            return $value;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return str_contains($value, '\\') ? $fallback : $value;
        }

        if (preg_match('#^(https?://|mailto:|tel:)#i', $value)) {
            return $value;
        }

        return $fallback;
    }
}

if (! function_exists('safe_media_url')) {
    /**
     * B-04a/B-15 follow-up: image/PDF URLs from editor data.
     *
     * Only http(s) and local relative paths are allowed. `asset()` passes
     * `javascript:` through unchanged, so every DB-sourced src/href must go
     * through this helper instead of calling asset() directly.
     */
    function safe_media_url(?string $value, string $fallback = '', bool $checkLocal = false): string
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return $fallback;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            if (str_contains($value, '\\')) {
                return $fallback;
            }

            $relative = ltrim($value, '/');

            return ! $checkLocal || is_file(public_path($relative))
                ? asset($relative)
                : $fallback;
        }

        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }

        if (str_starts_with($value, '//') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $value)) {
            return $fallback;
        }

        $relative = ltrim($value, '/');

        return ! $checkLocal || is_file(public_path($relative))
            ? asset($relative)
            : $fallback;
    }
}

if (! function_exists('safe_image_url')) {
    /**
     * Image/PDF variant of safe_media_url that also verifies the local file
     * exists, restoring the pre-B-04 fallback for missing CMS uploads.
     */
    function safe_image_url(?string $value, string $fallback = ''): string
    {
        return safe_media_url($value, $fallback, true);
    }
}

if (! function_exists('safe_youtube_embed')) {
    /**
     * B-04a follow-up: only allow a YouTube/Vimeo-style embed URL from editor
     * data. Rejects javascript:, arbitrary hosts and non-/embed/ paths.
     */
    function safe_youtube_embed(?string $value, string $fallback = ''): string
    {
        $url = safe_url($value, '');
        if ($url === '') {
            return $fallback;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        $allowedHosts = ['youtube.com', 'www.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

        if (! in_array($host, $allowedHosts, true) || ! str_starts_with($path, '/embed/')) {
            return $fallback;
        }

        return $url;
    }
}

if (! function_exists('locale_url')) {
    /**
     * B-13: keep an arbitrary local link inside the /en tree.
     *
     * route() already carries the locale default because the public routes
     * declare an optional {locale} parameter. This helper covers URL values
     * that are stored in the menu/settings rather than generated by route().
     * Editor-controlled values are scheme-checked before use (B-04a follow-up).
     */
    function locale_url(string $path): string
    {
        $path = trim($path);

        if ($path === '' || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            return '#';
        }

        if (str_starts_with($path, '#')) {
            return $path;
        }

        if (preg_match('#^(https?://|mailto:|tel:)#i', $path)) {
            return $path;
        }

        // Any other scheme (javascript:, data:, vbscript:, file:, ...) or a
        // protocol-relative URL is not a safe menu target.
        if (str_starts_with($path, '//') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) || str_contains($path, '\\')) {
            return '#';
        }

        $url = url($path);

        if (! \App\Services\LanguageService::isEnglish()) {
            return $url;
        }

        $parts = parse_url($url) ?: [];
        $urlPath = $parts['path'] ?? '/';

        if ($urlPath === '/en' || str_starts_with($urlPath, '/en/')) {
            return $url;
        }

        $localized = url('/en'.($urlPath === '/' ? '' : $urlPath));

        if (! empty($parts['query'])) {
            $localized .= '?'.$parts['query'];
        }

        return $localized;
    }
}

if (! function_exists('language_switch_url')) {
    /**
     * B-14 + B-13: the language switch keeps the public path and every other
     * query parameter (search/filter/page) and targets the real locale URL.
     *
     * B-14 originally emitted `?lang=` on the current path; B-13 made /en a
     * crawlable tree. The legacy `lang` flag is kept on the link for the
     * session fallback, but the path itself now carries the locale so the
     * switch works without a cookie and cannot create a duplicate URL.
     */
    function language_switch_url(string $code): string
    {
        $code = strtolower($code) === 'en' ? 'en' : 'vi';

        $path = (string) (request()->attributes->get('seo_original_path')
            ?: '/'.ltrim(request()->path(), '/'));
        $path = preg_replace('#^/en(?=/|$)#', '', $path) ?: '/';

        $query = request()->query();
        $query['lang'] = $code;

        if ($code === 'en') {
            $url = url('/en'.($path === '/' ? '' : $path));
        } else {
            $url = $path === '/' ? url('/') : url($path);
        }

        $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $queryString === '' ? $url : $url.'?'.$queryString;
    }
}

if (! function_exists('detail_url')) {
    /**
     * B-08: canonical detail URL for a project/news/investment/subsidiary.
     *
     * Falls back to the numeric id only for a legacy row whose slug has not
     * been backfilled yet; the detail route then answers with its 301.
     */
    function detail_url($model, string $routeName): string
    {
        $key = method_exists($model, 'getKey') ? $model->getKey() : null;
        $slug = trim((string) ($model->slug ?? ''));

        return route($routeName, $slug !== '' ? $slug : ($key ?? ''));
    }
}
