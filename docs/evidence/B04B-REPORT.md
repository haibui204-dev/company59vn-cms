# B04B-REPORT.md — CSP nonce and inline-handler migration (P0-4b)

**Card:** B-04b only (`PLAN-REVISED.md` §0.8, §5 B-04, §7.3, §9; audit `OPENCODE-CMS-AUDIT.md` P0-4)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **needs_work** — all code and tests are complete and green; the policy is
**report-only** and CSP enforcement is deliberately withheld because browser QA is
unavailable in this session (hard constraint of the card).
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04b-apply-backup-20261027`
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04b-20261027-135025`
**App root in copy:** `...\c59-b04b-20261027-135025\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited** (read-only)
**Baseline:** `306 passed / 1,442 assertions`
**Final suite:** `345 passed / 1,649 assertions`, exit 0 (89.12 s; reproduced 104.17 s)
**Out of scope / not started:** B-05..B-18.
**Real `.env.production`:** excluded from the copy by `robocopy /XF`, never read, copied or modified. No production access, DB, mail send or deployment.

---

## 1. Result

| Objective | Before | After |
|---|---|---|
| CSP `script-src 'unsafe-inline'` | present | **removed**; `script-src 'self' 'nonce-…' https://www.googletagmanager.com https://unpkg.com` |
| Per-request CSP nonce | none | `app/Support/CspNonce.php` + `app/Http/Middleware/CspNonce.php` (24-char base64url, regenerated per request) |
| Header selection | enforcing only | `Content-Security-Policy-Report-Only` by default, `Content-Security-Policy` when `CSP_REPORT_ONLY=false` |
| Inline event handlers | **108** (53 `onclick`, 23 `onerror`, 21 `onsubmit`, 5 `onchange`, 3 `onmouseover`, 3 `onmouseout`) | **0** |
| Inline `<script>` blocks | 13 (12 classic + 1 JSON-LD) | **2**, both nonced (gtag bootstrap + JSON-LD) |
| External `<script src>` | 10 | 17 |
| `script-src 'unsafe-eval'` | absent | absent |
| Tests | 306 / 1,442 | **345 / 1,649** |

The plan's inventory (`PLAN-REVISED.md` §5 B-04) counted 105 handlers; the actual
Blade source contained **108** because three `onmouseout` attributes were not in the
plan's list. All 108 are gone.

---

## 2. Inventory (before → after)

Raw evidence: `docs/evidence/b04b/static-inventory.txt` (scans `D:\Web 59` read-only
for "before" and the copy for "after").

```
== BEFORE (owner checkout, read-only) ==
inline event handlers: 108
  onchange: 5
  onclick: 53
  onerror: 23
  onmouseout: 3
  onmouseover: 3
  onsubmit: 21
inline <script> blocks: 13 (with nonce: 0)
  type=classic: 12
  type=application/ld+json: 1
external <script src>: 10

== AFTER (isolated copy) ==
inline event handlers: 0
inline <script> blocks: 2 (with nonce: 2)
  type=application/ld+json: 1
  type=classic: 1
external <script src>: 17

DELTA handlers: 108 removed
DELTA inline scripts: 11 removed
RESULT: PASS
```

Per-file: 30 admin views, 18 frontend views and 1 API view were converted. 52
`data-csp-action` declarations are in Blade; every one has a registered handler
(enforced by `CspStaticGuardTest`).

---

## 3. Files changed (76: 62 modified, 14 new)

Full hashes: `docs/evidence/b04b/change-manifest.sha256`.

### New (14)

**Policy, nonce, helpers**
1. `company59-cms/app/Support/CspNonce.php` — nonce value object: `generate()`
   (18 random bytes → base64url), `regenerate()`, `value()`, `attribute()`,
   `isValid()` (CSP `base64-value` grammar).
2. `company59-cms/app/Http/Middleware/CspNonce.php` — global middleware; regenerates
   the nonce at the start of **every** request (Octane-safe) before any view renders.
3. `company59-cms/app/Support/helpers.php` — `csp_nonce()`. Loaded with
   `require_once` from `AppServiceProvider::register()` so no `composer dump-autoload`
   step is needed on the deployment host.
4. `company59-cms/config/security.php` — `security.csp.{report_only,report_uri,style_unsafe_inline,script_src_extra}`.

**Client JavaScript**
5. `company59-cms/public/js/csp-actions.js` — declarative dispatcher. Owns the
   delegated `click` (`data-csp-action`), `submit` (`data-confirm`), `change`
   (`data-auto-submit`) and capture-phase `error` (`data-fallback-src`) listeners,
   plus a small action registry. No `eval`, no `new Function`, no HTML strings.
