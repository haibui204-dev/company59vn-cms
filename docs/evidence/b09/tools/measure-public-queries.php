<?php

/*
 * B-09 evidence tool: measure the public homepage/sitemap query counts and
 * response bounds on the isolated copy. Read-only (GET requests only).
 */

$root = dirname(__DIR__, 4);
$db = $root.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'testing.sqlite';

foreach ([
    'APP_ENV' => 'testing',
    'CACHE_DRIVER' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $db,
] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require $root.'/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require $root.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

$request = static fn (string $uri) => \Illuminate\Http\Request::create($uri, 'GET');
$contentTables = ['oc_congtrinhxaydung', 'oc_news', 'oc_duandautu', 'oc_congtythanhvien', 'oc_category_description'];
$projectFragmentTables = ['oc_congtrinhxaydung', 'oc_category_description'];
$countContentQueries = static function (array $needles = null) use ($contentTables, $projectFragmentTables): int {
    $needles = $needles ?? $contentTables;

    return count(array_filter(
        \Illuminate\Support\Facades\DB::getQueryLog(),
        static function (array $entry) use ($needles): bool {
            foreach ($needles as $table) {
                if (str_contains($entry['query'], $table)) {
                    return true;
                }
            }

            return false;
        }
    ));
};

$out = [];

\Illuminate\Support\Facades\DB::enableQueryLog();
\Illuminate\Support\Facades\DB::flushQueryLog();
$home1 = $kernel->handle($request('/'));
$out['homepage_status'] = $home1->getStatusCode();
$out['homepage_bytes'] = strlen($home1->getContent());
$out['homepage_project_cards'] = substr_count($home1->getContent(), 'class="project-card"');
$out['homepage_first_request_content_queries'] = $countContentQueries();

\Illuminate\Support\Facades\DB::flushQueryLog();
$home2 = $kernel->handle($request('/'));
$out['homepage_second_request_status'] = $home2->getStatusCode();
$out['homepage_second_request_content_queries'] = $countContentQueries();
$out['homepage_second_request_project_fragment_queries'] = $countContentQueries($projectFragmentTables);

\Illuminate\Support\Facades\DB::flushQueryLog();
$sitemap1 = $kernel->handle($request('/sitemap.xml'));
$out['sitemap_status'] = $sitemap1->getStatusCode();
$out['sitemap_cache_control'] = (string) $sitemap1->headers->get('Cache-Control');
$out['sitemap_first_request_content_queries'] = $countContentQueries();

\Illuminate\Support\Facades\DB::flushQueryLog();
$sitemap2 = $kernel->handle($request('/sitemap.xml'));
$out['sitemap_second_request_status'] = $sitemap2->getStatusCode();
$out['sitemap_second_request_content_queries'] = $countContentQueries();

$projectsApi = $kernel->handle($request('/api/v1/projects?per_page=1000000'));
$newsApi = $kernel->handle($request('/api/v1/news?per_page=1000000'));
$out['projects_per_page_requested'] = 1000000;
$out['projects_per_page_effective'] = json_decode($projectsApi->getContent(), true)['meta']['per_page'] ?? null;
$out['projects_items_returned'] = count(json_decode($projectsApi->getContent(), true)['data'] ?? []);
$out['news_per_page_effective'] = json_decode($newsApi->getContent(), true)['meta']['per_page'] ?? null;
$out['news_items_returned'] = count(json_decode($newsApi->getContent(), true)['data']['items'] ?? []);

foreach ($out as $key => $value) {
    echo $key.'='.$value.PHP_EOL;
}
