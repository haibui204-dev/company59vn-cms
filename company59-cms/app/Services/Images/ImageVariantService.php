<?php

namespace App\Services\Images;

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
 *
 * Options, source resolution and variant path handling are split into
 * ImageVariantOptions, ImageSourceResolver and ImageVariantPath; the public
 * API of this service is unchanged.
 */
class ImageVariantService
{
    private ImageVariantOptions $options;

    private ImageSourceResolver $resolver;

    private ImageVariantPath $paths;

    public function __construct()
    {
        $this->options = new ImageVariantOptions();
        $this->resolver = new ImageSourceResolver();
        $this->paths = new ImageVariantPath();
    }

    /**
     * @return int[]
     */
    public function widths(): array
    {
        return $this->options->widths();
    }

    /**
     * @return string[]
     */
    public function formats(): array
    {
        return $this->options->formats();
    }

    public function supports(string $format): bool
    {
        return $this->options->supports($format);
    }

    /**
     * Resolve a database/asset path to a real image under public/.
     *
     * @return array{relative: string, full: string, origin: ?string, width: int, height: int, mime: string}|null
     */
    public function resolve(string $path): ?array
    {
        return $this->resolver->resolve($path);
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
            ? $this->options->normalizeWidths($widths)
            : null;

        // Absolute legacy URLs may point at a different host (for example the
        // live company59.vn while running on staging). Variant files exist only
        // on the host that generated/deployed them, so emitting <source> for a
        // foreign origin can break <picture> (soft-404 HTML). Keep the absolute
        // <img> fallback and only add variants for the current origin.
        $emitSources = $resolved['origin'] === null
            || $this->resolver->originMatchesCurrentHost($resolved['origin']);

        $sources = [];
        if ($emitSources) {
            foreach ($this->options->normalizeFormats($formats ?? $this->formats()) as $format) {
                if (! $this->supports($format)) {
                    continue;
                }

                $extension = $this->options->extension($format);
                $candidates = [];
                foreach ($this->paths->widths($resolved['relative'], $extension) as $width) {
                    if ($allowed !== null && ! in_array($width, $allowed, true)) {
                        continue;
                    }

                    $relative = $this->variantRelative($resolved['relative'], $width, $format);
                    $full = public_path($relative);
                    if (! is_file($full)) {
                        continue;
                    }

                    $url = $this->paths->url($resolved, $relative);
                    $candidates[] = $url.' '.$width.'w';
                }

                if ($candidates !== []) {
                    $sources[] = [
                        'type' => $this->options->mime($format),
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

        $requestedWidths = $this->options->normalizeWidths($widths ?? $this->widths());
        $requestedFormats = $this->options->normalizeFormats($formats ?? $this->formats());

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
        return $this->paths->relative($sourceRelative, $width, $format);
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
