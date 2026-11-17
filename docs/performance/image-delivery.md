# Responsive image delivery (B-15)

**Status:** code/tests complete in the isolated B-15 copy. Browser/Lighthouse,
MySQL and a production vhost are **NOT RUN** (see §8). No CDN/WAF provider is
configured; that remains B-17 / **OD-21**.

This card adds an **on-demand** derivative pipeline. It does not rewrite the
1,000+ legacy image URLs in the database, does not install Imagick or any other
package, and does not change upload storage. A missing derivative always falls
back to the original `<img>`.

---

## 1. Formats and naming

| Format | Condition | Extension | `<source type>` |
|---|---|---|---|
| AVIF | `function_exists('imageavif')` (GD ≥ 2.1 with AVIF) | `.avif` | `image/avif` |
| WebP | `function_exists('imagewebp')` | `.webp` | `image/webp` |
| JPEG fallback | always (`imagejpeg`) | `.jpg` | `image/jpeg` |

Derivatives are siblings of the source:

```text
pictures/news/company/2026/KTDL1.jpg
pictures/news/company/2026/KTDL1-480.avif
pictures/news/company/2026/KTDL1-480.webp
pictures/news/company/2026/KTDL1-768.avif
pictures/news/company/2026/KTDL1-768.webp
```

Default widths are **480 / 768 / 1280** CSS px (config/images.php). The
generator never upscales. When no configured width fits a small image, the
source width is re-encoded once so a 400 px CMS image still gets a smaller
WebP/AVIF version. Existing B-12 `-640.jpg` / `-1280.jpg` files are discovered
and included without being regenerated.

`public/.htaccess` now also expires `image/avif` for one year with
`public, immutable`, adds `AddType image/avif .avif` (some cPanel mime.types
predate AVIF), and repeats `image/webp`/`font/woff2`. WOFF2 already had the same
cache rule.

A live Apache 2.4.58 probe (isolated copy, port 8098, `public/` as
DocumentRoot) returned:

```text
/…-480.avif   200  image/avif    max-age=31536000, public, immutable
/…-768.webp   200  image/webp    max-age=31536000, public, immutable
/fonts/…woff2 200  font/woff2    max-age=31536000, public, immutable
/index.php    200  —             max-age=0
```

The app-root `.htaccess` was stashed for the probe and restored byte-for-byte
(SHA-256 unchanged).

## 2. Command

```bash
# Hero images (the default group)
php artisan images:variants --group=hero

# One folder or one file, explicit widths/formats
php artisan images:variants --path=pictures/news/company/2026 --width=480,768,1280 --format=avif,webp
php artisan images:variants --path=pictures/news/company/2026/KTDL1.jpg

# All legacy pictures (bounded run; repeat with --limit if needed)
php artisan images:variants --group=pictures --limit=100

# Production-sync media on the public disk (storage/app/public/production_sync)
php artisan images:variants --group=production_sync

# Preview and force
php artisan images:variants --group=hero --dry-run
php artisan images:variants --group=hero --force
```

Options:

| Option | Meaning |
|---|---|
| `--path=*` | public-relative file or directory; repeatable or comma-separated |
| `--group=*` | `hero`, `pictures`, `uploads`, `production_sync` (from `config/images.php`) |
| `--width=*` | CSS pixel widths; default 480/768/1280 |
| `--format=*` | `avif`, `webp`, `jpeg`; unsupported formats are reported and skipped |
| `--force` | re-encode even when the derivative is newer than its source |
| `--dry-run` | print planned work, write nothing |
| `--limit=0` | cap the number of source images in one run |

Properties:

- **Idempotent** — a second run reports `skipped` and does not touch mtimes.
- **Atomic** — encodes to a temporary file in the same directory, then renames.
- **Safe paths** — `PathContainment` requires a real image under
  `public/images`, `public/pictures`, `public/uploads`, or behind the
  `public/storage` link for `storage/production_sync`; traversal, stream
  wrappers and foreign hosts are rejected. Public-disk paths resolve against
  the real public disk root and are refused when the link no longer points at
  that root, so a retargeted symlink cannot expose files outside the disk.
- **Source-aware** — a derivative older than its source is regenerated.
- **Bounded** — 25 MB and 40 MP source guards; directory scans skip already
  generated `-<width>.<ext>` files so a rerun cannot create variants of
  variants.
- **Orientation** — JPEG EXIF orientation 3/6/8 is applied before resizing.

`Error`/`failed` records set a non-zero exit code; unsupported encoders are a
warning, not a failure, so a host without AVIF still produces WebP/JPEG.

## 3. Templates

