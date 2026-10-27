$base = 'http://127.0.0.1:8123'
$pages = @('/', '/cong-trinh', '/tin-tuc', '/gioi-thieu', '/lien-he', '/tuyen-dung', '/tim-kiem?q=59')
$fail = 0
foreach ($page in $pages) {
    $response = Invoke-WebRequest -Uri ($base + $page) -UseBasicParsing -TimeoutSec 30
    $html = $response.Content
    $pictures = ([regex]::Matches($html, '<picture class="media-picture">')).Count
    $avif = ([regex]::Matches($html, '<source type="image/avif"')).Count
    $google = ([regex]::Matches($html, 'fonts\.googleapis|fonts\.gstatic')).Count
    $status = $response.StatusCode
    if ($status -ne 200 -or $google -ne 0) { $fail++ }
    '{0} status={1} bytes={2} picture={3} avif_source={4} google_fonts={5}' -f $page, $status, $html.Length, $pictures, $avif, $google
}

$homeHtml = (Invoke-WebRequest -Uri ($base + '/') -UseBasicParsing).Content
$heroTag = [regex]::Match($homeHtml, '<img[^>]*class="hero-slide-media"[^>]*>').Value
$markers = [ordered]@{
    'fonts.css versioned' = [bool]([regex]::IsMatch($homeHtml, 'fonts/fonts\.css\?v=\d+'))
    'font preload vietnamese' = [bool]([regex]::IsMatch($homeHtml, 'fonts/be-vietnam-pro-400-vietnamese\.woff2" as="font" type="font/woff2" crossorigin'))
    'hero eager + high' = ($heroTag -match 'loading="eager"') -and ($heroTag -match 'fetchpriority="high"')
    'card lazy + async' = [bool]([regex]::IsMatch($homeHtml, '<img[^>]*loading="lazy"[^>]*decoding="async"'))
    'hero avif srcset' = [bool]([regex]::IsMatch($homeHtml, 'hero[^" ]*-480\.avif\?v=\d+ 480w'))
    'csp no google fonts' = -not [bool]([regex]::IsMatch($homeHtml, 'fonts\.googleapis|fonts\.gstatic'))
}
foreach ($key in $markers.Keys) {
    'marker {0}={1}' -f $key, $markers[$key]
    if (-not $markers[$key]) { $fail++ }
}

$images = @()
[regex]::Matches($homeHtml, '<img[^>]*src="([^"]+)"') | ForEach-Object { $images += $_.Groups[1].Value }
[regex]::Matches($homeHtml, '<source[^>]*srcset="([^"]+)"') | ForEach-Object {
    foreach ($candidate in $_.Groups[1].Value.Split(',')) {
        $images += ($candidate.Trim().Split(' ')[0])
    }
}
$checked = 0
$bad = 0
foreach ($url in ($images | Sort-Object -Unique)) {
    if ($url -match '^https?://company59\.vn') { continue }
    $absolute = if ($url.StartsWith('http')) { $url } else { $base + $url }
    try {
        $head = Invoke-WebRequest -Uri $absolute -UseBasicParsing -Method Head -TimeoutSec 20
        if ($head.StatusCode -eq 200) { $checked++ } else { $bad++ }
    } catch {
        $bad++
        'BROKEN ' + $absolute
    }
}
'local_image_head_ok={0} local_image_head_bad={1}' -f $checked, $bad
if ($bad -gt 0) { $fail++ }
'RESULT=' + $(if ($fail -eq 0) { 'PASS' } else { 'FAIL' })


