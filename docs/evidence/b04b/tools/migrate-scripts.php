<?php
/**
 * B-04b one-off migration: inline <script> blocks -> external files / nonce.
 *
 * Byte-safe (raw bytes, UTF-8, LF). Vietnamese markup is carried through
 * capture groups, never retyped. Fails loudly on unexpected match counts.
 *
 * Run: php _tools/migrate-scripts.php <app-root>
 */

$root = rtrim($argv[1] ?? '.', '/\\');
$views = $root . '/resources/views';

$report = [];
$failures = [];

function readFileOrFail(string $path, array &$failures): ?string
{
    $data = is_file($path) ? file_get_contents($path) : null;
    if ($data === null) {
        $failures[] = "missing file: $path";
    }
    return $data;
}

/**
 * Replace the bare <script> block whose body starts with the given prefix.
 */
function replaceBareScript(string $path, string $replacement, array &$report, array &$failures, string $label, string $bodyPrefix = ''): void
{
    $data = readFileOrFail($path, $failures);
    if ($data === null) {
        return;
    }

    $pattern = $bodyPrefix === ''
        ? '~<script>\s*(?:(?!</script>).)*</script>~s'
        : '~<script>\s*(' . preg_quote($bodyPrefix, '~') . '(?:(?!</script>).)*)</script>~s';

    $count = 0;
    $new = preg_replace($pattern, $replacement, $data, 1, $count);
    if ($new === null || $count !== 1) {
        $failures[] = "$label: expected exactly 1 matching <script> block, got $count";
        return;
    }

    file_put_contents($path, $new);
    $report[] = "$label: inline script replaced";
}

// --- 1. Pages whose inline script becomes an external file ----------------
$external = [
    ['admin/contact/index.blade.php', '<script src="{{ asset(\'js/admin-contact.js\') }}"></script>', 'admin/contact', ''],
    ['admin/formtuyendung/index.blade.php', '<script src="{{ asset(\'js/admin-candidates.js\') }}"></script>', 'admin/formtuyendung', ''],
    ['api/docs.blade.php', '<script src="{{ asset(\'js/api-docs.js\') }}"></script>', 'api/docs', ''],
    ['frontend/layouts/main.blade.php', '<script src="{{ asset(\'js/frontend-init.js\') }}" defer></script>', 'frontend/layouts/main (boot)', "document.addEventListener('DOMContentLoaded'"],
];
foreach ($external as [$relative, $replacement, $label, $prefix]) {
    replaceBareScript($views . '/' . $relative, $replacement, $report, $failures, $label, $prefix);
}

// --- 2. Pages where the inline script is no longer needed -----------------
$removed = [
    ['admin/equipment/index.blade.php', 'admin/equipment (filter moved to data attributes)'],
    ['admin/media/index.blade.php', 'admin/media (copy-path moved to admin.js)'],
];
foreach ($removed as [$relative, $label]) {
    replaceBareScript($views . '/' . $relative, '', $report, $failures, $label);
}

// --- 3. News/projects: Blade category options into an inert <template> ----
foreach (['admin/news/index.blade.php', 'admin/projects/index.blade.php'] as $relative) {
    $path = $views . '/' . $relative;
    $data = readFileOrFail($path, $failures);
    if ($data === null) {
        continue;
    }

    if (!preg_match('~categorySelect\.innerHTML = `(.*?)`;~s', $data, $m)) {
        $failures[] = "$relative: category option block not found";
        continue;
    }

    $template = "<template id=\"bulk-category-options\">" . $m[1] . '</template>';
    $count = 0;
    $new = preg_replace('~<script>\s*(?:(?!</script>).)*</script>~s', $template, $data, 1, $count);
    if ($new === null || $count !== 1) {
        $failures[] = "$relative: expected exactly 1 bare <script> block, got $count";
        continue;
    }

    file_put_contents($path, $new);
    $report[] = "$relative: inline script -> <template id=\"bulk-category-options\">";
}

