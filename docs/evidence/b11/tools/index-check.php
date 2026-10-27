<?php
$file = $argv[1] ?? null;
$names = array_slice($argv, 2);
if (!$file || !is_file($file)) {
    fwrite(STDERR, "usage: php index-check.php <sqlite-file> <index> [index...]\n");
    exit(2);
}
$pdo = new PDO('sqlite:' . $file);
$fail = 0;
foreach ($names as $name) {
    $stmt = $pdo->prepare("select 1 from sqlite_master where type='index' and name = ?");
    $stmt->execute([$name]);
    $ok = (bool) $stmt->fetchColumn();
    echo ($ok ? 'PASS ' : 'MISSING ') . $name . PHP_EOL;
    $fail += $ok ? 0 : 1;
}
exit($fail === 0 ? 0 : 1);
