<?php
/**
 * B-11 MySQL static compatibility check.
 *
 * There is no MySQL server on this host (verified separately with a TCP probe),
 * so the runtime path is NOT RUN. This script proves the specific predicates
 * that caused the MySQL-only bug and the schema assumptions the FULLTEXT
 * migration depends on. It exits 0 when every static check passes.
 *
 * Usage: php mysql-static-check.php <app-root> <sqlite-file>
 */

$root = $argv[1] ?? null;
$dbFile = $argv[2] ?? null;

if (!$root || !is_dir($root)) {
    fwrite(STDERR, "usage: php mysql-static-check.php <app-root> <sqlite-file>\n");
    exit(2);
}

$pass = 0;
$fail = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS {$name}" . ($detail !== '' ? " ({$detail})" : '') . "\n";
        return;
    }

    $fail++;
    echo "FAIL {$name}" . ($detail !== '' ? " ({$detail})" : '') . "\n";
}

echo "MYSQL_RUNTIME=NOT RUN (no listener on 127.0.0.1:3306; SQLite is the verification target)\n";
echo "pdo_mysql=" . (extension_loaded('pdo_mysql') ? 'loaded' : 'missing') . "\n\n";

// 1. Schema is the source of truth.
$columns = [];
if ($dbFile && is_file($dbFile)) {
    $pdo = new PDO('sqlite:' . $dbFile);
    foreach (['oc_contact', 'oc_equipment'] as $table) {
        $rows = $pdo->query('pragma table_info("' . $table . '")')->fetchAll(PDO::FETCH_ASSOC);
        $columns[$table] = array_column($rows, 'name');
    }
}

check('schema.contact.subject', in_array('subject', $columns['oc_contact'] ?? [], true));
check('schema.contact.no_title', !in_array('title', $columns['oc_contact'] ?? [], true));
check('schema.equipment.origin', in_array('origin', $columns['oc_equipment'] ?? [], true));
check('schema.equipment.no_manufacturer', !in_array('manufacturer', $columns['oc_equipment'] ?? [], true));
check('schema.equipment.no_capacity', !in_array('capacity', $columns['oc_equipment'] ?? [], true));
check('schema.equipment.no_year_made', !in_array('year_made', $columns['oc_equipment'] ?? [], true));

// 2. Controller must query the real columns.
$search = (string) file_get_contents($root . '/app/Http/Controllers/Admin/SearchAdminController.php');
check('controller.contact_subject', str_contains($search, "orWhere('subject'"));
check('controller.contact_no_title', !str_contains($search, "orWhere('title'"));
check('controller.equipment_origin', str_contains($search, "orWhere('origin'"));
check('controller.equipment_no_manufacturer', !str_contains($search, "orWhere('manufacturer'"));
check('controller.fulltext_matches_column_lists', substr_count($search, 'ContentSearch::apply') >= 4);

$apiSearch = (string) file_get_contents($root . '/app/Http/Controllers/Api/v1/SearchApiController.php');
check('api_search.fulltext_columns', substr_count($apiSearch, 'ContentSearch::apply') >= 3);

// 3. CSV import/export must target real columns.
$exchange = (string) file_get_contents($root . '/app/Services/DataExchangeService.php');
check('csv.no_manufacturer_column', !str_contains($exchange, 'manufacturer'));
check('csv.no_year_made_column', !str_contains($exchange, 'year_made'));
check('csv.single_transaction', !str_contains($exchange, 'DB::commit()') && str_contains($exchange, 'DB::transaction'));

// 4. FULLTEXT migration is MySQL-gated and column lists match ContentSearch.
$migration = (string) file_get_contents($root . '/database/migrations/2026_10_27_000003_add_data_integrity_indexes.php');
check('migration.mysql_gate', str_contains($migration, "getDriverName() === 'mysql'"));
check('migration.fulltext_indexes', str_contains($migration, 'ADD FULLTEXT'));
check('migration.fulltext_recruitment_columns', str_contains($migration, "'title', 'department', 'requirements', 'benefits', 'description'"));
check('migration.fulltext_equipment_columns', str_contains($migration, "'name', 'specs'"));
check('migration.composite_indexes', str_contains($migration, 'idx_url_alias_description_query'));

// 5. No SQLite-only SQL in application runtime code (migrations/tests excluded).
$sqliteOnly = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app'));
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    // Backup/restore intentionally runs engine-specific probes on a scratch
    // copy; it is not part of the request path.
    if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'Backup' . DIRECTORY_SEPARATOR)) {
        continue;
    }
    $source = (string) file_get_contents($file->getPathname());
    if (preg_match('/\b(PRAGMA|strftime\s*\(|datetime\s*\(\s*now)/', $source)) {
        $sqliteOnly[] = $file->getPathname();
    }
}
check('app.no_sqlite_only_sql', $sqliteOnly === [], implode(', ', $sqliteOnly));

echo "\nSTATIC_CHECKS={$pass} PASSED, {$fail} FAILED\n";
exit($fail === 0 ? 0 : 1);
