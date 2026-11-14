<?php

namespace Tests\Feature;

use App\Support\AssetVersion;
use Tests\TestCase;

/**
 * B-12: cache-busting asset URLs.
 *
 * public/.htaccess marks CSS/JS immutable for one year, so the URL must change
 * when a file changes. These tests manipulate temporary public files.
 */
class AssetVersionTest extends TestCase
{
    /** @var string[] */
    private array $created = [];

    protected function tearDown(): void
    {
        foreach ($this->created as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->created = [];

        parent::tearDown();
    }

    private function publicFile(string $relative, string $contents = '/* b12 */', ?int $mtime = null): string
    {
        $path = public_path($relative);
        $directory = dirname($path);
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($path, $contents);
        $this->created[] = $path;

        if ($mtime !== null) {
            touch($path, $mtime);
            clearstatcache(true, $path);
        }

        return $path;
    }

    public function test_version_changes_when_filemtime_changes(): void
    {
        $path = $this->publicFile('css/__b12_version_test.css', 'body{}', 1_700_000_000);

        $first = asset_versioned('css/__b12_version_test.css');
        $this->assertSame(asset('css/__b12_version_test.css') . '?v=1700000000', $first);

        touch($path, 1_700_000_123);
        clearstatcache(true, $path);

        $second = asset_versioned('css/__b12_version_test.css');
        $this->assertSame(asset('css/__b12_version_test.css') . '?v=1700000123', $second);
        $this->assertNotSame($first, $second, 'A cached CSS/JS URL must change with the file.');
    }

    public function test_missing_file_falls_back_to_the_plain_asset_url(): void
    {
        $this->assertSame(
            asset('css/__b12_missing_file.css'),
            asset_versioned('css/__b12_missing_file.css')
        );
    }

    public function test_external_urls_are_never_rewritten(): void
    {
        $this->assertSame('https://cdn.example.test/library.js', asset_versioned('https://cdn.example.test/library.js'));
        $this->assertSame('//cdn.example.test/library.js', asset_versioned('//cdn.example.test/library.js'));
    }

    public function test_srcset_is_built_from_existing_width_variants(): void
    {
        $this->publicFile('images/hero/__b12_hero.jpg', 'full', 1_700_000_000);
        $this->publicFile('images/hero/__b12_hero-640.jpg', 'small', 1_700_000_001);
        $this->publicFile('images/hero/__b12_hero-1280.jpg', 'medium', 1_700_000_002);

        $srcset = asset_srcset('images/hero/__b12_hero.jpg');

        $this->assertNotNull($srcset);
        $this->assertStringContainsString('__b12_hero-640.jpg?v=1700000001 640w', $srcset);
        $this->assertStringContainsString('__b12_hero-1280.jpg?v=1700000002 1280w', $srcset);
    }

    public function test_srcset_requires_at_least_two_variants(): void
    {
        $this->publicFile('images/hero/__b12_single.jpg', 'full');
        $this->publicFile('images/hero/__b12_single-640.jpg', 'small');

        $this->assertNull(asset_srcset('images/hero/__b12_single.jpg'));
    }

    public function test_srcset_rejects_traversal_and_external_paths(): void
    {
        $this->assertNull(AssetVersion::srcset('../.env'));
        $this->assertNull(AssetVersion::srcset('https://cdn.example.test/hero.jpg'));
    }

    public function test_frontend_layout_loads_css_and_js_through_the_helper(): void
    {
        $layout = (string) file_get_contents(resource_path('views/frontend/layouts/main.blade.php'));

        foreach ([
            "asset_versioned('css/modules/base.css')",
            "asset_versioned('css/modules/responsive.css')",
            "asset_versioned('vendor/fontawesome/css/all.min.css')",
            "asset_versioned('vendor/aos/aos.css')",
            "asset_versioned('vendor/glightbox/glightbox.min.css')",
            "asset_versioned('js/main.js')",
            "asset_versioned('js/frontend-init.js')",
            "asset_versioned('vendor/aos/aos.js')",
            "asset_versioned('vendor/glightbox/glightbox.min.js')",
        ] as $expected) {
            $this->assertStringContainsString($expected, $layout);
        }

        $this->assertStringNotContainsString("asset_versioned('css/style.css')", $layout);
        $this->assertStringNotContainsString("asset('css/modules/base.css')", $layout);
        $this->assertStringNotContainsString("asset('js/main.js')", $layout);
    }

    public function test_admin_layout_and_login_load_assets_through_the_helper(): void
    {
        $admin = (string) file_get_contents(resource_path('views/admin/layouts/admin.blade.php'));
        $login = (string) file_get_contents(resource_path('views/admin/login.blade.php'));

        $this->assertStringContainsString("asset_versioned('css/admin.css')", $admin);
        $this->assertStringContainsString("asset_versioned('js/admin.js')", $admin);
        $this->assertStringContainsString("asset_versioned('js/csp-actions.js')", $admin);
        $this->assertStringContainsString("asset_versioned('vendor/fontawesome/css/all.min.css')", $login);
    }

    public function test_rendered_frontend_assets_carry_a_version(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#(?:css/style\.css|js/main\.js)\?v=\d+#', $html);
    }
}
