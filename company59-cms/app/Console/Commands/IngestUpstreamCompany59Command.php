<?php

namespace App\Console\Commands;

use App\Models\Congtrinhxaydung;
use App\Models\CongtrinhxaydungImage;
use App\Models\Congtythanhvien;
use App\Models\Duandautu;
use App\Models\DuandautuImage;
use App\Models\HeroSlide;
use App\Models\HistoryTimeline;
use App\Models\Leadership;
use App\Models\News;
use App\Models\NewsImage;
use App\Models\Recruitment;
use App\Models\Video;
use App\Services\HtmlSanitizerService;
use App\Services\SlugService;
use App\Support\PublicCache;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Incremental, polite ingest of the live Company 59 OpenCart site.
 *
 * The command is dry-run by default. With --write it:
 *   1. fetches the project/news category pages (single thread, >=1s apart);
 *   2. localises every referenced image under storage/app/public/production_sync
 *      (reusing the repository's already-downloaded public/pictures copy when
 *      present, SHA-256 deduplicated otherwise);
 *   3. upserts the rows on `migration_source_key`, regenerates canonical slugs
 *      and records 301 redirects for the legacy "lorem ipsum" news URLs;
 *   4. writes normalized JSON for the existing production migration command and
 *      a report with every image SHA-256.
 *
 * No `migrate:fresh`, no seeding and no external hotlinks.
 */
class IngestUpstreamCompany59Command extends Command
{
    private const BASE = 'https://company59.vn';

    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
        .'(KHTML, like Gecko) Chrome/120 Safari/537.36 C59-CMS-Ingest/1.0';

    private const PROJECT_BLOCKS = '//div[contains(concat(" ", normalize-space(@class), " "), " content-project ")]'
        .'//div[contains(concat(" ", normalize-space(@class), " "), " block-project ")]';

    private const PROJECT_SOURCES = [
        ['path' => '/cong-trinh-xay-dung/cong-trinh-dan-dung.html', 'category_id' => 1, 'label' => 'civil'],
        ['path' => '/cong-trinh-xay-dung/cong-trinh-dang-thi-cong.html', 'category_id' => 4, 'label' => 'industrial'],
        ['path' => '/cong-trinh-xay-dung/cong-trinh-ha-tang-co-so.html', 'category_id' => 2, 'label' => 'infrastructure'],
    ];

    private const INVESTMENT_SOURCE = '/du-an-dau-tu.html';

    private const NEWS_SOURCES = [
        ['path' => '/tin-tuc/tin-cong-ty.html', 'label' => 'company'],
        ['path' => '/tin-tuc/tin-tuc-cong-trinh.html', 'label' => 'project'],
        ['path' => '/tin-tuc/tin-thi-truong.html', 'label' => 'market'],
    ];

    private const NEWS_CATEGORY_ID = 5;

    /*
     * Corporate sections that have a verified live source on company59.vn.
     * The two probe-only groups (equipment, capacity) are checked for a live
     * page and deliberately left empty when no source exists.
     */
    private const GROUPS = [
        'projects' => 'Projects',
        'investments' => 'Investments',
        'news' => 'News',
        'leadership' => 'Leadership',
        'subsidiaries' => 'Subsidiaries',
        'hero_slides' => 'Hero slides',
        'videos' => 'Videos',
        'equipment' => 'Equipment',
        'history' => 'History',
        'capacity' => 'Capacity reports',
        'recruitment' => 'Recruitment',
    ];

    private const LEADERSHIP_SOURCE = '/gioi-thieu/ban-lanh-dao.html';

    private const SUBSIDIARY_SOURCE = '/cong-ty-thanh-vien.html';

    private const VIDEO_SOURCE = '/gioi-thieu/phim-tu-lieu.html';

    private const HISTORY_SOURCE = '/gioi-thieu/lich-su-hinh-thanh-va-phat-trien.html';

    private const RECRUITMENT_SOURCE = '/tuyen-dung/vi-tri-tuyen-dung.html';

    private const EQUIPMENT_SOURCE = '/nang-luc.html';

    private const CAPACITY_SOURCE = '/bao-cao.html';

    /** Upstream hosts the command is allowed to talk to. */
    private const ALLOWED_HOSTS = ['company59.vn', 'www.company59.vn'];

    protected $signature = 'c59:ingest-upstream
        {--limit=12 : Maximum records per group (construction projects, investments, news, corporate sections)}
        {--dry-run : Fetch and report without writing media or database rows (default)}
        {--write : Copy/download media and upsert database rows}
        {--fresh-media : Re-copy or re-download media even when the hash manifest already has it}
        {--only= : Comma-separated groups to ingest: projects,investments,news,leadership,subsidiaries,hero_slides,videos,equipment,history,capacity,recruitment}
        {--allow-destructive : Prune superseded demo rows (requires the demo-content manifest to match)}';

    protected $description = 'Ingest Company 59 projects, news and corporate sections from company59.vn with local media (dry-run by default)';

    private bool $write = false;

    private bool $freshMedia = false;

    private bool $allowDestructive = false;

    /** @var list<string> */
    private array $only = [];

    private float $lastRequestAt = 0.0;

    private int $httpRequests = 0;

    private int $mediaPlanned = 0;

    /** @var array<string, array<string, mixed>> */
    private array $mediaByUrl = [];

    /** @var array<string, string> */
    private array $mediaBySha = [];

    /** @var array<string, array<string, mixed>> */
    private array $mediaLog = [];

    /** @var list<string> */
    private array $warnings = [];

    /** @var array<string, mixed> */
    private array $redirects = [];

    /** @var array<string, bool> */
    private array $partialGroups = [];

    /** @var array<string, bool> Groups with no live upstream source (left unchanged). */
    private array $skippedGroups = [];

    /** @var array<string, int> */
    private array $groupExpected = [];

    /** @var array<string, int> */
    private array $groupDuplicates = [];

    /** @var array<string, bool> */
    private array $groupIncomplete = [];

    /** @var array<string, mixed>|null */
    private ?array $demoManifest = null;

    public function handle(): int
    {
        $this->resetRunState();

        $limit = max(1, min((int) $this->option('limit'), 50));
        $this->write = (bool) $this->option('write') && ! (bool) $this->option('dry-run');
        $this->freshMedia = (bool) $this->option('fresh-media');
        $this->allowDestructive = (bool) $this->option('allow-destructive');
        $only = $this->parseOnly();
        $this->only = $only;

        $this->loadMediaManifest();

        $this->info('==============================================================================');
        $this->info('COMPANY 59 UPSTREAM INGEST');
        $this->info('Source:   '.self::BASE.' (vi canonical)');
        $this->info('Mode:     '.($this->write ? 'WRITE (media + database)' : 'DRY RUN (no writes)'));
        $this->info('Groups:   '.implode(', ', $only).' | limit: '.$limit);
        $this->info('Target:   storage/app/public/production_sync + migration_source_key upsert');
        $this->info('==============================================================================');

        $records = array_fill_keys(array_keys(self::GROUPS), []);

        if (in_array('projects', $only, true)) {
            $records['projects'] = $this->crawlConstruction($limit);
        }

        if (in_array('investments', $only, true)) {
            $records['investments'] = $this->crawlInvestments($limit);
        }

        if (in_array('news', $only, true)) {
            $records['news'] = $this->crawlNews($limit);
        }

        if (in_array('leadership', $only, true)) {
            $records['leadership'] = $this->crawlLeadership($limit);
        }

        if (in_array('subsidiaries', $only, true)) {
            $records['subsidiaries'] = $this->crawlSubsidiaries($limit);
        }

        if (in_array('hero_slides', $only, true)) {
            $records['hero_slides'] = $this->crawlHeroSlides($limit);
        }

        if (in_array('videos', $only, true)) {
            $records['videos'] = $this->crawlVideos($limit);
        }

        if (in_array('history', $only, true)) {
            $records['history'] = $this->crawlHistory($limit);
        }

        if (in_array('recruitment', $only, true)) {
            $records['recruitment'] = $this->crawlRecruitment($limit);
        }

        if (in_array('equipment', $only, true)) {
            $records['equipment'] = $this->probeGroupWithoutSource('equipment', self::EQUIPMENT_SOURCE);
        }

        if (in_array('capacity', $only, true)) {
            $records['capacity'] = $this->probeGroupWithoutSource('capacity', self::CAPACITY_SOURCE);
        }

        $this->flagPartialGroups($records, $limit);

        $allEmpty = true;

        foreach ($only as $group) {
            if ($records[$group] !== []) {
                $allEmpty = false;
                break;
            }
        }

        if ($allEmpty) {
            $this->renderWarnings();

            if ($this->skippedGroups !== [] && count($this->skippedGroups) === count($only)) {
                $this->line('No live upstream source for the requested group(s); nothing was written.');

                return self::SUCCESS;
            }

            $this->error('No records were fetched. The site may be unavailable or the markup changed.');

            return self::FAILURE;
        }

        $this->prepareMedia($records);
        $this->flagMediaIncompleteGroups($records);
        $this->renumberRecords($records);
        $this->renderPreview($records);

        $persisted = array_fill_keys(array_keys(self::GROUPS), []);
        $pruned = array_fill_keys(array_keys(self::GROUPS), []);

        if ($this->write) {
            DB::transaction(function () use (&$records, &$persisted, &$pruned, $only): void {
                $persisted['projects'] = $this->persistProjects($records['projects']);
                $persisted['investments'] = $this->persistInvestments($records['investments']);
                $persisted['news'] = $this->persistNews($records['news']);
                $persisted['leadership'] = $this->persistLeadership($records['leadership']);
                $persisted['subsidiaries'] = $this->persistSubsidiaries($records['subsidiaries']);
                $persisted['hero_slides'] = $this->persistHeroSlides($records['hero_slides']);
                $persisted['videos'] = $this->persistVideos($records['videos']);
                $persisted['history'] = $this->persistHistory($records['history']);
                $persisted['recruitment'] = $this->persistRecruitment($records['recruitment']);

                $pruned = $this->pruneSupersededDemoRows($persisted, $only);

                if ($this->persistedCorporateGroups($persisted)) {
                    PublicCache::flushContent();
                }
            });

            $this->writeNormalizedJson($records);
            $this->writeReport($records, $persisted, $pruned);
        }

        $this->renderWarnings();

        $this->newLine();
        $rows = [];

        foreach (self::GROUPS as $group => $label) {
            if (! in_array($group, $only, true)) {
                continue;
            }

            $rows[] = [
                $label,
                count($records[$group]),
                count($persisted[$group]),
                count($pruned[$group]),
                $this->mediaCount($records[$group]),
            ];
        }

        $this->table(['Group', 'Fetched', 'Persisted', 'Pruned demo', 'Media'], $rows);

        $this->line('HTTP requests: '.$this->httpRequests.' | media files: '.count($this->mediaLog));

        if ($this->skippedGroups !== []) {
            $this->line('No live source (left unchanged): '.implode(', ', array_keys($this->skippedGroups)));
        }

        $this->line($this->write
            ? 'Report: storage/migration/company59/reports/production_sync_report.json'
            : 'Dry run: no files or database rows were written. Re-run with --write to apply.');

        return self::SUCCESS;
    }

    private function resetRunState(): void
    {
        $this->lastRequestAt = 0.0;
        $this->httpRequests = 0;
        $this->mediaPlanned = 0;
        $this->mediaByUrl = [];
        $this->mediaBySha = [];
        $this->mediaLog = [];
        $this->warnings = [];
        $this->redirects = [];
        $this->partialGroups = [];
        $this->skippedGroups = [];
        $this->groupExpected = array_fill_keys(array_keys(self::GROUPS), 0);
        $this->groupDuplicates = array_fill_keys(array_keys(self::GROUPS), 0);
        $this->groupIncomplete = array_fill_keys(array_keys(self::GROUPS), false);
        $this->demoManifest = null;
    }

