# B15-REPORT.md — performance and image delivery (B-15 only)

**Card:** B-15 only (`PLAN-REVISED.md` §0.8, §5 B-15; PERF-02/03/05/06).
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh).
**Status:** **complete (code/tests, isolated copy)** — browser/Lighthouse,
MySQL, a production vhost and CDN/WAF are **NOT RUN** (reasons in §7).
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b15-apply-backup-20261027`
**Post-apply suite:** **570 tests / 4,410 assertions** after B-15 + B-16; B-15-focused 14/207.
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b15-20261027-211042`
**App root in copy:** `...\c59-b15-20261027-211042\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**. Real `.env.production` was
excluded by `robocopy /XF` and is **absent** from the copy; it was never read,
copied or modified (owner metadata unchanged: 2,890 bytes, 2026-10-22 09:24:20).
**Out of scope / not started:** B-16 and A. No Composer/system package, no CDN/WAF
provider, no schema/migration and no production access.

---

## 1. Result

| Item | Value |
|---|---|
| Baseline (`D:\Web 59`, B-07+B-18 state) | **542 passed / 4,107 assertions** |
| Final suite (`artisan test --compact`) | **556 passed / 4,314 assertions**, exit 0 (119.00 s) |
| Delta | **+14 tests / +207 assertions, 0 failures / 0 errors** |
| New B-15 test file | `tests/Feature/ImageDeliveryTest.php` — 14 tests / 207 assertions |
| Focused preservation (B-05/B-08/B-09/B-12/B-13/B-14) | **123 passed / 1,911 assertions** |
| PHP lint | **424 files, 0 failures** |
| Blade compile / config cache | **PASS** (`view:cache`, `config:cache`, then cleared) |
| Route inventory | **233 routes** (unchanged) |
| Static `.htaccess` | **48/48 PASS** (B-12 48-check tool still green) |
| Live Apache 2.4.58 probe (isolated copy, port 8098) | **PASS** — AVIF `image/avif`, WebP `image/webp`, WOFF2 `font/woff2`, immutable cache; HTML `max-age=0` |
| HTTP smoke (7 pages, built-in server) | **PASS** — all 200, zero Google Fonts, `<picture>` on home/project/news/search |
| Rendered image URL probe | **73/73 local image URLs HEAD 200, 0 broken** |
| Browser QA / Lighthouse | **NOT RUN** — no desktop browser connected (`browser.disconnected`) |
| MySQL suite | **NOT RUN** — no MySQL listener on this host |
| Secret/PII scan | **PASS** — 0 real secrets, 0 PII; `.env.production` absent (see §8) |

Changed source paths: **23**. Added paths: **115** (86 image/font binaries,
29 source/docs/evidence non-binary). Exact list:
`docs/evidence/b15/tree-diff.txt`.

---

## 2. Scope delivered

### 2.1 On-demand WebP/AVIF/JPEG pipeline

- `app/Services/Images/ImageVariantService.php` — resolves database/asset paths
  under `public/{images,pictures,uploads}`, rejects traversal/foreign hosts,
  applies JPEG EXIF orientation, resizes once per width, encodes AVIF/WebP/JPEG
  atomically, skips current files, regenerates stale ones, never upscales.
- `app/Console/Commands/GenerateImageVariantsCommand.php` (`images:variants`) —
  `--path`, `--group`, `--width`, `--format`, `--force`, `--dry-run`,
  `--limit`; idempotent; bounded source size/pixels; reports exit code.
- `config/images.php` — default 480/768/1280, encoders AVIF→WebP→JPEG, local
  hosts `APP_URL` host + `company59.vn` + `www.company59.vn`, media prefixes,
  size/pixel guards.
- `resources/views/components/responsive-image.blade.php` — `<picture>` with
  `<source type>` per format, `sizes`, intrinsic width/height, `loading`,
  `decoding`, `fetchpriority`, `data-fallback-src`; plain `<img>` when no
  derivative exists. Missing relative sources use a local fallback.
- `app/Support/helpers.php` — `image_picture()` and `image_display_url()`.
- `app/Providers/AppServiceProvider.php` — request-scoped singleton so card
  images share directory/dimension caches.

**No database rewrite:** news rows keep `https://company59.vn/pictures/...`;
the resolver builds variants against that origin only for the local-host
allowlist. External hosts are never proxied.

### 2.2 `<picture>`/srcset surfaces

