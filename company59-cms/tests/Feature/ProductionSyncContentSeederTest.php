<?php

namespace Tests\Feature;

use Database\Seeders\ProductionSyncContentSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Reseeding the production snapshot must never delete or duplicate gallery
 * rows: the snapshot is an additive import over the local database.
 */
class ProductionSyncContentSeederTest extends TestCase
{
    use DatabaseTransactions;

    private const SOURCE_KEY = 'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=990001';

    private string $snapshotDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->snapshotDirectory = storage_path('framework/testing/production_sync_'.uniqid());
        File::ensureDirectoryExists($this->snapshotDirectory);

        config(['app.production_sync_path' => $this->snapshotDirectory]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->snapshotDirectory);

        parent::tearDown();
    }

    public function test_new_project_writes_the_snapshot_gallery_as_is(): void
    {
        $this->writeSnapshot([
            'storage/production_sync/snapshot-a.jpg',
            'storage/production_sync/snapshot-b.jpg',
        ]);

        $this->seed(ProductionSyncContentSeeder::class);

        $id = $this->projectId();

        $this->assertSame(
            ['storage/production_sync/snapshot-a.jpg', 'storage/production_sync/snapshot-b.jpg'],
            $this->galleryImages($id)
        );
        $this->assertSame([1, 2], $this->gallerySortOrders($id));
    }

    public function test_reseed_keeps_extra_gallery_rows_and_appends_only_new_snapshot_images(): void
    {
        $this->writeSnapshot([
            'storage/production_sync/snapshot-a.jpg',
            'storage/production_sync/snapshot-b.jpg',
        ]);

        $this->seed(ProductionSyncContentSeeder::class);

        $id = $this->projectId();

        $this->assertSame(
            ['storage/production_sync/snapshot-a.jpg', 'storage/production_sync/snapshot-b.jpg'],
            $this->galleryImages($id)
        );

        // A locally added image (not present in the snapshot) must survive the
        // next reseed, caption included.
        DB::table('congtrinhxaydung_image')->insert([
            'congtrinhxaydung_id' => $id,
            'image' => 'storage/production_sync/local-extra.jpg',
            'caption' => 'local extra',
            'image_sort_order' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->writeSnapshot([
            'storage/production_sync/snapshot-a.jpg',
            'storage/production_sync/snapshot-b.jpg',
            'storage/production_sync/snapshot-c.jpg',
        ]);

        $this->seed(ProductionSyncContentSeeder::class);

        // Existing rows are kept, the duplicate snapshot images are not
        // inserted twice, and the new snapshot image continues the sort order.
        $this->assertSame(
            [
                'storage/production_sync/snapshot-a.jpg',
                'storage/production_sync/snapshot-b.jpg',
                'storage/production_sync/local-extra.jpg',
                'storage/production_sync/snapshot-c.jpg',
            ],
            $this->galleryImages($id)
        );
        $this->assertSame([1, 2, 3, 4], $this->gallerySortOrders($id));
        $this->assertSame(
            'local extra',
            DB::table('congtrinhxaydung_image')
                ->where('congtrinhxaydung_id', $id)
                ->where('image', 'storage/production_sync/local-extra.jpg')
                ->value('caption')
        );
    }

    /**
     * @param  list<string>  $galleryImages
     */
    private function writeSnapshot(array $galleryImages): void
    {
        $record = [
            'migration_source_key' => self::SOURCE_KEY,
            'project_type' => 'construction',
            'category_id' => 1,
            'title_vi' => 'Seeder gallery merge',
            'title_en' => 'Seeder gallery merge',
            'slug' => 'seeder-gallery-merge',
            'investor' => null,
            'location' => null,
            'scale' => null,
            'execution_time' => null,
            'total_capital' => null,
            'land_area' => null,
            'featured_image' => 'storage/production_sync/snapshot-cover.jpg',
            'gallery_images' => $galleryImages,
            'summary' => 'Reseed fixture.',
            'content_html' => '<p>Reseed fixture.</p>',
            'is_featured' => false,
            'is_active' => true,
            'sort_order' => 1,
        ];

        File::put(
            $this->snapshotDirectory.'/projects.json',
            json_encode([$record], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    private function projectId(): int
    {
        $id = DB::table('congtrinhxaydung')
            ->where('migration_source_key', self::SOURCE_KEY)
            ->value('congtrinhxaydung_id');

        $this->assertNotNull($id);

        return (int) $id;
    }

    /**
     * @return list<string>
     */
    private function galleryImages(int $id): array
    {
        return DB::table('congtrinhxaydung_image')
            ->where('congtrinhxaydung_id', $id)
            ->orderBy('image_sort_order')
            ->pluck('image')
            ->all();
    }

    /**
     * @return list<int>
     */
    private function gallerySortOrders(int $id): array
    {
        return array_map('intval', DB::table('congtrinhxaydung_image')
            ->where('congtrinhxaydung_id', $id)
            ->orderBy('image_sort_order')
            ->pluck('image_sort_order')
            ->all());
    }
}
