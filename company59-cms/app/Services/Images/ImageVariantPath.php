<?php

namespace App\Services\Images;

/**
 * B-15: variant file naming, discovery and versioned URLs.
 *
 * Variants are siblings of the source file:
 *   pictures/news/hero.jpg
 *   pictures/news/hero-480.webp
 *   pictures/news/hero-768.avif
 *   pictures/news/hero-1280.jpg
 */
class ImageVariantPath
{
    /** @var array<string, string[]> */
    private array $directoryEntries = [];

    public function relative(string $sourceRelative, int $width, string $format): string
    {
        $sourceRelative = str_replace('\\', '/', $sourceRelative);
        $directory = dirname($sourceRelative);
        $base = pathinfo($sourceRelative, PATHINFO_FILENAME);
        $extension = ImageVariantOptions::FORMAT_EXTENSIONS[$format] ?? 'bin';
        $prefix = $directory === '.' ? '' : $directory.'/';

        return $prefix.$base.'-'.$width.'.'.$extension;
    }

    /**
     * Discover every generated width for a base name, including variants made
     * by a custom --width run. Directory listings are cached per request.
     *
     * @return int[]
     */
    public function widths(string $sourceRelative, string $extension): array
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
    public function url(array $resolved, string $variantRelative): string
    {
        if ($resolved['origin'] !== null) {
            $url = $resolved['origin'].'/'.str_replace(' ', '%20', ltrim($variantRelative, '/'));
        } else {
            $url = asset($variantRelative);
        }

        $mtime = @filemtime(public_path($variantRelative));

        return $mtime ? $url.(str_contains($url, '?') ? '&' : '?').'v='.$mtime : $url;
    }
}
