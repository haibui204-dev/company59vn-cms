<?php

namespace App\Services;

use App\Models\Lang;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class LanguageService
{
    /**
     * B-13: per-request language resolved from the /en path prefix.
     *
     * It takes precedence over the session so a cached/crawled page never
     * depends on a cookie. /en does not write the session, which keeps the
     * crawlable locale tree stateless.
     */
    private static ?int $requestLanguageId = null;

    public static function setRequestLanguageId(?int $languageId): void
    {
        self::$requestLanguageId = $languageId;
    }

    public static function getLanguageId(): int
    {
        return self::$requestLanguageId ?? Session::get('language_id', 1);
    }

    public static function getLanguageCode(): string
    {
        return static::getLanguageId() === 2 ? 'en' : 'vi';
    }

    public static function trans(string $key, string $default = ''): string
    {
        $langId = static::getLanguageId();
        $dict = static::getDictionary($langId);

        return $dict[$key] ?? ($default ?: $key);
    }

    public static function getDictionary(int $langId): array
    {
        return Cache::rememberForever("lang_dictionary_{$langId}", function () use ($langId) {
            $langs = Lang::with(['descriptions' => function ($q) use ($langId) {
                $q->where('language_id', $langId);
            }])->get();

            $dictionary = [];
            foreach ($langs as $lang) {
                $desc = $lang->descriptions->first();
                $dictionary[$lang->key] = $desc ? $desc->name : $lang->key;
            }

            return $dictionary;
        });
    }

    public static function flushDictionaryCache(): void
    {
        Cache::forget('lang_dictionary_1');
        Cache::forget('lang_dictionary_2');
    }
}
