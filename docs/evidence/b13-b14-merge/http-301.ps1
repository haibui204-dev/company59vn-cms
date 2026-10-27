$base = "http://127.0.0.1:8123"
$cases = @(
    '/tin-tuc/1',
    '/index.php?route=news/article&news_id=1',
    '/en/tin-tuc/1',
    '/about',
    '/tin-tuc?lang=en',
    '/chinh-sach-bao-mat'
)
foreach ($c in $cases) {
    try {
        $r = Invoke-WebRequest -Uri ($base + $c) -UseBasicParsing -MaximumRedirection 0 -TimeoutSec 20
        $status = [int]$r.StatusCode
        $loc = $r.Headers['Location']
        "CASE $c -> $status Location=$loc"
        if ($status -eq 200) {
            $canon = ([regex]::Match([string]$r.Content, '<link rel="canonical" href="([^"]*)"')).Groups[1].Value
            "     canonical=$canon"
        }
    } catch {
        $resp = $_.Exception.Response
        if ($resp) {
            "CASE $c -> $([int]$resp.StatusCode) Location=$($resp.Headers['Location'])"
        } else { "CASE $c -> ERR $($_.Exception.Message)" }
    }
}
