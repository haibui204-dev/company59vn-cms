<?php

namespace App\Services;

/**
 * B-13: canonical, hreflang and breadcrumb builder for SeoPresenter.
 *
 * Locale architecture (documented in docs/seo/locale-and-canonical-policy.md):
 * Vietnamese URLs stay at the root, English URLs live under /en. This is the
 * only place that builds a canonical URL, so a tracking parameter, session
 * cookie or legacy ?lang= switch can never leak into it.
 */
class SeoAlternateBuilder
{
    public function siteRoot(): string
    {
        return rtrim(url('/'), '/');
    }

    /**
     * Absolute URL for a root-relative path in the requested locale.
     */
    public function absolute(string $path, int $langId): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = '/'.ltrim($path, '/');

        if (LanguageService::isEnglish($langId)) {
            return $path === '/' ? url('/en') : url('/en/'.ltrim($path, '/'));
        }

        // Keep the home canonical identical to the sitemap's `<loc>` form
        // (trailing slash); Laravel's url('/') otherwise trims it.
        return $path === '/' ? rtrim(url('/'), '/').'/' : url($path);
    }

    /**
     * @param  array<string, scalar>  $query
     */
    public function canonicalWithQuery(string $path, array $query, int $langId): string
    {
        $url = $this->absolute($path, $langId);

        if ($query !== []) {
            $url .= '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $url;
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $crumbs
     * @return array<int, array{name: string, url: string}>
     */
    public function breadcrumbs(array $crumbs, int $langId): array
    {
        $home = LanguageService::isEnglish($langId) ? 'Home' : 'Trang chủ';
        $normalised = [];

        foreach ($crumbs as $crumb) {
            $name = (string) ($crumb[0] ?? '');
            $url = (string) ($crumb[1] ?? '');

            if ($name !== '' && $url !== '') {
                $normalised[] = ['name' => $name, 'url' => $url];
            }
        }

        return array_merge(
            [['name' => $home, 'url' => $this->absolute('/', $langId)]],
            $normalised
        );
    }

    /**
     * Build hreflang alternates from the canonical URL.
     *
     * The vi and en trees always exist for static/listing pages. For an entity
     * with no English description the presenter suppresses the en alternate,
     * so the sitemap and head never advertise an empty translation.
     *
     * @return array<string, string>
     */
    public function alternates(string $canonical, int $langId, bool $enExists = true): array
    {
        $parts = parse_url($canonical) ?: [];
        $path = $parts['path'] ?? '/';
        $query = $parts['query'] ?? '';

        // Strip a locale prefix, then rebuild both locale URLs from the same
        // canonical path/query. Tracking parameters never reach this method.
        $basePath = preg_replace('#^/en(?=/|$)#', '', $path) ?: '/';
        if ($basePath === '') {
            $basePath = '/';
        }

        $vi = $this->absolute($basePath, 1);
        $en = $this->absolute($basePath, 2);

        if ($query !== '') {
            $vi .= '?'.$query;
            $en .= '?'.$query;
        }

        // An entity page only advertises en when an English description is
        // present; the sitemap applies the same rule.
        if (! $enExists) {
            return ['vi' => $vi, 'x-default' => $vi];
        }

        return [
            'vi' => $vi,
            'en' => $en,
            'x-default' => $vi,
        ];
    }
}