// --- 4. Live filter data attributes --------------------------------------
$filters = [
    ['admin/equipment/index.blade.php', 'equipment', '#equipment-table tbody tr.equipment-row', '#no-equipment-results', '#equipment-filter-clear'],
    ['admin/formtuyendung/index.blade.php', 'candidate', '#candidates-table tbody tr.candidate-row', '#no-filter-results', '#candidate-filter-clear'],
    ['admin/news/index.blade.php', 'news', '#news-table tbody tr.news-row', '#no-news-results', '#news-filter-clear'],
    ['admin/projects/index.blade.php', 'project', '#projects-table tbody tr.project-row', '#no-project-results', '#project-filter-clear'],
];
foreach ($filters as [$relative, $key, $rows, $empty, $clear]) {
    $path = $views . '/' . $relative;
    $data = readFileOrFail($path, $failures);
    if ($data === null) {
        continue;
    }

    $pattern = '~(<input[^>]*id="' . preg_quote($key, '~') . '-live-filter"[^>]*?)>~s';
    $attributes = sprintf(
        ' data-live-filter data-filter-rows="%s" data-filter-empty="%s" data-filter-clear="%s">',
        $rows,
        $empty,
        $clear
    );

    $count = 0;
    $new = preg_replace($pattern, '$1' . $attributes, $data, 1, $count);
    if ($new === null || $count !== 1) {
        $failures[] = "$relative: filter input #$key-live-filter not found exactly once";
        continue;
    }

    file_put_contents($path, $new);
    $report[] = "$relative: live filter wired by data attributes";
}

// --- 5. Frontend layout: nonce on the two kept inline blocks --------------
$layout = $views . '/frontend/layouts/main.blade.php';
$data = readFileOrFail($layout, $failures);
if ($data !== null) {
    $nonce = 'nonce="{{ csp_nonce() }}"';

    $count = 0;
    $data = preg_replace('~<script type="application/ld\+json">~', '<script type="application/ld+json" ' . $nonce . '>', $data, 1, $count);
    if ($count !== 1) {
        $failures[] = 'main.blade.php: JSON-LD script tag not found exactly once';
    } else {
        $report[] = 'main.blade.php: JSON-LD script nonced';
    }

    $count = 0;
    $data = preg_replace('~<script>(\s*window\.dataLayer)~', '<script ' . $nonce . '>$1', $data, 1, $count);
    if ($count !== 1) {
        $failures[] = 'main.blade.php: gtag bootstrap script not found exactly once';
    } else {
        $report[] = 'main.blade.php: gtag bootstrap nonced';
    }

    file_put_contents($layout, $data);
}

// --- 6. Frontend: gallery CSS class for hover zoom -----------------------
$css = $root . '/public/css/modules/inner-pages.css';
$cssData = readFileOrFail($css, $failures);
if ($cssData !== null) {
    $rule = "\n/* Gallery hover zoom (B-04b: replaces inline onmouseover/onmouseout). */\n" .
        ".gallery-zoom-img {\n    transition: transform 0.3s ease;\n}\n\n" .
        ".gallery-zoom-img:hover {\n    transform: scale(1.04);\n}\n";
    if (!str_contains($cssData, '.gallery-zoom-img')) {
        file_put_contents($css, rtrim($cssData) . "\n" . $rule);
        $report[] = 'public/css/modules/inner-pages.css: gallery-zoom-img rule appended';
    } else {
        $failures[] = 'inner-pages.css: gallery-zoom-img already present';
    }
}

echo "APPLIED:\n";
foreach ($report as $line) {
    echo '  ' . $line . "\n";
}

if ($failures !== []) {
    echo "\nFAILURES:\n";
    foreach ($failures as $line) {
        echo '  ' . $line . "\n";
    }
    exit(1);
}

echo "\nAll expected matches applied.\n";