6. `company59-cms/public/js/admin-table-filter.js` — one generic live table filter
   replacing five copies of the same inline block.
7. `company59-cms/public/js/admin-contact.js` — contact-message modal (was inline).
8. `company59-cms/public/js/admin-candidates.js` — candidate dossier modal (was inline;
   CV status badge now built with `createElement`/`textContent` instead of `innerHTML`).
9. `company59-cms/public/js/api-docs.js` — Swagger UI bootstrap (was inline).
10. `company59-cms/public/js/frontend-init.js` — AOS init + preloader fade (was inline).

**Tests**
11. `company59-cms/tests/Feature/CspNonceTest.php` — 8 tests: report-only default,
    enforce switch, nonce present, no script `unsafe-inline`/`unsafe-eval`, header
    nonce == rendered nonce, nonce regenerated per request, allowlist and style
    residual, helper.
12. `company59-cms/tests/Feature/CspStaticGuardTest.php` — 7 tests: zero `on*=` in
    Blade, every inline `<script>` nonced, only JSON-LD may declare `type`, gtag
    bootstrap nonced, every `data-csp-action` registered, no `eval`/`new Function`,
    exactly one `'unsafe-inline'` (style) in the middleware.
13. `company59-cms/tests/Feature/CspRenderSmokeTest.php` — 24 tests over 6 frontend
    routes, 17 admin routes and `/api/docs`: 200, report-only header, no script
    `unsafe-inline`, nonce matches, no inline handler in the rendered HTML.

**Docs**
14. `docs/security/csp-policy.md` — policy reference, inventory, enforce checklist,
    rollback.

### Modified (62)

**Policy and wiring (4)**
- `app/Http/Middleware/SecurityHeaders.php` — nonce-based policy builder, removes
  stale policy headers, sends report-only or enforcing per config, validates
  `report-uri`.
- `app/Http/Kernel.php` — `CspNonce` registered directly before `SecurityHeaders`.
- `app/Providers/AppServiceProvider.php` — nonce singleton + helpers load.
- `app/Console/Commands/VerifyProductionReadinessCommand.php` — CSP probe reads
  either header and now keys on the real defect (script `unsafe-inline` / missing
  nonce). `style-src 'unsafe-inline'` is reported as a documented residual, not a
  warning.

**Templates (2)**
- `.env.example`, `.env.production.example` — document `CSP_REPORT_ONLY`,
  `CSP_STYLE_UNSAFE_INLINE`, `CSP_REPORT_URI` (templates only; the real
  `.env.production` is untouched).

**Views (49)**
Admin (30): `layouts/admin`, `partials/modals`, `partials/topbar`,
`components/bulk-toolbar`, `components/image-uploader`, `audit_logs`, `awards`
(create/edit/index), `banners`, `capacity-reports`, `categories`, `contact`,
`equipment`, `formtuyendung`, `hero-slides`, `history`, `investments`, `lang`,
`leadership`, `media`, `menu`, `news`, `projects`, `recruitment`, `redirects`,
`subsidiaries`, `url-alias`, `users`, `videos`.

Frontend (18): `layouts/main`, `careers`, `search`, `home/partials/{hero,news,
featured-projects,video-showcase}`, `news/{chi-tiet,danh-sach}`,
`projects/{chi-tiet,cong-trinh}`, `investments/{chi-tiet,du-an}`,
`subsidiaries/{chi-tiet,danh-sach}`, `about/{gioi-thieu,ban-lanh-dao,nang-luc-thiet-bi}`.

API (1): `api/docs`.

**JavaScript (3)**
- `public/js/admin.js` — action registry (bulk actions, palette, media picker,
  shortcuts, language tabs, copy path), bulk-category `<template>` copy.
- `public/js/main.js` — project modal actions, video placeholder; removed the dead
  `openProjectModalFromElement()`.
- `public/js/image-uploader.js` — manual URL `change` listener (was inline `onchange`).

**CSS (1)**
- `public/css/modules/inner-pages.css` — `.gallery-zoom-img:hover` (replaces
  `onmouseover`/`onmouseout`).

**Tests (3)**
- `SecurityHardeningTest` — accepts either CSP header (report-only is the default).
- `ProductionConfigLayerTest` — `--full` now passes with zero warnings; the strict-mode
  promotion test forces a legacy `script-src 'unsafe-inline'` policy through a bound
  middleware so the promotion path keeps coverage.
- `ProductionDataCheckTest` — clean-fixture `deploy:verify --full`/`--strict` now both
  exit 0 (the CSP warning is gone).

