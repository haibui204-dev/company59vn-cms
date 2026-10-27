<?php
// Compare two trees and print changed/added/deleted relative paths.
$base = $argv[1];
$new = $argv[2];
$outFile = $argv[3] ?? null;

function relFiles2(string $root): array {
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    $files = [];
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $path = str_replace('\\', '/', $f->getPathname());
        $files[substr($path, strlen($root) + 1)] = $path;
    }
    ksort($files);
    return $files;
}
function ex2(string $rel): bool {
    return (bool) preg_match('~^(vendor/|node_modules/|storage/|bootstrap/cache/|docs/evidence/|\.git/|\.tmp/|public/build/)~', $rel)
        || $rel === '.phpunit.result.cache'
        || preg_match('~^database/.*\.sqlite~', $rel)
        || preg_match('~^\.env(\.production)?$~', $rel)
        || preg_match('~\.log$~', $rel);
}
$a = relFiles2($base); $b = relFiles2($new);
$rows = [];
foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $rel) {
    if (ex2($rel)) continue;
    $ha = isset($a[$rel]) ? hash_file('sha256', $a[$rel]) : null;
    $hb = isset($b[$rel]) ? hash_file('sha256', $b[$rel]) : null;
    if ($ha === $hb) continue;
    $rows[] = ($ha === null ? 'ADDED' : ($hb === null ? 'DELETED' : 'MODIFIED'))."\t".$rel;
}
$text = implode("\n", $rows)."\n";
if ($outFile) file_put_contents($outFile, $text);
echo 'changed files: ', count($rows), "\n";
echo $text;
