param(
    [string]$Ws = "C:\Users\roman\AppData\Local\Temp\opencode\c59-b16-20261027-203318"
)

$patterns = [ordered]@{
    'private_key'      = '-----BEGIN (RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----'
    'aws_access_key'   = 'AKIA[0-9A-Z]{16}'
    'google_api_key'   = 'AIza[0-9A-Za-z\-_]{35}'
    'slack_token'      = 'xox[baprs]-[0-9A-Za-z-]{10,}'
    'app_key_literal'  = 'APP_KEY\s*=\s*base64:[A-Za-z0-9+/=]{20,}'
    'db_password'      = 'DB_PASSWORD\s*=\s*[^\s"'']{6,}'
    'mail_password'    = 'MAIL_PASSWORD\s*=\s*[^\s"'']{6,}'
    'turnstile_secret' = 'TURNSTILE_SECRET(_KEY)?\s*=\s*[^\s"'']{10,}'
    'hcaptcha_secret'  = 'HCAPTCHA_SECRET(_KEY)?\s*=\s*[^\s"'']{10,}'
    'bearer_token'     = 'Bearer\s+[A-Za-z0-9\-\._~+/]{30,}'
}

$manifestPath = Join-Path $Ws "docs\evidence\b16\changed-source-manifest.txt"
$targets = @()

foreach ($line in (Get-Content $manifestPath)) {
    if ($line -notmatch "`t") { continue }
    $rel = ($line -split "`t")[1]
    if ($rel -match '(^|\\)\.env') { continue }
    if ($rel -match '\.(jpg|jpeg|png|gif|webp|pdf|sqlite|ico|zip)$') { continue }
    $p = Join-Path $Ws $rel
    if (Test-Path $p) { $targets += Get-Item $p }
}

# Generated artifacts are scanned too, but never dotenv files or binaries.
$targets += Get-ChildItem (Join-Path $Ws "docs\evidence\b16") -Recurse -File -ErrorAction SilentlyContinue |
    Where-Object { $_.Extension -in '.txt', '.json', '.md', '.ps1', '.php' }
$report = Join-Path $Ws "B16-REPORT.md"
if (Test-Path $report) { $targets += Get-Item $report }

$targets = $targets | Sort-Object FullName -Unique
"files scanned: $($targets.Count)"

$hits = 0
foreach ($p in $patterns.Keys) {
    $matches = $targets | Select-String -Pattern $patterns[$p] -AllMatches -ErrorAction SilentlyContinue
    if ($matches) {
        $hits += @($matches).Count
        "HIT $p : $((@($matches)[0].Path))"
    }
}
"secret pattern hits: $hits"

# PII scan is limited to generated artifacts. Values are never printed.
$artifactPaths = @()
$artifactPaths += Get-ChildItem (Join-Path $Ws "docs\evidence\b16") -Recurse -File -ErrorAction SilentlyContinue |
    Where-Object { $_.Extension -in '.txt', '.json', '.md', '.ps1' }
if (Test-Path $report) { $artifactPaths += Get-Item $report }
$artifactPaths = $artifactPaths | Sort-Object FullName -Unique

$pii = [ordered]@{
    'email' = '[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}'
    'vn_phone' = '\b0\d{9,10}\b'
    'cccd_12' = '\b\d{12}\b'
}
$piiHits = 0
foreach ($p in $pii.Keys) {
    $matches = $artifactPaths | Select-String -Pattern $pii[$p] -AllMatches -ErrorAction SilentlyContinue
    if ($matches) {
        $piiHits += @($matches).Count
        "PII HIT $p : $((@($matches)[0].Path))"
    }
}
"artifact PII hits: $piiHits"

# Synthetic fixtures are allowed only in tests and must use reserved/test domains.
$testTargets = $targets | Where-Object { $_.FullName -match '\\tests\\' }
$synthetic = $testTargets | Select-String -Pattern '[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.(test|example|invalid)' -AllMatches -ErrorAction SilentlyContinue
"synthetic test-domain emails: $(@($synthetic).Count)"

"env.production present in copy: $(Test-Path (Join-Path $Ws 'company59-cms\.env.production'))"
$ownerEnv = Get-Item 'D:\Web 59\company59-cms\.env.production' -Force
"owner .env.production metadata: $($ownerEnv.Length) bytes / $($ownerEnv.LastWriteTime.ToString('yyyy-MM-dd HH:mm:ss'))"