### Documented residual
- `script-src`: no `'unsafe-inline'`, no `'unsafe-eval'`.
- `style-src 'unsafe-inline'`: **kept** for ~1,600 inline `style=""` attributes and a
  few `<style>` blocks. Documented in `docs/security/csp-policy.md`, in
  `config/security.php`, and gated by `CSP_STYLE_UNSAFE_INLINE`.
- `frame-src` left aligned with the validated map hosts
  (`https://www.google.com`, `https://maps.google.com`) plus YouTube.
- `https://unpkg.com` added to `script-src` because the gated `/api/docs` page loads
  Swagger UI from it (it was already referenced by the template but not allowlisted).

---

## 4. Implementation notes

### 4.1 Nonce
- One `CspNonce` singleton per container; the global `CspNonce` middleware calls
  `regenerate()` at the start of every request, so a long-running worker never reuses
  a nonce. `CspNonceTest::test_nonce_is_regenerated_for_each_request` asserts it.
- Blade uses `nonce="{{ csp_nonce() }}"` on both remaining inline blocks.
- The gtag bootstrap stays inline on purpose (it must seed `dataLayer` before the async
  `gtag.js` loader runs); the JSON-LD block is nonced too even though browsers treat
  `application/ld+json` as an inert data block — that removes any browser-specific
  ambiguity and prevents policy drift.

### 4.2 Header
Real header from the copy (`docs/evidence/b04b/csp-header.txt`):

```
Content-Security-Policy-Report-Only:
default-src 'self'; script-src 'self' 'nonce-NYW1s04np0hBiirEuXDh1SDW'
https://www.googletagmanager.com https://unpkg.com; style-src 'self' 'unsafe-inline'
https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:;
img-src 'self' data: https: blob:; connect-src 'self'
https://www.google-analytics.com https://www.googletagmanager.com
https://region1.google-analytics.com; frame-src 'self' https://www.google.com
https://maps.google.com https://www.youtube.com https://www.youtube-nocookie.com;
frame-ancestors 'self'; base-uri 'self'; form-action 'self';
```

The second request carried a different nonce (`nonce-znPG1Mlp6Jny30sP_dcWoLUL`).

### 4.3 Handler migration
| Original pattern | Replacement |
|---|---|
| `onsubmit="return confirm('…')"` (21) | `data-confirm="…"` on the `<form>` + delegated `submit` |
| `onerror="this.onerror=null; this.src='…'"` (23) | `data-fallback-src="…"` + capture-phase `error` listener (marker removed before retry, plus a `DOMContentLoaded` sweep for images that failed before the script ran) |
| `onchange="this.form.submit()"` (4) | `data-auto-submit` |
| `document.getElementById('x').style.display='flex'/'none'` (11) + prune modal (3) | `data-csp-action="modal-open\|modal-close"` + `data-csp-target` |
| `window.AdminBulkActions.*` (12) | `bulk-*` actions with `data-module` / `data-status` |
| `window.AdminCommandPalette.*`, `window.AdminMediaPicker.*` (5) | `palette-*`, `media-picker-*` |
| `openShortcutsModal()` / `closeShortcutsModal()` (3) | `shortcuts-open` / `shortcuts-close` |
| `openContactModal(this)` / `closeContactModal()` (4) | `contact-open` / `contact-close` |
| `openCandidateDossier(this)` / `closeCandidateDossier()` (4) | `candidate-open` / `candidate-close` |
| `switchLangTab('vi'\|'en')` (4) | `lang-tab` + `data-lang` |
| `copyPath('…')` (1) | `copy-path` + `data-path` |
| `openProjectModalFromElement(this)` / `closeModal()` (3) | `project-modal` / `project-modal-close` |
| `if(confirm(…)) form.submit()` (1) | `confirm-submit` + `data-confirm` + `data-csp-target` |
| `return confirm(…)` on a submit button (1) | `data-confirm` moved onto the enclosing `<form>` |
| `alert('Đang phát Video...')` (1) | `video-placeholder` |
| `onmouseover`/`onmouseout` zoom (3 pairs) | `.gallery-zoom-img:hover` CSS |

### 4.4 Inline scripts
All 12 classic blocks were externalised; none had to stay inline. Two originally
Blade-interpolated blocks were restructured rather than copied:

- `admin/news/index` and `admin/projects/index` built their bulk-category `<option>`
  list with `innerHTML` + `@foreach`. The options are now server-rendered inside an
  inert `<template id="bulk-category-options">` and moved into the shared modal select
  by `admin.js` with `replaceChildren()` — no string HTML, no inline script.
