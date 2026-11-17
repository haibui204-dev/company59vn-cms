<?php

namespace Database\Seeders;

use App\Services\SlugService;
use Database\Seeders\Concerns\GuardsDemoContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Imports the owner-synced production snapshot written by
 * `c59:ingest-upstream --write`.
 *
 * A fresh local database should show the real company content instead of demo
 * rows, so the baseline seeding path imports
 * storage/migration/company59/normalized/production_sync/{news,projects}.json
 * when the snapshot exists and does nothing when it does not.
 *
 * The snapshot is real content, but it is not an OD-14 approved production
 * baseline, so it stays gated to local/testing like every unverified seeder.
 */
class ProductionSyncContentSeeder extends Seeder
{
    use GuardsDemoContent;

    private const DIRECTORY = 'migration/company59/normalized/production_sync';

    public function run(): void
    {
        $this->guardDemoContent();

        $news = $this->readJson('news.json');
        $projects = $this->readJson('projects.json');

        if ($news === [] && $projects === []) {
            $this->command?->getOutput()->writeln(
                '  production_sync snapshot not found; no real content imported.'
            );

            return;
        }

        DB::transaction(function () use ($news, $projects): void {
            foreach ($news as $record) {
                $this->importNews($record);
            }

            foreach ($projects as $record) {
                if (($record['project_type'] ?? 'construction') === 'investment') {
                    $this->importInvestment($record);
                } else {
                    $this->importProject($record);
                }
            }
        });
    }

    private function importNews(array $record): void
    {
        $sourceKey = trim((string) ($record['migration_source_key'] ?? ''));

        if ($sourceKey === '') {
            return;
        }

        $now = now();
        $existingId = DB::table('news')->where('migration_source_key', $sourceKey)->value('news_id');
        $image = $this->nullIfBlank($record['featured_image'] ?? null);

        $values = [
            'category_id' => (int) ($record['category_id'] ?? 0),
            'image' => $image,
            'image_og' => $image,
            'tinhot' => $this->flag($record['is_hot'] ?? false),
            'sort_order' => (int) ($record['sort_order'] ?? 0),
            'status' => $this->flag($record['is_active'] ?? true),
            'slug' => SlugService::uniqueSlug(
                SlugService::NEWS,
                $this->slugBase($record),
                $existingId
            ),
            'updated_at' => $now,
        ];

        if ($existingId === null) {
            $values['created_at'] = $this->dateTimeOrNow($record['published_at'] ?? null);
            $values['migration_source_key'] = $sourceKey;
            $id = (int) DB::table('news')->insertGetId($values);
        } else {
            $id = (int) $existingId;
            DB::table('news')->where('news_id', $id)->update($values);
        }

        $this->upsertDescription('news_description', 'news_id', $id, $record, $now);
    }

    private function importProject(array $record): void
    {
        $sourceKey = trim((string) ($record['migration_source_key'] ?? ''));

        if ($sourceKey === '') {
            return;
        }

        $now = now();
        $existingId = DB::table('congtrinhxaydung')->where('migration_source_key', $sourceKey)->value('congtrinhxaydung_id');
        $image = $this->nullIfBlank($record['featured_image'] ?? null);

        $values = [
            'category_id' => (int) ($record['category_id'] ?? 0),
            'image' => $image,
            'image_og' => $image,
            'investor' => $this->nullIfBlank($record['investor'] ?? null),
            'location' => $this->nullIfBlank($record['location'] ?? null),
            'scale' => $this->nullIfBlank($record['scale'] ?? null),
            'execution_time' => $this->nullIfBlank($record['execution_time'] ?? null),
            'role' => null,
            'noibat' => $this->flag($record['is_featured'] ?? false),
            'sort_order' => (int) ($record['sort_order'] ?? 0),
            'status' => $this->flag($record['is_active'] ?? true),
            'slug' => SlugService::uniqueSlug(
                SlugService::PROJECT,
                $this->slugBase($record),
                $existingId
            ),
            'updated_at' => $now,
        ];

        if ($existingId === null) {
            $values['created_at'] = $now;
            $values['migration_source_key'] = $sourceKey;
            $id = (int) DB::table('congtrinhxaydung')->insertGetId($values);
        } else {
            $id = (int) $existingId;
            DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', $id)->update($values);
        }

        $this->upsertDescription('congtrinhxaydung_description', 'congtrinhxaydung_id', $id, $record, $now);
        $this->mergeGallery(
            'congtrinhxaydung_image',
            'congtrinhxaydung_id',
            $id,
            (array) ($record['gallery_images'] ?? []),
            (string) ($record['title_vi'] ?? '')
        );
    }

