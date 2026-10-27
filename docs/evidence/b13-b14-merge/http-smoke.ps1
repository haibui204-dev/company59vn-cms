param(
    [string]$Base = "http://127.0.0.1:8123"
)
$ErrorActionPreference = 'Stop'
$paths = [ordered]@{
    'home'        = '/'
    'contact'     = '/lien-he'
    'news'        = '/tin-tuc'
    'news-detail' = '/tin-tuc/bai-viet-su-kien-thu-nghiem-gallery-2026'
    'project'     = '/cong-trinh/benh-vien-quan-dan-y-da-khoa-khu-vuc-mien-trung'
    'careers'     = '/tuyen-dung'
    'search'      = '/tim-kiem?q=BQP'
    'privacy'     = '/chinh-sach-bao-mat'
    'en-news'     = '/en/tin-tuc'
    'en-contact'  = '/en/lien-he'
    'admin-login' = '/cpanellogin/login'
    'sitemap'     = '/sitemap.xml'
    'robots'      = '/robots.txt'
}
$rows = @()
foreach ($k in $paths.Keys) {
    $url = $Base + $paths[$k]
    try {
        $r = Invoke-WebRequest -Uri $url -UseBasicParsing -MaximumRedirection 0 -TimeoutSec 30
        $status = [int]$r.StatusCode
        $html = [string]$r.Content
    } catch {
        $resp = $_.Exception.Response
        if ($resp) {
            $status = [int]$resp.StatusCode
            $reader = New-Object System.IO.StreamReader($resp.GetResponseStream())
            $html = $reader.ReadToEnd()
            $reader.Close()
        } else {
            $rows += [pscustomobject]@{ path=$paths[$k]; status='ERR'; len=0; h1=0; canonical=0; lang=''; robots=''; note=$_.Exception.Message }
            continue
        }
    }
    $h1 = ([regex]::Matches($html, '<h1\b', 'IgnoreCase')).Count
    $canonical = ([regex]::Matches($html, '<link rel="canonical"', 'IgnoreCase')).Count
    $lang = ''
    $m = [regex]::Match($html, '<html lang="([^"]*)"', 'IgnoreCase')
    if ($m.Success) { $lang = $m.Groups[1].Value }
    $robots = ''
    $m = [regex]::Match($html, '<meta name="robots" content="([^"]*)"', 'IgnoreCase')
    if ($m.Success) { $robots = $m.Groups[1].Value }
    $rows += [pscustomobject]@{ path=$paths[$k]; status=$status; len=$html.Length; h1=$h1; canonical=$canonical; lang=$lang; robots=$robots; note='' }
}
$rows | Format-Table -AutoSize | Out-String -Width 220
