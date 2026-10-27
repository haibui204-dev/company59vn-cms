# Performance and delivery notes

**Status:** partial implementation and **server-side measurements only**.
No Lighthouse/Core Web Vitals run, no browser QA, no MySQL run and no production
measurement exist. The previous version of this document claimed launch readiness
with LCP/CLS/INP/TTFB figures that were never measured in this repository; those
claims are withdrawn.

**Related:** [`../evidence/B09-REPORT.md`](../evidence/B09-REPORT.md) (query
bounds/caching), [`../evidence/B12-MERGE-REPORT.md`](../evidence/B12-MERGE-REPORT.md)
(assets/hero/PDF), [`../evidence/B13-B14-MERGE-REPORT.md`](../evidence/B13-B14-MERGE-REPORT.md)
(frontend changes).

---

## 1. What was actually delivered

| Area | State | Evidence |
|---|---|---|
| Homepage project grid bound | Hard limit **9** cards (config clamp 6–12) | B-09; `108,342 B` / 9 cards on the test dataset |
| Homepage project/category cache | Fragment cached 600 s; repeat request = **0** project/category queries | B-09 measurement tool |
| Remaining homepage sections | Still query per request (4 content queries on a repeat request) | B-09 residual risk |
| API page size | `per_page` clamped to **50**; malformed values return 422 | B-09 tests |
| Sitemap | Cached 900 s; repeat request = **0** content queries; `Cache-Control: public, max-age=900` | B-09 tests |
| Redirect/alias lookup | Per-path positive cache; misses not cached; indexed columns | B-09 |
| View counters | At most one write per visitor/scope per 300 s; crawler user agents ignored | B-09 |
| Hero image | `hero_banner_defense_hq.jpg` 881 KB → **216,864 B**, with `-640` (52,026 B) and `-1280` (164,597 B) JPEG variants; B-15 adds 480/768/1280 AVIF+WebP (13–21 KB at 480w) and `<picture>` | B-12/B-15 |
| Content images | `php artisan images:variants` writes AVIF/WebP/JPEG siblings; `<x-responsive-image>` emits `<picture>`/`srcset` and falls back to the original `<img>`; no DB rewrite | B-15 |
| Static asset caching | CSS/JS/images/fonts one-year immutable via `.htaccess`; AVIF and WOFF2 included; dynamic HTML `max-age=0` | B-12/B-15 |
| Asset versioning | `asset_versioned()` appends `?v=<filemtime>`; missing file falls back | B-12 |
| Error pages | Self-hosted 403/404/419/500/503, no CDN/Font Awesome/inline script | B-12 |
| PDF delivery | Attachment + `nosniff` + restrictive CSP, download route with containment | B-12 |
| Fonts | **Self-hosted** Be Vietnam Pro + Montserrat WOFF2 (221,200 B), `font-display: swap`, 400-weight preload; no Google Fonts request | B-15 |
| Preload | Fonts preloaded (`as="font" type="font/woff2" crossorigin`); hero image is eager + `fetchpriority=high` without a separate image preload (avoids JPEG/AVIF double download) | B-15 |
| Scripts | Vendor/JS files use `defer`; no inline event handlers | B-04b/B-12/B-13 |

## 2. Measured server-side baseline

From the B-09 measurement tool (isolated copy, SQLite testing database, synthetic
test dataset):

```text
homepage_status=200
homepage_bytes=108342
homepage_project_cards=9
homepage_first_request_content_queries=8
homepage_second_request_status=200
homepage_second_request_content_queries=4
homepage_second_request_project_fragment_queries=0
sitemap_status=200
sitemap_cache_control=max-age=900, public
sitemap_first_request_content_queries=4
sitemap_second_request_content_queries=0
projects_per_page_requested=1000000
projects_per_page_effective=50
projects_items_returned=21
news_per_page_effective=50
news_items_returned=50
```

These are **query counts and response bytes**, not browser timings. They are not
a Core Web Vitals result and do not transfer directly to production data volume.

## 3. Delivery configuration

- `public/.htaccess` sends `Cache-Control: max-age=31536000, public, immutable`
  for versioned CSS/JS/images/fonts (including `image/avif`); HTML uses
  `max-age=0`.
- `.pdf` responses are attachment-only with `nosniff` and a restrictive CSP.
- `asset_versioned()` is used by the frontend layout, admin layout/login, API
  docs and the admin list pages; CSS/JS edits therefore bust the browser cache.
- The hero and card images use `<picture>`/`srcset` with AVIF/WebP/JPEG
  candidates when `images:variants` has run; only the first hero slide gets
  `fetchpriority="high"` and `loading="eager"`.
- Fonts are self-hosted under `public/fonts/`; the Google Fonts stylesheet and
  preconnects are gone. Brotli/gzip/OPcache remain server-side documentation
  (`docs/deployment/web-server-hardening.md` §5), not measured here.

## 4. Explicitly NOT measured

- LCP, CLS, INP, TTFB, FCP and Lighthouse scores;
- WebPageTest/real-device timings, 3G/4G throttling and image-decode cost;
- MySQL query plans and production data volumes (B-11 static checks only);
- CDN/edge compression, Brotli, HTTP/2/3 and OPcache behaviour;
- admin list performance at production row counts;
- JavaScript bundle size and third-party blocking cost.

The old report's LCP `0.68 s`, CLS `0.01`, INP `45 ms` and TTFB `112 ms` were not
backed by a stored measurement and must not be quoted.

## 5. Known residuals and next card

1. **Image derivatives are on demand.** Only `public/images/hero` and the three
   homepage news images have committed derivatives in this change. The other
   ~1,163 `public/pictures` JPEGs need a bounded `images:variants --group=pictures
   --limit=…` run on staging/production after a content import.
2. **Remote/legacy images** on hosts other than APP_URL/company59.vn are never
   proxied or rewritten; they keep their original URL.
3. **Only the project/category homepage fragment is cached**; hero, news,
   subsidiaries, reports and awards still query per request.
4. **File-cache stampede**: no lock/atomic rebuild on a cold fragment under high
   concurrency.
5. **Admin list performance** at production volume and the saved-view/server-side
   filters are B-16.
6. **CSP remains report-only**, so no performance conclusion should assume
   enforcement.
7. **No production measurement window**; G6 monitoring is not done.

## 6. How to measure before claiming a result

On staging with production-like data and a real browser:

```bash
# Lighthouse (mobile + desktop), record the HTML/JSON artifact
npx lighthouse https://<staging-host>/ --preset=desktop --output=json --output-path=./lh-desktop.json
npx lighthouse https://<staging-host>/ --form-factor=mobile --output=json --output-path=./lh-mobile.json
```

Record: URL, build SHA, device/network profile, date, LCP/CLS/INP/TTFB, request
count/bytes, third-party origins, and the raw artifact path. Without that record,
the only defensible statement is the server-side query/byte baseline in §2.
