param(
    [string]$Root = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b15-20261027-211042'
)

$app = Join-Path $Root 'company59-cms'
$conf = Join-Path $Root '.tmp\httpd-b15.conf'
$htaccess = Join-Path $app '.htaccess'
$stash = Join-Path $app '.htaccess.b15probe'
$hashBefore = (Get-FileHash $htaccess -Algorithm SHA256).Hash

# The app-root .htaccess is written for a repository-root DocumentRoot and is
# invalid when the probe serves public/ directly (B-12 did the same).
Move-Item -Force $htaccess $stash

try {
    $process = Start-Process -FilePath 'C:\xampp\apache\bin\httpd.exe' -ArgumentList @('-f', $conf) -PassThru
    Start-Sleep -Seconds 2

    $urls = @(
        '/images/hero/hero_banner_defense_hq-480.avif',
        '/images/hero/hero_banner_defense_hq-768.webp',
        '/fonts/be-vietnam-pro-400-vietnamese.woff2',
        '/fonts/fonts.css',
        '/css/style.css',
        '/index.php'
    )

    foreach ($url in $urls) {
        $response = Invoke-WebRequest -Uri ('http://127.0.0.1:8098' + $url) -UseBasicParsing -TimeoutSec 30
        '{0} status={1} content_type={2} cache_control={3}' -f $url, $response.StatusCode, $response.Headers['Content-Type'], $response.Headers['Cache-Control']
    }
} finally {
    & 'C:\xampp\apache\bin\httpd.exe' -k shutdown -f $conf 2>$null
    Start-Sleep -Seconds 1
    $listener = Get-NetTCPConnection -LocalPort 8098 -State Listen -ErrorAction SilentlyContinue
    if ($listener) {
        $listener | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
    }
    if (Test-Path $stash) {
        Move-Item -Force $stash $htaccess
    }
}

$hashAfter = (Get-FileHash $htaccess -Algorithm SHA256).Hash
'app_htaccess_hash_before=' + $hashBefore
'app_htaccess_hash_after=' + $hashAfter
'RESULT=' + $(if ($hashBefore -eq $hashAfter) { 'PASS' } else { 'FAIL' })