Hero, home project cards, project list, project detail, home news, news list,
news detail, search project/news cards and investment list/detail now use the
component. Hero first slide: `loading="eager"`, `fetchpriority="high"`, no lazy
loading. Cards: `loading="lazy"`, `decoding="async"`, grid `sizes`. Detail lead
images: eager/high with up-to-900 px `sizes`. B-12 `asset_versioned()` remains
the fallback URL and the `-640`/`-1280` JPEG variants are discovered.

**Hero preload:** the B-12 `<link rel=preload as=image>` was removed. With
`<picture>`, preloading the JPEG double-downloads when the browser chooses
AVIF/WebP. The first hero `<img>` is in the initial HTML and the preload
scanner finds it; `fetchpriority=high` preserves priority.

### 2.3 Self-hosted fonts

- Frontend and admin layouts no longer reference `fonts.googleapis.com` or
  `fonts.gstatic.com`; the CSP allowlist entries were removed too.
- `public/fonts/` — Be Vietnam Pro 400/500/600/700/800 + Montserrat variable
  400–900, Latin + Vietnamese subsets: **12 WOFF2, 221,200 bytes**.
- `public/fonts/fonts.css` — `font-display: swap` on every face, explicit
  `unicode-range`.
- Layout preloads Be Vietnam Pro 400 Vietnamese + Latin as
  `as="font" type="font/woff2" crossorigin`. Preload URLs deliberately have no
  `?v=` so they match the CSS URLs.
- `public/fonts/LICENSE-NOTICE.md` — SIL OFL 1.1 attribution.
- Admin drops the remote Roboto request; `admin.css` already has a
  `'Segoe UI', sans-serif` fallback.

### 2.4 Static delivery / caching

- `public/.htaccess` now `AddType image/avif .avif`, `image/webp .webp`,
  `font/woff2 .woff2`; expires AVIF for one year; includes `avif` in the
  immutable `Cache-Control` `FilesMatch`.
- `docs/deployment/web-server-hardening.md` §3.1/§5 documents HTML vs asset
  cache policy, Apache/Nginx Brotli+gzip, OPcache ini, deploy/restart rules and
  probe commands. **No server setting was applied.**
- CDN/WAF/edge compression is explicitly **B-17 / OD-21**; no provider, token,
  DNS or edge rule was touched.

### 2.5 Generated real assets