    private function renderWarnings(): void
    {
        foreach ($this->warnings as $warning) {
            $this->warn('  ! '.$warning);
        }
    }

    /** @return list<string> */
    private function parseOnly(): array
    {
        $allowed = array_keys(self::GROUPS);
        $raw = trim((string) $this->option('only'));

        if ($raw === '') {
            return $allowed;
        }

        $only = array_values(array_intersect($allowed, array_map('trim', explode(',', $raw))));

        return $only === [] ? $allowed : $only;
    }

    private function flagPartialGroups(array &$records, int $limit): void
    {
        foreach (array_keys(self::GROUPS) as $group) {
            if (! in_array($group, $this->only, true) || ! empty($this->skippedGroups[$group])) {
                continue;
            }

            $fetched = count($records[$group]);
            $expected = min($this->groupExpected[$group], $limit);
            $partial = $this->groupIncomplete[$group]
                || $fetched === 0
                || ($expected > 0 && $fetched + $this->groupDuplicates[$group] < $expected);

            if (! $partial) {
                continue;
            }

            $this->partialGroups[$group] = true;
            $this->warnings[] = sprintf(
                'Partial %s fetch (%d fetched, %d expected); skipping writes, normalized JSON and demo prune for this group.',
                $group,
                $fetched,
                max($expected, $fetched + 1)
            );
            $records[$group] = [];
        }
    }

    /**
     * A cover that could not be localised makes the record unpersistable. Dropping
     * just that record would shift every following sort_order onto the wrong demo
     * row, so the whole group is treated as incomplete media.
     */
    private function flagMediaIncompleteGroups(array &$records): void
    {
        foreach (array_keys(self::GROUPS) as $group) {
            $failed = 0;

            foreach ($records[$group] as $record) {
                if (! empty($record['skip'])) {
                    $failed++;
                }
            }

            if ($failed === 0) {
                continue;
            }

            $this->partialGroups[$group] = true;
            $this->warnings[] = sprintf(
                'Partial %s media (%d record(s) missing required media); skipping writes, normalized JSON and demo prune for this group.',
                $group,
                $failed
            );
            $records[$group] = [];
        }
    }

    private function renumberRecords(array &$records): void
    {
        foreach (array_keys(self::GROUPS) as $group) {
            $kept = [];

            foreach ($records[$group] as $record) {
                if (! empty($record['skip'])) {
                    continue;
                }

                $record['sort_order'] = count($kept) + 1;
                $record['is_hot'] = $group === 'news' && $record['sort_order'] <= 5;
                $record['is_featured'] = $group !== 'news'
                    && ($record['type'] ?? null) === 'construction'
                    && $record['sort_order'] <= 9;
                $kept[] = $record;
            }

            $records[$group] = $kept;
        }
    }

    private function crawlConstruction(int $limit): array
    {
        $records = [];
        $seen = [];

        foreach (self::PROJECT_SOURCES as $source) {
            if (count($records) >= $limit) {
                break;
            }

            $html = $this->httpGet(self::BASE.$source['path']);

            if ($html === null) {
                $this->warnings[] = 'Category unavailable: '.$source['path'];
                $this->groupIncomplete['projects'] = true;

                continue;
            }

            $xpath = $this->xpath($html);
            $pageBlocks = 0;

            foreach ($xpath->query(self::PROJECT_BLOCKS) as $block) {
                if (count($records) >= $limit) {
                    break 2;
                }

                $pageBlocks++;
                $record = $this->parseProjectBlock($xpath, $block, $source['category_id'], 'construction', count($records) + 1);

                if ($record === null) {
                    $this->groupIncomplete['projects'] = true;

                    continue;
                }

                if (isset($seen[$record['source_key']])) {
                    $this->groupDuplicates['projects']++;

                    continue;
                }

                $seen[$record['source_key']] = true;
                $record['gallery_urls'] = $this->fetchGallery($record['gallery_url']);
                $records[] = $record;
            }

            $this->groupExpected['projects'] += $pageBlocks;

            if ($pageBlocks === 0) {
                $this->groupIncomplete['projects'] = true;
            }
        }

        return $records;
    }

    private function crawlInvestments(int $limit): array
    {
        $html = $this->httpGet(self::BASE.self::INVESTMENT_SOURCE);

        if ($html === null) {
            $this->warnings[] = 'Investment category unavailable: '.self::INVESTMENT_SOURCE;
            $this->groupIncomplete['investments'] = true;

            return [];
        }

        $xpath = $this->xpath($html);
        $records = [];
        $seen = [];
        $pageBlocks = 0;

        foreach ($xpath->query(self::PROJECT_BLOCKS) as $block) {
            if (count($records) >= $limit) {
                break;
            }

            $pageBlocks++;
            $record = $this->parseProjectBlock($xpath, $block, 0, 'investment', count($records) + 1);

            if ($record === null) {
                $this->groupIncomplete['investments'] = true;

                continue;
            }

            if (isset($seen[$record['source_key']])) {
                $this->groupDuplicates['investments']++;

                continue;
            }

            $seen[$record['source_key']] = true;
            $record['gallery_urls'] = $this->fetchGallery($record['gallery_url']);
            $records[] = $record;
        }

        $this->groupExpected['investments'] += $pageBlocks;

        if ($pageBlocks === 0) {
            $this->groupIncomplete['investments'] = true;
        }

        return $records;
    }

    private function parseProjectBlock(\DOMXPath $xpath, \DOMNode $block, int $categoryId, string $type, int $sortOrder): ?array
    {
        $titleNode = $xpath->query('.//h3', $block)->item(0);
        $coverNode = $xpath->query('.//div[contains(@class,"project-pic")]//img', $block)->item(0);

        if (! $titleNode instanceof \DOMNode || ! $coverNode instanceof \DOMElement) {
            return null;
        }

        $title = $this->normaliseText($titleNode->textContent);

        if ($title === '') {
            return null;
        }

        $galleryNode = $xpath->query('.//a[contains(@class,"info-pictue")]', $block)->item(0);
        $galleryUrl = $galleryNode instanceof \DOMElement
            ? $this->absoluteUrl($galleryNode->getAttribute('data_href'))
            : null;

        $sourceId = null;
        if (is_string($galleryUrl) && preg_match('/(?:congtrinhxaydung_id|duandautu_id)=(\d+)/', $galleryUrl, $matches)) {
            $sourceId = $matches[1];
        }

        $sourceKey = $galleryUrl ?: 'company59:'.$type.':'.substr(sha1($title), 0, 16);
        $coverUrl = $this->absoluteUrl($coverNode->getAttribute('src'));

        if ($coverUrl === null) {
            return null;
        }

        $textNode = $xpath->query('.//div[contains(@class,"project-text")]', $block)->item(0);
        $textHtml = $textNode instanceof \DOMNode ? $this->innerHtml($textNode) : '';
        $specText = $this->specText($textHtml);
        $specs = $this->parseSpecs($specText);

        $scaleParts = array_values(array_filter([
            $this->specValue($specs, ['Quy mô', 'Quy mô xây dựng']),
            $this->specValue($specs, ['Tổng diện tích xây dựng']),
            $this->labelValue('Diện tích xây dựng', $this->specValue($specs, ['Diện tích xây dựng'])),
            $this->labelValue('Diện tích sàn', $this->specValue($specs, ['Diện tích sàn'])),
        ], static fn ($value) => is_string($value) && trim($value) !== ''));

        $summary = Str::limit(trim(str_replace("\n", ' • ', $specText)), 480, '…');
        $contentHtml = HtmlSanitizerService::clean($textHtml);

        return [
            'type' => $type,
            'source_id' => $sourceId,
            'source_key' => $sourceKey,
            'category_id' => $categoryId,
            'title_vi' => $title,
            'title_en' => $title,
            'slug_base' => Str::slug($title),
            'summary' => $summary,
            'content_html' => $contentHtml,
            'investor' => $this->specValue($specs, ['Chủ đầu tư']),
            'location' => $this->specValue($specs, ['Địa điểm', 'Địa điểm xây dựng']),
            'scale' => Str::limit(implode('; ', array_unique($scaleParts)), 255, ''),
            'execution_time' => $this->specValue($specs, ['Tiến độ thi công', 'Thời gian thi công']),
            'role' => null,
            'total_capital' => $this->specValue($specs, ['Giá trị đầu tư', 'Tổng vốn đầu tư']),
            'land_area' => Str::limit((string) $this->specValue($specs, ['Quy mô', 'Quy mô xây dựng', 'Tổng diện tích xây dựng', 'Diện tích xây dựng']), 255, ''),
            'project_status' => null,
            'cover_url' => $coverUrl,
            'gallery_url' => is_string($galleryUrl) ? $galleryUrl : null,
            'gallery_urls' => [],
            'sort_order' => $sortOrder,
            'is_featured' => $type === 'construction' && $sortOrder <= 9,
        ];
    }

    /**
     * @return list<string>|null Null when the gallery page could not be fetched
     *                           (the caller must preserve the existing gallery);
     *                           an empty list is a confirmed empty gallery.
     */
    private function fetchGallery(?string $url): ?array
    {
        if ($url === null) {
            return null;
        }

        $html = $this->httpGet($url);

        if ($html === null) {
            $this->warnings[] = 'Gallery unavailable, keeping existing images: '.$url;

            return null;
        }

        $xpath = $this->xpath($html);
        $images = [];

        foreach ($xpath->query('//div[contains(@class,"album-load")]//div[contains(@class,"album-pic-center")]//img') as $img) {
            if (! $img instanceof \DOMElement) {
                continue;
            }

            $src = $this->absoluteUrl($img->getAttribute('src'));

            if ($src !== null && ! in_array($src, $images, true)) {
                $images[] = $src;
            }
        }

        return $images;
    }

    private function crawlNews(int $limit): array
    {
        $links = [];
        $seen = [];

        foreach (self::NEWS_SOURCES as $source) {
            if (count($links) >= $limit) {
                break;
            }

            $html = $this->httpGet(self::BASE.$source['path']);

            if ($html === null) {
                $this->warnings[] = 'News category unavailable: '.$source['path'];
                $this->groupIncomplete['news'] = true;

                continue;
            }

            $xpath = $this->xpath($html);
            $pageLinks = 0;

            foreach ($xpath->query('//div[contains(@class,"news-list")]//a[@data-details]') as $anchor) {
                if (! $anchor instanceof \DOMElement) {
                    continue;
                }

                if (count($links) >= $limit) {
                    break 2;
                }

                $url = $this->absoluteUrl($anchor->getAttribute('data-details'));

                if ($url !== null && isset($seen[$url])) {
                    $this->groupDuplicates['news']++;

                    continue;
                }

                // Count the candidate before validating it: an anchor we cannot
                // parse is missing content, not an absent upstream link.
                $pageLinks++;
                $title = $this->normaliseText($anchor->getAttribute('title') ?: $anchor->textContent);

                if ($url === null || $title === '') {
                    $this->groupIncomplete['news'] = true;

                    continue;
                }

                $seen[$url] = true;
                $links[] = [
                    'url' => $url,
                    'title' => $title,
                    'category' => $source['label'],
                ];
            }

            $this->groupExpected['news'] += $pageLinks;

            if ($pageLinks === 0) {
                $this->groupIncomplete['news'] = true;
            }
        }

        $records = [];

        foreach ($links as $index => $link) {
            $record = $this->fetchNewsDetail($link, $index + 1);

            if ($record !== null) {
                $records[] = $record;
            } else {
                $this->groupIncomplete['news'] = true;
            }
        }

        if (count($records) < count($links)) {
            $this->groupIncomplete['news'] = true;
        }

        return $records;
    }

