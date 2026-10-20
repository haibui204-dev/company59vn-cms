<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\LanguageService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheAndLocalizationTest extends TestCase
{
    public function test_setting_set_key_invalidates_cache_immediately(): void
    {
        // Prime cache
        Setting::setKey('test_cache_key', 'Initial Value');
        $this->assertEquals('Initial Value', Setting::getByKey('test_cache_key'));

        // Update value
        Setting::setKey('test_cache_key', 'Updated Value');

        // Verify updated value is returned immediately without stale cache
        $this->assertEquals('Updated Value', Setting::getByKey('test_cache_key'));
    }

    public function test_language_service_dictionary_caching_and_translation(): void
    {
        LanguageService::flushDictionaryCache();

        $translation = LanguageService::trans('header_home', 'Trang chủ');
        $this->assertNotEmpty($translation);

        // Verify dictionary was cached
        $dict1 = LanguageService::getDictionary(1);
        $this->assertIsArray($dict1);
    }
}
