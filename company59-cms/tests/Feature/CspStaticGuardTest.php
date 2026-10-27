<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * B-04b static guards.
 *
 * These are cheap, deterministic checks that the CSP migration did not regress
 * silently: no inline event handlers may come back, every inline <script> must
 * carry the nonce, no handler may reference an action that is not registered,
 * and the JS bundles must stay free of eval/new Function.
 */
class CspStaticGuardTest extends TestCase
{
    /** @return array<int, string> absolute paths */
    private function bladeFiles(): array
    {
        return $this->files(base_path('resources/views'), '.blade.php');
    }

    /** @return array<int, string> absolute paths */
    private function jsFiles(): array
    {
        return $this->files(public_path('js'), '.js');
    }

    /** @return array<int, string> */
    private function files(string $directory, string $suffix): array
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        $files = [];
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), $suffix)) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    public function test_no_blade_template_contains_an_inline_event_handler(): void
    {
        $offenders = [];

        foreach ($this->bladeFiles() as $path) {
            $contents = (string) file_get_contents($path);

            if (preg_match_all('/\son[a-z]+\s*=/i', $contents, $matches)) {
                foreach ($matches[0] as $hit) {
                    $offenders[] = basename($path) . ' =>' . trim($hit);
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "Inline event handlers are still present (CSP script 'unsafe-inline' would be required):\n"
            . implode("\n", $offenders)
        );
    }

    public function test_every_inline_script_carries_the_nonce(): void
    {
        $offenders = [];
        $inlineCount = 0;

        foreach ($this->bladeFiles() as $path) {
            $contents = (string) file_get_contents($path);
            preg_match_all('/<script\b[^>]*>/i', $contents, $matches);

            foreach ($matches[0] as $tag) {
                if (preg_match('/\bsrc\s*=/i', $tag)) {
                    continue;
                }

                $inlineCount++;

                if (! preg_match('/\bnonce\s*=/i', $tag)) {
                    $offenders[] = basename($path) . ' => ' . $tag;
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "Executable <script> blocks without src or nonce:\n" . implode("\n", $offenders)
        );

        // The two kept inline blocks are the gtag bootstrap and the JSON-LD
        // structured-data block; both are nonced.
        $this->assertSame(2, $inlineCount, 'Unexpected number of inline <script> blocks.');
    }

    public function test_inline_script_types_are_limited_to_documented_data_blocks(): void
    {
        $types = [];

        foreach ($this->bladeFiles() as $path) {
            $contents = (string) file_get_contents($path);
            preg_match_all('/<script\b[^>]*type="([^"]+)"[^>]*>/i', $contents, $matches);

            foreach ($matches[1] as $type) {
                $types[$type] = true;
            }
        }

        $this->assertSame(
            ['application/ld+json'],
            array_keys($types),
            'Only the documented JSON-LD data block may declare a type.'
        );
    }

    public function test_frontend_layout_keeps_the_nonced_gtag_bootstrap(): void
    {
        $layout = (string) file_get_contents(
            base_path('resources/views/frontend/layouts/main.blade.php')
        );

        $this->assertMatchesRegularExpression(
            '/<script nonce="\{\{ csp_nonce\(\) \}\}">\s*window\.dataLayer/',
            $layout,
            'The GA bootstrap must stay inline with a nonce.'
        );
        $this->assertStringContainsString(
            'https://www.googletagmanager.com/gtag/js?id=',
            $layout
        );
    }

    public function test_every_declared_action_is_registered_in_javascript(): void
    {
        $declared = [];

        foreach ($this->bladeFiles() as $path) {
            $contents = (string) file_get_contents($path);
            preg_match_all('/data-csp-action="([^"]+)"/', $contents, $matches);

            foreach ($matches[1] as $action) {
                $declared[$action] = true;
            }
        }

        $registered = [];
        foreach ($this->jsFiles() as $path) {
            $contents = (string) file_get_contents($path);
            preg_match_all("/register\(\s*'([^']+)'/", $contents, $matches);

            foreach ($matches[1] as $action) {
                $registered[$action] = true;
            }
        }

        $missing = array_values(array_diff(array_keys($declared), array_keys($registered)));

        $this->assertSame(
            [],
            $missing,
            'These data-csp-action values have no registered handler: ' . implode(', ', $missing)
        );
        $this->assertNotEmpty($declared, 'No declarative actions found in Blade.');
    }

    public function test_javascript_bundles_do_not_use_eval_or_function_constructor(): void
    {
        foreach ($this->jsFiles() as $path) {
            $contents = (string) file_get_contents($path);

            $this->assertDoesNotMatchRegularExpression(
                '/\beval\s*\(/',
                $contents,
                basename($path) . ' must not call eval().'
            );
            $this->assertDoesNotMatchRegularExpression(
                '/\bnew\s+Function\s*\(/',
                $contents,
                basename($path) . ' must not use the Function constructor.'
            );
        }
    }

    public function test_security_headers_have_no_script_unsafe_inline_source(): void
    {
        $middleware = (string) file_get_contents(
            base_path('app/Http/Middleware/SecurityHeaders.php')
        );

        // The only 'unsafe-inline' left must be the style residual.
        $this->assertSame(
            1,
            substr_count($middleware, "'unsafe-inline'"),
            'Expected exactly one unsafe-inline source (the documented style residual).'
        );
        $this->assertStringContainsString("'nonce-", $middleware);
    }
}
