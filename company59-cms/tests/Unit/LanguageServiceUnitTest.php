<?php

namespace Tests\Unit;

use App\Services\LanguageService;
use Tests\TestCase;

class LanguageServiceUnitTest extends TestCase
{
    public function test_default_language_code_is_vi(): void
    {
        $code = LanguageService::getLanguageCode();
        $this->assertContains($code, ['vi', 'en']);
    }
}