Anonymous Blade component:

```blade
<x-responsive-image
    :src="$model->image"
    :alt="$description->name"
    sizes="(max-width: 767px) 100vw, 33vw"
    loading="lazy"
    fallback="images/hero/hero-civil-landmark.jpg" />
```

Rendered when derivatives exist:

```html
<picture class="media-picture">
  <source type="image/avif" srcset="...480.avif?v=... 480w, ...768.avif?v=... 768w" sizes="...">
  <source type="image/webp" srcset="..." sizes="...">
  <source type="image/jpeg" srcset="..." sizes="...">
  <img src="/images/.../hero.jpg?v=..." alt="..." width="1028" height="578"
       loading="lazy" decoding="async">
</picture>
```

Rendered when no derivative exists (or the path is external): a plain `<img>`
with the same versioned URL and attributes. `.media-picture { display: contents; }`
keeps the existing card/hero layout.

Updated surfaces:

| Surface | Media policy |
|---|---|
| Hero slider | `<picture>`, first slide `loading="eager"` + `fetchpriority="high"`, later slides lazy; `sizes=100vw` |
| Home project cards, project list/search cards, investment cards | `<picture>`, lazy + async, grid `sizes` |
| Home news cards, news list/search cards | `<picture>`, lazy + async, grid `sizes` |
| Project / news / investment detail lead image | `<picture>`, eager + high priority, `sizes` up to 900 px |
| Hero floating news/project thumbs (75×52) | plain `<img>`, lazy + async (a derivative set would be larger than the thumb) |

**Legacy absolute URLs**: news rows store `https://company59.vn/pictures/...`
instead of a relative path. The resolver treats hosts in
`config('images.local_hosts')` (APP_URL host, `company59.vn`,
`www.company59.vn`) as local, so variants are built against the original origin
and the database value is never rewritten. Other external hosts are left
untouched and never proxied.

**Missing images**: `image_display_url()` resolves a local fallback for
cards/detail pages; the component's `fallback` prop covers a missing relative
hero. A stale ID in the database therefore cannot emit a broken local image.

**Hero preload**: B-12's `<link rel=preload as=image>` was removed. With
`<picture>`, preloading the JPEG forces a second download when the browser
chooses AVIF/WebP. The hero `<img>` is in the initial HTML with
`fetchpriority="high"` and is discovered by the preload scanner.

## 4. Fonts

Google Fonts is no longer requested by either layout.

- Files: `public/fonts/` — Be Vietnam Pro 400/500/600/700/800 (Latin +
  Vietnamese subsets) and Montserrat variable 400–900 (Latin + Vietnamese),
  12 WOFF2 files, **221,200 bytes** total.
- CSS: `public/fonts/fonts.css` — every `@font-face` has
  `font-display: swap` and explicit `unicode-range`.
- Preload: Be Vietnam Pro 400 Vietnamese + Latin, `as="font"
  type="font/woff2" crossorigin`. The URLs deliberately have **no** `?v=` so
  they match the relative URLs in the CSS (a mismatched query would cause a
  second download). Font filenames are the cache-bust key.
- Admin: the Google Roboto request was removed; `admin.css` already falls back
  to `'Segoe UI', sans-serif`. Montserrat is still used by a few inline admin
  styles only when present in the system, which is acceptable for the CMS.
- License/copyright notice: `public/fonts/LICENSE-NOTICE.md` (SIL OFL 1.1).

No CSP change is needed beyond B-15's removal of the unused Google origins:
`font-src 'self' data:` covers the local files and `style-src` remains
`'self' 'unsafe-inline'` (report-only) for the documented inline-style
residual.

## 5. Caching and compression

| Response | Cache-Control | Notes |
|---|---|---|
| HTML (`/`, detail, admin) | `max-age=0` (`ExpiresDefault 0`) | never shared-cache a personalised/admin page |
| CSS/JS | `max-age=31536000, public, immutable` | every tag goes through `asset_versioned()` |
| JPEG/PNG/WebP/AVIF/GIF/SVG/ICO | `max-age=31536000, public, immutable` | derivative names are content-stable; `--force` keeps the same name and changes mtime |
| WOFF/WOFF2/TTF | `max-age=31536000, public, immutable` | font file names are the version |
| PDF | attachment + `nosniff` + restrictive CSP | B-12, unchanged |

Server-level Brotli/gzip and OPcache are **documented, not applied**. See
`docs/deployment/web-server-hardening.md` §5 for the Apache/Nginx/PHP snippets
and the verification commands. The application repository cannot prove the
production PHP-FPM/OPcache settings.

