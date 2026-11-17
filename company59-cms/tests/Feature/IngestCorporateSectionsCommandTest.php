<?php

namespace Tests\Feature;

use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Verified ingest contract for the corporate sections that previously
 * rendered empty/fallback: leadership, subsidiaries, hero slides, videos,
 * history and recruitment. Equipment/capacity have no live page and must stay
 * empty rather than receive invented placeholder content.
 */
class IngestCorporateSectionsCommandTest extends TestCase
{
    use DatabaseTransactions;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /** @var array<string, string|null> */
    private array $fileBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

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
            storage_path('migration/company59/reports/production_sync_report.json'),
            storage_path('migration/company59/reports/production_sync_media.json'),
        ];
    }

    public function test_corporate_sections_are_ingested_with_local_media_vi_en_fallback_and_slug_redirect(): void
    {
        Storage::fake('public');

        $this->fakeUpstream([
            'https://company59.vn/gioi-thieu/ban-lanh-dao.html' => $this->leadershipPage(),
            'https://company59.vn/cong-ty-thanh-vien.html' => $this->subsidiaryPage(),
            'https://company59.vn/' => $this->homePage(),
            'https://company59.vn/gioi-thieu/phim-tu-lieu.html' => $this->videoPage(),
            'https://company59.vn/view-video.html?gioithieu_id=33' => $this->videoDetailPage('Q1nauzqN6bI'),
            'https://company59.vn/gioi-thieu/lich-su-hinh-thanh-va-phat-trien.html' => $this->historyPage(),
            'https://company59.vn/tuyen-dung/vi-tri-tuyen-dung.html' => $this->recruitmentPage(),
        ]);

        $exit = Artisan::call('c59:ingest-upstream', [
            '--write' => true,
            '--limit' => 10,
            '--only' => 'leadership,subsidiaries,hero_slides,videos,history,recruitment',
        ]);
        $output = Artisan::output();

        $this->assertSame(Command::SUCCESS, $exit, $output);

        $this->assertSame(2, DB::table('leadership')->where('migration_source_key', 'like', '%ban-lanh-dao.html#%')->count());
        $this->assertSame(1, DB::table('congtythanhvien')->where('migration_source_key', 'https://company59.vn/cong-ty-thanh-vien/xi-nghiep-159.html')->count());
        $this->assertSame(1, DB::table('hero_slide')->where('migration_source_key', 'like', '%hero-slide-%')->count());
        $this->assertSame(1, DB::table('video')->where('migration_source_key', 'https://company59.vn/view-video.html?gioithieu_id=33')->count());
        $this->assertSame(1, DB::table('history_timeline')->where('migration_source_key', 'like', '%lich-su-hinh-thanh-va-phat-trien.html#stage-%')->count());
        $this->assertSame(1, DB::table('recruitment')->where('migration_source_key', 'like', '%vi-tri-tuyen-dung.html#%')->count());

        $leader = DB::table('leadership')->where('migration_source_key', 'like', '%ban-lanh-dao.html#%')->orderBy('sort_order')->first();
        $this->assertNotNull($leader);
        $this->assertStringStartsWith('storage/production_sync/', (string) $leader->avatar);
        Storage::disk('public')->assertExists(str_replace('storage/', '', (string) $leader->avatar));
        $this->assertSame('board', $leader->leadership_group);
        $this->assertSame('Đại tá', $leader->military_rank);

        foreach ([1, 2] as $languageId) {
            $description = DB::table('leadership_description')
                ->where('leadership_id', $leader->leadership_id)
                ->where('language_id', $languageId)
                ->first();

            $this->assertNotNull($description);
            $this->assertSame('NGUYỄN VĂN MỘT', $description->name);
            $this->assertSame('Chủ tịch Công ty', $description->role);
        }

        $subsidiary = DB::table('congtythanhvien')
            ->where('migration_source_key', 'https://company59.vn/cong-ty-thanh-vien/xi-nghiep-159.html')
            ->first();
        $this->assertNotNull($subsidiary);
        $this->assertNotSame('', trim((string) $subsidiary->slug));
        $this->assertSame('26 Phan Văn Trị, TP. Hồ Chí Minh', $subsidiary->address);
        $this->assertSame(
            '/cong-ty-thanh-vien/'.$subsidiary->slug,
            DB::table('redirects')->where('source_path', '/cong-ty-thanh-vien/xi-nghiep-159.html')->value('target_path')
        );

        foreach ([1, 2] as $languageId) {
            $this->assertNotNull(
                DB::table('congtythanhvien_description')
                    ->where('congtythanhvien_id', $subsidiary->congtythanhvien_id)
                    ->where('language_id', $languageId)
                    ->first()
            );
        }

        $hero = DB::table('hero_slide')->where('migration_source_key', 'like', '%hero-slide-%')->first();
        $this->assertNotNull($hero);
        $this->assertStringStartsWith('storage/production_sync/', (string) $hero->background_image);
        $this->assertStringContainsString('TỰ HÀO', (string) DB::table('hero_slide_description')
            ->where('hero_slide_id', $hero->hero_slide_id)
            ->where('language_id', 1)
            ->value('title'));

        $video = DB::table('video')->where('migration_source_key', 'https://company59.vn/view-video.html?gioithieu_id=33')->first();
        $this->assertNotNull($video);
        $this->assertSame('https://www.youtube-nocookie.com/embed/Q1nauzqN6bI', $video->youtube_script);
        $this->assertSame(1, (int) $video->ishome);

        $history = DB::table('history_timeline')->where('migration_source_key', 'like', '%lich-su-hinh-thanh-va-phat-trien.html#stage-%')->first();
        $this->assertNotNull($history);
        $this->assertSame(1975, (int) $history->year);

        $recruitment = DB::table('recruitment')->where('migration_source_key', 'like', '%vi-tri-tuyen-dung.html#%')->first();
        $this->assertNotNull($recruitment);
        $this->assertSame(2, (int) $recruitment->quantity);
        $this->assertNull($recruitment->salary_range);
    }

    public function test_groups_without_a_live_page_are_left_empty_and_documented(): void
    {
        $this->fakeUpstream([], true);

        $equipmentBefore = DB::table('equipment')->count();
        $capacityBefore = DB::table('capacity_report')->count();

        $exit = Artisan::call('c59:ingest-upstream', [
            '--write' => true,
            '--only' => 'equipment,capacity',
        ]);
        $output = Artisan::output();

        $this->assertSame(Command::SUCCESS, $exit, $output);
        $this->assertStringContainsString('No live equipment source', $output);
        $this->assertStringContainsString('No live capacity source', $output);
        $this->assertSame($equipmentBefore, DB::table('equipment')->count());
        $this->assertSame($capacityBefore, DB::table('capacity_report')->count());
    }

    public function test_partial_corporate_group_is_not_written(): void
    {
        Storage::fake('public');

        $html = $this->leadershipPage();
        $html = str_replace('Chức vụ:</strong> Chủ tịch Công ty', 'Chức vụ:</strong> ', $html);

        $this->fakeUpstream([
            'https://company59.vn/gioi-thieu/ban-lanh-dao.html' => $html,
            'https://company59.vn/cong-ty-thanh-vien.html' => $this->subsidiaryPage(),
        ]);

        $exit = Artisan::call('c59:ingest-upstream', [
            '--write' => true,
            '--limit' => 10,
            '--only' => 'leadership,subsidiaries',
        ]);
        $output = Artisan::output();

        $this->assertSame(Command::SUCCESS, $exit, $output);
        $this->assertStringContainsString('Partial leadership fetch', $output);
        $this->assertSame(0, DB::table('leadership')->where('migration_source_key', 'like', '%ban-lanh-dao.html#%')->count());
        $this->assertSame(1, DB::table('congtythanhvien')->where('migration_source_key', 'https://company59.vn/cong-ty-thanh-vien/xi-nghiep-159.html')->count());
    }

    private function fakeUpstream(array $pages, bool $notFound = false): void
    {
        $png = base64_decode(self::PNG);

        Http::preventStrayRequests();
        Http::fake(static function (Request $request) use ($pages, $png, $notFound) {
            $url = $request->url();

            if (str_contains($url, 'youtube.com/oembed')) {
                return Http::response(['type' => 'video', 'title' => 'Company 59 video'], 200);
            }

            if (array_key_exists($url, $pages)) {
                return Http::response($pages[$url], 200);
            }

            if (str_contains($url, '/media/') || str_contains($url, 'company59.vn/pictures/')) {
                return Http::response($png, 200, ['Content-Type' => 'image/png']);
            }

            if ($notFound) {
                return Http::response('<html><body><div class="page-not-found">The page you requested cannot be found</div></body></html>', 200);
            }

            return Http::response('not found', 404);
        });
    }

    private function leadershipPage(): string
    {
        return '<html><body>'
            .'<div class="leader"><div class="leader-pic"><img src="https://company59.vn/pictures/about/leader/one.png"></div>'
            .'<div class="leader-text"><h3>Đồng chí NGUYỄN VĂN MỘT</h3><p><strong>Năm sinh:</strong> 1970<br>'
            .'<strong>Cấp bậc:</strong> Đại tá<br><strong>Chức vụ:</strong> Chủ tịch Công ty</p></div></div>'
            .'<div class="leader"><div class="leader-pic"><img src="https://company59.vn/pictures/about/leader/two.png"></div>'
            .'<div class="leader-text"><h3>Đồng chí TRẦN VĂN HAI</h3><p><strong>Năm sinh:</strong> 1975<br>'
            .'<strong>Cấp bậc:</strong> Thượng tá<br><strong>Chức vụ:</strong> Trưởng phòng Kỹ thuật</p></div></div>'
            .'</body></html>';
    }

    private function subsidiaryPage(): string
    {
        return '<html><body>'
            .'<div class="sub-member"><ul><li><a data-open="7" href="https://company59.vn/cong-ty-thanh-vien/xi-nghiep-159.html">Xí nghiệp 159</a></li></ul></div>'
            .'<div class="member-box" id="7"><h3>Xí nghiệp 159</h3><div class="scrollB">'
            .'<div class="member-pic"><img src="https://company59.vn/pictures/members/1.jpg"></div>'
            .'<p><strong>XÍ NGHIỆP 159</strong><br><strong>Nhiệm vụ:</strong><br>- Thi công công trình dân dụng.<br>'
            .'<strong>Trụ sở của xí nghiệp:</strong><br>26 Phan Văn Trị, TP. Hồ Chí Minh</p>'
            .'</div></div></body></html>';
    }

    private function homePage(): string
    {
        return '<html><body><div class="bg-page"><div class="slide-full">'
            .'<div class="bg"><div class="title-01">TỰ HÀO<br>LÀ NGƯỜI LÍNH</div>'
            .'<img src="https://company59.vn/pictures/background/bg1.jpg"></div>'
            .'</div></div></body></html>';
    }

    private function videoPage(): string
    {
        return '<html><body><div id="14"><div class="video-box">'
            .'<a class="player" href="https://company59.vn/view-video.html?gioithieu_id=33"></a>'
            .'<div class="title-name"><h3>Công ty 59 - 40 năm xây dựng và phát triển</h3></div>'
            .'<div class="pic"><img src="https://company59.vn/pictures/video/video.jpg"></div>'
            .'</div></div></body></html>';
    }

    private function videoDetailPage(string $videoId): string
    {
        return '<html><body><iframe src="https://www.youtube.com/embed/'.$videoId.'?rel=0"></iframe></body></html>';
    }

    private function historyPage(): string
    {
        return '<html><body><div id="2"><div class="stage"><ul>'
            .'<li><div class="title-stage"><h3>Công ty 59</h3></div>'
            .'<div class="content-stage"><div class="info-div"><p>Sau ngày 30/4/1975, Cơ sở Mộc được thành lập tại TP. Hồ Chí Minh.</p></div></div></li>'
            .'</ul></div></div></body></html>';
    }

    private function recruitmentPage(): string
    {
        return '<html><body><div id="2"><div class="content">'
            .'<p><img src="https://company59.vn/pictures/recruitment/2.jpg"></p>'
            .'<p><strong>CÔNG TY TNHH MTV 59 cần tuyển:</strong></p>'
            .'<p><strong>02 Nam kỹ sư Xây dựng</strong></p>'
            .'<p><strong>Yêu cầu:</strong></p>'
            .'<p>- Tốt nghiệp Đại học chính quy ngành Xây dựng DD&amp;CN.</p>'
            .'<p>- Có ít nhất 03 năm kinh nghiệm.</p>'
            .'<p><strong>Hồ sơ ứng viên nộp về Trụ sở Công ty (Lầu 10, số 9 Đinh Tiên Hoàng, phường Sài Gòn, Thành phố Hồ Chí Minh)</strong></p>'
            .'</div></div></body></html>';
    }
}
