<?php

namespace Tests\Feature;

use App\Console\Commands\IngestUpstreamCompany59Command;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Safety contract for c59:ingest-upstream:
 * demo-only destructive writes, canonical slug 301s, group-scoped JSON writes,
 * SSRF guard and gallery preservation.
 */
class IngestUpstreamCompany59CommandTest extends TestCase
{
    use DatabaseTransactions;

    private const PROJECT_KEY = 'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=18';

    private const CATEGORY_URL = 'https://company59.vn/cong-trinh-xay-dung/cong-trinh-dan-dung.html';

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private const GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    private const JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKp//2Q==';

    /** @var array<string, string> Pages returned by the current upstream fake. */
    private array $upstreamPages = [];

    private string $jsonDirectory;

    private string $reportDirectory;

    /** @var array<string, string|null> */
    private array $fileBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->jsonDirectory = storage_path('migration/company59/normalized/production_sync');
        $this->reportDirectory = storage_path('migration/company59/reports');

        foreach ($this->watchedFiles() as $path) {
            $this->fileBackup[$path] = File::exists($path) ? (string) File::get($path) : null;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->fileBackup as $path => $contents) {
            if ($contents === null) {
                File::delete($path);
            } else {
                File::put($path, $contents);
            }
        }

        parent::tearDown();
    }

    /** @return list<string> */
    private function watchedFiles(): array
    {
        return [
            $this->jsonDirectory.'/projects.json',
            $this->jsonDirectory.'/news.json',
            $this->reportDirectory.'/production_sync_report.json',
            $this->reportDirectory.'/production_sync_media.json',
        ];
    }

    public function test_unkeyed_real_row_is_not_overwritten_or_pruned_by_id(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => null,
            'image' => 'storage/production_sync/real-project-cover.jpg',
            'image_og' => 'storage/production_sync/real-project-cover.jpg',
            'slug' => 'du-an-that',
        ]);

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Du an Upstream moi',
                'cover' => 'https://company59.vn/media/real-row-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([]),
        ]);

        [$exit] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
            '--allow-destructive' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);

        $preserved = DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', 1)->first();

        $this->assertNotNull($preserved);
        $this->assertSame('storage/production_sync/real-project-cover.jpg', $preserved->image);
        $this->assertSame('du-an-that', $preserved->slug);
        $this->assertNull($preserved->migration_source_key);

        $ingested = DB::table('congtrinhxaydung')->where('migration_source_key', self::PROJECT_KEY)->first();

        $this->assertNotNull($ingested);
        $this->assertNotSame(1, (int) $ingested->congtrinhxaydung_id);
    }

    public function test_changed_title_records_301_from_the_old_canonical_slug(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => self::PROJECT_KEY,
            'slug' => 'tieu-de-cu',
            'image' => 'storage/production_sync/title-change-old.jpg',
            'image_og' => 'storage/production_sync/title-change-old.jpg',
        ]);

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Tieu de hoan toan moi',
                'cover' => 'https://company59.vn/media/title-change-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([]),
        ]);

        [$exit] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);

        $newSlug = (string) DB::table('congtrinhxaydung')
            ->where('congtrinhxaydung_id', 1)
            ->value('slug');

        $this->assertNotSame('tieu-de-cu', $newSlug);

        $redirect = DB::table('redirects')
            ->where('source_path', '/cong-trinh/tieu-de-cu')
            ->first();

        $this->assertNotNull($redirect);
        $this->assertSame('/cong-trinh/'.$newSlug, $redirect->target_path);
        $this->assertSame(301, (int) $redirect->status_code);
    }

    public function test_slug_change_leaves_a_preexisting_inactive_redirect_alone(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => self::PROJECT_KEY,
            'slug' => 'inactive-redirect-old',
            'image' => 'storage/production_sync/inactive-redirect-old.jpg',
            'image_og' => 'storage/production_sync/inactive-redirect-old.jpg',
        ]);

        DB::table('redirects')->updateOrInsert(
            ['source_path' => '/cong-trinh/inactive-redirect-old'],
            [
                'target_path' => '/cong-trinh/owner-managed-target',
                'status_code' => 301,
                'is_active' => false,
                'hit_count' => 0,
            ]
        );

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Inactive redirect new title',
                'cover' => 'https://company59.vn/media/inactive-redirect-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([]),
        ]);

        [$exit] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);

        $newSlug = (string) DB::table('congtrinhxaydung')
            ->where('congtrinhxaydung_id', 1)
            ->value('slug');
        $this->assertNotSame('inactive-redirect-old', $newSlug);

        // The owner disabled this redirect on purpose: the ingest must neither
        // reactivate it nor retarget it at the new canonical URL.
        $redirect = DB::table('redirects')
            ->where('source_path', '/cong-trinh/inactive-redirect-old')
            ->first();

        $this->assertNotNull($redirect);
        $this->assertSame(0, (int) $redirect->is_active);
        $this->assertSame('/cong-trinh/owner-managed-target', $redirect->target_path);
    }

    public function test_redirect_write_is_atomic_and_does_not_reactivate_an_owner_disabled_row(): void
    {
        DB::table('redirects')->insert([
            'source_path' => '/cong-trinh/atomic-race-source',
            'target_path' => '/cong-trinh/owner-managed-target',
            'status_code' => 301,
            'is_active' => false,
            'hit_count' => 0,
        ]);

        $connection = DB::connection();
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            // Drive the redirect write directly so the assertion covers the
            // guarded statement, not an upstream fetch.
            $command = new IngestUpstreamCompany59Command;
            (new ReflectionMethod($command, 'recordRedirect'))
                ->invoke($command, '/cong-trinh/atomic-race-source', '/cong-trinh/atomic-race-target');
        } finally {
            $connection->disableQueryLog();
        }

        $statements = array_values(array_filter(
            $connection->getQueryLog(),
            static fn (array $entry): bool => str_contains((string) $entry['query'], 'redirects')
        ));

        $this->assertNotEmpty($statements);

        // An owner-disabled row must make the guarded UPDATE affect zero rows.
        // It must also be the first statement touching redirects: there is no
        // separate is_active read left for a deactivation to race against.
        $this->assertStringStartsWith('update', strtolower((string) $statements[0]['query']));
        $this->assertStringContainsString('is_active', (string) $statements[0]['query']);
        $this->assertContains(true, $statements[0]['bindings'], 'The UPDATE must guard on is_active = true.');

        // Affected rows == 0 for an owner-disabled row: it must neither be
        // retargeted nor reactivated, and no duplicate row may be inserted.
        $redirect = DB::table('redirects')
            ->where('source_path', '/cong-trinh/atomic-race-source')
            ->first();

        $this->assertNotNull($redirect);
        $this->assertSame(0, (int) $redirect->is_active);
        $this->assertSame('/cong-trinh/owner-managed-target', $redirect->target_path);
        $this->assertSame(
            1,
            DB::table('redirects')->where('source_path', '/cong-trinh/atomic-race-source')->count()
        );
    }

    public function test_repeated_slug_changes_collapse_every_redirect_to_one_hop(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => self::PROJECT_KEY,
            'slug' => 'chain-alpha-seed',
            'image' => 'storage/production_sync/chain-alpha.jpg',
            'image_og' => 'storage/production_sync/chain-alpha.jpg',
        ]);

        DB::table('redirects')->updateOrInsert(
            ['source_path' => '/cong-trinh-xay-dung/du-an-cu.html'],
            [
                'target_path' => '/cong-trinh/chain-alpha-seed',
                'status_code' => 301,
                'is_active' => true,
                'hit_count' => 0,
            ]
        );

        // An unrelated legacy 301 (the shape of the "lorem ipsum" rows) must
        // survive every collapse untouched.
        DB::table('redirects')->updateOrInsert(
            ['source_path' => '/tin-tuc/tin-cong-ty/lorem-ipsum-unchanged.html'],
            [
                'target_path' => '/tin-tuc/unchanged-article',
                'status_code' => 301,
                'is_active' => true,
                'hit_count' => 0,
            ]
        );

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Chain beta seed',
                'cover' => 'https://company59.vn/media/chain-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([]),
        ]);

        [$exit] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertSame(
            '/cong-trinh/chain-beta-seed',
            DB::table('redirects')->where('source_path', '/cong-trinh/chain-alpha-seed')->value('target_path')
        );
        $this->assertSame(
            '/cong-trinh/chain-beta-seed',
            DB::table('redirects')->where('source_path', '/cong-trinh-xay-dung/du-an-cu.html')->value('target_path')
        );

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Chain gamma seed',
                'cover' => 'https://company59.vn/media/chain-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([]),
        ]);

        [$exit] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertSame(
            '/cong-trinh/chain-gamma-seed',
            DB::table('redirects')->where('source_path', '/cong-trinh/chain-alpha-seed')->value('target_path')
        );
        $this->assertSame(
            '/cong-trinh/chain-gamma-seed',
            DB::table('redirects')->where('source_path', '/cong-trinh/chain-beta-seed')->value('target_path')
        );
        $this->assertSame(
            '/cong-trinh/chain-gamma-seed',
            DB::table('redirects')->where('source_path', '/cong-trinh-xay-dung/du-an-cu.html')->value('target_path')
        );
        $this->assertSame(
            '/tin-tuc/unchanged-article',
            DB::table('redirects')->where('source_path', '/tin-tuc/tin-cong-ty/lorem-ipsum-unchanged.html')->value('target_path')
        );

        // No row may still point at the superseded intermediate slug.
        $this->assertSame(
            0,
            DB::table('redirects')->where('target_path', '/cong-trinh/chain-beta-seed')->count()
        );

        // A third run with the same title is idempotent: the canonical URL does
        // not gain a redirect to itself.
        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Chain gamma seed',
                'cover' => 'https://company59.vn/media/chain-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([]),
        ]);

        [$exit] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertSame(
            0,
            DB::table('redirects')->where('source_path', '/cong-trinh/chain-gamma-seed')->count()
        );
        $this->assertSame(
            '/cong-trinh/chain-gamma-seed',
            DB::table('redirects')->where('source_path', '/cong-trinh/chain-alpha-seed')->value('target_path')
        );
        $this->assertSame(
            '/cong-trinh/chain-gamma-seed',
            DB::table('redirects')->where('source_path', '/cong-trinh/chain-beta-seed')->value('target_path')
        );
    }

    public function test_only_projects_preserves_news_and_investment_json(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => self::PROJECT_KEY,
            'slug' => 'only-projects-old',
            'image' => 'storage/production_sync/only-projects-old.jpg',
            'image_og' => 'storage/production_sync/only-projects-old.jpg',
        ]);

        $newsBefore = (string) File::get($this->jsonDirectory.'/news.json');
        $investmentsBefore = $this->jsonEntriesByType('investment');

        $this->assertNotEmpty($investmentsBefore);

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Only projects ingest',
                'cover' => 'https://company59.vn/media/only-projects-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([]),
        ]);

        [$exit] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertSame($newsBefore, (string) File::get($this->jsonDirectory.'/news.json'));

        $after = json_decode((string) File::get($this->jsonDirectory.'/projects.json'), true);

        $this->assertIsArray($after);
        $this->assertCount(1, array_filter($after, static fn ($entry): bool => ($entry['project_type'] ?? '') === 'construction'));
        $this->assertCount(count($investmentsBefore), array_filter($after, static fn ($entry): bool => ($entry['project_type'] ?? '') === 'investment'));
    }

    public function test_loopback_cover_url_is_blocked_before_fetch(): void
    {
        $this->assertUnsafeHostBlocked('http://127.0.0.1:8080/secret.jpg');
    }

    public function test_metadata_ip_cover_url_is_blocked_before_fetch(): void
    {
        $this->assertUnsafeHostBlocked('http://169.254.169.254/latest/meta-data/iam.jpg');
    }

    private function assertUnsafeHostBlocked(string $unsafeUrl): void
    {
        $page = $this->projectPage([[
            'title' => 'Unsafe upstream row',
            'cover' => $unsafeUrl,
            'gallery' => 'http://127.0.0.1:8080/gallery',
        ]]);

        $this->fakeUpstream([
            self::CATEGORY_URL => $page,
            'https://company59.vn/cong-trinh-xay-dung/cong-trinh-dang-thi-cong.html' => $page,
            'https://company59.vn/cong-trinh-xay-dung/cong-trinh-ha-tang-co-so.html' => $page,
        ]);

        [$exit, $output] = $this->ingest([
            '--only' => 'projects',
            '--limit' => 2,
        ]);

        $this->assertSame(Command::FAILURE, $exit);
        $this->assertStringContainsString('Blocked URL outside allowlist', $output);

        Http::assertNotSent(static function (Request $request): bool {
            return ! in_array(parse_url($request->url(), PHP_URL_HOST), ['company59.vn', 'www.company59.vn'], true);
        });
        Http::assertSentCount(3);
    }

    public function test_empty_group_fetch_preserves_existing_normalized_json(): void
    {
        $projectsBefore = (string) File::get($this->jsonDirectory.'/projects.json');
        $empty = '<html><body><div class="content-project"></div></body></html>';

        $this->fakeUpstream([
            self::CATEGORY_URL => $empty,
            'https://company59.vn/cong-trinh-xay-dung/cong-trinh-dang-thi-cong.html' => $empty,
            'https://company59.vn/cong-trinh-xay-dung/cong-trinh-ha-tang-co-so.html' => $empty,
        ]);

        [$exit, $output] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::FAILURE, $exit);
        $this->assertStringContainsString('Partial projects fetch', $output);
        $this->assertSame($projectsBefore, (string) File::get($this->jsonDirectory.'/projects.json'));
    }

    public function test_redirect_to_metadata_host_is_not_followed(): void
    {
        Http::preventStrayRequests();
        Http::fake(static function (Request $request) {
            if ($request->url() === self::CATEGORY_URL) {
                return Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']);
            }

            return Http::response('<html><body><div class="content-project"></div></body></html>', 200);
        });

        [$exit, $output] = $this->ingest([
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::FAILURE, $exit);
        $this->assertStringContainsString('HTTP 302', $output);

        Http::assertNotSent(static function (Request $request): bool {
            return ! in_array(parse_url($request->url(), PHP_URL_HOST), ['company59.vn', 'www.company59.vn'], true);
        });
        Http::assertSentCount(5);
    }

    public function test_failed_gallery_fetch_preserves_existing_rows_and_json(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => self::PROJECT_KEY,
            'slug' => 'gallery-preserve',
            'image' => 'storage/production_sync/gallery-preserve-cover.jpg',
            'image_og' => 'storage/production_sync/gallery-preserve-cover.jpg',
        ]);

        DB::table('congtrinhxaydung_image')->where('congtrinhxaydung_id', 1)->delete();
        DB::table('congtrinhxaydung_image')->insert([
            ['congtrinhxaydung_id' => 1, 'image' => 'storage/production_sync/keep-1.jpg', 'caption' => 'keep', 'image_sort_order' => 1],
            ['congtrinhxaydung_id' => 1, 'image' => 'storage/production_sync/keep-2.jpg', 'caption' => 'keep', 'image_sort_order' => 2],
        ]);

        $this->writeProjectsJson([[
            'migration_source_key' => self::PROJECT_KEY,
            'project_type' => 'construction',
            'gallery_images' => ['storage/production_sync/keep-1.jpg', 'storage/production_sync/keep-2.jpg'],
        ]]);

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Gallery preserve',
                'cover' => 'https://company59.vn/media/gallery-preserve-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            // Any page for the gallery popup is a 404 so the gallery fetch fails.
        ]);

        [$exit, $output] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertStringContainsString('Gallery unavailable', $output);

        $images = DB::table('congtrinhxaydung_image')
            ->where('congtrinhxaydung_id', 1)
            ->orderBy('image_sort_order')
            ->pluck('image')
            ->all();

        $this->assertSame(['storage/production_sync/keep-1.jpg', 'storage/production_sync/keep-2.jpg'], $images);

        $written = json_decode((string) File::get($this->jsonDirectory.'/projects.json'), true);
        $entry = collect($written)->firstWhere('migration_source_key', self::PROJECT_KEY);

        $this->assertNotNull($entry);
        $this->assertSame(['storage/production_sync/keep-1.jpg', 'storage/production_sync/keep-2.jpg'], $entry['gallery_images']);
    }

    public function test_failed_cover_marks_group_partial_and_preserves_json(): void
    {
        $projectsBefore = (string) File::get($this->jsonDirectory.'/projects.json');

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([
                [
                    'title' => 'Broken cover row',
                    'cover' => 'https://company59.vn/media/partial-cover-broken.jpg',
                    'gallery' => 'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=81',
                ],
                [
                    'title' => 'Good cover row',
                    'cover' => 'https://company59.vn/media/partial-cover-good.jpg',
                    'gallery' => 'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=82',
                ],
            ]),
            'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=81' => $this->galleryPage([]),
            'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=82' => $this->galleryPage([]),
            'https://company59.vn/media/partial-cover-broken.jpg' => 'not an image',
        ]);

        [$exit, $output] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 2,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertStringContainsString('Partial projects media', $output);
        $this->assertSame($projectsBefore, (string) File::get($this->jsonDirectory.'/projects.json'));

        // The group is incomplete, so even the record whose cover resolved must
        // not be persisted onto a renumbered (wrong) demo row.
        $this->assertNull(
            DB::table('congtrinhxaydung')
                ->where('migration_source_key', 'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=82')
                ->first()
        );
    }

    public function test_all_covers_failed_skips_destructive_prune(): void
    {
        $this->replaceProjectRow(18, [
            'migration_source_key' => null,
            'image' => 'images/hero/hero-civil-landmark.jpg',
            'image_og' => 'images/hero/hero-civil-landmark.jpg',
            'slug' => 'demo-row-18-media',
        ]);

        $projectsBefore = (string) File::get($this->jsonDirectory.'/projects.json');

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Cover always broken',
                'cover' => 'https://company59.vn/media/all-covers-broken.jpg',
                'gallery' => 'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=83',
            ]]),
            'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=83' => $this->galleryPage([]),
            'https://company59.vn/media/all-covers-broken.jpg' => 'not an image',
        ]);

        [$exit, $output] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
            '--allow-destructive' => true,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertStringContainsString('Partial projects media', $output);
        $this->assertSame($projectsBefore, (string) File::get($this->jsonDirectory.'/projects.json'));
        $this->assertNotNull(DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', 18)->first());
    }

    public function test_partial_gallery_merges_localized_images_with_existing_rows(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => self::PROJECT_KEY,
            'slug' => 'gallery-merge-partial',
            'image' => 'storage/production_sync/gallery-merge-old-cover.jpg',
            'image_og' => 'storage/production_sync/gallery-merge-old-cover.jpg',
        ]);

        DB::table('congtrinhxaydung_image')->where('congtrinhxaydung_id', 1)->delete();
        DB::table('congtrinhxaydung_image')->insert([
            ['congtrinhxaydung_id' => 1, 'image' => 'storage/production_sync/merge-keep-1.jpg', 'caption' => 'keep', 'image_sort_order' => 1],
            ['congtrinhxaydung_id' => 1, 'image' => 'storage/production_sync/merge-keep-2.jpg', 'caption' => 'keep', 'image_sort_order' => 2],
        ]);

        $this->writeProjectsJson([[
            'migration_source_key' => self::PROJECT_KEY,
            'project_type' => 'construction',
            'gallery_images' => ['storage/production_sync/merge-keep-1.jpg', 'storage/production_sync/merge-keep-2.jpg'],
        ]]);

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Gallery merge partial',
                'cover' => 'https://company59.vn/media/gallery-merge-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([
                'https://company59.vn/media/gallery-merge-ok.png',
                'https://company59.vn/media/gallery-merge-broken.jpg',
                'https://company59.vn/media/gallery-merge-ok.gif',
            ]),
            'https://company59.vn/media/gallery-merge-ok.png' => base64_decode(self::PNG),
            'https://company59.vn/media/gallery-merge-ok.gif' => base64_decode(self::GIF),
            'https://company59.vn/media/gallery-merge-cover.jpg' => base64_decode(self::JPEG),
            'https://company59.vn/media/gallery-merge-broken.jpg' => 'not an image',
        ]);

        [$exit, $output] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertStringContainsString('Gallery image unavailable, merging localized images', $output);

        $images = DB::table('congtrinhxaydung_image')
            ->where('congtrinhxaydung_id', 1)
            ->orderBy('image_sort_order')
            ->pluck('image')
            ->all();

        // Two upstream images localised, one failed: the existing rows are
        // kept and the successful pair is appended.
        $this->assertCount(4, $images);
        $this->assertSame(
            ['storage/production_sync/merge-keep-1.jpg', 'storage/production_sync/merge-keep-2.jpg'],
            array_slice($images, 0, 2)
        );
        $this->assertStringContainsString('gallery-merge-ok', $images[2]);
        $this->assertStringEndsWith('.png', $images[2]);
        $this->assertStringContainsString('gallery-merge-ok', $images[3]);
        $this->assertStringEndsWith('.gif', $images[3]);

        $written = json_decode((string) File::get($this->jsonDirectory.'/projects.json'), true);
        $entry = collect($written)->firstWhere('migration_source_key', self::PROJECT_KEY);

        $this->assertNotNull($entry);
        $this->assertSame($images, $entry['gallery_images']);
    }

    public function test_partial_gallery_with_no_existing_rows_writes_the_localized_subset(): void
    {
        $this->replaceProjectRow(1, [
            'migration_source_key' => self::PROJECT_KEY,
            'slug' => 'gallery-merge-empty',
            'image' => 'storage/production_sync/gallery-merge-empty-cover.jpg',
            'image_og' => 'storage/production_sync/gallery-merge-empty-cover.jpg',
        ]);

        DB::table('congtrinhxaydung_image')->where('congtrinhxaydung_id', 1)->delete();
        $this->writeProjectsJson([]);

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Gallery merge empty',
                'cover' => 'https://company59.vn/media/gallery-empty-cover.jpg',
                'gallery' => self::PROJECT_KEY,
            ]]),
            self::PROJECT_KEY => $this->galleryPage([
                'https://company59.vn/media/gallery-empty-ok.png',
                'https://company59.vn/media/gallery-empty-broken.jpg',
                'https://company59.vn/media/gallery-empty-ok.gif',
            ]),
            'https://company59.vn/media/gallery-empty-ok.png' => base64_decode(self::PNG),
            'https://company59.vn/media/gallery-empty-ok.gif' => base64_decode(self::GIF),
            'https://company59.vn/media/gallery-empty-cover.jpg' => base64_decode(self::JPEG),
            'https://company59.vn/media/gallery-empty-broken.jpg' => 'not an image',
        ]);

        [$exit, $output] = $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertSame(Command::SUCCESS, $exit);
        $this->assertStringContainsString('Gallery image unavailable, merging localized images', $output);

        $images = DB::table('congtrinhxaydung_image')
            ->where('congtrinhxaydung_id', 1)
            ->orderBy('image_sort_order')
            ->pluck('image')
            ->all();

        $this->assertCount(2, $images);
        $this->assertStringEndsWith('.png', $images[0]);
        $this->assertStringEndsWith('.gif', $images[1]);

        $written = json_decode((string) File::get($this->jsonDirectory.'/projects.json'), true);
        $entry = collect($written)->firstWhere('migration_source_key', self::PROJECT_KEY);

        $this->assertNotNull($entry);
        $this->assertSame($images, $entry['gallery_images']);
    }

    public function test_malformed_news_candidate_marks_group_incomplete_and_preserves_json(): void
    {
        $newsBefore = (string) File::get($this->jsonDirectory.'/news.json');
        $newsCountBefore = DB::table('news')->count();

        $this->assertNotNull(DB::table('news')->where('news_id', 2)->first());

        $this->fakeUpstream([
            'https://company59.vn/tin-tuc/tin-cong-ty.html' => $this->newsListPage([
                ['url' => 'https://company59.vn/tin-tuc/tin-cong-ty/malformed-candidate.html', 'title' => ''],
                ['url' => 'https://company59.vn/tin-tuc/tin-cong-ty/valid-candidate.html', 'title' => 'Valid news candidate'],
            ]),
            'https://company59.vn/tin-tuc/tin-cong-ty/valid-candidate.html' => $this->newsDetailPage('Valid news candidate'),
        ]);

        [$exit, $output] = $this->ingest([
            '--write' => true,
            '--only' => 'news',
            '--limit' => 1,
            '--allow-destructive' => true,
        ]);

        // A partial fetch clears every group, which is the command's existing
        // "nothing complete was fetched" failure path.
        $this->assertSame(Command::FAILURE, $exit);
        $this->assertStringContainsString('Partial news fetch', $output);
        $this->assertSame($newsBefore, (string) File::get($this->jsonDirectory.'/news.json'));
        $this->assertSame($newsCountBefore, DB::table('news')->count());
        $this->assertNotNull(DB::table('news')->where('news_id', 2)->first());
        $this->assertNull(DB::table('news')->where('news_id', 1)->value('migration_source_key'));
    }

    public function test_demo_prune_requires_allow_destructive_and_demo_signature(): void
    {
        DB::table('congtrinhxaydung_description')->where('congtrinhxaydung_id', 18)->delete();
        DB::table('congtrinhxaydung_image')->where('congtrinhxaydung_id', 18)->delete();
        DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', 18)->delete();
        DB::table('congtrinhxaydung')->insert([
            'congtrinhxaydung_id' => 18,
            'category_id' => 1,
            'image' => 'images/hero/hero_banner_civil_landmark.jpg',
            'image_og' => 'images/hero/hero_banner_civil_landmark.jpg',
            'sort_order' => 18,
            'status' => 1,
            'slug' => 'demo-row-18',
            'migration_source_key' => null,
        ]);

        $this->fakeUpstream([
            self::CATEGORY_URL => $this->projectPage([[
                'title' => 'Destructive gate',
                'cover' => 'https://company59.vn/media/destructive-cover.jpg',
                'gallery' => 'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=77',
            ]]),
            'https://company59.vn/congtrinhxaydung_pic.html?congtrinhxaydung_id=77' => $this->galleryPage([]),
        ]);

        $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
        ]);

        $this->assertNotNull(DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', 18)->first());

        $this->ingest([
            '--write' => true,
            '--only' => 'projects',
            '--limit' => 1,
            '--allow-destructive' => true,
        ]);

        $this->assertNull(DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', 18)->first());
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{0: int, 1: string}
     */
    private function ingest(array $options): array
    {
        $exit = Artisan::call('c59:ingest-upstream', $options);

        return [$exit, Artisan::output()];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function replaceProjectRow(int $id, array $overrides): void
    {
        $existing = DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', $id)->first();

        $defaults = [
            'category_id' => 1,
            'image' => 'storage/production_sync/existing-cover.jpg',
            'image_og' => 'storage/production_sync/existing-cover.jpg',
            'sort_order' => $id,
            'status' => 1,
            'slug' => 'existing-project',
            'migration_source_key' => null,
        ];

        if ($existing === null) {
            DB::table('congtrinhxaydung')->insert(['congtrinhxaydung_id' => $id] + $defaults + $overrides);
        } else {
            DB::table('congtrinhxaydung')->where('congtrinhxaydung_id', $id)->update($overrides);
        }
    }

    /**
     * @param  array<string, string>  $pages
     */
    private function fakeUpstream(array $pages): void
    {
        // Http::fake() merges stubs, so the first registered callback must read
        // the latest pages when a test ingests twice with a changed upstream.
        $this->upstreamPages = $pages;
        $png = base64_decode(self::PNG);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($png) {
            $url = $request->url();

            if (array_key_exists($url, $this->upstreamPages)) {
                return Http::response($this->upstreamPages[$url], 200);
            }

            if (str_contains($url, '/media/')) {
                return Http::response($png, 200, ['Content-Type' => 'image/png']);
            }

            return Http::response('not found', 404);
        });
    }

    /**
     * @param  list<array{title: string, cover: string, gallery: string}>  $records
     */
    private function projectPage(array $records): string
    {
        $html = '<html><body><div class="content-project">';

        foreach ($records as $record) {
            $html .= '<div class="block-project">'
                .'<h3>'.htmlspecialchars($record['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8').'</h3>'
                .'<div class="project-pic"><img src="'.htmlspecialchars($record['cover'], ENT_QUOTES | ENT_HTML5, 'UTF-8').'"></div>'
                .'<a class="info-pictue" data_href="'.htmlspecialchars($record['gallery'], ENT_QUOTES | ENT_HTML5, 'UTF-8').'"></a>'
                .'<div class="project-text"><p><strong>Chủ đầu tư:</strong> Test Investor</p></div>'
                .'</div>';
        }

        return $html.'</div></body></html>';
    }

    /**
     * @param  list<string>  $images
     */
    private function galleryPage(array $images): string
    {
        $html = '<html><body><div class="album-load">';

        foreach ($images as $image) {
            $html .= '<div class="album-pic-center"><img src="'.htmlspecialchars($image, ENT_QUOTES | ENT_HTML5, 'UTF-8').'"></div>';
        }

        return $html.'</div></body></html>';
    }

    /**
     * @param  list<array{url: string, title: string}>  $links
     */
    private function newsListPage(array $links): string
    {
        $html = '<html><body><div class="news-list">';

        foreach ($links as $link) {
            $url = htmlspecialchars($link['url'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = htmlspecialchars($link['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $titleAttribute = $link['title'] === '' ? '' : ' title="'.$title.'"';
            $html .= '<a data-details="'.$url.'"'.$titleAttribute.'>'.$title.'</a>';
        }

        return $html.'</div></body></html>';
    }

    private function newsDetailPage(string $title): string
    {
        return '<html><body><div class="detail-news"><div class="news-text">'
            .'<h3>'.htmlspecialchars($title, ENT_QUOTES | ENT_HTML5, 'UTF-8').'</h3>'
            .'<p>Noi dung chi tiet cua bai viet du phong cho phan intro cua trang tin tuc.</p>'
            .'</div></div></body></html>';
    }

    /** @return list<array<string, mixed>> */
    private function jsonEntriesByType(string $type): array
    {
        $entries = json_decode((string) File::get($this->jsonDirectory.'/projects.json'), true);

        return array_values(array_filter(
            is_array($entries) ? $entries : [],
            static fn ($entry): bool => is_array($entry) && ($entry['project_type'] ?? '') === $type
        ));
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function writeProjectsJson(array $entries): void
    {
        File::ensureDirectoryExists($this->jsonDirectory);
        File::put(
            $this->jsonDirectory.'/projects.json',
            json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }
}
