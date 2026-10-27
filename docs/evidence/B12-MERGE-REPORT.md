# B12-MERGE-REPORT.md — B-12 applied on top of B-05

**Card:** B-12 only (`PLAN-REVISED.md` §0.8, §5 B-12, §7.3), merged onto the
current tree that already contains **B-05**.
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (code/tests, isolated copy)** — browser QA, live ClamAV,
MySQL and a production-like vhost remain **NOT RUN**.
**Applied to owner checkout:** 2026-10-27 via the B-12 merge on top of B-05. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b12-merge-apply-backup-20261027`
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b12-merge-20261027-154703`
**App root in copy:** `...\c59-b12-merge-20261027-154703\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited** (read-only reference; verified
by full-tree hash comparison: exactly the 52 B-12 paths differ).
**Real `.env.production`:** absent from the copy (`robocopy /XF`), never read,
copied or modified. Original file metadata unchanged (last write 2026-10-22).
**Out of scope / not started:** B-07..B-18 except the B-12 merge itself.

---

## 1. Result

| Item | Value |
|---|---|
| B-05 baseline (parent session) | **379 passed / 2,466 assertions** |
| Merged suite (`artisan test --compact`) | **414 passed / 2,703 assertions**, exit 0 (112.82 s) |
| Delta | **+35 tests / +237 assertions** — exactly B-12's own recorded delta |
| Files applied | **52** (45 copied from B-12 source, 7 three-way merged) |
| B-05 regressions | **0** (379 → 414 = exactly B-12's +35; 26 focused role tests pass) |
| B-12 behavior preserved | media download route, PDF/attachment/nosniff, `throttle:media-upload`, `asset_versioned()`/`asset_srcset()`, error pages, AV hook |
| New PHP lint | 0 failures (357 files) |
| Static `.htaccess` | **48/48 PASS** (B-12's 33 + 15 merge-time assertions) |
| Live Apache probe | **PASS** (403 script deny; PDF attachment/nosniff/CSP; immutable CSS; HTML `max-age=0`) |
| Error pages 403/404/419/500/503 | **PASS** — render + kernel responses + CSP header |
| Asset versioning | **PASS** — `?v=filemtime`, mtime change, missing fallback, srcset variants |
| Secret scan | **PASS** — 0 matches / 4 artifacts; `.env.production` absent |

---

## 2. Inputs and merge method

- **Base:** `D:\Web 59` (B-05 applied). Copied with
  `robocopy "D:\Web 59" "<workspace>" /E /XD ".git" "storage\logs" /XF ".env.production"`
  → exit **1** (files copied, ≤ 7).
- **B-12 source:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b12-20261027-145743`.
- **B-12 report:** `...\c59-b12-20261027-145743\B12-REPORT.md`.
- **B-05 report:** `C:\Users\roman\Documents\Company59-AI-OS\planning\B05-REPORT.md`
  is **not present** (only `SUBAGENT-B05.md` and `B05` *not started* in the
  plan). To avoid guessing, B-05 was validated from the applied code, the
  pre-apply backup `...\c59-b05-apply-backup-20261027\` and the passing
  `AuthorizationMatrixTest` / `AdminRouteInventoryTest` /
  `AdminNavigationVisibilityTest`.
- **Three-way basis:** for every B-12 path the pre-B-12 content was identified
  as (a) the B-05 apply-backup copy when B-05 touched the file, otherwise
  (b) the B-12 source's own `before=` SHA-256 (the file was untouched by B-05).
  This classified **exactly the 7 documented overlap files**; every other B-12
  path was byte-identical to its base, so copying the B-12 source was safe.
- 45 files copied; 7 merged manually. Both `.env` templates were verified to
  already carry the B-04b CSP block and the B-06 backup block before the B-12
  AV/rate variables were accepted (they did; nothing was dropped).

---

## 3. Overlap merge notes (7 files)

1. **`company59-cms/app/Support/helpers.php`**
   - B-05: `use App\Support\AdminPermissions;` + `admin_can()`.
   - B-12: `use App\Support\AssetVersion;` + `asset_versioned()` / `asset_srcset()`.
   - Merged: all three imports and all three functions; functions ordered
     asset helpers → `csp_nonce()` → `admin_can()`. No duplicate guard.

2. **`company59-cms/routes/admin.php`**
   - B-05: protected group middleware `['admin.auth', 'admin.ability', 'admin.destructive']`
     and its explanatory comment.
   - B-12: `->middleware('throttle:media-upload')` on `admin.media.upload`.
   - Merged: both. Route name unchanged, so B-05 route inventory still maps
     `admin.media.upload` to its matrix ability.

3. **`company59-cms/routes/web.php`**
   - B-05: `/api/docs` gate now calls
     `AdminPermissions::allows(auth()->user(), 'api.docs.view')`.
   - B-12: `MediaDownloadController` import and
     `GET /media/{uuid}/download` (`media.download`, `whereUuid`).
   - Merged: both, B-12 route placed after `sitemap.xml` and before the docs gate.

4. **`resources/views/admin/contact/index.blade.php`**
   - B-05: `@if(admin_can('exports.run'))` around CSV export and
     `@if(admin_can('content.delete'))` around the delete form.
   - B-12: `asset_versioned('js/admin-contact.js')`.
   - Merged: B-05 guards intact; script tag versioned.

5. **`resources/views/admin/formtuyendung/index.blade.php`**
   - B-05: same two `admin_can` guards (export / delete).
   - B-12: `asset_versioned('js/admin-candidates.js')`.
   - Merged: guards intact; script tag versioned.

6. **`resources/views/admin/hero-slides/index.blade.php`**
   - B-05: `@if(admin_can('content.delete'))` around the delete form.
   - B-12: thumbnail `asset_versioned($s->background_image)`.
   - Merged: both.

7. **`resources/views/admin/media/index.blade.php`**
   - B-05: `@if(admin_can('content.delete'))` around the delete form.
   - B-12: PDF tile links through `route('media.download', $item->uuid)`
     (fallback to the direct asset URL when the UUID is empty).
   - Merged: both. The PDF link is presentation only; deletion still requires
     `content.delete`, and the download route itself validates UUID, PDF MIME
     and `uploads` path containment.

Verification that nothing was dropped: unified diff of each merged file against
the B-12 source shows **only the B-05 hunks**; the full tree diff against
`D:\Web 59` (excluding generated test cache/vendor/storage/sqlite) is exactly
the 52 B-12 paths, so no B-05 file was overwritten.
Evidence: `docs/evidence/b12-merge/verify-merge.txt`, `merge-manifest.txt`.

---

## 4. Files changed (52)

Full SHA-256 manifest with base/merged hashes:
`docs/evidence/b12-merge/merge-manifest.txt` (52 entries).

- **Web-server rules (6):** `public/.htaccess`, `public/images/.htaccess`,
  `public/pictures/.htaccess`, `public/storage/.htaccess`, `.env.example`,
  `.env.production.example`.
- **PDF / upload security (11):** `MediaDownloadController`,
  `SecurityHeaders`, `VirusScannerDriver`, `VirusScanResult`,
  `ClamAvCommandScanner`, `VirusScanner`, `CareerService`, admin
  `MediaController`, `AppServiceProvider`, `RouteServiceProvider`,
  `config/uploads.php`.
- **Routes (2):** `routes/web.php`, `routes/admin.php` (merged).
- **Asset versioning / hero (13):** `AssetVersion`, `helpers.php` (merged),
  frontend layout, hero partial, `hero.css`, `gioi-thieu`, admin layout,
  admin login, API docs, contact/candidate/hero-slides/media admin blades
  (4 merged), hero binaries (216,864 B + 52,026 B `-640` + 164,597 B `-1280`).
- **Error pages (7):** `errors/layout.blade.php`, `403`, `419`, `503`, plus
  refactored `404`/`500`, `public/css/error.css`.
- **Tests/fixtures (8):** `WebRootExecutionDenyTest`, `MediaPdfDeliveryTest`,
  `AssetVersionTest`, `ErrorPageRenderTest`, `UploadScanningTest`,
  `tests/Fixtures/av/clamav-{clean,infected,error}.php`.
- **Docs (2):** `docs/security/upload-scanning.md`,
  `docs/deployment/web-server-hardening.md`.

`public/uploads/.htaccess` was intentionally left unchanged, as in B-12.

---

## 5. Behavior reconciliation (B-05 ↔ B-12)

| Area | Decision |
|---|---|
| Media PDF route vs B-05 PII | `media.download` stays a **public web route**: it serves public media-library PDFs by UUID with PDF-only + `uploads` containment. Candidate CVs remain on the private disk behind the B-05 PII/role gate; the two delivery paths do not share a controller. |
| Admin group matrix | B-12 adds no admin route; the only route change is `throttle:media-upload` on the existing `admin.media.upload`, so B-05's `admin.ability` inventory is unchanged (7 API admin routes, >100 protected admin routes). |
| Blade actions | B-12's PDF link/asset URLs never replace or bypass `admin_can()` guards. Export/delete controls remain hidden for editors. |
| Error pages | B-05 denials now land on B-12's self-hosted 403 view; it carries the report-only CSP, no CDN, no `javascript:`, no inline script. |
| `.env` templates | Current templates already had `CSP_REPORT_ONLY`/`CSP_STYLE_UNSAFE_INLINE` (B-04b) and the `BACKUP_*` block (B-06). B-12's `UPLOAD_AV_*` / `UPLOAD_MEDIA_RATE_LIMIT` block was added without dropping either. |
| AV hook | Ships disabled; no system package installed. B-05 had no upload-scanning behavior to preserve. |
| Tests | B-12 tests that act as an administrator use `superadmin`, so the stricter B-05 matrix does not 403 them. `UploadScanningTest` also asserts both `throttle:media-upload` and the unchanged `max:10240` media limit. |

No B-05 rule was weakened and no B-12 control was removed.

---

## 6. Verification (PASS / FAIL / NOT RUN are literal)

Raw output: `docs/evidence/b12-merge/`.

| # | Check | Result |
|---|---|---|
| 1 | Base copy via robocopy `/E /XD .git storage\logs /XF .env.production` | **PASS** — exit 1 (≤ 7); `.env.production` absent |
| 2 | Full suite `C:\xampp\php\php.exe artisan test --compact` | **PASS** — **414 / 2,703**, exit 0, 112.82 s |
| 3 | B-05 focused matrix/nav/inventory tests | **PASS** — 26 tests / 727 assertions |
| 4 | Role matrix print (superadmin/admin/editor/none × 18 abilities) | **PASS** — editor denied PII, audit, settings, SEO, users, tracking, delete; admin denied audit/users/tracking; none denied all |
| 5 | Editor quick search returns non-PII results | **PASS** — `test_editor_quick_search_filters_pii_but_keeps_content_results` |
| 6 | `php -l` all app/config/routes/tests/database PHP | **PASS** — 357 files, 0 failures |
| 7 | `node --check` JS | **PASS** — B-12 changed **no** JS files; `admin-contact.js`, `admin-candidates.js`, `image-uploader.js` parse (exit 0) |
| 8 | Static `.htaccess` checks | **PASS** — **48/48** (B-12's 33 shipped checks + 15 merge-time PDF/handler assertions) |
| 9 | Live Apache 2.4.58 / PHP 8.2.12 probe, isolated copy port 8099 | **PASS** — see §6.1 |
| 10 | Error-page render + 403/404/419/500/503 kernel responses | **PASS** — 5/5 views, 5/5 statuses, CSP report-only, 0 blocked assets |
| 11 | Homepage smoke: versioned CSS/JS, hero `srcset`/`sizes`, no inline hero background | **PASS** — 10/10 |
| 12 | `asset_versioned()` mtime change, missing fallback, srcset variants | **PASS** — 6/6 |
| 13 | `php artisan view:cache` | **PASS** — all Blade compiles |
| 14 | Secret scan of generated artifacts | **PASS** — 0 matches / 4 files; `.env.production` absent |
| 15 | Tree integrity vs `D:\Web 59` | **PASS** — exactly the 52 B-12 paths differ (plus generated `.phpunit.result.cache`); app-root `.htaccess` hash identical |
| 16 | **Browser QA** | **NOT RUN** — no attached desktop browser; hero/error visual QA still required |
| 17 | **Live ClamAV scan** | **NOT RUN** — ClamAV not installed by constraint; fake fixtures only |
| 18 | **MySQL suite** | **NOT RUN** — no MySQL listener; SQLite is the baseline |
| 19 | **Production vhost honours `.htaccess`** | **NOT RUN** — B-17/deployment gate |
| 20 | Real `.env.production`, production DB/mail/deploy | **NOT RUN** — owner-managed, out of scope |

### 6.1 Live Apache probe (DocumentRoot = merged `public/`)

The app-root `company59-cms/.htaccess` was temporarily renamed for the probe
(it is not valid in a `public/` DocumentRoot context), then restored byte-for-byte
(hash `2FA05780…F61C`).

```text
/uploads/__merge_probe.php    -> 403 Forbidden
/images/__merge_probe.phtml   -> 403 Forbidden
/storage/__merge_probe.py     -> 403 Forbidden
/uploads/__merge_probe.pdf    -> 200; Content-Type: application/pdf
                                 Content-Disposition: attachment
                                 X-Content-Type-Options: nosniff
                                 Content-Security-Policy: default-src 'none'; sandbox
                                 Cache-Control: max-age=31536000, public, immutable
