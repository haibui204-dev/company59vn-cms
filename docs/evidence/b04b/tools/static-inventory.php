<?php
/**
 * B-04b static inventory. Prints handler/script counts before (from the
 * read-only owner checkout) and after (the isolated copy), plus the per-family
 * breakdown. Read-only.
 *
 * Run: php _tools/static-inventory.php <copy-root> <original-root>
 */

$copyRoot = rtrim($argv[1] ?? '.', '/\\');
$origRoot = rtrim($argv[2] ?? '', '/\\');

function scanViews(string $root): array
{
    $views = $root . '/resources/views';
    $result = [
        'handler_total' => 0,
        'handlers' => [],
        'inline_scripts' => 0,
        'inline_with_nonce' => 0,
        'inline_by_type' => [],
        'external_scripts' => 0,
    ];

    if (! is_dir($views)) {
        return $result;
    }

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $html = (string) file_get_contents($file->getPathname());

        if (preg_match_all('/(?i)\s(on[a-z]+)\s*=/', $html, $m)) {
            foreach ($m[1] as $name) {
                $name = strtolower($name);
                $result['handlers'][$name] = ($result['handlers'][$name] ?? 0) + 1;
                $result['handler_total']++;
            }
        }

        preg_match_all('/(?is)<script\b[^>]*>/', $html, $tags);
        foreach ($tags[0] as $tag) {
            if (preg_match('/\bsrc\s*=/i', $tag)) {
                $result['external_scripts']++;
                continue;
            }

            $result['inline_scripts']++;
            if (preg_match('/\bnonce\s*=/i', $tag)) {
                $result['inline_with_nonce']++;
            }

            $type = 'classic';
            if (preg_match('/\btype="([^"]+)"/i', $tag, $t)) {
                $type = $t[1];
            }
            $result['inline_by_type'][$type] = ($result['inline_by_type'][$type] ?? 0) + 1;
        }
    }

    return $result;
}

function report(string $label, array $data): void
{
    echo "== $label ==\n";
    echo 'inline event handlers: ' . $data['handler_total'] . "\n";
    if ($data['handlers'] !== []) {
        ksort($data['handlers']);
        foreach ($data['handlers'] as $name => $count) {
            echo "  $name: $count\n";
        }
    }
    echo 'inline <script> blocks: ' . $data['inline_scripts']
        . ' (with nonce: ' . $data['inline_with_nonce'] . ")\n";
    foreach ($data['inline_by_type'] as $type => $count) {
        echo "  type=$type: $count\n";
    }
    echo 'external <script src>: ' . $data['external_scripts'] . "\n\n";
}

$before = scanViews($origRoot);
$after = scanViews($copyRoot);

report('BEFORE (owner checkout, read-only)', $before);
report('AFTER (isolated copy)', $after);

echo "DELTA handlers: " . ($before['handler_total'] - $after['handler_total']) . " removed\n";
echo "DELTA inline scripts: " . ($before['inline_scripts'] - $after['inline_scripts']) . " removed\n";
echo 'RESULT: ' . ($after['handler_total'] === 0 && $after['inline_scripts'] === $after['inline_with_nonce'] ? 'PASS' : 'FAIL') . "\n";
