<?php
// Minimal unified diff: phpdiff.php old new [context]
$old = $argv[1]; $new = $argv[2]; $ctx = (int)($argv[3] ?? 3);
$a = preg_split('/\R/', file_get_contents($old));
$b = preg_split('/\R/', file_get_contents($new));
$n = count($a); $m = count($b);

// LCS via dynamic programming (files are small enough for overlap set).
$dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
for ($i = $n - 1; $i >= 0; $i--) {
    for ($j = $m - 1; $j >= 0; $j--) {
        $dp[$i][$j] = $a[$i] === $b[$j]
            ? $dp[$i + 1][$j + 1] + 1
            : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
    }
}
$ops = [];
$i = 0; $j = 0;
while ($i < $n && $j < $m) {
    if ($a[$i] === $b[$j]) { $ops[] = ['=', $i, $j]; $i++; $j++; }
    elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) { $ops[] = ['-', $i, $j]; $i++; }
    else { $ops[] = ['+', $i, $j]; $j++; }
}
while ($i < $n) { $ops[] = ['-', $i, $j]; $i++; }
while ($j < $m) { $ops[] = ['+', $i, $j]; $j++; }

// Group into hunks with context.
$out = [];
$count = count($ops);
for ($k = 0; $k < $count; $k++) {
    if ($ops[$k][0] === '=') continue;
    $start = max(0, $k - $ctx);
    $end = min($count - 1, $k + $ctx);
    // extend while changes within 2*ctx
    $lastChange = $k;
    for ($q = $k + 1; $q < $count; $q++) {
        if ($ops[$q][0] !== '=') {
            if ($q - $lastChange <= 2 * $ctx) { $lastChange = $q; $end = min($count - 1, $q + $ctx); }
            else break;
        }
    }
    $k = $lastChange;
    $hunk = array_slice($ops, $start, $end - $start + 1);
    $oldStart = null; $newStart = null; $oldLen = 0; $newLen = 0;
    foreach ($hunk as $op) {
        if ($op[0] !== '+') { $oldLen++; if ($oldStart === null) $oldStart = $op[1]; }
        if ($op[0] !== '-') { $newLen++; if ($newStart === null) $newStart = $op[2]; }
    }
    $oldStart = $oldStart ?? 0; $newStart = $newStart ?? 0;
    $out[] = "@@ -" . ($oldStart + 1) . ",$oldLen +" . ($newStart + 1) . ",$newLen @@";
    foreach ($hunk as $op) {
        $text = $op[0] === '+' ? $b[$op[2]] : $a[$op[1]];
        $out[] = $op[0] . $text;
    }
}
echo $out ? implode("\n", $out) . "\n" : "(no differences)\n";
