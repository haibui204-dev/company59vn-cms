$base = "http://127.0.0.1:8123"
$paths = @('/', '/tin-tuc', '/en/tin-tuc', '/chinh-sach-bao-mat', '/en/chinh-sach-bao-mat', '/tim-kiem?q=BQP', '/cong-trinh?cat=dan-dung')
foreach ($p in $paths) {
    $r = Invoke-WebRequest -Uri ($base + $p) -UseBasicParsing -TimeoutSec 30
    $html = [string]$r.Content
    $canon = ([regex]::Match($html, '<link rel="canonical" href="([^"]*)"')).Groups[1].Value
    $alts = [regex]::Matches($html, '<link rel="alternate" hreflang="([^"]*)" href="([^"]*)"') | ForEach-Object { $_.Groups[1].Value + '=' + $_.Groups[2].Value }
    $keywords = ([regex]::Matches($html, '<meta name="keywords"', 'IgnoreCase')).Count
    $ogType = ([regex]::Match($html, '<meta property="og:type" content="([^"]*)"')).Groups[1].Value
    "PATH $p"
    "  canonical=$canon"
    "  robots=$(([regex]::Match($html, '<meta name=\"robots\" content=\"([^\"]*)\"')).Groups[1].Value)"
    "  og:type=$ogType keywords=$keywords"
    foreach ($a in $alts) { "  hreflang $a" }
}
