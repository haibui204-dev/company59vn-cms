<?php
$p = $argv[1];
$db = new PDO('sqlite:'.$p);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$specs = [
    'oc_contact' => [
        'consent_at' => 'datetime',
        'consent_version' => 'varchar(40)',
        'status_note' => 'text',
        'status_changed_at' => 'datetime',
        'status_changed_by' => 'integer',
    ],
    'oc_formtuyendung' => [
        'consent_at' => 'datetime',
        'consent_version' => 'varchar(40)',
        'admin_note' => 'text',
        'status_changed_at' => 'datetime',
        'status_changed_by' => 'integer',
    ],
];

foreach ($specs as $table => $columns) {
    $existing = $db->query('PRAGMA table_info('.$table.')')->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach ($columns as $name => $type) {
        if (! in_array($name, $existing, true)) {
            $db->exec("ALTER TABLE $table ADD COLUMN $name $type NULL");
            echo "added $table.$name\n";
        }
    }
    $index = $table === 'oc_contact' ? 'idx_contact_created_at' : 'idx_formtuyendung_created_at';
    $db->exec("CREATE INDEX IF NOT EXISTS $index ON $table (created_at)");
}

foreach (array_keys($specs) as $table) {
    $cols = $db->query('PRAGMA table_info('.$table.')')->fetchAll(PDO::FETCH_COLUMN, 1);
    echo $table, ': ', implode(',', $cols), "\n";
}
