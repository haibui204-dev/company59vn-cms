param(
    [string]$Root = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b11-20261027-181828',
    [string]$App = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b11-20261027-181828\company59-cms',
    [string]$Out = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b11-20261027-181828\company59-cms\docs\evidence\b11\secret-scan.txt'
)

$sourceFiles = @(
    'app\Support\Csv.php',
    'app\Support\ContentSearch.php',
    'app\Console\Commands\CheckDataIntegrityCommand.php',
    'app\Console\Commands\PruneAuditLogsCommand.php',
    'app\Console\Kernel.php',
    'app\Services\DataExchangeService.php',
    'app\Services\SlugService.php',
    'app\Services\ProjectService.php',
    'app\Services\NewsService.php',
    'app\Services\SettingService.php',
    'app\Http\Controllers\SearchController.php',
    'app\Http\Controllers\Api\v1\SearchApiController.php',
    'app\Http\Controllers\Admin\SearchAdminController.php',
    'app\Http\Controllers\Admin\AuditLogController.php',
    'app\Http\Controllers\Admin\AuthController.php',
    'app\Http\Controllers\Admin\MfaController.php',
    'app\Http\Controllers\Admin\ContactAdminController.php',
    'app\Http\Controllers\Admin\FormtuyendungController.php',
    'app\Http\Controllers\Admin\NewsController.php',
    'app\Http\Controllers\Admin\CongtrinhxaydungController.php',
    'app\Http\Controllers\Admin\EquipmentController.php',
    'config\audit.php',
    'config\cms.php',
    'database\migrations\2026_10_27_000003_add_data_integrity_indexes.php',
    'tests\Feature\DataIntegrityAndMySqlSearchTest.php'
)

$secretPatterns = @(
    'APP_KEY\s*=\s*base64:',
    'DB_PASSWORD\s*=\s*[^\s$<]',
    'MAIL_PASSWORD\s*=\s*[^\s$<]',
    'BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY',
    'ghp_[A-Za-z0-9]{20,}',
    'AKIA[0-9A-Z]{16}',
    'sk-[A-Za-z0-9]{20,}',
    'xox[baprs]-[A-Za-z0-9-]{10,}'
)

$piiPatterns = @(
    '[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}',
    '(?<!\d)(0|\+84)\d{9,10}(?!\d)'
)

$lines = New-Object System.Collections.Generic.List[string]
$lines.Add('# B-11 secret/PII scan')
$lines.Add('# scope: changed source (secrets only) + generated artifacts/report (secrets and PII)')

$secretHits = 0
$piiHits = 0
$scanned = 0

# 1. Changed source: secrets only. Synthetic fixture emails/phones in the new
#    test are deliberate and are not real PII.
foreach ($rel in $sourceFiles) {
    $path = Join-Path $App $rel
    if (-not (Test-Path $path)) { continue }
    $text = Get-Content $path -Raw
    $scanned++

    foreach ($pattern in $secretPatterns) {
        if ($text -match $pattern) {
            $secretHits++
            $lines.Add("SECRET $rel pattern=$pattern")
        }
    }
}

# 2. Generated artifacts and documentation: secrets and PII.
$artifactRoots = @(
    (Join-Path $App 'docs\evidence\b11'),
    (Join-Path $Root 'docs\data'),
    (Join-Path $Root 'docs\deployment\database-least-privilege.md'),
    (Join-Path $Root 'B11-REPORT.md')
)

$artifactFiles = New-Object System.Collections.Generic.List[object]
foreach ($p in $artifactRoots) {
    if (Test-Path $p -PathType Leaf) {
        $artifactFiles.Add((Get-Item $p))
    } elseif (Test-Path $p -PathType Container) {
        Get-ChildItem -Path $p -Recurse -File -ErrorAction SilentlyContinue | ForEach-Object { $artifactFiles.Add($_) }
    }
}

foreach ($file in $artifactFiles) {
    if ($file.Name -eq 'secret-scan.ps1' -or $file.Name -eq 'secret-scan.txt') { continue }
    $text = Get-Content $file.FullName -Raw -ErrorAction SilentlyContinue
    if ($null -eq $text) { continue }
    $scanned++

    foreach ($pattern in $secretPatterns) {
        if ($text -match $pattern) {
            $secretHits++
            $lines.Add("SECRET $($file.FullName) pattern=$pattern")
        }
    }

    foreach ($pattern in $piiPatterns) {
        $matches = [regex]::Matches($text, $pattern)
        if ($matches.Count -gt 0) {
            $piiHits += $matches.Count
            $lines.Add("PII $($file.FullName) pattern=$pattern count=$($matches.Count)")
        }
    }
}

$prodEnv = Join-Path $App '.env.production'
$lines.Add('production_env_present=' + (Test-Path $prodEnv))
$lines.Add("SUMMARY scanned=$scanned secret_hits=$secretHits pii_hits=$piiHits")
$lines | Set-Content -Path $Out -Encoding utf8
Write-Output "scanned=$scanned secret_hits=$secretHits pii_hits=$piiHits"
Get-Content $Out | Select-Object -Last 20
