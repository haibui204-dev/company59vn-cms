# Web-server hardening, PDF delivery and asset versioning (B-12)

This card changes the application repository. It does **not** prove the
production vhost honours these rules — that is a staging/production check
(B-17 / G3-B).

## 1. Script execution deny

Layers, strongest first:

1. `public/.htaccess`
   - `RewriteRule \.(php[0-9]?|phtml|phar|cgi|pl|py|…)$ - [F,L,NC]` for every
     request except `/index.php` (and `/public/index.php` when the document
     root is the repository root).
   - `FilesMatch` negative-lookahead deny as a second layer when mod_rewrite is
     unavailable.
   - `Options -ExecCGI`.
2. Directory `.htaccess` in `public/uploads`, `public/images`,
   `public/pictures`, `public/storage`
   - `Require all denied` for script-capable extensions,
   - `RemoveHandler`/`RemoveType`,
   - `Options -ExecCGI -Indexes`,
   - `php_flag engine off` when mod_php is used.
3. Laravel's `UploadValidator` continues to validate MIME and re-encode images.

The front controller rewrite rules and the one-year asset caching headers are
preserved. `ExpiresDefault` is now `access plus 0 seconds` so dynamic HTML is
not cached for a month; CSS/JS/images/fonts keep their explicit one-year rules.

`public/.well-known/security.txt` is a static RFC 9116 contact file. Do not block
the `.well-known/` directory at the edge or in a rewrite rule; verify
`https://<host>/.well-known/security.txt` returns `text/plain` after deployment.

### Verified in the isolated copy (Apache 2.4.58 + PHP 8.2.12, public/ as DocumentRoot)

| Request | Result |
|---|---|
| `/uploads/probe.php` | 403 (not executed) |
| `/images/probe.phtml` | 403 (not executed) |
| `/storage/probe.py` | 403 (not executed) |
| `/uploads/probe.pdf` | 200 + `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`, restrictive CSP |
| `/css/style.css` | 200 + `Cache-Control: max-age=31536000, public, immutable` |
| `/images/hero/hero_banner_defense_hq-480.avif` | 200 + `Content-Type: image/avif` + immutable (B-15) |
| `/fonts/be-vietnam-pro-400-vietnamese.woff2` | 200 + `Content-Type: font/woff2` + immutable (B-15) |
| `/index.php` | 200 (front controller allowed), `Cache-Control: max-age=0` |

### Nginx equivalent (required if the host does not read `.htaccess`)

```nginx
location ~* \.(?:php[0-9]?|phtml|phar|cgi|pl|py|pyc|sh|bash|asp|aspx|jsp|shtml)$ {
    return 403;
}

location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_pass php-fpm;
}

location ~ ^/(?:uploads|images|pictures|storage)/ {
    location ~* \.(?:php[0-9]?|phtml|phar|cgi|pl|py)$ { return 403; }
}

location ~* \.pdf$ {
    add_header Content-Disposition "attachment" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Content-Security-Policy "default-src 'none'; sandbox" always;
}
```

## 2. PDF delivery

- Media-library PDFs remain under `public/uploads` (the library contract), but
  direct hits receive `Content-Disposition: attachment`,
  `X-Content-Type-Options: nosniff` and a restrictive PDF CSP from
  `public/.htaccess`.
- The admin library links PDFs through `GET /media/{uuid}/download`
  (`MediaDownloadController`). That route re-resolves the stored path with
  `PathContainment`, verifies it is a PDF under `uploads/`, and returns an
  attachment with the same headers. Unknown/non-PDF/traversal paths return 404.
- Candidate CVs stay on the private `local` disk and are downloaded only by the
  authenticated admin route (`FormtuyendungController::downloadCv`).

## 3. Asset versioning and responsive images

`asset_versioned('css/style.css')` appends `?v=<filemtime>`. Missing files fall
back to the plain `asset()` URL. `asset_srcset()` returns a srcset only when
sibling `-640`/`-1280` variants exist.

Updated templates: frontend layout, admin layout, admin login, API docs,
candidate and contact admin pages. The hero slide now uses a real `<img>` with
`srcset`/`sizes` and `fetchpriority="high"` on the first slide; the
881 KB `hero_banner_defense_hq.jpg` was re-encoded to 216,864 bytes with
`-640` (52,026 B) and `-1280` (164,597 B) variants.

**B-15 additions:**

- `php artisan images:variants` writes `-480`/`-768`/`-1280` AVIF, WebP and JPEG
  siblings; `<x-responsive-image>` renders `<picture>` + `<source>` when they
  exist and a plain `<img>` otherwise. See
  [`../performance/image-delivery.md`](../performance/image-delivery.md).
- `public/.htaccess` expires `image/avif` for one year and includes `avif` in
  the immutable `Cache-Control` `FilesMatch`. WOFF2 already had that rule.
- The frontend and admin layouts no longer request Google Fonts. Local WOFF2
  files are served from `public/fonts/` with `font-display: swap`.
