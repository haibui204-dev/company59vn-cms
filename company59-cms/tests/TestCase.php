<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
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

    /**
     * Minimal but structurally valid PDF for server-side finfo validation.
     */
    protected function fakePdfUpload(string $name = 'cv.pdf'): UploadedFile
    {
        $content = "%PDF-1.4\n"
            . "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            . "2 0 obj<</Type/Pages/Count 0>>endobj\n"
            . "trailer<</Root 1 0 R>>\n"
            . "%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $content);
    }
}
