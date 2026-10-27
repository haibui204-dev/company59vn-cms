<?php
/**
 * B-11 read-only schema/data inventory.
 *
 * Prints table names, column lists and aggregate counts only. It never selects
 * or prints a contact name, email, phone, message, candidate name or CV path.
 *
 * Usage: php inspect-db.php "<path-to-sqlite>"
 */

$path = $argv[1] ?? null;
if (!$path || !is_file($path)) {
    fwrite(STDERR, "usage: php inspect-db.php <sqlite-file>\n");
    exit(2);
}

$pdo = new PDO('sqlite:' . $path);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$tables = $pdo->query("select name from sqlite_master where type='table' and name not like 'sqlite_%' order by name")
    ->fetchAll(PDO::FETCH_COLUMN);

echo "database=" . basename($path) . "\n";
echo "tables=" . count($tables) . "\n\n";

foreach ($tables as $t) {
    $cols = $pdo->query('pragma table_info("' . str_replace('"', '""', $t) . '")')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($cols, 'name');
    $count = (int) $pdo->query('select count(*) from "' . str_replace('"', '""', $t) . '"')->fetchColumn();
    echo "TABLE {$t} rows={$count}\n";
    echo "  cols=" . implode(',', $names) . "\n";
}

echo "\nINDEXES\n";
$indexes = $pdo->query("select name, tbl_name from sqlite_master where type='index' and name not like 'sqlite_%' order by tbl_name, name")
    ->fetchAll(PDO::FETCH_ASSOC);
foreach ($indexes as $i) {
    echo "  {$i['tbl_name']}.{$i['name']}\n";
}