- Do not put `?v=` on the font preload URLs or in `fonts.css`: the two URLs must
  match exactly or the browser downloads the font twice. Font filenames are the
  version key.

## 3.1 Cache policy summary

| Response | Cache-Control | Version key |
|---|---|---|
| HTML and admin pages | `max-age=0` (ExpiresDefault 0) | none; never cache shared |
| CSS / JS | `max-age=31536000, public, immutable` | `?v=filemtime` |
| JPEG / PNG / WebP / AVIF / GIF / SVG / ICO | `max-age=31536000, public, immutable` | derivative filename + `?v=filemtime` |
| WOFF / WOFF2 / TTF | `max-age=31536000, public, immutable` | font filename |
| PDF | attachment + `nosniff` + restrictive CSP | B-12 |

These are the rules the repository ships. A production vhost must be probed
before claiming they are active; this card does not prove the host honours
`.htaccess`.

## 4. Error pages

`resources/views/errors/{403,404,419,500,503}.blade.php` extend
`errors/layout.blade.php` and load only `public/css/error.css` (self-hosted).
There is no Font Awesome CDN, no Google Fonts, no `javascript:` link and no
inline script. Icons are inline SVG; the CSS is allowed by `style-src 'self'`.

## 5. Compression and OPcache (documentation only)

This section is a **runbook**, not an applied server change. The repository
cannot prove these directives are active; the owner/host must apply and probe
them. B-15 deliberately did not add a global `mod_deflate` block to
`public/.htaccess`, because double-compression (gzip + Brotli) and proxy
buffering are host-specific.

### 5.1 Apache (cPanel/EA4)

```apache
# Brotli is preferred where mod_brotli is installed.
<IfModule mod_brotli.c>
    AddOutputFilterByType BROTLI_COMPRESS text/html text/plain text/css \
        text/javascript application/javascript application/json \
        application/xml image/svg+xml
    BrotliCompressionQuality 5
</IfModule>

# gzip fallback. Do not compress already-compressed JPEG/PNG/WebP/AVIF/WOFF2.
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/css \
        text/javascript application/javascript application/json \
        application/xml image/svg+xml
</IfModule>
```

Do **not** add `image/jpeg`, `image/png`, `image/webp`, `image/avif`,
`font/woff2` or `application/zip` to either filter list. They are already
compressed; re-compressing wastes CPU and can grow the response.

### 5.2 Nginx

```nginx
gzip on;
gzip_vary on;
gzip_comp_level 5;
gzip_min_length 1024;
gzip_types text/plain text/css text/javascript application/javascript
           application/json application/xml image/svg+xml;

# Optional: ngx_brotli
brotli on;
brotli_comp_level 5;
brotli_types text/plain text/css text/javascript application/javascript
             application/json application/xml image/svg+xml;
```

### 5.3 PHP OPcache (php.ini / FPM pool)

For the Laravel app (PHP 8.3 target, OD-08):

```ini
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=192
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.revalidate_freq=0
opcache.save_comments=1
```

`validate_timestamps=0` is only safe when every deploy runs
`php artisan optimize:clear` (or restarts PHP-FPM) and then rebuilds
`config:cache`, `route:cache` and `view:cache`. Keep `save_comments=1`:
Laravel, Doctrine annotations and some packages rely on doc comments.
`opcache.enable_cli=0` avoids stale CLI code during `artisan` runs; the queue
worker is a long-lived process and must be restarted on deploy.

### 5.4 Probe after applying

```bash
curl -sI -H 'Accept-Encoding: br' https://<host>/css/style.css | grep -i 'content-encoding\|cache-control'
curl -sI -H 'Accept-Encoding: gzip' https://<host>/ | grep -i 'content-encoding\|cache-control'
curl -sI https://<host>/images/hero/hero_banner_defense_hq-768.avif | grep -i 'content-type\|cache-control'
php -r 'var_dump(function_exists("opcache_get_status") ? opcache_get_status(false)["opcache_enabled"] : null);'
```

Expected: `content-encoding: br` or `gzip` on HTML/CSS/JSON (not on AVIF/JPEG/
WOFF2), `cache-control: max-age=31536000, public, immutable` on the asset, and
`opcache_enabled=true`. Record the host, PHP-FPM pool and date with the output.

### 5.5 CDN/WAF

Edge CDN, WAF, TLS/HSTS and cache rules are **B-17 / OD-21**. B-15 configures no
provider, token, DNS record or edge rule. If an edge is added later, do not let
it cache HTML or admin/API responses; keep the origin `Cache-Control` values
above and purge derivative prefixes when using `--force`.

## Verification

```bash
php -l on every changed PHP file
php artisan test --compact
```

Static checks parse `public/.htaccess` and each directory `.htaccess`; feature
tests cover the PDF attachment route, CV download headers, error pages under
CSP, asset version changes and the AV hook. Browser QA of the hero/error pages
is still required before release.
