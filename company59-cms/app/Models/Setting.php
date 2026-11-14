<?php

namespace App\Models;

use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'setting';
    protected $primaryKey = 'setting_id';
    protected $fillable = ['group', 'key', 'value', 'serialized'];

    /**
     * Sprint 2: every key lives in one PublicCache map (1h) instead of one
     * cache entry + one round-trip per getByKey() call on the homepage.
     */
    private const CACHE_BUCKET = 'settings';

    private const CACHE_SUFFIX = 'all';

    private const CACHE_TTL = 3600;

    /** @var Collection<string, mixed>|null */
    private static ?Collection $cachedMap = null;

    /**
     * Application instance that produced $cachedMap. A fresh app (each PHPUnit
     * test, each PHP-FPM/CLI process) starts with an empty request memo.
     */
    private static ?object $cachedMapApp = null;

    protected static function booted(): void
    {
        // Every model write (setKey, admin edits, seeders) invalidates the
        // shared map, so call sites do not need a manual flush.
        static::saved(static fn (self $setting) => $setting->invalidateSettingsCache());
        static::deleted(static fn (self $setting) => $setting->invalidateSettingsCache());
    }

    /**
     * All settings decoded and keyed by `key`, cached once per request.
     *
     * @return Collection<string, mixed>
     */
    public static function allCached(): Collection
    {
        $app = app();

        // Sprint 2 review: a queue worker or other long-lived CLI process keeps
        // the same app instance while other processes invalidate PublicCache,
        // so the static request memo would serve settings forever. Use only
        // the versioned cache there and keep the memo for short-lived HTTP
        // requests, where it removes the per-call cache round-trip.
        $longLived = $app->runningInConsole() && ! $app->runningUnitTests();

        if (! $longLived && self::$cachedMap !== null && self::$cachedMapApp === $app) {
            return self::$cachedMap;
        }

        $map = PublicCache::remember(
            self::CACHE_BUCKET,
            self::CACHE_SUFFIX,
            self::CACHE_TTL,
            static fn (): Collection => static::query()->get()->mapWithKeys(
                static fn (self $setting): array => [
                    $setting->key => $setting->serialized ? json_decode($setting->value, true) : $setting->value,
                ]
            )
        );

        if ($longLived) {
            return $map;
        }

        self::$cachedMapApp = $app;

        return self::$cachedMap = $map;
    }

    public static function getByKey($key, $default = null)
    {
        $map = static::allCached()->all();

        return array_key_exists($key, $map) ? $map[$key] : $default;
    }

    public static function setKey($key, $value, $group = 'config')
    {
        $serialized = is_array($value) || is_object($value);
        $valStr = $serialized ? json_encode($value) : (string)$value;

        // Invalidate cache immediately (the saved event repeats it safely).
        Cache::forget("setting_{$key}");

        return static::updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => $valStr, 'serialized' => $serialized ? 1 : 0]
        );
    }

    public static function flushSettingsCache(): void
    {
        static::forgetCachedMap();

        // Legacy per-key entries from before the map cache: expire them now so
        // a rollback cannot read stale values.
        $keys = static::pluck('key');
        foreach ($keys as $k) {
            Cache::forget("setting_{$k}");
        }

        PublicCache::flush(self::CACHE_BUCKET);
    }

    private function invalidateSettingsCache(): void
    {
        static::forgetCachedMap();
        PublicCache::flush(self::CACHE_BUCKET);
        Cache::forget("setting_{$this->key}");
    }

    private static function forgetCachedMap(): void
    {
        self::$cachedMap = null;
        self::$cachedMapApp = null;
    }
}
