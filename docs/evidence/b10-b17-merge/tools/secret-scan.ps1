# B-10/B-17 merge secret and PII scan. Prints counts only; never prints values.
$ErrorActionPreference = 'Stop'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..\..\..')).Path
$app = Join-Path $root 'company59-cms'
$evidence = Join-Path $root 'docs\evidence\b10-b17-merge'

$targets = @(
    (Join-Path $app 'app\Http\Controllers\Admin\AuthController.php')
    (Join-Path $app 'app\Http\Controllers\Admin\ForgotPasswordController.php')
    (Join-Path $app 'app\Http\Controllers\Admin\ResetPasswordController.php')
    (Join-Path $app 'app\Http\Controllers\Admin\UserController.php')
    (Join-Path $app 'app\Http\Controllers\Admin\MfaController.php')
    (Join-Path $app 'app\Http\Controllers\HealthController.php')
    (Join-Path $app 'app\Http\Middleware\AuthenticateSession.php')
    (Join-Path $app 'app\Http\Middleware\ForcePasswordChange.php')
    (Join-Path $app 'app\Http\Middleware\RequireMfa.php')
    (Join-Path $app 'app\Http\Requests\Admin\UserUpdateRequest.php')
    (Join-Path $app 'app\Models\User.php')
    (Join-Path $app 'app\Policies\UserPolicy.php')
    (Join-Path $app 'app\Providers\RouteServiceProvider.php')
    (Join-Path $app 'app\Services\AuditLogService.php')
    (Join-Path $app 'app\Services\MfaService.php')
    (Join-Path $app 'app\Services\TotpService.php')
    (Join-Path $app 'app\Services\Backup\BackupAlerter.php')
    (Join-Path $app 'app\Services\Operations\HealthChecker.php')
    (Join-Path $app 'app\Services\Operations\OperationsAlertHook.php')
    (Join-Path $app 'app\Support\AdminPermissions.php')
    (Join-Path $app 'app\Support\AuthSession.php')
    (Join-Path $app 'app\Console\Commands\OperationsCheckCommand.php')
    (Join-Path $app 'config\hashing.php')
    (Join-Path $app 'config\mfa.php')
    (Join-Path $app 'config\operations.php')
    (Join-Path $app '.env.example')
    (Join-Path $app '.env.production.example')
    (Join-Path $root 'docs\deployment\production-runbook.md')
    (Join-Path $root 'docs\deployment\backup-restore.md')
    (Join-Path $root 'B10-REPORT.md')
    (Join-Path $root 'B17-REPORT.md')
    (Join-Path $root 'B10-B17-MERGE-REPORT.md')
)

$artifacts = @()
if (Test-Path $evidence) {
    $artifacts = Get-ChildItem $evidence -Recurse -File |
        Where-Object { $_.Extension -in '.txt', '.json', '.md', '.log' } |
        ForEach-Object { $_.FullName }
}

$secretPatterns = @(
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
    'APP_KEY=base64:[A-Za-z0-9+/=]{20,}'
    'DB_PASSWORD=(?!\.\.\.|YOUR_|<)[^\s#]+'
    'MAIL_PASSWORD=(?!\.\.\.|YOUR_|<)[^\s#]+'
    'OPS_ALERT_WEBHOOK_URL=https?://[^\s#]+'
    'BACKUP_ALERT_WEBHOOK_URL=https?://[^\s#]+'
)

$piiPatterns = @(
    '[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}'
    '(?<![0-9A-Fa-f])(\+84|0)[0-9]{9,10}(?![0-9A-Fa-f])'
)

function Scan-Files {
    param([string[]]$Files, [string[]]$Patterns, [string]$Label)
    $count = 0
    foreach ($file in $Files) {
        $content = Get-Content -Raw -LiteralPath $file
        foreach ($pattern in $Patterns) {
            $count += [regex]::Matches($content, $pattern).Count
        }
    }
    Write-Output "${Label}_FILES=$($Files.Count)"
    Write-Output "${Label}_MATCHES=$count"
    $script:scanCount = $count
}

$secretCount = 0
$piiCount = 0
Scan-Files -Files $targets -Patterns $secretPatterns -Label 'SOURCE_SECRET'
$secretCount += $script:scanCount
Scan-Files -Files $artifacts -Patterns $secretPatterns -Label 'ARTIFACT_SECRET'
$secretCount += $script:scanCount
Scan-Files -Files $artifacts -Patterns $piiPatterns -Label 'ARTIFACT_PII'
$piiCount += $script:scanCount

$prodEnvAbsent = -not (Test-Path (Join-Path $app '.env.production'))
Write-Output "PRODUCTION_ENV_ABSENT=$prodEnvAbsent"

if ($secretCount -gt 0 -or $piiCount -gt 0 -or -not $prodEnvAbsent) {
    exit 1
}

exit 0