- All 7 hero JPEGs: 480/768/1280 AVIF+WebP+JPEG siblings (62 new files;
  B-12's existing `-640`/`-1280` JPEG kept).
- The 3 homepage news images: 480/768 AVIF+WebP (12 files) against their
  absolute legacy URLs.
- 480w AVIF sizes: 10–21 KB vs 830–1,094 KB originals (94–99% smaller). See
  `docs/evidence/b15/media-report.txt`.

---

## 3. Files changed

### 3.1 Modified (23)

- **PHP:** `app/Http/Middleware/SecurityHeaders.php` (drop Google font origins),
  `app/Providers/AppServiceProvider.php` (scoped service), `app/Support/helpers.php`
  (`image_picture`, `image_display_url`).
- **Blade (13):** frontend layout; admin layout; hero; featured projects; home
  news; video showcase; projects list/detail; news list/detail; search;
  investments list/detail.
- **CSS:** `public/css/modules/base.css` (`picture.media-picture` display).
- **Web server:** `public/.htaccess` (AVIF/WOFF2 MIME + AVIF expiry).
- **Docs (5):** `docs/performance/report.md`,
  `docs/deployment/web-server-hardening.md`,
  `docs/deployment/production-runbook.md`, `docs/security/csp-policy.md`,
  `docs/CURRENT-STATUS.md`.

### 3.2 Added (application/documentation, 8)

- `app/Services/Images/ImageVariantService.php`
- `app/Console/Commands/GenerateImageVariantsCommand.php`
- `config/images.php`
- `resources/views/components/responsive-image.blade.php`
- `tests/Feature/ImageDeliveryTest.php`
- `public/fonts/fonts.css`, `public/fonts/LICENSE-NOTICE.md`
- `docs/performance/image-delivery.md`

### 3.3 Added evidence (21)

- `docs/evidence/b15/`: 14 report/evidence files + 6 probe scripts.
- `B15-REPORT.md` (this file).

### 3.4 Added binaries

74 image derivatives (62 hero + 12 homepage-news) and 12 WOFF2 files; every
path is listed in `docs/evidence/b15/tree-diff.txt`.

---

## 4. Preservation of earlier cards

| Card | Evidence |
|---|---|
| **B-08 slugs/301** | `SlugLookupAndCanonicalRedirectTest` 13/152 PASS; no route/slug/service change. |
| **B-09 cache/query bounds** | `PublicQueryBoundsAndCachingTest` 15/81 PASS; no query added to detail paths. |
| **B-12 assets/PDF/upload/error pages** | `AssetVersionTest`, `MediaPdfDeliveryTest`, `ErrorPageRenderTest`, `UploadScanningTest`, `WebRootExecutionDenyTest` PASS; `asset_versioned()` and `asset_srcset()` unchanged; `.htaccess` script-deny block untouched; existing hero JPEG variants kept. |
| **B-13 SEO** | `SeoRemediationTest` 22/284 PASS; canonical/hreflang/JSON-LD/layout untouched except `<picture>` media; OG meta untouched. |
| **B-14 UX** | `B14UxAccessibilityTest` + `B14WorkflowAndPrivacyTest` PASS; skip links, preloader, consent and focus behavior untouched. |
| **B-05 authorization** | `AuthorizationMatrixTest`, `AdminRouteInventoryTest` PASS; no admin route/ability change. |
| **Composer** | `composer.json`/`composer.lock` SHA-256 identical to `D:\Web 59` (`2D8C78FB…`, `20CCF345…`). No package installed. |

---

## 5. Commands and exact results

Raw output is in `docs/evidence/b15/`.

| # | Command | Result |
|---|---|---|
| 1 | `robocopy "D:\Web 59" "<copy>" /E /XD .git storage\logs /XF .env.production` | **PASS** — exit 1 (≤7); `.env.production` absent |
| 2 | `php artisan test --compact` | **PASS** — 556 / 4,314, exit 0, 119.00 s |
| 3 | `--filter=ImageDeliveryTest` | **PASS** — 14 / 207 |
| 4 | Focused B-05/B-08/B-09/B-12/B-13/B-14 filter | **PASS** — 123 / 1,911 |
| 5 | `php -l` app/config/routes/tests/database | **PASS** — 424 files, 0 failures |
| 6 | `php artisan view:cache` / `config:cache` | **PASS** (then cleared) |
| 7 | `php artisan route:list --json` | **PASS** — 233 routes |
| 8 | B-12 `static-htaccess-48.php` | **PASS** — 48/48, 0 failures |
| 9 | `tools/media-report.php` | **PASS** — 25 checks; 62 new hero variants (64 total incl. B-12), fonts 12/221,200 B |
| 10 | `tools/http-smoke.ps1` | **PASS** — 7 pages 200; 16/9/9/15 pictures on home/projects/news/search; 73 image HEAD 200, 0 broken |
| 11 | `tools/apache-probe.ps1` | **PASS** — 200 + correct MIME/cache; app-root `.htaccess` hash restored |
| 12 | `tools/owner-checkout.ps1` | **PASS** — composer unchanged; owner env metadata unchanged; copy env absent |
| 13 | `tools/secret-scan.ps1` | **PASS** — 0 real secrets / 0 PII after allowlisting pre-existing placeholders |
| 14 | Browser QA / Lighthouse | **NOT RUN** — `browser.disconnected`; no attached desktop browser |
| 15 | MySQL 8 suite | **NOT RUN** — no local listener |
| 16 | Production vhost / CDN / OPcache | **NOT RUN** — owner/host; B-17/OD-21 |
| 17 | Production DB/mail/deploy/`.env.production` | **NOT RUN** — owner-managed; never read |

### 5.1 Measured bytes (local GD 8.2.12, AVIF+WebP supported; Imagick absent)

```text
source                              original     480w AVIF    480w WebP
hero_banner_defense_hq.jpg            212 KB         13 KB        24 KB
hero_banner_civil_landmark.jpg      1,094 KB         21 KB        38 KB
hero_banner_esg_safety.jpg          1,061 KB         21 KB        36 KB
hero_banner_infrastructure.jpg        990 KB         17 KB        30 KB
hero-civil-landmark.jpg               995 KB         16 KB        28 KB
hero-defense-hq.jpg                   963 KB         16 KB        29 KB
hero-infrastructure.jpg               830 KB         10 KB        21 KB
fonts (12 WOFF2)                                    221,200 B total
```

These are **file bytes**, not LCP/CLS/INP and not a Lighthouse score.

---

## 6. Tests added (14)

1. command creates WebP/JPEG and AVIF when supported;
2. command is idempotent, skips variant files and preserves mtimes;
3. dry run writes nothing;
4. traversal/foreign URLs rejected;
5. AVIF→WebP→JPEG `<source>` order with `?v=`;
6. component attributes/dimensions/lazy/async/data-fallback;
7. no variants → plain `<img>` fallback;
8. absolute `https://company59.vn/...` keeps origin and gets variants;
9. variant mtime change changes the URL;
10. homepage has no Google Fonts request/preload (HTML + CSP);
11. `fonts.css` swap, 12 WOFF2 files, valid signatures;
12. hero eager/high, cards lazy/async;
13. rendered local image URLs map to real files;
14. `.htaccess` AVIF/WOFF2 MIME + immutable cache.

---

## 7. Not run / residuals

1. **Browser QA and Lighthouse are NOT RUN.** The in-app browser returned
   `browser.disconnected`; no desktop browser is attached to this session. The
   hero/card `<picture>` layout at 320/768/desktop, font swap and
   `display:contents` still need a visual pass before G5-B. Lighthouse must be
   run on staging; no CWV claim is made.
2. **MySQL is NOT RUN** — no listener on this host; SQLite is the baseline.
3. **Only hero images + 3 homepage news images have committed derivatives.**
   The remaining ~1,163 `public/pictures` JPEGs need a bounded
   `images:variants --group=pictures --limit=…` run after a content import.
   Missing derivatives are safe (plain `<img>` fallback).
4. **Brotli/gzip/OPcache are documentation only.** The repository cannot prove
   the production PHP-FPM/vhost settings; apply and probe with
   `web-server-hardening.md` §5.
5. **CDN/WAF/edge cache is B-17 / OD-21.** No provider was configured.
6. **AVIF/WebP support is host-dependent.** Local GD supports both. A host
   without AVIF writes WebP/JPEG and reports the unsupported format; a host
   without GD writes nothing and the command reports it.
7. **Admin list performance is B-16** and was not duplicated here.
8. **CSP remains report-only.** B-15 removed the unused Google font origins;
   enforcement is still gated on browser QA (B-04c).
9. **Font subsetting/licensing:** files are unmodified Google Fonts WOFF2
   subsets with the OFL notice checked in; a future brand-font change needs a
   new file set and notice review.

---

## 8. Secret / PII hygiene

- Copy made with `/XF ".env.production"`; the file is **absent** from the copy.
- Owner `.env.production` metadata is byte-count/time unchanged
  (2,890 B, 2026-10-22 09:24:20); no value was read or printed.
- No credential, private key or real PII was written to source, evidence or this
  report. The synthetic `DB_PASSWORD`/token strings in pre-existing tests and
  the placeholder values in the deployment docs are allowlisted by the scan
  script, not real values.
- `docs/evidence/b15/secret-scan.txt`: 0 real secrets / 0 PII; production env
  absent.
- No production DB, mail send, CDN, WAF or deployment was contacted.

---

## 9. Rollback

1. Restore the 23 modified paths from `D:\Web 59` (list in §3.1); delete the 8
   added application/documentation paths in §3.2 (and optionally the §3.3
   evidence) plus all `-480/-768/-1280` AVIF/WebP/JPEG derivatives and
   `public/fonts/`.
2. Restore the Google Fonts `<link>`/preconnect and CSP origins only if the
   owner deliberately re-accepts the third-party dependency.
3. Run `php artisan view:clear`, `config:clear`; purge any CDN/edge cache.
4. No database, migration, dependency or stored content change is involved;
   reverting the templates immediately restores the plain `<img>` behavior.
5. If only the derivative run is suspect, delete `*-{480,768,1280}.{avif,webp,jpg}`
   and keep the code; pages fall back to originals.

---

## 10. Next card

- **B-16** — admin list performance/preview/draft workflow (not started here).
- **A** — separate OpenCart workstream (not started here).
- **B-17 follow-up** — apply the compression/OPcache runbook and CDN/WAF
  decision (OD-21); run the staging/browser/MySQL gates before G5-B.

---

**Verification statement:** every PASS above corresponds to a command executed
in the isolated copy; raw output is under `docs/evidence/b15/`. Browser QA,
Lighthouse, MySQL, production vhost/OPcache and CDN/WAF are explicitly
**NOT RUN** with reasons. `D:\Web 59` and the real `.env.production` were not
written to or read.
