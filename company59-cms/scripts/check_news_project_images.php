<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\News;
use App\Models\CongTrinhXayDung;

echo "--- NEWS IMAGES ---" . PHP_EOL;
foreach (News::take(5)->get() as $n) {
    $path = public_path($n->image);
    $exists = file_exists($path) ? 'YES' : 'NO';
    echo "News ID {$n->news_id}: image = {$n->image} (public_path exists: {$exists})" . PHP_EOL;
}

echo "--- PROJECT IMAGES ---" . PHP_EOL;
foreach (CongTrinhXayDung::take(5)->get() as $p) {
    $path = public_path($p->image);
    $exists = file_exists($path) ? 'YES' : 'NO';
    echo "Project ID {$p->congtrinhxaydung_id}: image = {$p->image} (public_path exists: {$exists})" . PHP_EOL;
}
