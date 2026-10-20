<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "--- SETTINGS ---" . PHP_EOL;
echo "config_logo: " . \App\Models\Setting::getByKey('config_logo') . PHP_EOL;
echo "config_logo_en: " . \App\Models\Setting::getByKey('config_logo_en') . PHP_EOL;

echo "--- NEWS FIRST 3 ---" . PHP_EOL;
foreach (\App\Models\News::take(3)->get() as $n) {
    echo "ID {$n->news_id}: image = {$n->image}" . PHP_EOL;
}

echo "--- PROJECT FIRST 3 ---" . PHP_EOL;
foreach (\App\Models\Project::take(3)->get() as $p) {
    echo "ID {$p->congtrinhxaydung_id}: image = {$p->image}" . PHP_EOL;
}
