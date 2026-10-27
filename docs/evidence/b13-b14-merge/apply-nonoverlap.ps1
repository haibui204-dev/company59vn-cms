param(
    [string]$Workspace = "C:\Users\roman\AppData\Local\Temp\opencode\c59-b13-b14-merge-20261027-194522",
    [string]$Base = "D:\Web 59\company59-cms",
    [string]$B13 = "C:\Users\roman\AppData\Local\Temp\opencode\c59-b13-20261027-185637\company59-cms",
    [string]$B14 = "C:\Users\roman\AppData\Local\Temp\opencode\c59-b14-20261027-185645\company59-cms"
)
$diff = Get-Content "$Workspace\merge-tools\hashdiff.txt"
$overlap = @()
$b13only = 0; $b14only = 0; $same = 0
foreach ($line in $diff) {
    if (-not $line.Trim()) { continue }
    $parts = $line -split "`t", 2
    $flags = $parts[0]; $rel = $parts[1]
    if ($rel -eq 'public/storage/.gitkeep' -or $rel -eq 'public/storage/.htaccess') { continue }
    if ($flags -match 'B13_MOD' -and $flags -match 'B14_MOD') { $overlap += $rel; continue }
    $src = $null
    if ($flags -match 'B13_(ADD|MOD)') { $src = Join-Path $B13 $rel }
    elseif ($flags -match 'B14_(ADD|MOD)') { $src = Join-Path $B14 $rel }
    elseif ($flags -match 'SAME_CHANGE') { $src = Join-Path $B13 $rel }
    if (-not $src) { Write-Warning "Unhandled: $line"; continue }
    $dst = Join-Path $Workspace "company59-cms\$rel"
    $dir = Split-Path $dst -Parent
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
    Copy-Item -LiteralPath $src -Destination $dst -Force
    if ($flags -match 'B13_MOD') { $b13only++ } elseif ($flags -match 'B14_MOD') { $b14only++ } else { $same++ }
}
"b13-only copied: $b13only"
"b14-only copied: $b14only"
"same-change copied: $same"
"overlap files: $($overlap.Count)"
$overlap | ForEach-Object { "  $_" }
