<?php

namespace App\Support;

/**
 * Cache-busting helper for public assets.
 *
 * public/.htaccess marks CSS/JS immutable for one year. Every template that
 * loads a local CSS/JS file must therefore go through asset_versioned() so a
 * deployment changes the URL. Missing files fall back to the plain asset URL
 * (no query string) instead of breaking the page.
 */
final class AssetVersion
{
    /**
     * Return the public URL with a ?v=<filemtime> cache-buster.
     *
     * External URLs (http://, https://, //) are returned untouched. A path that
     * does not resolve to a file under public/ keeps the normal asset URL.
     */
    public static function url(string $path): string
    {
        $path = trim($path);

        if ($path === '' || self::isExternal($path)) {
            return $path;
        }

        $url = asset($path);
        $version = self::version($path);

        if ($version === null) {
            return $url;
        }

        $separator = str_contains($url, '?') ? '&' : '?';

        return $url . $separator . 'v=' . $version;
    }

    /**
     * Build a responsive srcset for an image when sibling variants exist.
     *
     * Given images/hero/example.jpg, look for example-640.jpg and
     * example-1280.jpg in the same directory. At least two existing variants
     * are required; otherwise null is returned and the template uses plain src.
     *
     * @param  int[]  $widths
     */
    public static function srcset(string $path, array $widths = [640, 1280]): ?string
    {
        $path = trim($path);
        if ($path === '' || self::isExternal($path)) {
            return null;
        }

        $clean = self::relativePath($path);
        if ($clean === null) {
            return null;
        }

        $info = pathinfo($clean);
        if (empty($info['filename']) || empty($info['extension'])) {
            return null;
        }

        $directory = isset($info['dirname']) && $info['dirname'] !== '.' ? $info['dirname'] . '/' : '';
        $widths = array_values(array_unique(array_filter(array_map('intval', $widths), static fn (int $w): bool => $w > 0)));
        sort($widths);

        $candidates = [];
        foreach ($widths as $width) {
            $candidate = $directory . $info['filename'] . '-' . $width . '.' . $info['extension'];
            if (is_file(public_path($candidate))) {
                $candidates[] = self::url($candidate) . ' ' . $width . 'w';
            }
        }

        return count($candidates) >= 2 ? implode(', ', $candidates) : null;
    }

    /**
     * filemtime for a path under public/, or null when the file is missing or
     * the path is unsafe.
     */
    public static function version(string $path): ?int
    {
        $relative = self::relativePath($path);
        if ($relative === null) {
            return null;
        }

        $full = public_path($relative);
        if (! is_file($full)) {
            return null;
        }

        $mtime = @filemtime($full);

        return $mtime === false ? null : (int) $mtime;
    }

    private static function isExternal(string $path): bool
    {
        return (bool) preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//#i', $path);
    }

    /**
     * Normalise a public-relative path, rejecting traversal and absolute paths
     * so a database value can never point outside public/.
     */
    private static function relativePath(string $path): ?string
    {
        $path = parse_url($path, PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }

        $path = str_replace('\\', '/', $path);
        if (str_contains($path, "\0")) {
            return null;
        }

        $path = ltrim($path, '/');
        if ($path === '' || preg_match('#(^|/)\.\.(/|$)#', $path)) {
            return null;
        }

        return $path;
    }
}