- The five live-table filters are now one `data-live-filter` component.

### 4.5 `deploy:verify`
The CSP row used to WARN whenever **either** `script-src` or `style-src` had
`'unsafe-inline'`. With `style-src` deliberately retained, that check would have
blocked `--strict` forever, contrary to the plan's exit criterion ("CSP header has no
script `unsafe-inline`"). It now WARNs only when `script-src` still allows
`'unsafe-inline'` or has no nonce, and reports the style residual in its details.
Result: `deploy:verify --full` on a clean fixture is 0 warnings / exit 0, and
`--strict` is exit 0 (verified by test). The strict-promotion path itself is still
covered by a forced legacy policy in `ProductionConfigLayerTest`.

---

## 5. Commands and raw results

Evidence in `docs/evidence/b04b/`. PASS/FAIL/NOT RUN are literal.

| # | Command | Result |
|---|---|---|
| 1 | Baseline `artisan test --compact` (copy, before changes) | **PASS** — 306 tests / 1,442 assertions |
| 2 | Final `artisan test --compact` | **PASS** — **345 / 1,649**, exit 0 (89.12 s) |
| 2b | Final suite rerun | **PASS** — **345 / 1,649**, exit 0 (104.17 s) |
| 3 | `artisan test --filter=CspNonceTest` | **PASS** — 8 tests / 37 assertions |
| 4 | `artisan test --filter=CspStaticGuardTest` | **PASS** — 7 tests / 32 assertions |
| 5 | `artisan test --filter=CspRenderSmokeTest` | **PASS** — 24 tests / 138 assertions |
| 6 | `artisan test --filter=ProductionConfigLayerTest` | **PASS** — 9 tests / 45 assertions |
| 7 | `artisan test --filter=ProductionDataCheckTest` | **PASS** — 8 tests / 39 assertions |
| 8 | `php artisan view:clear && view:cache` (all Blade compiles) | **PASS** — exit 0 |
| 9 | `php -l` on 14 changed/new PHP files | **PASS** — 0 syntax errors |
| 10 | `node --check` on all 11 `public/js/*.js` | **PASS** — 0 failures |
| 11 | Static inventory before/after | **PASS** — handlers 108 → 0; inline scripts 13 → 2 (2 nonced) |
| 12 | Render smoke, kernel requests (home, contact, news, projects, careers, api/docs) | **PASS** — all 200, report-only header, 2/2 inline scripts nonced, 0 handlers |
| 13 | Render smoke, detail pages (`/tin-tuc/{id}` + redirect, `/cong-trinh/{id}`, `/du-an-dau-tu/{id}`) | **PASS** — 200 after redirect, gallery class + fallback attrs present, 2/2 nonced, 0 handlers |
| 14 | CSP header dump | **PASS** — report-only by default; nonces differ per request |
| 15 | Secret scan of generated artifacts | **PASS** — 0 matches across 878 artifacts (only `APP_KEY` is populated; names/counts only) |
| 16 | `robocopy` copy check | **PASS** — exit 1 (`<= 7` accepted) |
| 17 | Change manifest vs `D:\Web 59` | **PASS** — exactly 76 files (14 new, 62 modified) |
| 18 | **Browser QA** | **NOT RUN** — no desktop browser is connected to this session (`browser.tabs.list` → `browser.disconnected`). The kernel-level render smoke is **not** a substitute. |
| 19 | CSP enforcement | **NOT RUN** — gated on row 18; policy remains report-only. |
| 20 | Axe / console-clean audit | **NOT RUN** — requires row 18. |
| 21 | MySQL 8 suite | **NOT RUN** — out of B-04b scope; no MySQL listener on this host (B-03 finding). |
| 22 | `git diff`/`git diff --check` | **NOT RUN** — the workspace is not a git repository and no `git` binary is available. |
| 23 | Real `.env.production` / production DB / mail / deploy | **NOT RUN** — owner-managed and out of scope. |

### 5.1 Test-database note
The copy's `database/testing.sqlite` and `database/b03-clean-template.sqlite` are
gitignored, generated test databases. `CspRenderSmokeTest` uses
`DatabaseTransactions`, so the smoke superadmin is rolled back and the suite does not
add rows. Neither file should be copied into the repository.

---

## 6. Residuals and new findings (not fixed — OD-16)

