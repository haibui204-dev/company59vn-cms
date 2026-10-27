<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Versioned cache for public fragments (B-09).
 *
 * A bucket has one version token. Keys embed the current token; "flushing" a
 * bucket writes a new token, so every previously cached entry becomes
 * unreachable and expires on its own TTL. This avoids enumerating cache keys
 * and works with the file, array and database cache stores.
 */
final class PublicCache
{
    public const CONTENT = 'content';
    public const ALIASES = 'aliases';
    public const REDIRECTS = 'redirects';

    /**
     * @template T
     *
     * @param Closure(): T $callback
     *
     * @return T
     */
    public static function remember(string $bucket, string $suffix, int $ttl, Closure $callback): mixed
    {
        if (! (bool) config('public_cache.enabled', true) || $ttl <= 0) {
            return $callback();
        }

        return Cache::remember(self::key($bucket, $suffix), $ttl, $callback);
    }

    public static function key(string $bucket, string $suffix): string
    {
        return 'public_cache:'.$bucket.':'.self::version($bucket).':'.$suffix;
    }

    /**
     * Cache a positive lookup result only. Misses are not cached, so random
     * 404 paths cannot grow the cache without bound; both source_path and
     * link_than_thien are indexed.
     *
     * @template T
     *
     * @param Closure(): T $callback
     *
     * @return T
     */
    public static function rememberHit(string $bucket, string $suffix, int $ttl, Closure $callback): mixed
    {
        if (! (bool) config('public_cache.enabled', true) || $ttl <= 0) {
            return $callback();
        }

        $key = self::key($bucket, $suffix);
        $value = Cache::get($key);

        if ($value !== null) {
            return $value;
        }

        $value = $callback();

        if ($value) {
            Cache::put($key, $value, $ttl);
        }

        return $value;
    }

    public static function flush(string $bucket): void
    {
        Cache::forever(self::versionKey($bucket), (string) Str::uuid());
    }

    public static function flushContent(): void
    {
        self::flush(self::CONTENT);
    }

    public static function flushAliases(): void
    {
        self::flush(self::ALIASES);
    }

    public static function flushRedirects(): void
    {
        self::flush(self::REDIRECTS);
    }

    /**
     * Invalidate every public bucket. Used after admin writes that may touch
     * content, aliases and redirects in a single request.
     */
    public static function flushAll(): void
    {
        self::flushContent();
        self::flushAliases();
        self::flushRedirects();
    }

    private static function version(string $bucket): string
    {
        return (string) Cache::rememberForever(
            self::versionKey($bucket),
            static fn (): string => (string) Str::uuid()
        );
    }

    private static function versionKey(string $bucket): string
    {
        return 'public_cache:version:'.$bucket;
    }
}
