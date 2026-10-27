# B-17 secret scan. Scans B-17 source/docs/evidence artifacts for common secret
# formats. Prints counts only; never prints matched values.
$ErrorActionPreference = 'Stop'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..\..\..')).Path
$app = Join-Path $root 'company59-cms'

$targets = @(
    (Join-Path $app 'config\operations.php')
    (Join-Path $app 'app\Services\Operations\HealthChecker.php')
    (Join-Path $app 'app\Services\Operations\OperationsAlertHook.php')
    (Join-Path $app 'app\Http\Controllers\HealthController.php')
    (Join-Path $app 'app\Console\Commands\OperationsCheckCommand.php')
    (Join-Path $app 'app\Providers\RouteServiceProvider.php')
    (Join-Path $app 'app\Services\Backup\BackupAlerter.php')
    (Join-Path $app 'tests\Feature\OperationsReadinessTest.php')
    (Join-Path $app '.env.example')
    (Join-Path $app '.env.production.example')
    (Join-Path $root 'docs\deployment\production-runbook.md')
    (Join-Path $root 'docs\deployment\backup-restore.md')
    (Join-Path $root 'B17-REPORT.md')
)

$patterns = @(
    'base64:[A-Za-z0-9+/]{40,}={0,2}'
    'AKIA[0-9A-Z]{16}'
    '-----BEGIN [A-Z ]*PRIVATE KEY-----'
    'https://hooks\.slack\.com/[A-Za-z0-9/]+'
    'https://discord(?:app)?\.com/api/webhooks/[0-9]+/[A-Za-z0-9_-]+'
    'https://api\.pagerduty\.com/[A-Za-z0-9/_-]+'
    'xox[baprs]-[A-Za-z0-9-]{10,}'
    'gh[pousr]_[A-Za-z0-9]{36,}'
    'sk_live_[A-Za-z0-9]{20,}'
    'AIza[0-9A-Za-z_-]{35}'
    'eyJ[A-Za-z0-9_-]{20,}\.[A-Za-z0-9_-]{20,}\.[A-Za-z0-9_-]{20,}'
)

$files = 0
$matches = 0

foreach ($target in $targets) {
    if (-not (Test-Path $target)) {
        continue
    }

    $files++
    $content = Get-Content -Raw -LiteralPath $target

    foreach ($pattern in $patterns) {
        $found = [regex]::Matches($content, $pattern)
        $matches += $found.Count
    }
}

$prodEnvAbsent = -not (Test-Path (Join-Path $app '.env.production'))

Write-Output "FILES_SCANNED=$files"
Write-Output "SECRET_PATTERN_MATCHES=$matches"
Write-Output "PRODUCTION_ENV_ABSENT=$prodEnvAbsent"

if ($matches -gt 0 -or -not $prodEnvAbsent) {
    exit 1
}

exit 0
