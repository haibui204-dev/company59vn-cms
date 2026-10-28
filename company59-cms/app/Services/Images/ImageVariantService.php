<?php

namespace App\Services\Images;

use App\Services\PathContainment;
use App\Support\AssetVersion;
use Throwable;

/**
 * B-15: on-demand responsive image variants.
 *
 * Variants are siblings of the source file:
 *   pictures/news/hero.jpg
 *   pictures/news/hero-480.webp
 *   pictures/news/hero-768.avif
 *   pictures/news/hero-1280.jpg
 *
 * Nothing in the database is rewritten. Templates ask for a picture envelope;
 * when no variant exists the caller renders the original <img> exactly as
 * before, so a missing derivative can never break a page.
 */
class ImageVariantService
{
    private const SOURCE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    private const FORMAT_EXTENSIONS = [
        'avif' => 'avif',
        'webp' => 'webp',
        'jpeg' => 'jpg',
    ];

    private const MIME_TYPES = [
        'avif' => 'image/avif',
        'webp' => 'image/webp',
        'jpeg' => 'image/jpeg',
    ];

    /** @var array<string, array<string, mixed>|null> */
    private array $resolved = [];

    /** @var array<string, string[]> */
    private array $directoryEntries = [];

    /**
     * @return int[]
     */
    public function widths(): array
    {
        return $this->normalizeWidths((array) config('images.widths', [480, 768, 1280]));
    }

    /**
     * @return string[]
     */
    public function formats(): array
    {
        return $this->normalizeFormats((array) config('images.formats', ['avif', 'webp', 'jpeg']));
    }

