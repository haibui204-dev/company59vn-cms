<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Setting;

Setting::setKey('config_logo', 'pictures/logo/logo-vi.png');
Setting::setKey('config_logo_en', 'pictures/logo/logo-en.png');
Setting::flushSettingsCache();

echo "Updated config_logo: " . Setting::getByKey('config_logo') . PHP_EOL;
echo "Updated config_logo_en: " . Setting::getByKey('config_logo_en') . PHP_EOL;