    private function fetchNewsDetail(array $link, int $sortOrder): ?array
    {
        $html = $this->httpGet($link['url'], true);

        if ($html === null || stripos($html, 'detail-news') === false) {
            $html = $this->httpGet($link['url']);
        }

        if ($html === null) {
            $this->warnings[] = 'News detail unavailable: '.$link['url'];

            return null;
        }

        $xpath = $this->xpath($html);
        $root = $xpath->query('//div[contains(@class,"detail-news")]')->item(0);

        if (! $root instanceof \DOMNode) {
            $this->warnings[] = 'News body not rendered: '.$link['url'];

            return null;
        }

        $titleNode = $xpath->query('.//div[contains(@class,"news-text")]//h3', $root)->item(0);
        $title = $titleNode instanceof \DOMNode
            ? $this->normaliseText($titleNode->textContent)
            : $link['title'];

        if ($title === '') {
            $title = $link['title'];
        }

        $bodyNode = $xpath->query('.//div[contains(@class,"news-text")]', $root)->item(0);
        $bodyHtml = $bodyNode instanceof \DOMNode ? $this->innerHtml($bodyNode) : '';

        $bodyHtml = preg_replace('#<h3\b[^>]*>.*?</h3>#is', '', $bodyHtml, 1) ?? $bodyHtml;
        $bodyHtml = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $bodyHtml) ?? $bodyHtml;

        $imageUrls = [];

        if ($bodyNode instanceof \DOMNode) {
            foreach ($xpath->query('.//img', $bodyNode) as $img) {
                if (! $img instanceof \DOMElement) {
                    continue;
                }

                $src = $this->absoluteUrl($img->getAttribute('src'));

                if ($src !== null && ! in_array($src, $imageUrls, true)) {
                    $imageUrls[] = $src;
                }
            }
        }

        $intro = '';

        if ($bodyNode instanceof \DOMNode) {
            foreach ($xpath->query('.//p', $bodyNode) as $paragraph) {
                if (! $paragraph instanceof \DOMNode) {
                    continue;
                }

                $candidate = HtmlSanitizerService::plainText($this->innerHtml($paragraph));

                if (mb_strlen($candidate) >= 40) {
                    $intro = $candidate;
                    break;
                }
            }
        }

        $plainBody = HtmlSanitizerService::plainText($bodyHtml);

        if ($intro === '') {
            $intro = Str::limit($plainBody, 300, '…');
        }

