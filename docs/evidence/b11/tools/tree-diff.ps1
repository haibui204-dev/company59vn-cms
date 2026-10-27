param(
    [string]$Original = 'D:\Web 59',
    [string]$Copy = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b11-20261027-181828',
    [string]$Out = 'C:\Users\roman\AppData\Local\Temp\opencode\c59-b11-20261027-181828\company59-cms\docs\evidence\b11\tree-diff.txt'
)

$roots = @(
    'company59-cms\app',
    'company59-cms\config',
    'company59-cms\database\migrations',
    'company59-cms\routes',
    'company59-cms\tests',
    'company59-cms\resources\views',
    'company59-cms\public\js',
    'company59-cms\public\css',
    'docs\data',
    'docs\deployment'
)

$lines = New-Object System.Collections.Generic.List[string]
$lines.Add("# B-11 tree comparison (declared source roots only)")
$lines.Add("# original: $Original")
$lines.Add("# copy:     $Copy")
$lines.Add("# generated at: $(Get-Date -Format o)")
$lines.Add("")

$changed = 0
$added = 0
$missing = 0

foreach ($root in $roots) {
    $origRoot = Join-Path $Original $root
    $copyRoot = Join-Path $Copy $root

    $origFiles = @()
    if (Test-Path $origRoot) {
        $origFiles = Get-ChildItem -Path $origRoot -Recurse -File -ErrorAction SilentlyContinue
    }
    foreach ($f in $origFiles) {
        $rel = $f.FullName.Substring($Original.Length).TrimStart('\')
        $copyPath = Join-Path $Copy $rel
        if (-not (Test-Path $copyPath)) {
            $lines.Add("MISSING $rel")
            $missing++
            continue
        }
        $h1 = (Get-FileHash $f.FullName -Algorithm SHA256).Hash
        $h2 = (Get-FileHash $copyPath -Algorithm SHA256).Hash
        if ($h1 -ne $h2) {
            $lines.Add("CHANGED $rel")
            $changed++
        }
    }

    if (Test-Path $copyRoot) {
        $copyFiles = Get-ChildItem -Path $copyRoot -Recurse -File -ErrorAction SilentlyContinue
        foreach ($f in $copyFiles) {
            $rel = $f.FullName.Substring($Copy.Length).TrimStart('\')
            if (-not (Test-Path (Join-Path $Original $rel))) {
                $lines.Add("ADDED   $rel")
                $added++
            }
        }
    }
}

$lines.Add("")
$lines.Add("SUMMARY changed=$changed added=$added missing=$missing")
$lines | Set-Content -Path $Out -Encoding utf8

Write-Output "changed=$changed added=$added missing=$missing"
