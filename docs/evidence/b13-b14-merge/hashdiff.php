<?php
// Compare three trees and report relative-path differences.
$base = $argv[1];
$b13  = $argv[2];
$b14  = $argv[3];
$out  = $argv[4] ?? null;

function relFiles(string $root): array {
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    $files = [];
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $path = str_replace('\\', '/', $f->getPathname());
        $rel = substr($path, strlen($root) + 1);
        $files[$rel] = $path;
    }
    ksort($files);
    return $files;
}

function excluded(string $rel): bool {
    return (bool) preg_match('~^(vendor/|node_modules/|storage/|bootstrap/cache/|docs/evidence/|\.git/|\.tmp/|public/build/)~', $rel)
        || preg_match('~^\.phpunit\.result\.cache$~', $rel)
        || preg_match('~^database/.*\.sqlite$~', $rel)
        || preg_match('~^\.env(\.production)?$~', $rel)
        || preg_match('~\.log$~', $rel);
}

$trees = ['base' => $base, 'b13' => $b13, 'b14' => $b14];
$maps = [];
foreach ($trees as $k => $dir) {
    $maps[$k] = [];
    foreach (relFiles($dir) as $rel => $abs) {
        if (excluded($rel)) continue;
        $maps[$k][$rel] = hash_file('sha256', $abs);
    }
}
$all = array_unique(array_merge(array_keys($maps['base']), array_keys($maps['b13']), array_keys($maps['b14'])));
sort($all);

$rows = [];
foreach ($all as $rel) {
    $b  = $maps['base'][$rel] ?? null;
    $x  = $maps['b13'][$rel] ?? null;
    $y  = $maps['b14'][$rel] ?? null;
    if ($b === $x && $b === $y) continue;
    $flags = [];
    if ($x !== $b) $flags[] = $x === null ? 'B13_DEL' : ($b === null ? 'B13_ADD' : 'B13_MOD');
    if ($y !== $b) $flags[] = $y === null ? 'B14_DEL' : ($b === null ? 'B14_ADD' : 'B14_MOD');
    if ($x !== null && $y !== null && $x !== $y && $b !== null) $flags[] = 'BOTH_DIFFER';
    if ($x !== null && $y !== null && $x === $y && $b !== $x) $flags[] = 'SAME_CHANGE';
    $rows[] = implode(',', $flags) . "\t" . $rel;
}
$text = implode("\n", $rows) . "\n";
if ($out) file_put_contents($out, $text);
echo $text;
