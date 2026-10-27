<?php

namespace App\Console\Commands;

use App\Services\Images\ImageVariantService;
use App\Services\PathContainment;
use Illuminate\Console\Command;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * B-15: generate WebP/AVIF/JPEG siblings for hero, project, news and media
 * images. On demand by design: no upload hook, no queue worker and no bulk
 * database rewrite. Safe to run repeatedly; existing current files are skipped.
 */
class GenerateImageVariantsCommand extends Command
{
    protected $signature = 'images:variants
        {--path=* : Public-relative image file or directory (repeatable or comma-separated)}
        {--group=* : Configured group: hero, pictures, uploads}
        {--width=* : Widths in CSS pixels (default from config/images.php)}
        {--format=* : Formats to write: avif, webp, jpeg}
        {--force : Re-encode even when the variant is newer than its source}
        {--dry-run : Report planned work without writing files}
        {--limit=0 : Maximum number of source images to process (0 = no limit)}';

    protected $description = 'Generate on-demand WebP/AVIF/JPEG responsive variants for local images';

    public function handle(ImageVariantService $images): int
    {
        $paths = $this->splitOption((array) $this->option('path'));
        $groups = $this->splitOption((array) $this->option('group'));
        $widths = array_map('intval', $this->splitOption((array) $this->option('width')));
        $formats = $this->splitOption((array) $this->option('format'));

        if ($paths === [] && $groups === []) {
            $groups = ['hero'];
        }

        $directories = [];
        $files = [];

        foreach ($groups as $group) {
            $configured = (array) config('images.groups.'.$group, []);
            if ($configured === []) {
                $this->error('Unknown image group: '.$group);
                $this->line('Known groups: '.implode(', ', array_keys((array) config('images.groups', []))));

                return self::FAILURE;
            }

            foreach ($configured as $directory) {
                $directories[] = (string) $directory;
            }
        }

        foreach ($paths as $path) {
            $path = $this->normalizePath($path);
            if ($path === null) {
                $this->warn('Skipped path outside public/: '.$path);

                continue;
            }

            if (is_dir(public_path($path))) {
                $directories[] = $path;
            } elseif (is_file(public_path($path))) {
                $files[] = $path;
            } else {
                $this->warn('Path not found under public/: '.$path);
            }
        }

        foreach (array_unique($directories) as $directory) {
            if (! PathContainment::isSafeRelative($directory) || ! is_dir(public_path($directory))) {
                $this->warn('Skipped unsafe or missing directory: '.$directory);

                continue;
            }

            foreach ($this->filesIn($directory) as $file) {
                $files[] = $file;
            }
        }

        $files = array_values(array_unique($files));
        sort($files);

        $limit = max(0, (int) $this->option('limit'));
        if ($limit > 0) {
            $files = array_slice($files, 0, $limit);
        }

        if ($files === []) {
            $this->warn('No source images found. Nothing to do.');

            return self::SUCCESS;
        }

        if ($formats !== []) {
            $unsupported = array_values(array_diff($formats, array_filter($formats, static fn (string $format): bool => $images->supports($format))));
            if ($unsupported !== []) {
                $this->warn('Encoder unavailable for: '.implode(', ', $unsupported));
            }
        }

        $this->info(sprintf(
            '%s %d image(s)%s',
            $this->option('dry-run') ? 'Planning variants for' : 'Generating variants for',
            count($files),
            $this->option('dry-run') ? ' (dry run)' : ''
        ));

        $totals = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'planned' => 0, 'failed' => 0];
        $failures = 0;
        $createdBytes = 0;

        foreach ($files as $file) {
            $result = $images->generate(
                $file,
                $widths === [] ? null : $widths,
                $formats === [] ? null : $formats,
                (bool) $this->option('force'),
                (bool) $this->option('dry-run')
            );

            if ($result['source'] === null) {
                $this->warn($file.': '.$result['error']);
                $failures++;

                continue;
            }

            $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'planned' => 0, 'failed' => 0];
            foreach ($result['records'] as $record) {
                $counts[$record['status']] = ($counts[$record['status']] ?? 0) + 1;
                if ($record['status'] === 'created' && isset($record['bytes'])) {
                    $createdBytes += (int) $record['bytes'];
                }
            }

            foreach ($counts as $key => $count) {
                $totals[$key] += $count;
            }

            if (! $result['ok']) {
                $failures++;
            }

            $this->line(sprintf(
                '%s → %d created, %d updated, %d skipped, %d planned, %d failed',
                $result['source'],
                $counts['created'],
                $counts['updated'],
                $counts['skipped'],
                $counts['planned'],
                $counts['failed']
            ));

            foreach ($result['records'] as $record) {
                if ($record['status'] === 'failed') {
                    $this->error('  '.$record['path'].': '.($record['error'] ?? 'failed'));
                }
            }
        }

        $this->info(sprintf(
            'Done: %d created, %d updated, %d skipped, %d planned, %d failed%s',
            $totals['created'],
            $totals['updated'],
            $totals['skipped'],
            $totals['planned'],
            $totals['failed'],
            $createdBytes > 0 ? sprintf(', %.1f KB written', $createdBytes / 1024) : ''
        ));

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return string[]
     */
    private function filesIn(string $directory): array
    {
        $root = public_path($directory);
        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'], true)) {
                continue;
            }

            $basename = $file->getFilename();
            if (preg_match('/-\d+\.(?:avif|webp|jpe?g)$/i', $basename) || str_contains($basename, '.tmp-')) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(public_path()) + 1));
            if (! PathContainment::isSafeRelative($relative)) {
                continue;
            }

            $files[] = $relative;
        }

        return $files;
    }

    /**
     * @param  string[]  $values
     * @return string[]
     */
    private function splitOption(array $values): array
    {
        $split = [];
        foreach ($values as $value) {
            foreach (explode(',', (string) $value) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $split[] = $part;
                }
            }
        }

        return array_values(array_unique($split));
    }

    private function normalizePath(string $path): ?string
    {
        $path = trim(str_replace('\\', '/', $path));
        if ($path === '') {
            return null;
        }

        $public = str_replace('\\', '/', public_path());
        if (str_starts_with($path, $public.'/')) {
            $path = substr($path, strlen($public) + 1);
        }

        $path = ltrim($path, '/');
        if ($path === '' || ! PathContainment::isSafeRelative($path)) {
            return null;
        }

        return $path;
    }
}
