<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            try {
                DB::statement('PRAGMA synchronous = OFF');
                DB::statement('PRAGMA journal_mode = MEMORY');
                DB::statement('PRAGMA temp_store = MEMORY');
            } catch (\Throwable $e) {
                // Ignore if DB not yet connected
            }
        }
    }
}
