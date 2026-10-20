<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tables = [
    'news' => 'image',
    'congtrinhxaydung' => 'image',
    'congtrinhxaydung_image' => 'image',
    'duandautu' => 'image',
    'duandautu_image' => 'image',
    'equipment' => 'image',
    'equipment_image' => 'image',
    'members' => 'image',
    'banner_image' => 'image',
    'setting' => 'value',
    'video' => 'image',
];

foreach ($tables as $table => $col) {
    if (!\Illuminate\Support\Facades\Schema::hasTable($table) || !\Illuminate\Support\Facades\Schema::hasColumn($table, $col)) {
        continue;
    }
    
    $affected = DB::table($table)
        ->where($col, 'LIKE', 'https://company59.vn/%')
        ->orWhere($col, 'LIKE', 'http://company59.vn/%')
        ->update([
            $col => DB::raw("REPLACE(REPLACE($col, 'https://company59.vn/', ''), 'http://company59.vn/', '')")
        ]);
        
    echo "Table {$table}.{$col}: normalized {$affected} records." . PHP_EOL;
}