        return [
            'type' => 'news',
            'source_key' => $link['url'],
            'source_id' => null,
            'category_id' => self::NEWS_CATEGORY_ID,
            'category' => $link['category'],
            'title_vi' => $title,
            'title_en' => $title,
            'slug_base' => Str::slug($title),
            'summary' => Str::limit($intro, 480, '…'),
            'intro' => Str::limit($intro, 480, '…'),
            'body_html' => $bodyHtml,
            'content_html' => '',
            'cover_url' => $imageUrls[0] ?? null,
            'image_urls' => $imageUrls,
            'gallery_urls' => [],
            'published_at' => $this->extractDate($plainBody) ?? now(),
            'sort_order' => $sortOrder,
            'is_hot' => $sortOrder <= 5,
        ];
    }

    private function crawlLeadership(int $limit): array
    {
        $html = $this->httpGet(self::BASE.self::LEADERSHIP_SOURCE);

        if ($html === null || $this->isNotFoundPage($html)) {
            $this->warnings[] = 'Leadership page unavailable: '.self::LEADERSHIP_SOURCE;
            $this->groupIncomplete['leadership'] = true;

            return [];
        }

        $xpath = $this->xpath($html);
        $blocks = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " leader ")]');
        $this->groupExpected['leadership'] = $blocks->length;
        $records = [];
        $seen = [];

        foreach ($blocks as $block) {
            if (count($records) >= $limit) {
                break;
            }

            $nameNode = $xpath->query('.//div[contains(@class,"leader-text")]//h3', $block)->item(0);
            $imageNode = $xpath->query('.//div[contains(@class,"leader-pic")]//img', $block)->item(0);
            $textNode = $xpath->query('.//div[contains(@class,"leader-text")]//p', $block)->item(0);

            if (! $nameNode instanceof \DOMNode || ! $imageNode instanceof \DOMElement || ! $textNode instanceof \DOMNode) {
                $this->groupIncomplete['leadership'] = true;

                continue;
            }

            $name = trim((string) preg_replace('/^Đồng chí\s+/u', '', $this->normaliseText($nameNode->textContent)));
            $text = $this->normaliseText($textNode->textContent);
            $imageUrl = $this->absoluteUrl($imageNode->getAttribute('src'));

            if ($name === '' || $imageUrl === null) {
                $this->groupIncomplete['leadership'] = true;

                continue;
            }

            $role = null;

            if (preg_match('/Chức vụ:\s*(.+)$/u', $text, $matches)) {
                $role = $this->normaliseText($matches[1]);
            }

            if ($role === null || $role === '') {
                $this->groupIncomplete['leadership'] = true;

                continue;
            }

            $rank = null;

            if (preg_match('/Cấp bậc:\s*(.+?)\s*Chức vụ:/u', $text, $matches)) {
                $rank = $this->nullIfBlank($this->normaliseText($matches[1]));
            }

            $birthYear = null;

            if (preg_match('/Năm sinh:\s*(\d{4})/u', $text, $matches)) {
                $birthYear = (int) $matches[1];
            }

            $slugBase = Str::slug($name);

            if (isset($seen[$slugBase])) {
                $this->groupDuplicates['leadership']++;

                continue;
            }

            $seen[$slugBase] = true;

            $records[] = [
                'type' => 'leadership',
                'source_key' => self::BASE.self::LEADERSHIP_SOURCE.'#'.$slugBase,
                'source_id' => null,
                'title_vi' => $name,
                'slug_base' => $slugBase,
                'role' => $role,
                'military_rank' => $rank,
                'leadership_group' => preg_match('/Chủ tịch|Giám đốc Công ty|Phó Giám đốc|Kiểm soát viên/u', $role)
                    ? 'board'
                    : 'department_heads',
                'bio' => $birthYear !== null ? 'Năm sinh: '.$birthYear : null,
                'image_url' => $imageUrl,
                'image_required' => true,
                'sort_order' => count($records) + 1,
            ];
        }

        return $records;
    }

    private function crawlSubsidiaries(int $limit): array
    {
        $html = $this->httpGet(self::BASE.self::SUBSIDIARY_SOURCE);

        if ($html === null || $this->isNotFoundPage($html)) {
            $this->warnings[] = 'Subsidiary page unavailable: '.self::SUBSIDIARY_SOURCE;
            $this->groupIncomplete['subsidiaries'] = true;

            return [];
        }

        $xpath = $this->xpath($html);
        $blocks = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " member-box ")]');
        $this->groupExpected['subsidiaries'] = $blocks->length;
        $records = [];
        $seen = [];

        foreach ($blocks as $block) {
            if (count($records) >= $limit) {
                break;
            }

            if (! $block instanceof \DOMElement) {
                $this->groupIncomplete['subsidiaries'] = true;

                continue;
            }

            $sourceId = trim($block->getAttribute('id'));
            $nameNode = $xpath->query('.//h3', $block)->item(0);
            $imageNode = $xpath->query('.//div[contains(@class,"member-pic")]//img', $block)->item(0);
            $bodyNode = $xpath->query('.//p', $block)->item(0);

            if (! $nameNode instanceof \DOMNode || ! $imageNode instanceof \DOMElement || ! $bodyNode instanceof \DOMNode) {
                $this->groupIncomplete['subsidiaries'] = true;

                continue;
            }

            $name = $this->normaliseText($nameNode->textContent);
            $imageUrl = $this->absoluteUrl($imageNode->getAttribute('src'));
            $slugBase = Str::slug($name);

            if ($name === '' || $imageUrl === null || $slugBase === '' || isset($seen[$slugBase])) {
                $this->groupIncomplete['subsidiaries'] = true;

                continue;
            }

            $seen[$slugBase] = true;
            $bodyHtml = HtmlSanitizerService::clean($this->innerHtml($bodyNode));
            $plain = HtmlSanitizerService::plainText($bodyHtml);
            $address = null;

            if (preg_match('/Trụ sở của xí nghiệp:\s*(.+)$/iu', $plain, $matches)) {
                $address = Str::limit($this->normaliseText($matches[1]), 255, '');
            }

            $mission = null;

            if (preg_match('/Nhiệm vụ:\s*(.+?)\s*Trụ sở của xí nghiệp:/isu', $plain, $matches)) {
                $mission = Str::limit($this->normaliseText($matches[1]), 255, '…');
            }

            $detailUrl = null;

            if ($sourceId !== '') {
                $anchor = $xpath->query('//div[contains(@class,"sub-member")]//a[@data-open="'.$sourceId.'"]')->item(0);

                if ($anchor instanceof \DOMElement) {
                    $detailUrl = $this->absoluteUrl($anchor->getAttribute('href'));
                }
            }

            $records[] = [
                'type' => 'subsidiary',
                'source_key' => $detailUrl ?? self::BASE.self::SUBSIDIARY_SOURCE.'#'.$slugBase,
                'source_id' => $sourceId !== '' ? $sourceId : null,
                'title_vi' => $name,
                'slug_base' => $slugBase,
                'short_intro' => $mission,
                'content_html' => $bodyHtml,
                'address' => $address,
                'region' => $address !== null && str_contains($address, 'Hà Nội') ? 'mien-bac' : 'mien-nam',
                'image_url' => $imageUrl,
                'image_required' => true,
                'sort_order' => count($records) + 1,
            ];
        }

        return $records;
    }

    private function crawlHeroSlides(int $limit): array
    {
        $html = $this->httpGet(self::BASE.'/');

        if ($html === null || $this->isNotFoundPage($html)) {
            $this->warnings[] = 'Homepage unavailable for hero slides: /';
            $this->groupIncomplete['hero_slides'] = true;

            return [];
        }

        $xpath = $this->xpath($html);
        $blocks = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " bg-page ")]'
            .'//div[contains(concat(" ", normalize-space(@class), " "), " slide-full ")]'
            .'//div[contains(concat(" ", normalize-space(@class), " "), " bg ")]');
        $this->groupExpected['hero_slides'] = $blocks->length;
        $records = [];

        foreach ($blocks as $block) {
            if (count($records) >= $limit) {
                break;
            }

            $titleNode = $xpath->query('.//div[starts-with(@class,"title-")]', $block)->item(0);
            $imageNode = $xpath->query('.//img', $block)->item(0);

            if (! $titleNode instanceof \DOMNode || ! $imageNode instanceof \DOMElement) {
                $this->groupIncomplete['hero_slides'] = true;

                continue;
            }

            $title = HtmlSanitizerService::clean($this->innerHtml($titleNode));
            $imageUrl = $this->absoluteUrl($imageNode->getAttribute('src'));

            if ($title === '' || $imageUrl === null) {
                $this->groupIncomplete['hero_slides'] = true;

                continue;
            }

            $index = count($records) + 1;

            $records[] = [
                'type' => 'hero_slide',
                'source_key' => self::BASE.'/#hero-slide-'.$index,
                'source_id' => null,
                'title_vi' => $title,
                'slug_base' => 'hero-slide-'.$index,
                'description' => null,
                'image_url' => $imageUrl,
                'image_required' => true,
                'sort_order' => $index,
            ];
        }

        return $records;
    }

    private function crawlVideos(int $limit): array
    {
        $html = $this->httpGet(self::BASE.self::VIDEO_SOURCE);

        if ($html === null || $this->isNotFoundPage($html)) {
            $this->warnings[] = 'Video page unavailable: '.self::VIDEO_SOURCE;
            $this->groupIncomplete['videos'] = true;

            return [];
        }

        $xpath = $this->xpath($html);
        $blocks = $xpath->query('//div[@id="14"]//div[contains(concat(" ", normalize-space(@class), " "), " video-box ")]');
        $this->groupExpected['videos'] = $blocks->length;
        $records = [];
        $seen = [];

        foreach ($blocks as $block) {
            if (count($records) >= $limit) {
                break;
            }

            $titleNode = $xpath->query('.//h3', $block)->item(0);
            $posterNode = $xpath->query('.//div[contains(@class,"pic")]//img', $block)->item(0);
            $linkNode = $xpath->query('.//a[contains(@class,"player")]', $block)->item(0);

            if (! $titleNode instanceof \DOMNode || ! $posterNode instanceof \DOMElement || ! $linkNode instanceof \DOMElement) {
                $this->groupIncomplete['videos'] = true;

                continue;
            }

            $title = $this->normaliseText($titleNode->textContent);
            $posterUrl = $this->absoluteUrl($posterNode->getAttribute('src'));
            $detailUrl = $this->absoluteUrl($linkNode->getAttribute('href'));
            $videoId = $detailUrl !== null ? $this->fetchYoutubeId($detailUrl) : null;

            if ($title === '' || $posterUrl === null || $detailUrl === null || $videoId === null || isset($seen[$videoId])) {
                if ($videoId !== null) {
                    $this->groupDuplicates['videos']++;
                }

                $this->groupIncomplete['videos'] = true;

                continue;
            }

            if (! $this->verifyYoutubeVideo($videoId)) {
                $this->warnings[] = 'YouTube video is not live, skipped: '.$detailUrl;
                $this->groupIncomplete['videos'] = true;

                continue;
            }

            $seen[$videoId] = true;

            $records[] = [
                'type' => 'video',
                'source_key' => $detailUrl,
                'source_id' => $videoId,
                'title_vi' => $title,
                'slug_base' => Str::slug($title),
                'youtube_id' => $videoId,
                'youtube_script' => 'https://www.youtube-nocookie.com/embed/'.$videoId,
                'description' => null,
                'image_url' => $posterUrl,
                'image_required' => true,
                'sort_order' => count($records) + 1,
            ];
        }

        return $records;
    }

    private function crawlHistory(int $limit): array
    {
        $html = $this->httpGet(self::BASE.self::HISTORY_SOURCE);

        if ($html === null || $this->isNotFoundPage($html)) {
            $this->warnings[] = 'History page unavailable: '.self::HISTORY_SOURCE;
            $this->groupIncomplete['history'] = true;

            return [];
        }

        $xpath = $this->xpath($html);
        $blocks = $xpath->query('//div[@id="2"]//div[contains(concat(" ", normalize-space(@class), " "), " stage ")]//li');
        $this->groupExpected['history'] = $blocks->length;
        $records = [];
        $fallbackYears = [1975, 1971, 1999, 2010];

        foreach ($blocks as $index => $block) {
            if (count($records) >= $limit) {
                break;
            }

            $titleNode = $xpath->query('.//div[contains(@class,"title-stage")]//h3', $block)->item(0);
            $bodyNode = $xpath->query('.//div[contains(@class,"content-stage")]', $block)->item(0);

            if (! $titleNode instanceof \DOMNode || ! $bodyNode instanceof \DOMNode) {
                $this->groupIncomplete['history'] = true;

                continue;
            }

            $title = $this->normaliseText($titleNode->textContent);
            $detailsHtml = HtmlSanitizerService::clean($this->innerHtml($bodyNode));
            $plain = HtmlSanitizerService::plainText($detailsHtml);

            if ($title === '' || $plain === '') {
                $this->groupIncomplete['history'] = true;

                continue;
            }

            $year = $fallbackYears[$index] ?? null;

            if (preg_match('/\b(\d{1,2})\/(\d{1,2})\/((?:19|20)\d{2})\b/u', $plain, $matches)) {
                $year = (int) $matches[3];
            }

            if ($year === null) {
                $this->groupIncomplete['history'] = true;

                continue;
            }

            $summary = Str::limit($plain, 300, '…');

            $records[] = [
                'type' => 'history',
                'source_key' => self::BASE.self::HISTORY_SOURCE.'#stage-'.(count($records) + 1),
                'source_id' => null,
                'title_vi' => $title,
                'slug_base' => Str::slug($title),
                'year' => $year,
                'summary' => $summary,
                'content_html' => $detailsHtml,
                'image_url' => self::BASE.'/pictures/about/history.jpg',
                'image_required' => false,
                'sort_order' => count($records) + 1,
            ];
        }

        return $records;
    }

    private function crawlRecruitment(int $limit): array
    {
        $html = $this->httpGet(self::BASE.self::RECRUITMENT_SOURCE);

        if ($html === null || $this->isNotFoundPage($html)) {
            $this->warnings[] = 'Recruitment page unavailable: '.self::RECRUITMENT_SOURCE;
            $this->groupIncomplete['recruitment'] = true;

            return [];
        }

        $xpath = $this->xpath($html);
        $contentNode = $xpath->query('//div[@id="2"]//div[contains(concat(" ", normalize-space(@class), " "), " content ")]')->item(0);

        if (! $contentNode instanceof \DOMNode) {
            $this->warnings[] = 'Recruitment positions block not rendered: '.self::RECRUITMENT_SOURCE;
            $this->groupIncomplete['recruitment'] = true;

            return [];
        }

        $paragraphs = [];

        foreach ($xpath->query('.//p', $contentNode) as $paragraph) {
            $text = $this->normaliseText($paragraph->textContent);

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }

        $plain = implode("\n", $paragraphs);
        $title = null;

        if (preg_match('/cần tuyển:\s*(.+?)\s*Yêu cầu:/isu', $plain, $matches)) {
            $title = $this->normaliseText($matches[1]);
        }

        if ($title === null || $title === '') {
            $this->warnings[] = 'Recruitment position title not found: '.self::RECRUITMENT_SOURCE;
            $this->groupIncomplete['recruitment'] = true;

            return [];
        }

        $this->groupExpected['recruitment'] = 1;
        $quantity = 1;

        if (preg_match('/^(\d+)\s+/u', $title, $matches)) {
            $quantity = max(1, (int) $matches[1]);
        }

        $requirements = null;
        $collecting = false;
        $requirementLines = [];

        foreach ($paragraphs as $text) {
            if (preg_match('/^Yêu cầu:/iu', $text)) {
                $collecting = true;

                continue;
            }

            if (str_starts_with($text, 'Hồ sơ ứng viên')) {
                $collecting = false;

                continue;
            }

            if ($collecting) {
                $requirementLines[] = $text;
            }
        }

        if ($requirementLines !== []) {
            $requirements = implode("\n", $requirementLines);
        }

        $workLocation = null;

        foreach ($paragraphs as $text) {
            if (str_starts_with($text, 'Hồ sơ ứng viên') && preg_match('/\(([^()]*Đinh Tiên Hoàng[^()]*)\)/u', $text, $matches)) {
                $workLocation = Str::limit($this->normaliseText($matches[1]), 255, '');
            }
        }

        $description = '';

        foreach ($paragraphs as $text) {
            $description .= '<p>'.htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p>';
        }

        $imageNode = $xpath->query('.//img', $contentNode)->item(0);
        $imageUrl = $imageNode instanceof \DOMElement
            ? $this->absoluteUrl($imageNode->getAttribute('src'))
            : null;

        $records = [[
            'type' => 'recruitment',
            'source_key' => self::BASE.self::RECRUITMENT_SOURCE.'#vi-tri-1',
            'source_id' => null,
            'title_vi' => $title,
            'slug_base' => Str::slug($title),
            'quantity' => $quantity,
            'requirements' => $requirements,
            'description_html' => HtmlSanitizerService::clean($description),
            'work_location' => $workLocation,
            'image_url' => $imageUrl,
            'image_required' => false,
            'sort_order' => 1,
        ]];

        return array_slice($records, 0, $limit);
    }

    /**
     * Equipment and capacity reports have no live page on company59.vn today.
     * Probing keeps the "no source" decision auditable without inventing rows.
     */
    private function probeGroupWithoutSource(string $group, string $path): array
    {
        $html = $this->httpGet(self::BASE.$path);

        if ($html !== null && ! $this->isNotFoundPage($html)) {
            $this->warnings[] = sprintf(
                'Live %s page exists at %s but no verified parser is configured; group left unchanged.',
                $group,
                $path
            );
        } else {
            $this->warnings[] = sprintf(
                'No live %s source at %s; group left unchanged (no placeholder content invented).',
                $group,
                $path
            );
        }

        $this->skippedGroups[$group] = true;
        $this->groupExpected[$group] = 0;

        return [];
    }

    private function isNotFoundPage(string $html): bool
    {
        return stripos($html, 'page-not-found') !== false
            || stripos($html, 'The page you requested cannot be found') !== false;
    }

    private function fetchYoutubeId(string $detailUrl): ?string
    {
        $html = $this->httpGet($detailUrl);

        if ($html === null) {
            $this->warnings[] = 'Video detail unavailable: '.$detailUrl;

            return null;
        }

        $xpath = $this->xpath($html);
        $iframe = $xpath->query('//iframe')->item(0);

        if (! $iframe instanceof \DOMElement) {
            $this->warnings[] = 'Video iframe missing: '.$detailUrl;

            return null;
        }

        $src = $iframe->getAttribute('src');

        if (! preg_match('#youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{6,20})#', $src, $matches)) {
            $this->warnings[] = 'Unsupported video embed: '.$detailUrl;

            return null;
        }

        return $matches[1];
    }

    /**
     * Verifies the embed against YouTube's public oEmbed endpoint. The host is
     * hard-coded and the id is regex-validated by fetchYoutubeId(), so this
     * narrow call does not widen the general SSRF allowlist.
     */
    private function verifyYoutubeVideo(string $videoId): bool
    {
        if (preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId) !== 1) {
            return false;
        }

        $this->throttle();
        $this->httpRequests++;

        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                ->timeout(10)
                ->withoutRedirecting()
                ->get('https://www.youtube.com/oembed', [
                    'url' => 'https://www.youtube.com/watch?v='.$videoId,
                    'format' => 'json',
                ]);

            if (! $response->successful()) {
                $this->warnings[] = 'YouTube oEmbed HTTP '.$response->status().' for '.$videoId;

                return false;
            }

            $payload = $response->json();

            return is_array($payload)
                && ($payload['type'] ?? null) === 'video'
                && trim((string) ($payload['title'] ?? '')) !== '';
        } catch (Throwable $exception) {
            $this->warnings[] = 'YouTube oEmbed error for '.$videoId.' — '.$exception->getMessage();

            return false;
        }
    }

    private function prepareSimpleRecordMedia(array &$record): void
    {
        if (! $this->write) {
            $this->mediaPlanned += 1;
            $record['cover'] = $record['image_url'] ?? null;

            return;
        }

        $cover = $this->localise($record['image_url'] ?? null, $record['slug_base'] ?? '');

        if ($cover === null && ! empty($record['image_required'])) {
            $this->warnings[] = 'Image unavailable, record skipped: '.$record['title_vi'];
            $record['skip'] = true;

            return;
        }

        $record['cover'] = $cover;
    }

    private function prepareMedia(array &$records): void
    {
        foreach ($records['projects'] as &$record) {
            $this->prepareProjectRecordMedia($record);
        }
        unset($record);

        foreach ($records['investments'] as &$record) {
            $this->prepareProjectRecordMedia($record);
        }
        unset($record);

        foreach (['leadership', 'subsidiaries', 'hero_slides', 'videos', 'history', 'recruitment'] as $group) {
            foreach ($records[$group] as &$record) {
                $this->prepareSimpleRecordMedia($record);
            }
            unset($record);
        }

        foreach ($records['news'] as &$record) {
            if (! $this->write) {
                $this->mediaPlanned += count($record['image_urls']);
                $record['cover'] = $record['cover_url'];
                $record['content_html'] = HtmlSanitizerService::clean($record['body_html']);

                continue;
            }

            $map = [];

            foreach ($record['image_urls'] as $url) {
                $path = $this->localise($url, $record['slug_base']);

                if ($path !== null) {
                    $map[$url] = $path;
                }
            }

            $record['cover'] = $record['cover_url'] !== null ? ($map[$record['cover_url']] ?? null) : null;
            $record['content_html'] = $this->rewriteBodyImages($record['body_html'], $map);

            if ($record['cover'] === null) {
                $record['cover'] = 'images/hero/hero_banner_civil_landmark.jpg';
            }
        }
        unset($record);
    }

    private function prepareProjectRecordMedia(array &$record): void
    {
        $galleryUrls = $record['gallery_urls'] ?? null;
        $galleryKnown = is_array($galleryUrls);

        if (! $this->write) {
            $this->mediaPlanned += 1 + ($galleryKnown ? count($galleryUrls) : 0);
            $record['cover'] = $record['cover_url'];
            $record['gallery'] = $galleryKnown ? $galleryUrls : null;

            if (! $galleryKnown) {
                $record['gallery_unknown'] = true;
            }

            return;
        }

        $cover = $this->localise($record['cover_url'], $record['slug_base']);

        if ($cover === null) {
            $this->warnings[] = 'Cover unavailable, record skipped: '.$record['title_vi'];
            $record['skip'] = true;

            return;
        }

        $record['cover'] = $cover;

        if (! $galleryKnown) {
            // The gallery page could not be read: never delete the existing rows.
            $record['gallery'] = null;
            $record['gallery_unknown'] = true;

            return;
        }

        $gallery = [];
        $failed = false;

        foreach ($galleryUrls as $url) {
            $path = $this->localise($url, $record['slug_base']);

            if ($path === null) {
                $failed = true;

                continue;
            }

            if ($path !== $cover) {
                $gallery[] = $path;
            }
        }

        if ($failed) {
            // A partial gallery is not the upstream gallery, but the images
            // that did localise are still valid. Keep the rows we already have
            // and merge the successful subset in instead of dropping them.
            $this->warnings[] = 'Gallery image unavailable, merging localized images: '.$record['title_vi'];
            $record['gallery'] = array_values(array_unique($gallery));
            $record['gallery_merge'] = true;

            return;
        }

        $record['gallery'] = array_values(array_unique($gallery));
    }

    private function localise(?string $url, string $slugBase): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = $this->absoluteUrl($url);

        if ($url === null) {
            return null;
        }

        if (! $this->write) {
            return null;
        }

        if (! $this->freshMedia && isset($this->mediaByUrl[$url])) {
            $cached = (string) $this->mediaByUrl[$url]['path'];

            if (Storage::disk('public')->exists('production_sync/'.basename($cached))) {
                $this->mediaLog[$url] = $this->mediaByUrl[$url];

                return $cached;
            }
        }

        $origin = 'download';
        $bytes = null;
        $local = $this->findRepositoryImage($url);

        if ($local !== null) {
            $bytes = @file_get_contents($local);
            $origin = 'repository';
        }

        if ($bytes === false || $bytes === null || $bytes === '') {
            $bytes = $this->httpGet($url);
            $origin = 'download';
        }

        if (! is_string($bytes) || $bytes === '') {
            $this->warnings[] = 'Image download failed: '.$url;

            return null;
        }

        $info = @getimagesizefromstring($bytes);

        if ($info === false) {
            $this->warnings[] = 'Not an image, skipped: '.$url;

            return null;
        }

        $sha = hash('sha256', $bytes);

        if (isset($this->mediaBySha[$sha])) {
            $existing = $this->mediaBySha[$sha];

            if (Storage::disk('public')->exists('production_sync/'.basename($existing))) {
                $this->mediaByUrl[$url] = ['url' => $url, 'sha256' => $sha, 'path' => $existing, 'origin' => $origin];
                $this->mediaLog[$url] = $this->mediaByUrl[$url];

                return $existing;
            }
        }

        $extension = $this->imageExtension((int) $info[2]);
        $path = (string) parse_url($url, PHP_URL_PATH);
        $segments = array_values(array_filter(explode('/', trim(rawurldecode($path), '/'))));
        $filenameBase = Str::slug(implode('-', array_slice($segments, -4)));

        if ($filenameBase === '') {
            $filenameBase = Str::slug($slugBase);
        }

        $filenameBase = Str::limit($filenameBase !== '' ? $filenameBase : 'image', 80, '');
        $filename = $filenameBase.'-'.substr($sha, 0, 16).'.'.$extension;
        $relative = 'production_sync/'.$filename;
        $path = 'storage/'.$relative;

        Storage::disk('public')->makeDirectory('production_sync');
        Storage::disk('public')->put($relative, $bytes);

        $this->mediaBySha[$sha] = $path;
        $this->mediaByUrl[$url] = [
            'url' => $url,
            'sha256' => $sha,
            'path' => $path,
            'bytes' => strlen($bytes),
            'mime' => (string) ($info['mime'] ?? 'application/octet-stream'),
            'origin' => $origin,
        ];
        $this->mediaLog[$url] = $this->mediaByUrl[$url];

        return $path;
    }

    private function findRepositoryImage(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        $relative = ltrim(rawurldecode($path), '/');

        if (! str_starts_with($relative, 'pictures/')) {
            return null;
        }

        $candidates = [public_path($relative)];

        $aliases = [
            'logo-min.png' => 'logo-vi-m.png',
            'logo-en-min.png' => 'logo-en-m.png',
        ];

        $basename = basename($relative);

        if (isset($aliases[$basename])) {
            $candidates[] = public_path(dirname($relative).'/'.$aliases[$basename]);
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && @getimagesize($candidate) !== false) {
                return $candidate;
            }
        }

        return null;
    }

    private function rewriteBodyImages(string $bodyHtml, array $map): string
    {
        if ($bodyHtml === '') {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="c59-ingest-root">'.$bodyHtml.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('c59-ingest-root');

        if (! $root instanceof \DOMElement) {
            return HtmlSanitizerService::clean($bodyHtml);
        }

        $remove = [];

        foreach ($root->getElementsByTagName('img') as $img) {
            $src = $this->absoluteUrl($img->getAttribute('src'));

            if ($src !== null && isset($map[$src])) {
                $img->setAttribute('src', $map[$src]);
                $img->removeAttribute('style');
                $img->removeAttribute('class');
            } else {
                $remove[] = $img;
            }
        }

        foreach ($remove as $img) {
            $img->parentNode?->removeChild($img);
        }

        $html = '';

        foreach ($root->childNodes as $child) {
            $html .= $dom->saveHTML($child);
        }

        return HtmlSanitizerService::clean($html);
    }

    private function persistProjects(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(
                Congtrinhxaydung::class,
                'congtrinhxaydung_id',
                $targetId,
                (string) $record['source_key']
            );
            $oldSlug = trim((string) ($model->slug ?? ''));

            $model->fill([
                'category_id' => $record['category_id'],
                'image' => $record['cover'],
                'image_og' => $record['cover'],
                'investor' => $this->nullIfBlank($record['investor']),
                'location' => $this->nullIfBlank($record['location']),
                'scale' => $this->nullIfBlank($record['scale']),
                'execution_time' => $this->nullIfBlank($record['execution_time']),
                'role' => null,
                'noibat' => $record['is_featured'] ? 1 : 0,
                'sort_order' => $record['sort_order'],
                'status' => 1,
                'custom_fields' => [
                    'source' => 'company59.vn',
                    'source_url' => $record['source_key'],
                    'source_id' => $record['source_id'],
                    'needs_translation_en' => true,
                ],
            ]);
            $model->slug = SlugService::uniqueSlug(
                SlugService::PROJECT,
                (string) $record['slug_base'],
                $model->congtrinhxaydung_id
            );
            $model->save();
            $this->recordSlugChange(SlugService::PROJECT, $oldSlug, (string) $model->slug);

            $id = (int) $model->congtrinhxaydung_id;

            $this->upsertDescription('congtrinhxaydung_description', 'congtrinhxaydung_id', $id, $record);
            $this->replaceGallery(
                CongtrinhxaydungImage::class,
                'congtrinhxaydung_id',
                $id,
                $record['gallery'],
                $record['title_vi'],
                ! empty($record['gallery_merge'])
            );
            $this->upsertAlias('congtrinhxaydung_id='.$id, (string) $model->slug);
            $this->recordContentRedirects(SlugService::PROJECT, (string) $model->slug, (string) $record['source_key']);

            $persisted[] = [
                'id' => $id,
                'source_id' => $record['source_id'],
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'slug' => $model->slug,
                'sort_order' => $record['sort_order'],
                'featured' => (bool) $record['is_featured'],
                'image' => $record['cover'],
                'gallery' => is_array($record['gallery']) ? count($record['gallery']) : null,
            ];
        }

        return $persisted;
    }

    private function persistInvestments(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(
                Duandautu::class,
                'duandautu_id',
                $targetId,
                (string) $record['source_key']
            );
            $oldSlug = trim((string) ($model->slug ?? ''));

            $model->fill([
                'category_id' => 0,
                'image' => $record['cover'],
                'image_og' => $record['cover'],
                'total_capital' => $this->nullIfBlank($record['total_capital']),
                'location' => $this->nullIfBlank($record['location']),
                'land_area' => $this->nullIfBlank($record['land_area']),
                'project_status' => null,
                'sort_order' => $record['sort_order'],
                'status' => 1,
                'custom_fields' => [
                    'source' => 'company59.vn',
                    'source_url' => $record['source_key'],
                    'source_id' => $record['source_id'],
                    'needs_translation_en' => true,
                ],
            ]);
            $model->slug = SlugService::uniqueSlug(
                SlugService::INVESTMENT,
                (string) $record['slug_base'],
                $model->duandautu_id
            );
            $model->save();
            $this->recordSlugChange(SlugService::INVESTMENT, $oldSlug, (string) $model->slug);

            $id = (int) $model->duandautu_id;

            $this->upsertDescription('duandautu_description', 'duandautu_id', $id, $record);
            $this->replaceGallery(
                DuandautuImage::class,
                'duandautu_id',
                $id,
                $record['gallery'],
                $record['title_vi'],
                ! empty($record['gallery_merge'])
            );
            $this->upsertAlias('duandautu_id='.$id, (string) $model->slug);
            $this->recordContentRedirects(SlugService::INVESTMENT, (string) $model->slug, (string) $record['source_key']);

            $persisted[] = [
                'id' => $id,
                'source_id' => $record['source_id'],
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'slug' => $model->slug,
                'sort_order' => $record['sort_order'],
                'image' => $record['cover'],
                'gallery' => is_array($record['gallery']) ? count($record['gallery']) : null,
            ];
        }

        return $persisted;
    }

    private function persistNews(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(
                News::class,
                'news_id',
                $targetId,
                (string) $record['source_key']
            );
            $oldSlug = trim((string) ($model->slug ?? ''));

            $model->fill([
                'category_id' => $record['category_id'],
                'image' => $record['cover'],
                'image_og' => $record['cover'],
                'tinhot' => $record['is_hot'] ? 1 : 0,
                'sort_order' => $record['sort_order'],
                'status' => 1,
            ]);
            $model->slug = SlugService::uniqueSlug(
                SlugService::NEWS,
                (string) $record['slug_base'],
                $model->news_id
            );

            $model->created_at = $record['published_at'];
            $model->save();
            $this->recordSlugChange(SlugService::NEWS, $oldSlug, (string) $model->slug);

            $id = (int) $model->news_id;

            NewsImage::query()->where('news_id', $id)->delete();
            $this->upsertDescription('news_description', 'news_id', $id, $record);
            $this->upsertAlias('news_id='.$id, (string) $model->slug);
            $this->recordContentRedirects(SlugService::NEWS, (string) $model->slug, (string) $record['source_key']);

            $persisted[] = [
                'id' => $id,
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'slug' => $model->slug,
                'sort_order' => $record['sort_order'],
                'hot' => (bool) $record['is_hot'],
                'image' => $record['cover'],
                'published_at' => $record['published_at']->toDateTimeString(),
            ];
        }

        return $persisted;
    }

    private function persistLeadership(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(Leadership::class, 'leadership_id', $targetId, (string) $record['source_key']);

            $model->fill([
                'avatar' => $record['cover'],
                'military_rank' => $this->nullIfBlank($record['military_rank']),
                'leadership_group' => $record['leadership_group'],
                'projects_count' => 0,
                'experience_years' => 0,
                'awards_count' => 0,
                'sort_order' => $record['sort_order'],
                'status' => 1,
            ]);
            $model->save();

            $id = (int) $model->leadership_id;

            $this->upsertLocalizedRow('leadership_description', 'leadership_id', $id, [
                'name' => $record['title_vi'],
                'role' => $record['role'],
                'bio' => $record['bio'],
                'credentials' => null,
            ]);

            $persisted[] = [
                'id' => $id,
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'role' => $record['role'],
                'sort_order' => $record['sort_order'],
                'image' => $record['cover'],
            ];
        }

        return $persisted;
    }

    private function persistSubsidiaries(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(Congtythanhvien::class, 'congtythanhvien_id', $targetId, (string) $record['source_key']);
            $oldSlug = trim((string) ($model->slug ?? ''));

            $model->fill([
                'logo' => null,
                'image' => $record['cover'],
                'image_og' => $record['cover'],
                'region' => $record['region'],
                'phone' => null,
                'email' => null,
                'website' => null,
                'address' => $this->nullIfBlank($record['address']),
                'established_year' => null,
                'sort_order' => $record['sort_order'],
                'status' => 1,
            ]);
            $model->slug = SlugService::uniqueSlug(SlugService::SUBSIDIARY, (string) $record['slug_base'], $model->congtythanhvien_id);
            $model->save();
            $this->recordSlugChange(SlugService::SUBSIDIARY, $oldSlug, (string) $model->slug);

            $id = (int) $model->congtythanhvien_id;

            $this->upsertLocalizedRow('congtythanhvien_description', 'congtythanhvien_id', $id, [
                'name' => $record['title_vi'],
                'short_intro' => $record['short_intro'],
                'description' => $record['content_html'],
                'key_projects' => null,
                'meta_title' => Str::limit($record['title_vi'], 255, ''),
                'meta_description' => Str::limit((string) $record['short_intro'], 160, ''),
            ]);

            $this->upsertAlias('congtythanhvien_id='.$id, (string) $model->slug);
            $this->recordContentRedirects(SlugService::SUBSIDIARY, (string) $model->slug, (string) $record['source_key']);

            $persisted[] = [
                'id' => $id,
                'source_id' => $record['source_id'],
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'slug' => $model->slug,
                'sort_order' => $record['sort_order'],
                'image' => $record['cover'],
            ];
        }

        return $persisted;
    }

    private function persistHeroSlides(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(HeroSlide::class, 'hero_slide_id', $targetId, (string) $record['source_key']);
            $model->fill([
                'background_image' => $record['cover'],
                'sort_order' => $record['sort_order'],
                'status' => 1,
            ]);
            $model->save();

            $id = (int) $model->hero_slide_id;

            $this->upsertLocalizedRow('hero_slide_description', 'hero_slide_id', $id, [
                'title' => $record['title_vi'],
                'description' => $record['description'],
                'badge_text_1' => null,
                'badge_icon_1' => null,
                'badge_text_2' => null,
                'badge_icon_2' => null,
                'cta_primary_text' => null,
                'cta_primary_link' => null,
                'cta_primary_icon' => null,
                'cta_secondary_text' => null,
                'cta_secondary_link' => null,
            ]);

            $persisted[] = [
                'id' => $id,
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'sort_order' => $record['sort_order'],
                'image' => $record['cover'],
            ];
        }

        return $persisted;
    }

    private function persistVideos(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(Video::class, 'video_id', $targetId, (string) $record['source_key']);
            $model->fill([
                'image_poster' => $record['cover'],
                'video_type' => 'youtube',
                'youtube_script' => $record['youtube_script'],
                'filename_mp4' => null,
                'filename_webm' => null,
                'isftp' => 0,
                'ishome' => 1,
                'related_module' => null,
                'related_id' => null,
                'sort_order' => $record['sort_order'],
                'status' => 1,
            ]);
            $model->save();

            $id = (int) $model->video_id;

            $this->upsertLocalizedRow('video_description', 'video_id', $id, [
                'name' => $record['title_vi'],
                'description' => $record['description'],
            ]);

            $persisted[] = [
                'id' => $id,
                'source_key' => $record['source_key'],
                'source_id' => $record['source_id'],
                'title' => $record['title_vi'],
                'youtube_id' => $record['youtube_id'],
                'sort_order' => $record['sort_order'],
                'image' => $record['cover'],
            ];
        }

        return $persisted;
    }

    private function persistHistory(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(HistoryTimeline::class, 'timeline_id', $targetId, (string) $record['source_key']);
            $model->fill([
                'year' => $record['year'],
                'image' => $record['cover'],
                'sort_order' => $record['sort_order'],
                'status' => 1,
            ]);
            $model->save();

            $id = (int) $model->timeline_id;

            $this->upsertLocalizedRow('history_timeline_description', 'timeline_id', $id, [
                'title' => $record['title_vi'],
                'summary' => $record['summary'],
                'details' => $record['content_html'],
            ]);

            $persisted[] = [
                'id' => $id,
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'year' => $record['year'],
                'sort_order' => $record['sort_order'],
                'image' => $record['cover'],
            ];
        }

        return $persisted;
    }

    private function persistRecruitment(array $records): array
    {
        $persisted = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $targetId = (int) $record['sort_order'];
            $model = $this->resolveModel(Recruitment::class, 'recruitment_id', $targetId, (string) $record['source_key']);
            $model->fill([
                'cate' => 0,
                'image_og' => $record['cover'],
                'deadline' => null,
                'quantity' => $record['quantity'],
                'salary_range' => null,
                'work_location' => $this->nullIfBlank($record['work_location']),
                'sort_order' => $record['sort_order'],
                'status' => 1,
            ]);
            $model->save();

            $id = (int) $model->recruitment_id;

            $this->upsertLocalizedRow('recruitment_description', 'recruitment_id', $id, [
                'title' => $record['title_vi'],
                'department' => null,
                'requirements' => $record['requirements'],
                'benefits' => null,
                'description' => $record['description_html'],
                'pdf' => null,
                'meta_title' => Str::limit($record['title_vi'], 255, ''),
                'meta_description' => Str::limit((string) $record['requirements'], 160, ''),
                'meta_keyword' => null,
                'meta_title_og' => null,
                'meta_description_og' => null,
            ]);

            $persisted[] = [
                'id' => $id,
                'source_key' => $record['source_key'],
                'title' => $record['title_vi'],
                'quantity' => $record['quantity'],
                'sort_order' => $record['sort_order'],
                'image' => $record['cover'],
            ];
        }

        return $persisted;
    }

    /**
     * VI is canonical. The same payload is written to language 2 as a
     * documented fallback until an owner-approved EN translation exists.
     */
    private function upsertLocalizedRow(string $table, string $key, int $id, array $payload): void
    {
        $now = now();

        foreach ([1, 2] as $languageId) {
            DB::table($table)->updateOrInsert(
                [$key => $id, 'language_id' => $languageId],
                $payload + ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    private function persistedCorporateGroups(array $persisted): bool
    {
        foreach (['leadership', 'subsidiaries', 'hero_slides', 'videos', 'history', 'recruitment'] as $group) {
            if (! empty($persisted[$group])) {
                return true;
            }
        }

        return false;
    }

    private function resolveModel(string $class, string $keyColumn, int $targetId, string $sourceKey): object
    {
        /** @var object|null $existing */
        $existing = $class::query()->where('migration_source_key', $sourceKey)->first();

        if ($existing !== null) {
            return $existing;
        }

        /** @var object|null $candidate */
        $candidate = $class::query()->where($keyColumn, $targetId)->first();

        if ($candidate !== null
            && trim((string) $candidate->migration_source_key) === ''
            && $this->isDemoContent($candidate->getTable(), $keyColumn, $candidate)) {
            $candidate->migration_source_key = $sourceKey;
            $candidate->save();

            return $candidate;
        }

        /** @var object $model */
        $model = new $class;
        $model->migration_source_key = $sourceKey;

        if ($candidate === null) {
            $model->{$keyColumn} = $targetId;
        }

        return $model;
    }

    /**
     * Demo rows are the only rows this command may overwrite or delete by ID.
     * The demo-content manifest supplies both the seeded ID range and the
     * signature content (e.g. mock hero paths) that must still match.
     */
    private function isDemoContent(string $table, string $keyColumn, object $row): bool
    {
        foreach ($this->demoManifest()['demo_records'] ?? [] as $demoRecord) {
            if (! is_array($demoRecord) || ($demoRecord['table'] ?? null) !== $table) {
                continue;
            }

            $ids = array_map('intval', (array) ($demoRecord['ids'] ?? []));

            if (! in_array((int) ($row->{$keyColumn} ?? 0), $ids, true)) {
                continue;
            }

            $signature = $demoRecord['signature'] ?? null;

            if (! is_array($signature) || ! is_string($signature['column'] ?? null)) {
                return false;
            }

            $value = trim((string) ($row->{$signature['column']} ?? ''));

            if ($value === '') {
                return false;
            }

            foreach ((array) ($signature['values'] ?? []) as $demoValue) {
                if (strcasecmp($value, (string) $demoValue) === 0) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function demoManifest(): array
    {
        if ($this->demoManifest === null) {
            $path = database_path('seeders/demo-content-manifest.php');
            $this->demoManifest = File::exists($path) ? (array) require $path : ['demo_records' => []];
        }

        return $this->demoManifest;
    }

    private function upsertDescription(string $table, string $key, int $id, array $record): void
    {
        $now = now();
        $payload = [
            'name' => $record['title_vi'],
            'intro' => $record['summary'],
            'description' => $record['content_html'],
            'meta_title' => Str::limit($record['title_vi'], 255, ''),
            'meta_description' => Str::limit((string) $record['summary'], 160, ''),
            'updated_at' => $now,
        ];

        foreach ([1, 2] as $languageId) {
            DB::table($table)->updateOrInsert(
                [$key => $id, 'language_id' => $languageId],
                $payload + ['created_at' => $now]
            );
        }
    }

    private function replaceGallery(string $class, string $keyColumn, int $id, ?array $images, string $caption, bool $merge = false): void
    {
        if ($images === null) {
            // The upstream gallery could not be read; keep the rows we already have.
            return;
        }

        if ($merge) {
            $this->mergeGallery($class, $keyColumn, $id, $images, $caption);

            return;
        }

        $class::query()->where($keyColumn, $id)->delete();
        $now = now();

        foreach (array_values($images) as $index => $image) {
            $payload = [
                $keyColumn => $id,
                'image' => $image,
                'image_sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($class !== DuandautuImage::class) {
                $payload['caption'] = Str::limit($caption, 255, '');
            }

            $class::query()->create($payload);
        }
    }

    /**
     * Partial upstream gallery: keep every existing row and append only the
     * images that localised successfully. An empty existing gallery therefore
     * receives the successful subset.
     */
    private function mergeGallery(string $class, string $keyColumn, int $id, array $images, string $caption): void
    {
        $existing = $class::query()
            ->where($keyColumn, $id)
            ->orderBy('image_sort_order')
            ->get(['image', 'image_sort_order']);

        $known = $existing->pluck('image')->all();
        $sortOrder = (int) $existing->max('image_sort_order');
        $now = now();

        foreach (array_values($images) as $image) {
            if (in_array($image, $known, true)) {
                continue;
            }

            $payload = [
                $keyColumn => $id,
                'image' => $image,
                'image_sort_order' => ++$sortOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($class !== DuandautuImage::class) {
                $payload['caption'] = Str::limit($caption, 255, '');
            }

            $class::query()->create($payload);
            $known[] = $image;
        }
    }

    private function upsertAlias(string $query, string $slug): void
    {
        if (! Str::contains($query, '=')) {
            return;
        }

        DB::table('url_alias_description')->updateOrInsert(
            ['query' => $query, 'language_id' => 1],
            ['link_than_thien' => $slug, 'created_at' => now(), 'updated_at' => now()]
        );
    }

    private function recordContentRedirects(string $type, string $slug, string $sourceKey): void
    {
        $prefix = match ($type) {
            SlugService::PROJECT => '/cong-trinh/',
            SlugService::NEWS => '/tin-tuc/',
            SlugService::INVESTMENT => '/du-an-dau-tu/',
            SlugService::SUBSIDIARY => '/cong-ty-thanh-vien/',
            default => null,
        };

        if ($prefix === null) {
            return;
        }

        $target = $prefix.rawurlencode($slug);

        $path = parse_url($sourceKey, PHP_URL_PATH);

        // Project/investment source keys are gallery popup URLs; their path is
        // shared by every row and must never become a redirect source.
        if (is_string($path) && $path !== '' && ! str_contains($path, '_pic.html')) {
            $path = rawurldecode($path);
            $this->recordRedirect($path, $target);

            if (str_ends_with($path, '.html')) {
                $this->recordRedirect(substr($path, 0, -5), $target);
            }
        }
    }

    private function recordSlugChange(string $type, string $oldSlug, string $newSlug): void
    {
        $oldSlug = trim($oldSlug);
        $newSlug = trim($newSlug);

        if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
            return;
        }

        $prefix = '/'.SlugService::config($type)['prefix'].'/';
        $oldPath = $prefix.rawurlencode($oldSlug);
        $newPath = $prefix.rawurlencode($newSlug);

        // A->B then B->C: rows that already point at B must point at C, so no
        // visitor (or crawler) ever walks a chain of 301s.
        $this->collapseRedirects($oldPath, $newPath);
        $this->recordRedirect($oldPath, $newPath);
    }

    /**
     * Re-point every redirect that targeted the old canonical URL at the final
     * slug, and drop redirects whose source just became canonical.
     *
     * Idempotent, and scoped to the exact content path: the legacy "lorem
     * ipsum" 301 rows for other articles are never touched.
     */
    private function collapseRedirects(string $oldTarget, string $newTarget): void
    {
        if ($oldTarget === $newTarget) {
            return;
        }

        // The URL that just became canonical must not redirect at all. This
        // also prevents a rename back to a previous slug from creating a loop.
        DB::table('redirects')
            ->where('source_path', $newTarget)
            ->where('is_active', true)
            ->delete();

        DB::table('redirects')
            ->where('target_path', $oldTarget)
            ->where('is_active', true)
            ->update([
                'target_path' => $newTarget,
                'updated_at' => now(),
            ]);
    }

    private function recordRedirect(string $source, string $target): void
    {
        $source = '/'.ltrim($source, '/');

        if ($source === '/' || $source === $target || str_starts_with($source, '/storage/') || str_starts_with($source, '/images/')) {
            return;
        }

        if (strlen($source) > 512 || strlen($target) > 512) {
            return;
        }

        // The is_active guard lives in the write itself: an owner deactivation
        // that lands after any earlier read still wins, because this statement
        // then matches no row instead of retargeting or reactivating it.
        $updated = DB::table('redirects')
            ->where('source_path', $source)
            ->where('is_active', true)
            ->update([
                'target_path' => $target,
                'updated_at' => now(),
            ]);

        if ($updated > 0) {
            $this->redirects[$source] = $target;

            return;
        }

        // Nothing active was retargeted. Either the owner disabled this
        // redirect (a deliberate decision a reseed must not undo) or the
        // source has no row yet and needs an initial 301.
        if (DB::table('redirects')->where('source_path', $source)->exists()) {
            return;
        }

        // insertOrIgnore keeps the create atomic: the unique source_path index
        // absorbs a row another writer added after the existence check.
        $inserted = DB::table('redirects')->insertOrIgnore([
            'source_path' => $source,
            'target_path' => $target,
            'status_code' => 301,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted > 0) {
            $this->redirects[$source] = $target;
        }
    }

    private function pruneSupersededDemoRows(array $persisted, array $only): array
    {
        $pruned = array_fill_keys(array_keys(self::GROUPS), []);

        if (! $this->allowDestructive) {
            return $pruned;
        }

        $ranges = [
            'projects' => ['group' => 'projects', 'table' => 'congtrinhxaydung', 'key' => 'congtrinhxaydung_id', 'max' => 19, 'description' => 'congtrinhxaydung_description', 'image' => 'congtrinhxaydung_image', 'type' => SlugService::PROJECT],
            'investments' => ['group' => 'investments', 'table' => 'duandautu', 'key' => 'duandautu_id', 'max' => 8, 'description' => 'duandautu_description', 'image' => 'duandautu_image', 'type' => SlugService::INVESTMENT],
            'news' => ['group' => 'news', 'table' => 'news', 'key' => 'news_id', 'max' => 15, 'description' => 'news_description', 'image' => 'news_image', 'type' => SlugService::NEWS],
            'congtythanhvien' => ['group' => 'subsidiaries', 'table' => 'congtythanhvien', 'key' => 'congtythanhvien_id', 'max' => 6, 'description' => 'congtythanhvien_description', 'image' => null, 'type' => SlugService::SUBSIDIARY],
            'leadership' => ['group' => 'leadership', 'table' => 'leadership', 'key' => 'leadership_id', 'max' => 4, 'description' => 'leadership_description', 'image' => null, 'type' => null],
            'hero_slide' => ['group' => 'hero_slides', 'table' => 'hero_slide', 'key' => 'hero_slide_id', 'max' => 4, 'description' => 'hero_slide_description', 'image' => null, 'type' => null],
            'video' => ['group' => 'videos', 'table' => 'video', 'key' => 'video_id', 'max' => 2, 'description' => 'video_description', 'image' => null, 'type' => null],
            'equipment' => ['group' => 'equipment', 'table' => 'equipment', 'key' => 'equipment_id', 'max' => 8, 'description' => 'equipment_description', 'image' => null, 'type' => null],
            'history_timeline' => ['group' => 'history', 'table' => 'history_timeline', 'key' => 'timeline_id', 'max' => 4, 'description' => 'history_timeline_description', 'image' => null, 'type' => null],
            'capacity_report' => ['group' => 'capacity', 'table' => 'capacity_report', 'key' => 'report_id', 'max' => 4, 'description' => 'capacity_report_description', 'image' => null, 'type' => null],
            'recruitment' => ['group' => 'recruitment', 'table' => 'recruitment', 'key' => 'recruitment_id', 'max' => 3, 'description' => 'recruitment_description', 'image' => null, 'type' => null],
        ];

        foreach ($ranges as $range) {
            $group = $range['group'] ?? $range['table'];

            if (! in_array($group, $only, true)
                || ! empty($this->partialGroups[$group])
                || ! empty($this->skippedGroups[$group])) {
                continue;
            }

            $keptIds = array_map(
                static fn (array $row): int => (int) $row['id'],
                $persisted[$group] ?? []
            );

            $candidates = DB::table($range['table'])
                ->whereBetween($range['key'], [1, $range['max']])
                ->when($keptIds !== [], static fn ($query) => $query->whereNotIn($range['key'], $keptIds))
                ->where(function ($query): void {
                    $query->whereNull('migration_source_key')->orWhere('migration_source_key', '');
                })
                ->get();

            $ids = [];

            foreach ($candidates as $candidate) {
                if ($this->isDemoContent($range['table'], $range['key'], $candidate)) {
                    $ids[] = (int) $candidate->{$range['key']};
                }
            }

            foreach ($ids as $id) {
                DB::table($range['description'])->where($range['key'], $id)->delete();

                if (is_string($range['image']) && $range['image'] !== '') {
                    DB::table($range['image'])->where($range['key'], $id)->delete();
                }

                if (is_string($range['type'])) {
                    SlugService::deleteAliasesForEntity($range['type'], $id);
                }

                DB::table($range['table'])->where($range['key'], $id)->delete();
                $pruned[$group][] = $id;
            }
        }

        return $pruned;
    }

    private function renderPreview(array $records): void
    {
        $rows = [];

        foreach (self::GROUPS as $group => $label) {
            if (! in_array($group, $this->only, true)) {
                continue;
            }

            foreach ($records[$group] as $record) {
                $rows[] = [
                    $label,
                    (string) $record['sort_order'],
                    (string) ($record['source_id'] ?? '-'),
                    Str::limit($record['title_vi'], 58),
                    $record['cover'] ?? '',
                    (string) (is_array($record['gallery'] ?? null) ? count($record['gallery']) : 0),
                ];
            }
        }

        $this->table(['Group', '#', 'Source ID', 'Title', 'Cover', 'Gallery'], $rows);
    }

    private function mediaCount(array $records): int
    {
        $count = 0;

        foreach ($records as $record) {
            $count += 1 + (is_array($record['gallery'] ?? null) ? count($record['gallery']) : 0);
        }

        return $count;
    }

    private function writeNormalizedJson(array $records): void
    {
        $directory = storage_path('migration/company59/normalized/production_sync');
        File::ensureDirectoryExists($directory);

        $projectsPath = $directory.'/projects.json';
        $newsPath = $directory.'/news.json';
        $existingProjects = $this->readJsonList($projectsPath);
        $existingNews = $this->readJsonList($newsPath);

        $existingByKey = [];

        foreach (array_merge($existingProjects, $existingNews) as $entry) {
            if (is_array($entry) && is_string($entry['migration_source_key'] ?? null)) {
                $existingByKey[$entry['migration_source_key']] = $entry;
            }
        }

        $writeProjects = $this->canWriteJsonGroup('projects', $records['projects']);
        $writeInvestments = $this->canWriteJsonGroup('investments', $records['investments']);
        $writeNews = $this->canWriteJsonGroup('news', $records['news']);

        if ($writeProjects || $writeInvestments) {
            $projectRows = $writeProjects
                ? $this->normalizedProjects($records['projects'], 'construction', $existingByKey)
                : array_values(array_filter(
                    $existingProjects,
                    static fn ($entry): bool => is_array($entry) && ($entry['project_type'] ?? 'construction') !== 'investment'
                ));

            $investmentRows = $writeInvestments
                ? $this->normalizedProjects($records['investments'], 'investment', $existingByKey)
                : array_values(array_filter(
                    $existingProjects,
                    static fn ($entry): bool => is_array($entry) && ($entry['project_type'] ?? '') === 'investment'
                ));

            File::put(
                $projectsPath,
                json_encode(array_merge($projectRows, $investmentRows), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            );
        }

        if ($writeNews) {
            $news = [];

            foreach ($records['news'] as $record) {
                if (! empty($record['skip'])) {
                    continue;
                }

                $news[] = $this->normalizedNews($record, $existingByKey);
            }

            File::put(
                $newsPath,
                json_encode($news, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            );
        }
    }

    /**
     * A group is written only when this run fetched it completely. A failed or
     * empty fetch must never replace the previous migration JSON.
     */
    private function canWriteJsonGroup(string $group, array $records): bool
    {
        return in_array($group, $this->only, true)
            && empty($this->partialGroups[$group])
            && $records !== [];
    }

    /** @return list<array<string, mixed>> */
    private function normalizedProjects(array $records, string $type, array $existingByKey): array
    {
        $rows = [];

        foreach ($records as $record) {
            if (! empty($record['skip'])) {
                continue;
            }

            $rows[] = $this->normalizedProject($record, $type, $existingByKey);
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function readJsonList(string $path): array
    {
        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    }

    private function normalizedNews(array $record, array $existingByKey): array
    {
        return [
            'migration_source_key' => $record['source_key'],
            'category_id' => $record['category_id'],
            'title_vi' => $record['title_vi'],
            'title_en' => $record['title_en'],
            'slug' => Str::slug($record['title_vi']),
            'summary' => $record['summary'],
            'content_html' => $record['content_html'],
            'featured_image' => $record['cover'],
            'gallery_images' => $existingByKey[$record['source_key']]['gallery_images'] ?? [],
            'published_at' => $record['published_at']->toDateTimeString(),
            'is_hot' => (bool) $record['is_hot'],
            'is_active' => true,
            'sort_order' => $record['sort_order'],
        ];
    }

    private function normalizedProject(array $record, string $type, array $existingByKey = []): array
    {
        $existingGallery = $existingByKey[$record['source_key']]['gallery_images'] ?? [];
        $existingGallery = is_array($existingGallery) ? $existingGallery : [];
        $gallery = $record['gallery'] ?? null;

        if ($gallery === null) {
            $gallery = $existingGallery;
        } elseif (! empty($record['gallery_merge'])) {
            // Partial upstream gallery: the JSON must describe the same merged
            // state the database rows now have (keep old, append new).
            $gallery = array_values(array_unique(array_merge($existingGallery, $gallery)));
        }

        return [
            'migration_source_key' => $record['source_key'],
            'project_type' => $type,
            'category_id' => $record['category_id'],
            'title_vi' => $record['title_vi'],
            'title_en' => $record['title_en'],
            'slug' => Str::slug($record['title_vi']),
            'investor' => $record['investor'],
            'location' => $record['location'],
            'scale' => $record['scale'],
            'execution_time' => $record['execution_time'],
            'total_capital' => $record['total_capital'],
            'land_area' => $record['land_area'],
            'featured_image' => $record['cover'],
            'gallery_images' => $gallery,
            'summary' => $record['summary'],
            'content_html' => $record['content_html'],
            'is_featured' => (bool) $record['is_featured'],
            'is_active' => true,
            'sort_order' => $record['sort_order'],
        ];
    }

    private function writeReport(array $records, array $persisted, array $pruned): void
    {
        $directory = storage_path('migration/company59/reports');
        File::ensureDirectoryExists($directory);

        $report = [
            'generated_at' => now()->toIso8601String(),
            'source' => self::BASE,
            'mode' => $this->write ? 'write' : 'dry-run',
            'http_requests' => $this->httpRequests,
            'counts' => array_map('count', $records),
            'media' => array_values($this->mediaLog),
            'persisted' => $persisted,
            'pruned_demo_rows' => $pruned,
            'partial_groups' => array_keys($this->partialGroups),
            'skipped_groups' => array_keys($this->skippedGroups),
            'redirects' => $this->redirects,
            'warnings' => $this->warnings,
        ];

        File::put(
            $directory.'/production_sync_report.json',
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );

        $mediaItems = [];
        $mediaByUrl = [];

        // The media manifest is shared by every group. A group-scoped run must
        // merge its entries instead of dropping the cached mapping for the
        // groups it did not touch.
        $mediaPath = $directory.'/production_sync_media.json';

        if (File::exists($mediaPath)) {
            $existing = json_decode((string) File::get($mediaPath), true);

            foreach ((array) ($existing['items'] ?? []) as $item) {
                if (is_array($item) && is_string($item['url'] ?? null)) {
                    $mediaByUrl[$item['url']] = $item;
                }
            }
        }

        foreach ($this->mediaLog as $item) {
            $mediaByUrl[$item['url']] = [
                'url' => $item['url'],
                'sha256' => $item['sha256'],
                'path' => $item['path'],
                'bytes' => $item['bytes'] ?? null,
                'mime' => $item['mime'] ?? null,
                'origin' => $item['origin'] ?? 'download',
            ];
        }

        foreach ($mediaByUrl as $item) {
            $mediaItems[] = $item;
        }

        File::put(
            $mediaPath,
            json_encode([
                'generated_at' => now()->toIso8601String(),
                'items' => $mediaItems,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    private function loadMediaManifest(): void
    {
        $path = storage_path('migration/company59/reports/production_sync_media.json');

        if (! File::exists($path)) {
            return;
        }

        $decoded = json_decode((string) File::get($path), true);

        if (! is_array($decoded) || ! is_array($decoded['items'] ?? null)) {
            return;
        }

        foreach ($decoded['items'] as $item) {
            if (! is_array($item) || ! is_string($item['url'] ?? null) || ! is_string($item['path'] ?? null)) {
                continue;
            }

            $filename = basename($item['path']);

            if ($filename === '' || ! Storage::disk('public')->exists('production_sync/'.$filename)) {
                continue;
            }

            $entry = [
                'url' => $item['url'],
                'sha256' => (string) ($item['sha256'] ?? ''),
                'path' => $item['path'],
                'bytes' => $item['bytes'] ?? null,
                'mime' => $item['mime'] ?? null,
                'origin' => $item['origin'] ?? 'manifest',
            ];

            $this->mediaByUrl[$item['url']] = $entry;

            if ($entry['sha256'] !== '') {
                $this->mediaBySha[$entry['sha256']] = $entry['path'];
            }
        }
    }

    private function httpGet(string $url, bool $ajax = false): ?string
    {
        $url = str_replace(' ', '%20', trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        if (! $this->isFetchableUrl($url)) {
            $this->warnings[] = 'Blocked unsafe fetch outside allowlist: '.$url;

            return null;
        }

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->throttle();
            $this->httpRequests++;

            try {
                $request = Http::withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'text/html,application/xhtml+xml,image/avif,image/webp,image/*,*/*;q=0.8',
                    'Accept-Language' => 'vi,en;q=0.8',
                ])->timeout(15)->withoutRedirecting();

                if ($ajax) {
                    $request = $request->withHeaders(['X-Requested-With' => 'XMLHttpRequest']);
                }

                $response = $request->get($url);

                if ($response->successful()) {
                    return $response->body();
                }

                $this->warnings[] = 'HTTP '.$response->status().' '.$url;
            } catch (Throwable $exception) {
                $this->warnings[] = 'Fetch error (attempt '.$attempt.'): '.$url.' — '.$exception->getMessage();
            }

            if ($attempt < 3) {
                usleep(1_000_000 * $attempt);
            }
        }

        return null;
    }

    private function throttle(): void
    {
        if ($this->lastRequestAt > 0.0) {
            $wait = 1.0 - (microtime(true) - $this->lastRequestAt);

            if ($wait > 0) {
                usleep((int) ($wait * 1_000_000));
            }
        }

        $this->lastRequestAt = microtime(true);
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($dom);
    }

    private function innerHtml(\DOMNode $node): string
    {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument?->saveHTML($child) ?? '';
        }

        return $html;
    }

    private function specText(string $html): string
    {
        $text = str_replace(
            ['<br>', '<br/>', '<br />', '</p>', '</div>'],
            "\n",
            $html
        );
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = preg_split('/\r?\n/', $text) ?: [];
        $lines = array_map(
            static fn ($line): string => trim((string) preg_replace('/\s+/u', ' ', (string) $line)),
            $lines
        );

        return implode("\n", array_values(array_filter($lines, static fn ($line): bool => $line !== '')));
    }

    /** @return array<string, string> */
    private function parseSpecs(string $text): array
    {
        $specs = [];
        $lastLabel = null;

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (preg_match('/^([^:]{2,60}):\s*(.+)$/u', $line, $matches)) {
                $label = trim($matches[1]);
                $label = rtrim($label, '. ');
                $value = trim($matches[2]);
                $lastLabel = $label;

                if (isset($specs[$label])) {
                    $specs[$label] .= ' '.$value;
                } else {
                    $specs[$label] = $value;
                }

                continue;
            }

            if ($lastLabel !== null) {
                $specs[$lastLabel] = trim($specs[$lastLabel].' '.$line);
            }
        }

        return $specs;
    }

    private function specValue(array $specs, array $labels): ?string
    {
        foreach ($labels as $label) {
            if (isset($specs[$label]) && trim($specs[$label]) !== '') {
                return trim($specs[$label]);
            }
        }

        return null;
    }

    private function labelValue(string $label, ?string $value): ?string
    {
        return $value !== null && $value !== '' ? $label.': '.$value : null;
    }

    private function extractDate(string $text): ?Carbon
    {
        $text = mb_substr($text, 0, 600);

        // Prefer a publication phrase ("Ngày 13/10/2026", "Sáng ngày 05/9/2026").
        // A bare date in the intro is usually an event anniversary (1975, 1977),
        // so only accept it as a fallback when it is in the current era.
        $patterns = [
            '/\bngày\s+(\d{1,2})\/(\d{1,2})\/(\d{4})\b/iu',
            '/\b(\d{1,2})\/(\d{1,2})\/(\d{4})\b/u',
        ];

        foreach ($patterns as $pattern) {
            if (! preg_match($pattern, $text, $matches)) {
                continue;
            }

            if ((int) $matches[3] < 2020) {
                continue;
            }

            try {
                return Carbon::createFromFormat('!d/m/Y', $matches[1].'/'.$matches[2].'/'.$matches[3])->startOfDay();
            } catch (Throwable $exception) {
                continue;
            }
        }

        return null;
    }

    private function absoluteUrl(?string $url): ?string
    {
        $url = trim(html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '//')) {
            return $this->allowlistedUrl('https:'.$url);
        }

        if (str_starts_with($url, '/')) {
            return $this->allowlistedUrl(self::BASE.$url);
        }

        if (preg_match('#^https?://#i', $url)) {
            return $this->allowlistedUrl($url);
        }

        return $this->allowlistedUrl(self::BASE.'/'.ltrim($url, '/'));
    }

    private function allowlistedUrl(string $url): ?string
    {
        if ($this->isFetchableUrl($url)) {
            return $url;
        }

        $this->warnings[] = 'Blocked URL outside allowlist: '.$url;

        return null;
    }

    /**
     * Only the Company 59 hosts are fetchable. Redirects are disabled in
     * httpGet(), and literal IPs (loopback, private ranges, 169.254.169.254
     * metadata) can never pass the host allowlist.
     */
    private function isFetchableUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = rtrim(strtolower((string) ($parts['host'] ?? '')), '.');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (isset($parts['port']) && ! in_array((int) $parts['port'], [80, 443], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        return in_array($host, self::ALLOWED_HOSTS, true);
    }

    private function normaliseText(string $text): string
    {
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function imageExtension(int $type): string
    {
        return match ($type) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_BMP => 'bmp',
            default => 'jpg',
        };
    }
}
