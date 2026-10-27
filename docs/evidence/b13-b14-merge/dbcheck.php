<?php
$p = $argv[1];
$db = new PDO('sqlite:'.$p);
$tables = $db->query("select name from sqlite_master where type='table' order by name")->fetchAll(PDO::FETCH_COLUMN);
echo 'tables: ', count($tables), "\n";
echo implode(',', array_slice($tables, 0, 40)), "\n";
foreach (['contact', 'formtuyendung'] as $t) {
    $cols = $db->query('PRAGMA table_info('.$t.')')->fetchAll(PDO::FETCH_COLUMN, 1);
    echo $t, ': ', implode(',', $cols), "\n";
}