    private function importInvestment(array $record): void
    {
        $sourceKey = trim((string) ($record['migration_source_key'] ?? ''));

        if ($sourceKey === '') {
            return;
        }

        $now = now();
        $existingId = DB::table('duandautu')->where('migration_source_key', $sourceKey)->value('duandautu_id');
        $image = $this->nullIfBlank($record['featured_image'] ?? null);

        $values = [
            'category_id' => 0,
            'image' => $image,
            'image_og' => $image,
            'total_capital' => $this->nullIfBlank($record['total_capital'] ?? null),
            'location' => $this->nullIfBlank($record['location'] ?? null),
            'land_area' => $this->nullIfBlank($record['land_area'] ?? null),
            'project_status' => null,
            'sort_order' => (int) ($record['sort_order'] ?? 0),
            'status' => $this->flag($record['is_active'] ?? true),
            'slug' => SlugService::uniqueSlug(
                SlugService::INVESTMENT,
                $this->slugBase($record),
                $existingId
            ),
            'updated_at' => $now,
        ];

        if ($existingId === null) {
            $values['created_at'] = $now;
            $values['migration_source_key'] = $sourceKey;
            $id = (int) DB::table('duandautu')->insertGetId($values);
        } else {
            $id = (int) $existingId;
            DB::table('duandautu')->where('duandautu_id', $id)->update($values);
        }

        $this->upsertDescription('duandautu_description', 'duandautu_id', $id, $record, $now);
        $this->mergeGallery(
            'duandautu_image',
            'duandautu_id',
            $id,
            (array) ($record['gallery_images'] ?? []),
            null
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readJson(string $file): array
    {
        $directory = (string) (config('app.production_sync_path') ?: storage_path(self::DIRECTORY));
        $path = rtrim($directory, '/\\') . '/' . $file;

        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    }

    private function upsertDescription(string $table, string $key, int $id, array $record, mixed $now): void
    {
        $title = (string) ($record['title_vi'] ?? '');
        $summary = (string) ($record['summary'] ?? '');
        $payload = [
            'name' => $title,
            'intro' => $summary,
            'description' => (string) ($record['content_html'] ?? ''),
            'meta_title' => Str::limit($title, 255, ''),
            'meta_description' => Str::limit($summary, 160, ''),
            'updated_at' => $now,
        ];

        foreach ([1, 2] as $languageId) {
            DB::table($table)->updateOrInsert(
                [$key => $id, 'language_id' => $languageId],
                $payload + ['created_at' => $now]
            );
        }
    }

    /**
     * Reseed a gallery without losing local rows: keep every existing row and
     * append only snapshot images that are not there yet, continuing the sort
     * order after the current maximum. A new record has no rows, so the
     * snapshot is written as-is.
     *
     * @param  array<int, mixed>  $images
     */
    private function mergeGallery(string $table, string $key, int $id, array $images, ?string $caption): void
    {
        $existing = DB::table($table)
            ->where($key, $id)
            ->orderBy('image_sort_order')
            ->get(['image', 'image_sort_order']);

        $known = $existing->pluck('image')->all();
        $sortOrder = (int) $existing->max('image_sort_order');

        foreach (array_values($images) as $image) {
            $image = $this->nullIfBlank($image);

            if ($image === null || in_array($image, $known, true)) {
                continue;
            }

            $row = [
                $key => $id,
                'image' => $image,
                'image_sort_order' => ++$sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($caption !== null) {
                $row['caption'] = Str::limit($caption, 255, '');
            }

            DB::table($table)->insert($row);
            $known[] = $image;
        }
    }

    private function slugBase(array $record): string
    {
        $slug = trim((string) ($record['slug'] ?? ''));

        return $slug !== '' ? $slug : Str::slug((string) ($record['title_vi'] ?? ''));
    }

    private function flag(mixed $value): int
    {
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
        }

        return $value ? 1 : 0;
    }

    private function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function dateTimeOrNow(mixed $value): mixed
    {
        $value = trim((string) $value);

        return $value === '' ? now() : $value;
    }
}
