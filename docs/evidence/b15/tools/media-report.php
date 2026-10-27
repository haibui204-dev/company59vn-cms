<?php

$app = dirname(__DIR__, 4).'/company59-cms';
$public = $app.'/public';

$checks = [];
$check = static function (string $name, bool $ok) use (&$checks): void {
    $checks[] = [$name, $ok];
    echo ($ok ? 'PASS ' : 'FAIL ').$name.PHP_EOL;
};

$htaccess = (string) file_get_contents($public.'/.htaccess');
$check('ExpiresByType image/avif', str_contains($htaccess, 'ExpiresByType image/avif "access plus 1 year"'));
$check('AddType image/avif', str_contains($htaccess, 'AddType image/avif .avif'));
$check('AddType font/woff2', str_contains($htaccess, 'AddType font/woff2 .woff2'));
$check('immutable avif/webp/woff2', str_contains($htaccess, 'webp|avif') && str_contains($htaccess, 'woff2'));
$check('HTML max-age=0', str_contains($htaccess, 'ExpiresDefault "access plus 0 seconds"'));

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($public.'/images/hero', FilesystemIterator::SKIP_DOTS));
$variants = 0;
$bytes = 0;
$byExtension = [];
foreach ($files as $file) {
    if (! $file->isFile()) {
        continue;
    }
    $name = $file->getFilename();
    if (! preg_match('/-\d+\.(avif|webp|jpe?g)$/i', $name)) {
        continue;
    }
    $variants++;
    $bytes += $file->getSize();
    $ext = strtolower($file->getExtension());
    $byExtension[$ext] = ($byExtension[$ext] ?? 0) + 1;
}

ksort($byExtension);
echo PHP_EOL.'hero_variants='.$variants.' hero_variant_bytes='.$bytes.PHP_EOL;
foreach ($byExtension as $ext => $count) {
    echo '  '.$ext.'='.$count.PHP_EOL;
}

$sources = [
    'hero_banner_defense_hq.jpg',
    'hero_banner_civil_landmark.jpg',
    'hero_banner_esg_safety.jpg',
    'hero_banner_infrastructure.jpg',
    'hero-civil-landmark.jpg',
    'hero-defense-hq.jpg',
    'hero-infrastructure.jpg',
];

echo PHP_EOL.'source_original_bytes best_480_avif_bytes best_480_webp_bytes'.PHP_EOL;
foreach ($sources as $source) {
    $original = $public.'/images/hero/'.$source;
    $base = pathinfo($source, PATHINFO_FILENAME);
    $avif = $public.'/images/hero/'.$base.'-480.avif';
    $webp = $public.'/images/hero/'.$base.'-480.webp';
    echo $source.' '.(is_file($original) ? filesize($original) : 'missing').' '
        .(is_file($avif) ? filesize($avif) : 'missing').' '
        .(is_file($webp) ? filesize($webp) : 'missing').PHP_EOL;
    $check('480w AVIF exists for '.$source, is_file($avif));
    $check('480w WebP exists for '.$source, is_file($webp));
}

$fontFiles = glob($public.'/fonts/*.woff2') ?: [];
$fontBytes = 0;
$badSignature = 0;
foreach ($fontFiles as $font) {
    $fontBytes += filesize($font);
    if (substr((string) file_get_contents($font), 0, 4) !== 'wOF2') {
        $badSignature++;
    }
}

$fontCss = (string) file_get_contents($public.'/fonts/fonts.css');
echo PHP_EOL.'font_files='.count($fontFiles).' font_bytes='.$fontBytes.' bad_woff2_signatures='.$badSignature.PHP_EOL;
$check('12 self-hosted WOFF2 files', count($fontFiles) === 12);
$check('all font files are WOFF2', $badSignature === 0);
$check('font-display swap', substr_count($fontCss, 'font-display: swap') >= 12);
$check('no remote font URLs in CSS', ! preg_match('/url\(\s*[\'"]?https?:/i', $fontCss) && ! preg_match('/@import\b/i', $fontCss));

$fontPreload = (string) file_get_contents($app.'/resources/views/frontend/layouts/main.blade.php');
$check('font preload in layout', str_contains($fontPreload, "fonts/be-vietnam-pro-400-vietnamese.woff2") && str_contains($fontPreload, 'as="font"'));
$check('no Google Fonts in layouts', ! str_contains($fontPreload, 'fonts.googleapis') && ! str_contains((string) file_get_contents($app.'/resources/views/admin/layouts/admin.blade.php'), 'fonts.googleapis'));

$failures = count(array_filter($checks, static fn (array $check): bool => ! $check[1]));
echo PHP_EOL.'TOTAL_CHECKS='.count($checks).PHP_EOL;
echo 'RESULT='.($failures === 0 ? 'PASS' : 'FAIL').' ('.$failures.' failure(s))'.PHP_EOL;