/css/style.css                -> 200; Cache-Control: max-age=31536000, public, immutable
/index.php                    -> 200; Cache-Control: max-age=0
```

Probe files were deleted and the server stopped (port 8099 no longer listens).

### 6.2 Static check count

The B-12 report states 48/48 rule checks, but its shipped
`docs/evidence/b12/tools/static-htaccess.php` performs **33** checks (its own
evidence file also records 33 PASS). To verify the remaining assertions rather
than repeat an unsupported number, the merge adds
`docs/evidence/b12-merge/tools/static-htaccess-48.php`: the same 33 checks plus
15 real assertions (PDF CSP/disposition/nosniff inside the `.pdf` block,
`RemoveType` and `-Indexes` in all four media directories, `php_flag engine off`
in images/pictures/storage, and that `uploads/.htaccess` is unchanged from its
pre-B-12 hash). Result: **48/48 PASS, 0 failures**.

---

## 7. Residuals and decisions

1. **AV stays disabled** (`UPLOAD_AV_ENABLED=false`); enable only after
   `clamscan` and signatures are deployed — `docs/security/upload-scanning.md`.
2. **Browser QA remains required** for the hero slider (desktop/320/768 px) and
   the five error pages; the kernel/Apache smoke is not visual QA.
3. **CSP remains report-only** (`CSP_REPORT_ONLY=true`), per B-04b/B-04c.
4. **Direct PDF URLs depend on the web server honouring `.htaccess`**; Nginx
   hosts must copy `docs/deployment/web-server-hardening.md`. The controller
   route always sends attachment headers.
5. **Other hero images remain large** (`infrastructure`, `esg_safety`,
   `civil_landmark`); only the named 881 KB hero was in B-12. WebP/AVIF is B-15.
6. **`public/storage`** is a public mirror; a symlinked deployment must apply
   the vhost rule too.
7. **B-05 report missing** at the documented planning path; B-05 was verified
   from code, the apply backup and tests. The parent session may want to
   publish `B05-REPORT.md` for the audit trail.
8. OD-10 (role matrix) remains an owner decision; the merged tree keeps the
   B-05 default matrix unchanged.

---

## 8. Rollback

1. Restore the 7 merged files from `D:\Web 59` (B-05 state):
   `helpers.php`; `routes/admin.php`; `routes/web.php`;
   `admin/{contact,formtuyendung,hero-slides,media}/index.blade.php`.
2. Restore the 45 other paths from `D:\Web 59`; delete the added files
   (controllers, services, config, tests, fixtures, docs, error views,
   `error.css`, per-directory `.htaccess`, hero variants).
3. Restore `public/images/hero/hero_banner_defense_hq.jpg` from
   `...\c59-b12-20261027-145743\docs\evidence\b12\original\hero_banner_defense_hq.jpg`
   (SHA-256 `b91598a0…e347953`).
4. Keep `UPLOAD_AV_ENABLED=false`; clear `config`/`view` caches.
5. No schema, migration, dependency or data change. Reverting `SecurityHeaders`
   restores the B-04b CSP behavior; no B-05 rule depends on the PDF branch.

---

## 9. Secret / PII hygiene

- Copy created with `/XF ".env.production"`; the file is **absent** from the
  isolated tree and was never read. `D:\Web 59` metadata is unchanged.
- No `.env` value, credential or PII was printed or written to evidence.
- Asset-version evidence strips scheme/host.
- Secret scan: 0 matches across the generated text artifacts.
- Apache probe ran only against the isolated copy on `127.0.0.1:8099`.
- No production access, DB, mail send or deployment.

---

## 10. Next cards

- **B-09** — bounded homepage/API queries, sitemap/redirect cache, view-counter
  throttling (independent of B-12).
- **B-17** — WAF/CDN, TLS/HSTS verification, monitoring/alerts, DB least
  privilege; the production vhost must enforce the same PDF/exec-deny rules.
- Coordinate **B-13** (SEO) with `layouts/main.blade.php` and the hero partial,
  and **B-15** (WebP/AVIF, remaining hero images, self-hosted fonts).

---

**Verification statement:** every PASS above corresponds to a command run in
the isolated copy; raw output is under `docs/evidence/b12-merge/`. Browser QA,
live ClamAV, MySQL and the production vhost are explicitly **NOT RUN** with
reasons. `D:\Web 59` and the real `.env.production` were not written to.