CDN/WAF, edge compression and cache rules are **B-17 / OD-21**; no provider,
token or DNS change is part of B-15.

## 6. Measured output (isolated copy, local GD 8.2.12)

Command:

```text
php artisan images:variants --group=hero --width=480,768,1280 --format=avif,webp,jpeg
→ 62 created, 1 skipped, 0 failed, 5137.2 KB written
```

| Source | Original | Best 480w AVIF | Reduction |
|---|---:|---:|---:|
| `hero_banner_defense_hq.jpg` | 212 KB (B-12) | 13 KB | −94% |
| `hero_banner_civil_landmark.jpg` | 1,094 KB | 20 KB | −98% |
| `hero_banner_esg_safety.jpg` | 1,061 KB | 21 KB | −98% |
| `hero_banner_infrastructure.jpg` | 990 KB | 17 KB | −98% |
| `hero-civil-landmark.jpg` | 995 KB | 16 KB | −98% |
| `hero-defense-hq.jpg` | 963 KB | 15 KB | −98% |
| `hero-infrastructure.jpg` | 830 KB | 10 KB | −99% |

News cards: the three homepage images received 480/768 AVIF+WebP sets
(12 files, 421.9 KB). Their source JPEGs are 137–435 KB.

These are file-byte measurements, **not** LCP/CLS/INP and not a Lighthouse
score. A browser/viewport-specific saving is not claimed.

## 7. Tests

`tests/Feature/ImageDeliveryTest.php` (14 tests):

1. command writes WebP/JPEG and AVIF when GD supports it;
2. command is idempotent, skips variant files on a second directory scan and
   does not change mtimes;
3. dry run writes nothing;
4. traversal/foreign-URL paths are rejected;
5. `<picture>` sources are AVIF → WebP → JPEG and versioned;
6. component emits `picture`/`source`/`sizes`/dimensions/lazy/async/data attrs;
7. missing derivatives fall back to a plain `<img>`;
8. absolute `https://company59.vn/...` URLs keep their origin and get variants;
9. a variant mtime change changes its `?v=` URL;
10. homepage has no Google Fonts request and preloads the local font;
11. every `fonts.css` URL exists and is a WOFF2 file with `font-display: swap`;
12. hero is eager/high-priority, cards are lazy + async;
13. every rendered local `<img>`/`<source>` URL maps to a real file;
14. `.htaccess` caches AVIF/WOFF2 immutably.

Existing `AssetVersionTest` (B-12) still passes; `asset_srcset()` is unchanged.

## 8. Not run / residuals

- **Lighthouse, WebPageTest, real Chrome/Safari/Firefox** — not run. There is
  no browser/Lighthouse artifact; no LCP/CLS/INP claim is made.
- **MySQL / production DB** — not run. The command reads files only; the
  SQLite testing DB is the local baseline.
- **Other legacy images** — only hero files and the three homepage news images
  have committed derivatives. Run `images:variants --group=pictures` (bounded
  with `--limit`) on staging/production after a content import, or wire it into
  the deploy runbook. 1,163 `public/pictures` JPEGs are not bulk-processed here.
- **production_sync derivatives** — `storage/app/public` is git-ignored, so the
  `-480/-768/-1280` siblings for ingested upstream media are generated on each
  host with `images:variants --group=production_sync` (runbook Step 5b); they
  are never committed.
- **AVIF/WebP encoder availability** — this host's GD has both. A host without
  AVIF reports it unsupported and writes WebP/JPEG; a host without GD writes
  nothing (command reports the missing local media image).
- **CDN/WAF/edge compression** — B-17/OD-21, no provider configured.
- **Browser QA** — the component markup is HTTP-tested; visual QA at 320 px,
  tablet and desktop is still required before G5-B.
- **Admin list performance** — B-16, not duplicated here.

## 9. Rollback

1. Restore the modified templates/layouts (they are listed in
   `B15-REPORT.md`), `public/.htaccess`, `public/css/modules/base.css`,
   `app/Support/helpers.php`, `app/Providers/AppServiceProvider.php`.
2. Delete `app/Services/Images/`, `app/Console/Commands/GenerateImageVariantsCommand.php`,
   `config/images.php`, `resources/views/components/responsive-image.blade.php`,
   `tests/Feature/ImageDeliveryTest.php`, `public/fonts/`, and the generated
   `*-{480,768,1280}.{avif,webp,jpg}` derivatives.
3. Restore the Google Fonts links only if the owner accepts the third-party
   dependency again; otherwise keep the self-hosted files.
4. Clear `view:clear`, `config:clear` and any CDN cache. No schema, migration,
   data or dependency change is involved.
