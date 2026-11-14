<?php

namespace App\Services\Images;

/**
 * B-15: configured widths, formats and encoder capabilities.
 *
 * Extracted from ImageVariantService so the service keeps the public API while
 * option parsing and format metadata live in one place.
 */
class ImageVariantOptions
{
    public const SOURCE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    public const FORMAT_EXTENSIONS = [
        'avif' => 'avif',
        'webp' => 'webp',
        'jpeg' => 'jpg',
    ];

    public const MIME_TYPES = [
        'avif' => 'image/avif',
        'webp' => 'image/webp',
        'jpeg' => 'image/jpeg',
    ];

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
     * @return int[]
     */
    public function normalizeWidths(array $widths): array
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
    public function normalizeFormats(array $formats): array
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

    public function extension(string $format): string
    {
        return self::FORMAT_EXTENSIONS[$format] ?? 'bin';
    }

    public function mime(string $format): string
    {
        return self::MIME_TYPES[$format] ?? '';
    }
}