1. **`public/js/image-uploader.js:150` still interpolates a filename into `innerHTML`:**
   `statusText.innerHTML = '… <strong>' + item.file_name + '</strong>'`.
   `file_name` is attacker-controlled at upload time, so this is the same class of DOM
   sink B-04a fixed in `media-picker.js`/`admin-command-palette.js`, but it was not in
   the P0-4 sink list and is outside this card. Under the new policy an injected
   inline handler is blocked once CSP is enforced; **while report-only it would still
   execute**. Recommend a B-04c (or a small B-04a follow-up): build the status line
   with `createElement`/`textContent` and extend `JavaScriptDomSinkTest` to this file.
2. **`style-src 'unsafe-inline'`** — accepted residual for ~1,600 inline `style=`
   attributes (per card scope). `CSP_STYLE_UNSAFE_INLINE=false` only after that
   migration.
3. **`https://unpkg.com` in `script-src`** — required by the gated `/api/docs`
   Swagger UI page. Remove it if that page is dropped in production.
4. **Swagger UI may still log CSP violations** (it injects styles and, in some builds,
   evaluates code). Report-only will show them; enforcement should be validated on
   `/api/docs` during browser QA.
5. **`img-src https:`** is broad (any HTTPS image host). Unchanged from before; a
   narrower allowlist is a separate hardening item.

---

## 7. Evidence files

`docs/evidence/b04b/`: `final-tests.txt`, `final-tests-rerun.txt`,
`static-inventory.txt`, `render-smoke.txt`, `render-detail-smoke.txt`,
`csp-header.txt`, `php-lint.txt`, `js-syntax.txt`, `secret-scan.txt`,
`change-manifest.sha256`, and `tools/` (the one-off migration and verification
scripts: `migrate-handlers.php`, `migrate-scripts.php`, `static-inventory.php`,
`render-smoke.php`, `render-detail-smoke.php`, `dump-csp.php`, `secret-scan.php`).

Policy and operator runbook: `docs/security/csp-policy.md`.

---

## 8. Secret / PII hygiene

- `D:\Web 59` was copied with `robocopy … /XF ".env.production"`; the real production
  env file is **not** in the copy (`Test-Path` → false).
- Only `.env.example` / `.env.production.example` templates were edited (documentation
  only). The local `.env` was used by `artisan`; its values were never printed.
- The secret scan read `APP_KEY` **in memory only** and found **0 matches** across 878
  text artifacts outside `vendor/`, `storage/` and the env files. Only the key name and
  the match count were printed.
- No PII was queried or copied. No production system, mail send or deployment was
  touched.

---

## 9. Rollback

1. Revert the 62 modified files and delete the 14 new files (hashes in
   `docs/evidence/b04b/change-manifest.sha256`).
2. Fastest partial rollback: set `CSP_REPORT_ONLY=true` (already the default) — this
   alone restores non-blocking behaviour while keeping the migrated markup.
3. Run `php artisan view:clear` and `php artisan config:clear` after reverting.
   `config/security.php` is new; a cached config from before the change has no
   `security.csp` keys, and the middleware defaults to report-only + style residual, so
   the site stays up.
4. No schema, data or migration change is involved. Reverting the views also reverts
   the `data-*` wiring, so the old inline handlers come back with them — no JS/Blade
   skew.
5. The isolated copy can be deleted after review. Do not copy
   `database/*.sqlite` from it.

---

## 10. Next card

**B-04b enforcement (owner/browser step)** — when a browser is available, run the QA
checklist in `docs/security/csp-policy.md`, then set `CSP_REPORT_ONLY=false` and
re-verify. After that, **B-05 — P0-5 authorization matrix and PII access**.

---

## 11. Post-apply verification (parent session, 2026-10-27)

The 76 B-04b files were copied into `D:\Web 59` after isolated verification. The real `.env.production` was not modified.

- **Backup:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04b-apply-backup-20261027`
- **Full suite after apply:** **345 passed / 1,649 assertions**; after B-06 and B-04c the same tree is **360 / 1,759**.
- **CSP:** still `Content-Security-Policy-Report-Only` by default; `CSP_REPORT_ONLY=false` is the enforcement switch.
- **Browser QA:** still **NOT RUN**; enforcement remains withheld.
- **B-04c follow-up applied:** `image-uploader.js` sinks are now zero; report-only is a WARN that fails `--strict`; `unpkg.com` is scoped to `/api/docs`.

---

**Verification statement:** every PASS above corresponds to a command executed in the
isolated copy and stored under `docs/evidence/b04b/`. Browser QA, axe, MySQL, git and
production checks are explicitly **NOT RUN** with reasons; none is reported as passing
by inference. `D:\Web 59` and the real `.env.production` were not written to or read
during this run; the reviewed files were applied afterwards and re-verified.
