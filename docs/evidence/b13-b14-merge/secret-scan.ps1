param(
    [string]$Ws = "C:\Users\roman\AppData\Local\Temp\opencode\c59-b13-b14-merge-20261027-194522"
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
# Only generated artifacts plus changed source; dotenv files and binaries are excluded.
$targets = @()
$targets += Get-ChildItem "$Ws\merge-tools" -File -ErrorAction SilentlyContinue | Where-Object { $_.Extension -in '.txt', '.json', '.md', '.xml', '.ps1', '.php' }
$diff = Get-Content "$Ws\merge-tools\merge-diff.txt" | Where-Object { $_ -match "`t" } | ForEach-Object { ($_ -split "`t", 2)[1] }
foreach ($rel in $diff) {
    if ($rel -match '^\.env') { continue }
    if ($rel -match '\.(jpg|jpeg|png|gif|webp|pdf|sqlite|ico)$') { continue }
    $p = Join-Path "$Ws\company59-cms" $rel
    if (Test-Path $p) { $targets += Get-Item $p }
}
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
"pattern hits: $hits"
"env.production present in copy: $(Test-Path "$Ws\company59-cms\.env.production")"
"owner env.production unchanged (metadata): $((Get-Item 'D:\Web 59\company59-cms\.env.production' -Force).Length) bytes / $((Get-Item 'D:\Web 59\company59-cms\.env.production' -Force).LastWriteTime)"