    public function supports(string $format): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        return match ($format) {
            'avif' => function_exists('imageavif'),
            'webp' => function_exists('imagewebp'),
            'jpeg' => function_exists('imagejpeg'),
            default => false,
        };
    }

    /**
     * Resolve a database/asset path to a real image under public/.
     *
     * @return array{relative: string, full: string, origin: ?string, width: int, height: int, mime: string}|null
     */
    public function resolve(string $path): ?array
    {
        $path = trim($path);
        if ($path === '') {
            return null;
        }

        $cacheKey = $path;
        if (array_key_exists($cacheKey, $this->resolved)) {
            return $this->resolved[$cacheKey];
        }

        $origin = null;
        $relative = null;

        if (preg_match('#^https?://#i', $path)) {
            $parts = parse_url($path);
            $host = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
            if ($host === '' || ! in_array($host, $this->localHosts(), true)) {
                return $this->resolved[$cacheKey] = null;
            }

            $relative = ltrim((string) ($parts['path'] ?? ''), '/');
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            $origin = $scheme.'://'.$host;
            if (isset($parts['port'])) {
                $origin .= ':'.(int) $parts['port'];
            }
        } else {
            $relative = ltrim((string) parse_url($path, PHP_URL_PATH), '/');
        }

        if ($relative === null || $relative === '') {
            return $this->resolved[$cacheKey] = null;
        }

        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        if (! in_array($extension, self::SOURCE_EXTENSIONS, true)) {
            return $this->resolved[$cacheKey] = null;
        }

        $full = PathContainment::publicPath($relative, $this->allowedPrefixes());
        if ($full === null || ! is_file($full)) {
            return $this->resolved[$cacheKey] = null;
        }

        $size = @filesize($full);
        if ($size === false || $size > (int) config('images.max_source_bytes', 26_214_400)) {
            return $this->resolved[$cacheKey] = null;
        }

        $info = @getimagesize($full);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return $this->resolved[$cacheKey] = null;
        }

        if (((int) $info[0] * (int) $info[1]) > (int) config('images.max_source_pixels', 40_000_000)) {
            return $this->resolved[$cacheKey] = null;
        }

        return $this->resolved[$cacheKey] = [
            'relative' => str_replace('\\', '/', $relative),
            'full' => $full,
            'origin' => $origin,
            'width' => (int) $info[0],
            'height' => (int) $info[1],
            'mime' => (string) ($info['mime'] ?? ''),
        ];
    }

    /**
     * Display URL for an <img> fallback. Absolute local URLs are preserved so a
     * legacy https://company59.vn/... value keeps the host it already used.
     */
    public function displayUrl(string $path): ?string
    {
        $resolved = $this->resolve($path);
        if ($resolved === null) {
            return null;
        }

        if ($resolved['origin'] !== null) {
            return trim($path);
        }

        return AssetVersion::url($resolved['relative']);
    }

    /**
     * Build <picture> sources for an image, without writing anything.
     *
     * @param  int[]|null  $widths  Reserved for callers that want to restrict candidates.
     * @param  string[]|null  $formats
     * @return array{fallback: string, sources: array<int, array{type: string, srcset: string}>, width: ?int, height: ?int}
     */
    public function picture(string $path, ?array $widths = null, ?array $formats = null): array
    {
        $path = trim($path);
        $resolved = $this->resolve($path);

        if ($resolved === null) {
            return [
                'fallback' => $path === '' ? '' : (preg_match('#^https?://#i', $path) ? $path : AssetVersion::url($path)),
                'sources' => [],
                'width' => null,
                'height' => null,
            ];
        }

        $fallback = $resolved['origin'] !== null
            ? $path
            : AssetVersion::url($resolved['relative']);

        $allowed = $widths !== null
            ? $this->normalizeWidths($widths)
            : null;

        // Absolute legacy URLs may point at a different host (for example the
        // live company59.vn while running on staging). Variant files exist only
        // on the host that generated/deployed them, so emitting <source> for a
        // foreign origin can break <picture> (soft-404 HTML). Keep the absolute
        // <img> fallback and only add variants for the current origin.
        $emitSources = $resolved['origin'] === null
            || $this->originMatchesCurrentHost($resolved['origin']);

        $sources = [];
        if ($emitSources) {
            foreach ($this->normalizeFormats($formats ?? $this->formats()) as $format) {
                if (! $this->supports($format)) {
                    continue;
                }

                $extension = self::FORMAT_EXTENSIONS[$format];
                $candidates = [];
                foreach ($this->variantWidths($resolved['relative'], $extension) as $width) {
                    if ($allowed !== null && ! in_array($width, $allowed, true)) {
                        continue;
                    }

                    $relative = $this->variantRelative($resolved['relative'], $width, $format);
                    $full = public_path($relative);
                    if (! is_file($full)) {
                        continue;
                    }

                    $url = $this->variantUrl($resolved, $relative);
                    $candidates[] = $url.' '.$width.'w';
                }

                if ($candidates !== []) {
                    $sources[] = [
                        'type' => self::MIME_TYPES[$format],
                        'srcset' => implode(', ', $candidates),
                    ];
                }
            }
        }

        return [
            'fallback' => $fallback,
            'sources' => $sources,
            'width' => $resolved['width'],
            'height' => $resolved['height'],
        ];
    }

    /**
     * Generate variants for one image.
     *
     * @param  int[]|null  $widths
     * @param  string[]|null  $formats
     * @return array{ok: bool, source: ?string, error: ?string, records: array<int, array<string, mixed>>, unsupported: string[]}
     */
    public function generate(string $path, ?array $widths = null, ?array $formats = null, bool $force = false, bool $dryRun = false): array
    {
        $resolved = $this->resolve($path);
        if ($resolved === null) {
            return [
                'ok' => false,
                'source' => null,
                'error' => 'not a local media image (missing, unsafe or unsupported)',
                'records' => [],
                'unsupported' => [],
            ];
        }

        $requestedWidths = $this->normalizeWidths($widths ?? $this->widths());
        $requestedFormats = $this->normalizeFormats($formats ?? $this->formats());

        $maxWidth = min($resolved['width'], (int) config('images.max_width', 1920));
        $targets = array_values(array_filter($requestedWidths, static fn (int $w): bool => $w >= 16 && $w <= $maxWidth));
        if ($targets === []) {
            $targets = [$maxWidth];
        }
        sort($targets);

        $supported = [];
        $unsupported = [];
        foreach ($requestedFormats as $format) {
            if ($this->supports($format)) {
                $supported[] = $format;
            } else {
                $unsupported[] = $format;
            }
        }

        $records = [];
        $sourceMtime = @filemtime($resolved['full']) ?: 0;
        $pending = [];

        foreach ($targets as $width) {
            foreach ($supported as $format) {
                $relative = $this->variantRelative($resolved['relative'], $width, $format);
                $full = public_path($relative);
                $exists = is_file($full);
                $current = $exists && (@filemtime($full) ?: 0) >= $sourceMtime;

                if ($current && ! $force) {
                    $records[] = [
                        'path' => $relative,
                        'format' => $format,
                        'width' => $width,
                        'status' => 'skipped',
                        'bytes' => @filesize($full) ?: null,
                    ];
                    continue;
                }

                $status = $dryRun ? 'planned' : ($exists ? 'updated' : 'created');
                $records[] = [
                    'path' => $relative,
                    'format' => $format,
                    'width' => $width,
                    'status' => $status,
                    'bytes' => null,
                ];
                $pending[$width][] = [
                    'format' => $format,
                    'relative' => $relative,
                    'full' => $full,
                    'status' => $status,
                ];
            }
        }

        if ($dryRun || $pending === []) {
            return [
                'ok' => true,
                'source' => $resolved['relative'],
                'error' => null,
                'records' => $records,
                'unsupported' => $unsupported,
            ];
        }

        $source = $this->load($resolved);
        if ($source === null) {
            foreach ($records as &$record) {
                if (in_array($record['status'], ['created', 'updated'], true)) {
                    $record['status'] = 'failed';
                    $record['error'] = 'could not decode source image';
                }
            }
            unset($record);

            return [
                'ok' => false,
                'source' => $resolved['relative'],
                'error' => 'could not decode source image',
                'records' => $records,
                'unsupported' => $unsupported,
            ];
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $quality = (array) config('images.quality', []);

        foreach ($pending as $width => $jobs) {
            $height = max(1, (int) round($sourceHeight * ($width / $sourceWidth)));
            $scaled = @imagescale($source, $width, $height, IMG_BICUBIC);
            if ($scaled === false) {
                $this->markFailed($records, $jobs, 'could not resize image');
                continue;
            }

            if (! imageistruecolor($scaled)) {
                @imagepalettetotruecolor($scaled);
            }
            @imagealphablending($scaled, false);
            @imagesavealpha($scaled, true);

            foreach ($jobs as $job) {
                $format = $job['format'];
                try {
                    $ok = $this->encode($scaled, $job['full'], $format, (int) ($quality[$format] ?? 80));
                } catch (Throwable $e) {
                    $ok = false;
                }

                if (! $ok) {
                    $this->markOneFailed($records, $job['relative'], 'encoder failed');
                    continue;
                }

                $bytes = @filesize($job['full']) ?: null;
                $this->updateRecord($records, $job['relative'], ['status' => $job['status'], 'bytes' => $bytes]);
            }

            imagedestroy($scaled);
        }

        imagedestroy($source);

        // A forced rewrite is reported as "updated" only when the destination
        // already existed; normalise that distinction after a successful write.
        foreach ($records as &$record) {
            if ($record['status'] === 'created' && $record['bytes'] === null) {
                $record['bytes'] = @filesize(public_path($record['path'])) ?: null;
            }
        }
        unset($record);

        $ok = true;
        foreach ($records as $record) {
            if ($record['status'] === 'failed') {
                $ok = false;
            }
        }

        return [
            'ok' => $ok,
            'source' => $resolved['relative'],
            'error' => $ok ? null : 'one or more variants failed',
            'records' => $records,
            'unsupported' => $unsupported,
        ];
    }

    public function variantRelative(string $sourceRelative, int $width, string $format): string
    {
        $sourceRelative = str_replace('\\', '/', $sourceRelative);
        $directory = dirname($sourceRelative);
        $base = pathinfo($sourceRelative, PATHINFO_FILENAME);
        $extension = self::FORMAT_EXTENSIONS[$format] ?? 'bin';
        $prefix = $directory === '.' ? '' : $directory.'/';

        return $prefix.$base.'-'.$width.'.'.$extension;
    }

    /**
     * True when an absolute legacy image origin is the host this application
     * is currently serving from. Only then are its generated variants
     * guaranteed to be deployed alongside the page.
     */
    private function originMatchesCurrentHost(string $origin): bool
    {
        $current = '';

        try {
            if (app()->bound('request')) {
                $current = request()->getSchemeAndHttpHost();
            }
        } catch (\Throwable $e) {
            $current = '';
        }

        if ($current === '') {
            $current = (string) config('app.url');
        }

        $currentHost = strtolower((string) parse_url($current, PHP_URL_HOST));
        $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));

        if ($currentHost === '' || $originHost === '') {
            return false;
        }

        return $originHost === $currentHost
            || $originHost === 'www.'.$currentHost
            || 'www.'.$originHost === $currentHost;
    }

    /**
     * @return string[]
     */
    private function localHosts(): array
    {
        $hosts = array_map(
            static fn ($host): string => strtolower(trim((string) $host)),
            (array) config('images.local_hosts', [])
        );

        return array_values(array_filter($hosts));
    }

    /**
     * @return string[]
     */
    private function allowedPrefixes(): array
    {
        return array_values(array_filter(array_map('strval', (array) config('images.allowed_prefixes', ['images', 'pictures', 'uploads']))));
    }

    /**
     * @return int[]
     */
    private function normalizeWidths(array $widths): array
    {
        $normalized = [];
        foreach ($widths as $width) {
            $width = (int) $width;
            if ($width >= 16 && $width <= 8192) {
                $normalized[] = $width;
            }
        }
        $normalized = array_values(array_unique($normalized));
        sort($normalized);

        return $normalized;
    }

    /**
     * @return string[]
     */
    private function normalizeFormats(array $formats): array
    {
        $normalized = [];
        foreach ($formats as $format) {
            $format = strtolower(trim((string) $format));
            if (isset(self::FORMAT_EXTENSIONS[$format])) {
                $normalized[] = $format;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Discover every generated width for a base name, including variants made
     * by a custom --width run. Directory listings are cached per request.
     *
     * @return int[]
     */
    private function variantWidths(string $sourceRelative, string $extension): array
    {
        $directory = dirname($sourceRelative);
        $directory = $directory === '.' ? '' : $directory;
        $base = pathinfo($sourceRelative, PATHINFO_FILENAME);

        if (! isset($this->directoryEntries[$directory])) {
            $entries = @scandir(public_path($directory === '' ? '.' : $directory));
            $this->directoryEntries[$directory] = is_array($entries) ? $entries : [];
        }

        $widths = [];
        $pattern = '/^'.preg_quote($base, '/').'-(\d+)\.'.preg_quote($extension, '/').'$/';
        foreach ($this->directoryEntries[$directory] as $entry) {
            if (preg_match($pattern, $entry, $matches)) {
                $widths[] = (int) $matches[1];
            }
        }

        $widths = array_values(array_unique($widths));
        sort($widths);

        return $widths;
    }

    /**
     * @param  array{relative: string, full: string, origin: ?string, width: int, height: int, mime: string}  $resolved
     */
    private function variantUrl(array $resolved, string $variantRelative): string
    {
        if ($resolved['origin'] !== null) {
            $url = $resolved['origin'].'/'.str_replace(' ', '%20', ltrim($variantRelative, '/'));
        } else {
            $url = asset($variantRelative);
        }

        $mtime = @filemtime(public_path($variantRelative));

        return $mtime ? $url.(str_contains($url, '?') ? '&' : '?').'v='.$mtime : $url;
    }

    /**
     * @param  array{relative: string, full: string, origin: ?string, width: int, height: int, mime: string}  $resolved
     * @return resource|\GdImage|null
     */
    private function load(array $resolved)
    {
        $data = @file_get_contents($resolved['full']);
        if ($data === false) {
            return null;
        }

        $image = @imagecreatefromstring($data);
        if ($image === false) {
            return null;
        }

        // JPEG orientation metadata from cameras/phones. GD ignores it on read;
        // without this a portrait CMS photo would be served rotated.
        if ($resolved['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($resolved['full']);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $rotated = @imagerotate($image, $angle, 0);
                if ($rotated !== false) {
                    imagedestroy($image);
                    $image = $rotated;
                }
            }
        }

        if (! imageistruecolor($image)) {
            @imagepalettetotruecolor($image);
        }

        return $image;
    }

    /**
     * @param  resource|\GdImage  $image
     */
    private function encode($image, string $destination, string $format, int $quality): bool
    {
        $temporary = $destination.'.tmp-'.bin2hex(random_bytes(4));

        $ok = match ($format) {
            'avif' => function_exists('imageavif') && @imageavif($image, $temporary, $quality),
            'webp' => function_exists('imagewebp') && @imagewebp($image, $temporary, $quality),
            'jpeg' => $this->encodeJpeg($image, $temporary, $quality),
            default => false,
        };

        if (! $ok || ! is_file($temporary) || (@filesize($temporary) ?: 0) === 0) {
            @unlink($temporary);

            return false;
        }

        if (is_file($destination)) {
            @unlink($destination);
        }

        if (! @rename($temporary, $destination)) {
            @unlink($temporary);

            return false;
        }

        @chmod($destination, 0644);

        return true;
    }

    /**
     * @param  resource|\GdImage  $image
     */
    private function encodeJpeg($image, string $destination, int $quality): bool
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            return false;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
        imagealphablending($canvas, true);
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);
        $ok = @imagejpeg($canvas, $destination, $quality);
        imagedestroy($canvas);

        return (bool) $ok;
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @param  array<int, array{format: string, relative: string, full: string}>  $jobs
     */
    private function markFailed(array &$records, array $jobs, string $error): void
    {
        foreach ($jobs as $job) {
            $this->markOneFailed($records, $job['relative'], $error);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     */
    private function markOneFailed(array &$records, string $relative, string $error): void
    {
        foreach ($records as &$record) {
            if ($record['path'] === $relative && in_array($record['status'], ['created', 'updated'], true)) {
                $record['status'] = 'failed';
                $record['error'] = $error;

                return;
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @param  array<string, mixed>  $values
     */
    private function updateRecord(array &$records, string $relative, array $values): void
    {
        foreach ($records as &$record) {
            if ($record['path'] === $relative) {
                $record = array_merge($record, $values);

                return;
            }
        }
    }
}
