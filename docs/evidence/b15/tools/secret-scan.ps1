param(
    [string]$Root = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b15-20261027-211042'
)

$out = Join-Path $Root 'docs\evidence\b15\secret-scan.txt'
$treeDiff = Join-Path $Root 'docs\evidence\b15\tree-diff.txt'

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

# Pre-existing documentation placeholders, not credentials. These lines are in
# the runbook that B-15 edits for the image/OPcache steps; they are not values.
$placeholderAllowlist = @(
    'APP_KEY=base64:YOUR_GENERATED_APP_KEY_HERE',
    'DB_PASSWORD=YOUR_STRONG_SECURE_PASSWORD'
)

$skipExtensions = @('.avif', '.webp', '.jpg', '.jpeg', '.png', '.gif', '.woff2', '.ttf', '.sqlite', '.zip', '.pdf')

$changes = New-Object System.Collections.Generic.List[string]
if (Test-Path $treeDiff) {
    Get-Content $treeDiff | Where-Object { $_ -match '^(CHANGED|ADDED)' } | ForEach-Object {
        $parts = $_ -split '\s+', 2
        $changes.Add((Join-Path $Root $parts[1]))
    }
}

$lines = New-Object System.Collections.Generic.List[string]
$lines.Add('# B-15 secret/PII scan')
$lines.Add('# scope: every CHANGED/ADDED path in docs/evidence/b15/tree-diff.txt')
$lines.Add('# binaries skipped; .env.production excluded by robocopy /XF')

$secretHits = 0
$allowlisted = 0
$piiHits = 0
$scanned = 0

foreach ($filePath in $changes) {
    $file = Get-Item $filePath -ErrorAction SilentlyContinue
    if ($null -eq $file) { continue }
    if ($file.PSIsContainer) { continue }
    if ($skipExtensions -contains $file.Extension.ToLowerInvariant()) { continue }
    if ($file.Name -eq 'secret-scan.ps1' -or $file.Name -eq 'secret-scan.txt') { continue }

    $text = Get-Content $file.FullName -Raw -ErrorAction SilentlyContinue
    if ($null -eq $text) { continue }
    $scanned++

    foreach ($placeholder in $placeholderAllowlist) {
        if ($text.Contains($placeholder)) {
            $allowlisted++
            $lines.Add("ALLOWLISTED $($file.FullName) placeholder=$placeholder")
        }
    }

    foreach ($pattern in $secretPatterns) {
        if ($text -match $pattern) {
            # A line that is only an allowlisted placeholder is not a finding.
            if ($pattern -match 'APP_KEY' -and $text -match [regex]::Escape($placeholderAllowlist[0])) { continue }
            if ($pattern -match 'DB_PASSWORD' -and $text -match [regex]::Escape($placeholderAllowlist[1])) {
                # Remove the allowlisted line, then test the remainder.
                $remainder = ($text -split "`r?`n" | Where-Object { $_ -notmatch [regex]::Escape($placeholderAllowlist[1]) }) -join "`n"
                if ($remainder -notmatch $pattern) { continue }
            }
            $secretHits++
            $lines.Add("SECRET $($file.FullName) pattern=$pattern")
        }
    }

    if ($file.FullName -like '*docs\evidence\b15*' -or $file.Name -eq 'B15-REPORT.md') {
        foreach ($pattern in $piiPatterns) {
            $matches = [regex]::Matches($text, $pattern)
            if ($matches.Count -gt 0) {
                $piiHits += $matches.Count
                $lines.Add("PII $($file.FullName) pattern=$pattern count=$($matches.Count)")
            }
        }
    }
}

$lines.Add('production_env_in_copy=' + (Test-Path (Join-Path $Root 'company59-cms\.env.production')))
$lines.Add("SUMMARY scanned=$scanned secret_hits=$secretHits allowlisted_placeholders=$allowlisted pii_hits=$piiHits")
$lines | Set-Content -Path $out -Encoding utf8

Write-Output "scanned=$scanned secret_hits=$secretHits allowlisted_placeholders=$allowlisted pii_hits=$piiHits"
Write-Output ('production_env_in_copy=' + (Test-Path (Join-Path $Root 'company59-cms\.env.production')))
