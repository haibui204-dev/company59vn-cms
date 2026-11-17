<?php

namespace Tests\Feature;

use App\Services\Images\ImageVariantService;
use App\Services\PathContainment;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * B-15: on-demand image variants, <picture>/srcset and self-hosted fonts.
 *
 * Variants are generated from small synthetic fixtures under
 * public/images/__b15_test and storage/app/public/production_sync/__b15_test;
 * both are removed in tearDown. No committed image is rewritten by the suite.
 */
class ImageDeliveryTest extends TestCase
{
    private string $fixtureDirectory = 'images/__b15_test';

    private string $storageFixtureDirectory = 'production_sync/__b15_test';

    protected function tearDown(): void
    {
        $this->removeDirectory(public_path($this->fixtureDirectory));
        $this->removeDirectory(Storage::disk('public')->path($this->storageFixtureDirectory));

        parent::tearDown();
    }

    public function test_command_generates_webp_jpeg_and_avif_variants(): void
    {
        $this->makeFixture('photo.jpg', 900, 600);

        $this->artisan('images:variants', [
            '--path' => $this->fixtureDirectory,
            '--width' => '480,600',
            '--format' => 'webp,jpeg,avif',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertFileExists(public_path($this->fixtureDirectory.'/photo-480.webp'));
        $this->assertFileExists(public_path($this->fixtureDirectory.'/photo-600.webp'));
        $this->assertFileExists(public_path($this->fixtureDirectory.'/photo-480.jpg'));
        $this->assertFileExists(public_path($this->fixtureDirectory.'/photo-600.jpg'));

        $images = new ImageVariantService();
        if ($images->supports('avif')) {
            $this->assertFileExists(public_path($this->fixtureDirectory.'/photo-480.avif'));
            $this->assertFileExists(public_path($this->fixtureDirectory.'/photo-600.avif'));
        }
    }

    public function test_command_is_idempotent_and_skips_variant_files_on_a_second_scan(): void
    {
        $source = $this->makeFixture('photo.jpg', 900, 600);
        touch($source, time() - 60);

        $options = [
            '--path' => $this->fixtureDirectory,
            '--width' => '480,600',
            '--format' => 'webp,jpeg',
        ];

        $this->artisan('images:variants', $options)->assertExitCode(0);

        $files = glob(public_path($this->fixtureDirectory).'/*');
        $before = [];
        foreach ($files as $file) {
            $before[basename($file)] = [filemtime($file), filesize($file)];
        }

        $this->artisan('images:variants', $options)
            ->expectsOutputToContain('4 skipped')
            ->expectsOutputToContain('1 image(s)')
            ->assertExitCode(0);

        clearstatcache();
        foreach ($before as $name => [$mtime, $size]) {
            $this->assertSame($mtime, filemtime(public_path($this->fixtureDirectory.'/'.$name)), $name.' mtime changed');
            $this->assertSame($size, filesize(public_path($this->fixtureDirectory.'/'.$name)), $name.' size changed');
        }
    }

    public function test_dry_run_writes_no_files(): void
    {
        $this->makeFixture('photo.jpg', 900, 600);

        $this->artisan('images:variants', [
            '--path' => $this->fixtureDirectory,
            '--width' => '480',
            '--format' => 'webp',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('1 planned')
            ->assertExitCode(0);

        $this->assertFileDoesNotExist(public_path($this->fixtureDirectory.'/photo-480.webp'));
    }

    public function test_variant_service_rejects_traversal_and_foreign_urls(): void
    {
        $images = new ImageVariantService();

        $this->assertNull($images->resolve('../.env'));
        $this->assertNull($images->resolve('https://cdn.example.test/hero.jpg'));
        $this->assertFalse($images->generate('../.env')['ok']);
        $this->assertFalse($images->generate('pictures/does-not-exist.jpg')['ok']);
    }

    public function test_picture_sources_are_format_ordered_and_versioned(): void
    {
        $this->makeFixture('photo.jpg', 900, 600);
        $this->generateFixtures('photo.jpg', '480,600', 'avif,webp,jpeg');

        $picture = image_picture($this->fixtureDirectory.'/photo.jpg');

        $this->assertSame(900, $picture['width']);
        $this->assertSame(600, $picture['height']);
        $this->assertStringContainsString('photo.jpg?v=', $picture['fallback']);

        $types = array_column($picture['sources'], 'type');
        $images = new ImageVariantService();
        if ($images->supports('avif')) {
            $this->assertSame('image/avif', $types[0]);
        }
        $this->assertContains('image/webp', $types);
        $this->assertContains('image/jpeg', $types);

        foreach ($picture['sources'] as $source) {
            $this->assertMatchesRegularExpression('#photo-(?:480|600)\.(?:avif|webp|jpg)\?v=\d+ (?:480|600)w#', $source['srcset']);
        }
    }

    public function test_responsive_image_component_renders_picture_attributes_and_dimensions(): void
    {
        $this->makeFixture('photo.jpg', 900, 600);
        $this->generateFixtures('photo.jpg', '480,600', 'webp,jpeg');

        $html = Blade::render(
            '<x-responsive-image src="'.$this->fixtureDirectory.'/photo.jpg" alt="Fixture" sizes="(max-width: 767px) 100vw, 33vw" loading="lazy" data-fallback-src="/fallback.jpg" />'
        );

        $this->assertStringContainsString('<picture class="media-picture">', $html);
        $this->assertStringContainsString('<source type="image/webp"', $html);
        $this->assertStringContainsString('sizes="(max-width: 767px) 100vw, 33vw"', $html);
        $this->assertStringContainsString('alt="Fixture"', $html);
        $this->assertStringContainsString('width="900"', $html);
        $this->assertStringContainsString('height="600"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('decoding="async"', $html);
        $this->assertStringContainsString('data-fallback-src="/fallback.jpg"', $html);
    }

    public function test_component_falls_back_to_a_plain_img_when_no_variants_exist(): void
    {
        $this->makeFixture('plain.jpg', 400, 300);

        $html = Blade::render('<x-responsive-image src="'.$this->fixtureDirectory.'/plain.jpg" alt="Plain" />');

        $this->assertStringNotContainsString('<picture', $html);
        $this->assertStringContainsString('<img ', $html);
        $this->assertStringContainsString('plain.jpg?v=', $html);
        $this->assertStringContainsString('width="400"', $html);
        $this->assertStringContainsString('height="300"', $html);
    }

    public function test_public_disk_images_resolve_and_get_variants_through_the_storage_link(): void
    {
        $relative = 'storage/'.$this->storageFixtureDirectory.'/photo.jpg';
        $this->makeStorageFixture('photo.jpg', 900, 600);

        $images = new ImageVariantService();
        $resolved = $images->resolve($relative);
        $this->assertNotNull($resolved);
        $this->assertSame(900, $resolved['width']);
        $this->assertSame(600, $resolved['height']);

        $this->artisan('images:variants', [
            '--path' => 'storage/'.$this->storageFixtureDirectory,
            '--width' => '480,600',
            '--format' => 'webp,jpeg',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertFileExists(Storage::disk('public')->path($this->storageFixtureDirectory.'/photo-480.webp'));

        $picture = image_picture($relative);
        $this->assertSame(900, $picture['width']);
        $this->assertSame(600, $picture['height']);
        $this->assertStringContainsString('/'.$relative.'?v=', $picture['fallback']);

        $srcsets = array_column(array_filter($picture['sources'], static fn (array $s): bool => $s['type'] === 'image/webp'), 'srcset');
        $this->assertCount(1, $srcsets, 'No WebP srcset for a public disk image');
        $this->assertStringContainsString('/storage/'.$this->storageFixtureDirectory.'/photo-480.webp?v=', $srcsets[0]);
        $this->assertStringContainsString(' 480w', $srcsets[0]);

        // Views hand the absolute display URL to the component; the variant
        // lookup must still find the same-origin file.
        $absolute = image_picture(asset($relative));
        $this->assertSame(900, $absolute['width']);
        $this->assertNotEmpty($absolute['sources']);

        $html = Blade::render('<x-responsive-image src="'.$relative.'" alt="Storage" />');
        $this->assertStringContainsString('<picture class="media-picture">', $html);
        $this->assertStringContainsString('/storage/'.$this->storageFixtureDirectory.'/photo-480.webp', $html);
        $this->assertStringContainsString('width="900"', $html);
        $this->assertStringContainsString('height="600"', $html);
    }

    public function test_image_display_url_versions_public_disk_images_and_keeps_fallbacks(): void
    {
        $this->makeStorageFixture('photo.jpg', 900, 600);
        $relative = 'storage/'.$this->storageFixtureDirectory.'/photo.jpg';
        $fallback = 'images/hero/hero-civil-landmark.jpg';

        $this->assertStringContainsString('/'.$relative.'?v=', image_display_url($relative, $fallback));

        $missing = 'storage/'.$this->storageFixtureDirectory.'/missing.jpg';
        $this->assertSame(asset($fallback), image_display_url($missing, $fallback));
        $this->assertSame('', image_display_url($missing));
    }

    public function test_public_disk_paths_outside_the_allowlist_or_with_traversal_are_rejected(): void
    {
        $images = new ImageVariantService();
        $prefixes = ['images', 'pictures', 'uploads', 'storage/production_sync'];

        $this->assertNull($images->resolve('storage/../.env'));
        $this->assertNull($images->resolve('storage/production_sync/../../.env'));
        $this->assertNull($images->resolve('storage/private/cv/secret.jpg'));
        $this->assertNull($images->resolve('storage/production_sync_extra/photo.jpg'));
        $this->assertNull($images->resolve('storage/production_sync/%2e%2e/.env'));

        $this->assertNull(PathContainment::publicPath('storage/production_sync/../../.env', $prefixes));
        $this->assertNull(PathContainment::publicPath('storage/private/cv/secret.jpg', $prefixes));
        $this->assertNull(PathContainment::publicPath('storage', $prefixes));
    }

    public function test_absolute_foreign_host_legacy_urls_keep_the_fallback_without_variant_sources(): void
    {
        $this->makeFixture('photo.jpg', 900, 600);
        $this->generateFixtures('photo.jpg', '480,600', 'webp');

        $picture = image_picture('https://company59.vn/'.$this->fixtureDirectory.'/photo.jpg');

        $this->assertSame('https://company59.vn/'.$this->fixtureDirectory.'/photo.jpg', $picture['fallback']);
        $this->assertSame([], $picture['sources']);
    }

    public function test_absolute_same_host_legacy_urls_keep_their_origin_and_get_variants(): void
    {
        $this->makeFixture('photo.jpg', 900, 600);
        $this->generateFixtures('photo.jpg', '480,600', 'webp');

        $origin = rtrim((string) config('app.url'), '/');
        $picture = image_picture($origin.'/'.$this->fixtureDirectory.'/photo.jpg');

        $this->assertSame($origin.'/'.$this->fixtureDirectory.'/photo.jpg', $picture['fallback']);
        $this->assertNotEmpty($picture['sources']);
        $this->assertStringStartsWith(
            $origin.'/'.$this->fixtureDirectory.'/photo-480.webp?v=',
            $picture['sources'][0]['srcset']
        );
    }

    public function test_variant_url_version_changes_when_the_variant_changes(): void
    {
        $this->makeFixture('photo.jpg', 900, 600);
        $this->generateFixtures('photo.jpg', '480,600', 'webp');

        $first = image_picture($this->fixtureDirectory.'/photo.jpg');
        $webp = null;
        foreach ($first['sources'] as $source) {
            if ($source['type'] === 'image/webp') {
                $webp = $source['srcset'];
            }
        }
        $this->assertNotNull($webp);

        $variant = public_path($this->fixtureDirectory.'/photo-480.webp');
        touch($variant, (filemtime($variant) ?: time()) + 10);
        clearstatcache(true, $variant);

        $second = image_picture($this->fixtureDirectory.'/photo.jpg');
        $this->assertNotSame($webp, array_values(array_filter($second['sources'], static fn (array $s): bool => $s['type'] === 'image/webp'))[0]['srcset']);
    }

    public function test_homepage_uses_self_hosted_fonts_without_a_google_fonts_request(): void
    {
        $response = $this->get('/')->assertOk();
        $html = $response->getContent();
        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('fonts.gstatic.com', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $csp);
        $this->assertStringNotContainsString('fonts.gstatic.com', $csp);
        $this->assertStringContainsString('fonts/fonts.css?v=', $html);
        $this->assertMatchesRegularExpression('#rel="preload" href="[^"]*fonts/be-vietnam-pro-400-vietnamese\.woff2" as="font" type="font/woff2" crossorigin#', $html);
    }

    public function test_font_css_declares_swap_and_every_file_exists_as_woff2(): void
    {
        $css = (string) file_get_contents(public_path('fonts/fonts.css'));

        $this->assertStringContainsString('font-display: swap', $css);
        $this->assertStringContainsString("font-family: 'Be Vietnam Pro'", $css);
        $this->assertStringContainsString("font-family: 'Montserrat'", $css);

        preg_match_all("/url\('([^']+)'\)/", $css, $matches);
        $this->assertNotEmpty($matches[1]);

        foreach (array_unique($matches[1]) as $file) {
            $path = public_path('fonts/'.$file);
            $this->assertFileExists($path, $file.' is missing');
            $this->assertSame('wOF2', substr((string) file_get_contents($path), 0, 4), $file.' is not WOFF2');
        }
    }

    public function test_homepage_hero_is_eager_and_cards_are_lazy_with_async_decoding(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<img[^>]*class="hero-slide-media"[^>]*>/i', $html, $hero), 'Hero image not found');
        $this->assertStringContainsString('loading="eager"', $hero[0]);
        $this->assertStringContainsString('fetchpriority="high"', $hero[0]);
        $this->assertStringNotContainsString('loading="lazy"', $hero[0]);

        $this->assertMatchesRegularExpression('/<img[^>]*>/i', $html);
        $lazy = preg_match_all('/<img[^>]*loading="lazy"[^>]*>/i', $html, $lazyTags);
        $this->assertGreaterThan(0, $lazy, 'No lazy card images rendered');
        foreach ($lazyTags[0] as $tag) {
            $this->assertStringContainsString('decoding="async"', $tag);
        }
    }

    public function test_rendered_local_image_urls_point_at_real_files(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $urls = [];
        if (preg_match_all('/<img\s[^>]*src="([^"]+)"/i', $html, $matches)) {
            $urls = array_merge($urls, $matches[1]);
        }
        if (preg_match_all('/<source\s[^>]*srcset="([^"]+)"/i', $html, $matches)) {
            foreach ($matches[1] as $srcset) {
                foreach (explode(',', $srcset) as $candidate) {
                    $urls[] = trim(explode(' ', trim($candidate))[0]);
                }
            }
        }

        $checked = 0;
        foreach (array_unique($urls) as $url) {
            $path = parse_url($url, PHP_URL_PATH);
            if (! is_string($path) || $path === '') {
                continue;
            }

            $host = parse_url($url, PHP_URL_HOST);
            if (is_string($host) && ! in_array(strtolower($host), ['localhost', '127.0.0.1', 'company59.vn', 'www.company59.vn'], true)) {
                continue;
            }

            $relative = ltrim($path, '/');
            if ($relative === '') {
                continue;
            }

            $this->assertFileExists(public_path($relative), 'Rendered image URL is broken: '.$url);
            $checked++;
        }

        $this->assertGreaterThan(0, $checked, 'No local images were checked.');
    }

    public function test_htaccess_caches_avif_and_woff2_as_immutable_assets(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('ExpiresByType image/avif "access plus 1 year"', $htaccess);
        $this->assertStringContainsString('AddType image/avif .avif', $htaccess);
        $this->assertStringContainsString('AddType font/woff2 .woff2', $htaccess);
        $this->assertStringContainsString('webp|avif', $htaccess);
        $this->assertStringContainsString('woff2', $htaccess);
        $this->assertStringContainsString('max-age=31536000, public, immutable', $htaccess);
    }

    public function test_views_do_not_render_empty_image_src_attributes(): void
    {
        $offenders = [];
        $views = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($views as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            if (preg_match('/<img\b[^>]*\bsrc\s*=\s*""/i', $contents)) {
                $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Empty img src triggers a request for the current page: '.implode(', ', $offenders));
        $this->assertStringNotContainsString('src=""', $this->get('/')->assertOk()->getContent());
    }

    private function makeFixture(string $name, int $width, int $height): string
    {
        $directory = public_path($this->fixtureDirectory);
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $path = $directory.'/'.$name;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 30, 80, 140));
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return $path;
    }

    private function makeStorageFixture(string $name, int $width, int $height): string
    {
        $directory = Storage::disk('public')->path($this->storageFixtureDirectory);
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $path = $directory.'/'.$name;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 30, 80, 140));
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return $path;
    }

    private function generateFixtures(string $name, string $widths, string $formats): void
    {
        $this->artisan('images:variants', [
            '--path' => $this->fixtureDirectory.'/'.$name,
            '--width' => $widths,
            '--format' => $formats,
            '--force' => true,
        ])->assertExitCode(0);
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        foreach (glob($directory.'/*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        @rmdir($directory);
    }
}
