<?php
/**
 * B-04b secret scan. Reads secret-looking values from the local .env files in
 * memory only and searches every generated artifact for them. Prints key names
 * and match counts, never values. Read-only.
 *
 * Run: php _tools/secret-scan.php <copy-root>
 */

$root = rtrim($argv[1] ?? '.', '/\\');

$envFiles = [
    $root . '/company59-cms/.env',
    $root . '/company59-cms/.env.production',
    $root . '/company59-cms/.env.example',
    $root . '/company59-cms/.env.production.example',
];

$secrets = [];
foreach ($envFiles as $envFile) {
    if (! is_file($envFile)) {
        continue;
    }

    foreach (file($envFile, FILE_IGNORE_NEW_LINES) as $line) {
        if (! preg_match('/^\s*([A-Z0-9_]*(?:KEY|PASSWORD|SECRET|TOKEN|DSN)[A-Z0-9_]*)\s*=\s*(.*)$/', $line, $m)) {
            continue;
        }

        $key = $m[1];
        $value = trim($m[2], " \t\"'");

        // Ignore empty values, placeholders and short values: searching for
        // "null" or "changeme" would produce meaningless hits.
        if (strlen($value) < 12) {
            continue;
        }
        if (preg_match('/^(PLACEHOLDER|CHANGEME|null|true|false|base64:)$/i', $value)) {
            continue;
        }

        $secrets[$key] = $value;
    }
}

$excludedDirs = ['vendor', 'storage', 'node_modules', '.git'];
$artifacts = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        static function (SplFileInfo $file) use ($excludedDirs): bool {
            if ($file->isDir()) {
                return ! in_array($file->getFilename(), $excludedDirs, true);
            }

            return true;
        }
    )
);

foreach ($iterator as $file) {
    if (! $file->isFile()) {
        continue;
    }

    $name = $file->getFilename();
    if (str_starts_with($name, '.env')) {
        continue; // The source itself, not an artifact.
    }
    if (in_array(strtolower($file->getExtension()), ['sqlite', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'pdf', 'woff', 'woff2', 'ttf', 'eot', 'zip', 'gz', 'phar'], true)) {
        continue;
    }

    $artifacts[] = $file->getPathname();
}

sort($artifacts);

$matches = [];
foreach ($artifacts as $path) {
    $contents = @file_get_contents($path);
    if ($contents === false) {
        continue;
    }

    foreach ($secrets as $key => $value) {
        if (str_contains($contents, $value)) {
            $matches[$key] = ($matches[$key] ?? 0) + 1;
            echo 'MATCH: ' . $key . ' found in ' . str_replace($root . '/', '', $path) . "\n";
        }
    }
}

printf("Scanned artifacts: %d\n", count($artifacts));
printf("Sensitive key names inspected: %s\n", $secrets === [] ? '(none)' : implode(', ', array_keys($secrets)));
printf("Matches: %d\n", array_sum($matches));
echo array_sum($matches) === 0 ? "RESULT: PASS\n" : "RESULT: FAIL\n";
