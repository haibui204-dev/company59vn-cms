<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Static guard for the B-04a/B-04c JavaScript DOM sinks. The command palette,
 * the media picker and the image uploader receive database/user strings
 * (filenames, paths, server error messages); they must build nodes, not HTML.
 */
class JavaScriptDomSinkTest extends TestCase
{
    private const GUARDED_FILES = [
        'public/js/admin-command-palette.js',
        'public/js/media-picker.js',
        'public/js/image-uploader.js',
    ];

    #[DataProvider('guardedFiles')]
    public function test_javascript_builds_dom_without_html_string_sinks(string $relativePath): void
    {
        $path = base_path($relativePath);
        $this->assertFileExists($path);

        $script = file_get_contents($path);
        $this->assertIsString($script);

        foreach (['innerHTML', 'outerHTML', 'insertAdjacentHTML', 'document.write'] as $sink) {
            $this->assertStringNotContainsString(
                $sink,
                $script,
                "{$relativePath} must not use {$sink} with database/user data."
            );
        }

        $this->assertStringContainsString('document.createElement', $script);
        $this->assertStringContainsString('textContent', $script);
    }

    public static function guardedFiles(): array
    {
        return [
            'command palette' => ['public/js/admin-command-palette.js'],
            'media picker'    => ['public/js/media-picker.js'],
            'image uploader'  => ['public/js/image-uploader.js'],
        ];
    }
}
