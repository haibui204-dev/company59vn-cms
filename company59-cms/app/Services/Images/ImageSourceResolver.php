<?php

namespace App\Services\Images;

use App\Services\PathContainment;

/**
 * B-15: resolve a database/asset path to a real image under public/.
 *
 * Paths starting with `storage/` are served through the public/storage link to
 * the public disk; PathContainment resolves them against that disk and refuses
 * when the link does not resolve to the disk root.
 *
 * The per-request cache from ImageVariantService moved with the resolver so
 * repeated templates pay one stat call per unique source.
 */
class ImageSourceResolver
{
    /** @var array<string, array<string, mixed>|null> */
    private array $resolved = [];

    /**
     * @return array{relative: string, full: string, origin: ?string, width: int, height: int, mime: string}|null
     */
    public function resolve(string $path): ?array
    {
        $path = trim($path);
        if ($path === '') {
            return null;
        }

        $cacheKey = $path;
        if (array_key_exists($cacheKey, $this->resolved)) {
            return $this->resolved[$cacheKey];
        }

        $origin = null;
        $relative = null;

        if (preg_match('#^https?://#i', $path)) {
            $parts = parse_url($path);
            $host = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
            if ($host === '' || ! in_array($host, $this->localHosts(), true)) {
                return $this->resolved[$cacheKey] = null;
            }

            $relative = ltrim((string) ($parts['path'] ?? ''), '/');
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            $origin = $scheme.'://'.$host;
            if (isset($parts['port'])) {
                $origin .= ':'.(int) $parts['port'];
            }
        } else {
            $relative = ltrim((string) parse_url($path, PHP_URL_PATH), '/');
        }

        if ($relative === null || $relative === '') {
            return $this->resolved[$cacheKey] = null;
        }

        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        if (! in_array($extension, ImageVariantOptions::SOURCE_EXTENSIONS, true)) {
            return $this->resolved[$cacheKey] = null;
        }

        $full = PathContainment::publicPath($relative, $this->allowedPrefixes());
        if ($full === null || ! is_file($full)) {
            return $this->resolved[$cacheKey] = null;
        }

        $size = @filesize($full);
        if ($size === false || $size > (int) config('images.max_source_bytes', 26_214_400)) {
            return $this->resolved[$cacheKey] = null;
        }

        $info = @getimagesize($full);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return $this->resolved[$cacheKey] = null;
        }

        if (((int) $info[0] * (int) $info[1]) > (int) config('images.max_source_pixels', 40_000_000)) {
            return $this->resolved[$cacheKey] = null;
        }

        return $this->resolved[$cacheKey] = [
            'relative' => str_replace('\\', '/', $relative),
            'full' => $full,
            'origin' => $origin,
            'width' => (int) $info[0],
            'height' => (int) $info[1],
            'mime' => (string) ($info['mime'] ?? ''),
        ];
    }

    /**
     * True when an absolute legacy image origin is the host this application
     * is currently serving from. Only then are its generated variants
     * guaranteed to be deployed alongside the page.
     */
    public function originMatchesCurrentHost(string $origin): bool
    {
        $current = '';

        try {
            if (app()->bound('request')) {
                $current = request()->getSchemeAndHttpHost();
            }
        } catch (\Throwable $e) {
            $current = '';
        }

        if ($current === '') {
            $current = (string) config('app.url');
        }

        $currentHost = strtolower((string) parse_url($current, PHP_URL_HOST));
        $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));

        if ($currentHost === '' || $originHost === '') {
            return false;
        }

        return $originHost === $currentHost
            || $originHost === 'www.'.$currentHost
            || 'www.'.$originHost === $currentHost;
    }

    /**
     * @return string[]
     */
    private function localHosts(): array
    {
        $hosts = array_map(
            static fn ($host): string => strtolower(trim((string) $host)),
            (array) config('images.local_hosts', [])
        );

        return array_values(array_filter($hosts));
    }

    /**
     * @return string[]
     */
    private function allowedPrefixes(): array
    {
        return array_values(array_filter(array_map('strval', (array) config('images.allowed_prefixes', ['images', 'pictures', 'uploads', 'storage/production_sync']))));
    }
}
