# B04A-REPORT.md — Stored-XSS sink fixes (P0-4a)

**Card:** B-04a only (`PLAN-REVISED.md` §5 B-04, §7.3, §9; audit `OPENCODE-CMS-AUDIT.md` P0-4)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete**
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04a-apply-backup-20261027`
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04a-20261027-130603`
**App root in copy:** `...\c59-b04a-20261027-130603\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited** (read-only)
**Baseline:** `291 passed / 1,358 assertions`
**Final suite:** `306 passed / 1,442 assertions`, exit 0 (79.89 s; reproducible on rerun, 84.89 s)
**Out of scope / not started:** B-04b (CSP nonce/handler migration), B-05..B-18.
**Real `.env.production`:** not read, copied or modified. No production access, DB, mail send or deployment.

---

## 1. Result

All four B-04a sink classes are fixed and covered by payload regression tests:

| # | Sink | Before | After |
|---|---|---|---|
| 1 | `admin/hero-slides/index.blade.php:44` | `{!! $s->description(1)->title !!}` | `{{ HtmlSanitizerService::plainText(...) }}` |
| 2 | `home/partials/video-showcase.blade.php:6` | `{!! $videoSection['title'] !!}` | parts + `{{ }}` + literal `<span>` |
| 3 | `home/partials/evidence-metrics.blade.php:6` | `{!! $evidenceSection['title'] !!}` | parts + `{{ }}` + literal `<span>` |
| 4 | `home/partials/compliance-iso.blade.php:6` | `{!! $complianceSection['title'] !!}` | parts + `{{ }}` + literal `<span>` |
| 5 | `layouts/main.blade.php:105` | `{!! $trackingCode !!}` | fixed gtag snippet from a validated `G-…` ID |
| 6 | `frontend/contact.blade.php:77` | `{!! $mapIframe !!}` | fixed iframe, escaped `src` from a validated Google Maps URL |
| 7 | `public/js/admin-command-palette.js` | `innerHTML` interpolation of API data | DOM creation + `textContent`, URL/icon validation |
| 8 | `public/js/media-picker.js` | `card.innerHTML` interpolation of media data | DOM creation + `textContent`, safe `src`/`alt` |

There is **no remaining raw echo** of the six server-side values, and **no `innerHTML`/`outerHTML`/`insertAdjacentHTML`/`document.write`** in the two JS files.

---

## 2. Files changed (19: 17 modified, 2 new)

### Server-side

1. `app/Services/HtmlSanitizerService.php` — adds `sectionTitleParts()`, `normalizeSectionTitle()`, `sectionTitleInput()`, `plainText()`, `googleAnalyticsId()`, `mapEmbedUrl()`; `sanitizeIframe()` now delegates to `mapEmbedUrl()`.
2. `app/Http/Controllers/Admin/HomepageSectionController.php` — normalizes `video_section_title_*`, `evidence_section_title_*`, `compliance_title_*` on write to plain text + bare `<span>`.
3. `app/Http/Requests/Admin/SettingUpdateRequest.php` — requires a bare GA4 Measurement ID on write (full snippets/arbitrary HTML are rejected) and an approved HTTPS Google Maps embed URL/legacy iframe; keeps the unknown-key guard.
4. `app/Services/SettingService.php` — stores only the canonical GA ID and canonical map URL (fail-closed to empty for invalid direct calls).
5. `app/Http/Controllers/ContactFrontendController.php` — passes a validated `$mapEmbedUrl` (fallback to the known default map) instead of a raw iframe string.

### Views

6. `resources/views/admin/hero-slides/index.blade.php` — plain-text title.
7. `resources/views/frontend/home/partials/video-showcase.blade.php` — safe title parts.
8. `resources/views/frontend/home/partials/evidence-metrics.blade.php` — safe title parts.
9. `resources/views/frontend/home/partials/compliance-iso.blade.php` — safe title parts.
10. `resources/views/frontend/layouts/main.blade.php` — extracts the GA ID from legacy stored values and renders a fixed gtag snippet.
11. `resources/views/frontend/contact.blade.php` — fixed iframe with escaped `src`; no raw echo.
12. `resources/views/admin/settings/index.blade.php` — GA label/help now asks for a Measurement ID; map label/help now asks for an approved embed URL; both fields display the normalized value.
13. `resources/views/admin/homepage-sections/partials/compliance-iso.blade.php` — shows the decoded normalized title once (no `&amp;amp;`).
14. `resources/views/admin/homepage-sections/partials/drone-video.blade.php` — same.
15. `resources/views/admin/homepage-sections/partials/metrics-counter.blade.php` — same.

### JavaScript

16. `public/js/admin-command-palette.js` — full DOM construction; `safeUrl()` allows only same-origin HTTP(S) or absolute HTTPS; `safeIconClass()` allows only up to four `fa-*` classes; query/group/title/subtitle use `textContent`.
17. `public/js/media-picker.js` — full DOM construction; `safeMediaUrl()`, `safeExtension()`, `safeDimension()`; filenames/alt/title/size use safe properties; no image is created for an invalid URL.

### Tests (new)

18. `tests/Feature/StoredXssSinkTest.php` — 13 payload/feature tests (hero admin list, three homepage titles, GA, map, legacy read normalization, settings write validation, title normalization, sanitizer unit assertions).
19. `tests/Feature/JavaScriptDomSinkTest.php` — 2 static guard tests over both JS files.

**Not changed:** `SecurityHeaders.php` / CSP, `HeroSlideController` write path, routes, middleware, composer files, migrations, `phpunit.xml`, the real `.env.production`.

### Design note — why no `{!!}` for section titles

The titles intentionally contain `<span>` for the orange highlight (`.section-title span` in `public/css/modules/visual-showcase.css:34`). `sectionTitleParts()` parses the stored value and returns `['text' => …, 'highlight' => bool]` pairs. Blade loops the parts and prints `{{ $part['text'] }}`, wrapping only the highlighted part in a literal `<span>` from the template. Attributes, scripts, links and every other tag are discarded. This preserves the design without echoing any stored HTML.

### Legacy values

No migration is needed:

- GA: `googleAnalyticsId()` extracts the first valid `G-…` token from an old full gtag snippet. The layout renders only a fixed snippet around that ID; anything else in the stored value is ignored. New writes require a bare ID; a full snippet is rejected.
- Map: `mapEmbedUrl()` extracts `src` from an old `<iframe>` value, then applies the HTTPS / exact-host / `/maps` path / character allowlist. New writes accept either the URL or a legacy iframe snippet and store only the URL.
- Section titles: read-time parsing keeps only text + bare `<span>`; write-time normalization stores the same.
- The admin forms display the normalized/decoded values, so the next save rewrites clean data.

---

## 3. Commands and raw results

Evidence is in `evidence/`. PASS/FAIL/NOT RUN are literal.

| # | Command | Result |
|---|---|---|
| 1 | Baseline `artisan test --compact` before changes | **PASS** — 291 tests / 1,358 assertions |
| 2 | Final `artisan test --compact` | **PASS** — **306 tests / 1,442 assertions**, exit 0 (79.89 s) |
| 2b | Final suite rerun (persisted test DB) | **PASS** — **306 / 1,442**, exit 0 (84.89 s) |
| 3 | `artisan test --compact --filter=StoredXssSinkTest` | **PASS** — 13 tests / 68 assertions |
| 4 | `artisan test --compact --filter=JavaScriptDomSinkTest` | **PASS** — 2 tests / 16 assertions |
| 5 | `php -l` on 7 changed/new PHP files | **PASS** — 0 syntax errors |
| 5b | `node --check` on both JS files | **PASS** — exit 0 for both |
| 6 | Static check: `{!!` in the six sink views | **PASS** — 0 occurrences |
| 7 | Static check: HTML string sinks in the two JS files | **PASS** — 0 occurrences; `textContent` + `document.createElement` present in both |
| 8 | Static check: legacy `trackingCode` / `mapIframe` raw output | **PASS** — 0 occurrences |
| 9 | Render smoke (kernel request, testing DB) | **PASS** — home 200, video title `VIDEO <span>HIGHLIGHT</span>`, payload absent, GA snippet present, hostile GA absent; contact 200, fallback map present, hostile map absent |
| 10 | Secret scan of generated artifacts | **PASS** — 0 matches across 689 text artifacts (only `APP_KEY` is populated in the local `.env`; names/counts only, no values printed) |
| 11 | `robocopy` copy check | **PASS** — exit 1 (`<= 7` accepted) |
| 12 | File-hash comparison vs `D:\Web 59` | **PASS** — exactly the 19 intended files (17 modified, 2 new); `.phpunit.result.cache` is a generated test artifact and is excluded from the manifest |
| 13 | Browser QA | **NOT RUN** — no desktop browser is connected to this session (`browser.tabs.open` returned `browser.disconnected`). The kernel-level render smoke in row 9 is not a substitute for browser QA. |
| 14 | MySQL 8 suite | **NOT RUN** — out of B-04a scope; B-03 recorded no MySQL listener on this host |
| 15 | `git diff --check` | **NOT RUN** — the workspace is not a git repository and no `git` binary is available |
| 16 | Real `.env.production` / production DB / mail / deploy | **NOT RUN** — owner-managed and out of scope |

### 3.1 Payload coverage

`StoredXssSinkTest` asserts that these never appear raw in the response:

- `<img src=x onerror=alert(1)>` in the admin hero list and homepage title;
- `<svg onload=alert(1)>` in a homepage title;
- `<span onclick="alert(1)">` in a homepage title (attributes dropped, `<span>` kept);
- `javascript:` / `data:` / non-Google-host / quote-breaking map values;
- hostile GA markup (`<script>alert(...)</script>`) and a valid ID embedded in arbitrary HTML (rejected on write);
- a legacy stored gtag snippet still renders the fixed snippet for the extracted ID (read-time normalization);
- attribute-breaking media filename payloads and `javascript:` media URLs are covered by the DOM construction + the static guard (no HTML-string sink remains).

The tests restore every touched setting in `tearDown()`, so the persisted `database/testing.sqlite` is left as found.

### 3.2 Static guard

`JavaScriptDomSinkTest` fails if either file contains `innerHTML`, `outerHTML`, `insertAdjacentHTML` or `document.write`, and requires `document.createElement` + `textContent`. This is intentionally stricter than “no interpolation into innerHTML”.

---

## 4. Remaining work for B-04b (CSP nonce/handler migration)

B-04a deliberately did **not** change CSP. The current `SecurityHeaders.php` still contains `script-src 'self' 'unsafe-inline'`. B-04b must:

1. Generate a per-request nonce and add it to the `script-src`/`style-src` policy; ship `Content-Security-Policy-Report-Only` first.
2. Nonce the fixed gtag snippet in `layouts/main.blade.php` (the stored GA value is no longer emitted, so only this one controlled snippet needs a nonce).
3. Replace the **53 inline `onclick` handlers** and externalise the **12 inline script blocks** (including the preloader/AOS blocks in `main.blade.php`) so `script-src 'unsafe-inline'` can be removed.
4. Decide whether `style-src 'unsafe-inline'` stays as a documented residual for the 1,609 inline `style=` attributes; if not, that is a separate migration.
5. Confirm the existing `frame-src` allowlist (`https://www.google.com`, `https://maps.google.com`) still matches the validated map URL; tighten it only if B-04b narrows the map host set.
6. Browser QA with payloads in editor/superadmin roles, console clean, then enforce.

B-04a reduces the CSP surface: the GA setting can no longer inject arbitrary script, and the section-title highlight no longer depends on stored HTML.

---

## 5. Remaining sinks / residual notes

- **No remaining sink from the P0-4 B-04a list.**
- `resources/views/frontend/home/partials/hero.blade.php:26` still echoes a title with `{!! }`, but that value is passed through `HtmlSanitizerService::clean()` (HTMLPurifier allowlist) after `strip_tags`; it was **not** one of the B-04a sink paths and was left unchanged.
- Rich-text descriptions (`news`, `projects`, `careers`, `investments`, `subsidiaries`) still echo `HtmlSanitizerService::clean(...)`; that is the existing Purifier path, not a B-04a sink.
- The fixed GA snippet is inline JavaScript and remains dependent on the current `'unsafe-inline'` CSP until B-04b. Removing the raw setting removed the attacker-controlled script path, but the CSP hardening itself is B-04b.
- The map iframe is a controlled `src` on an external Google host; the existing `frame-src` allowlist already covers `www.google.com`/`maps.google.com` and should be re-verified in B-04b.

---

## 6. Evidence files

`evidence/`: `final-tests.txt`, `final-tests-rerun.txt`, `payload-tests.txt`, `js-static-guard-tests.txt`, `php-lint.txt`, `js-syntax.txt`, `static-sinks.txt`, `render-smoke.txt`, `secret-scan.txt`, `change-manifest.sha256`.

---

## 7. Secret / PII hygiene

- `D:\Web 59` was copied with `robocopy … /XF ".env.production"`; the real production env file is not in the copy.
- The copy’s local `.env` was used only by `artisan`; its values were never printed. The secret scan read `APP_KEY` **in memory only**, printed the key name and a match count, and found **0 matches** in 689 text artifacts outside `vendor/`, `storage/` and the env files.
- Only the local `.env` had a populated sensitive key (`APP_KEY`); DB/mail passwords are empty. No PII tables were queried for this card. No production system, mail send or deployment was touched.
- The temporary render-smoke scripts were deleted from the copy.

---

## 8. Rollback

1. Revert the 17 modified files and delete the 2 new test files (hashes in `evidence/change-manifest.sha256`).
2. No schema or data migration is involved. Stored settings were not rewritten by running the tests (the test suite restores them); any normalization happens only when an admin saves the settings form.
3. Run `php artisan view:clear` (and `config:clear` if config is cached) after reverting; the section-title rendering depends on recompiled Blade views.
4. The isolated copy can be deleted after review. It contains a mutated `database/testing.sqlite` from the suite; do not copy it into the repository.

---

## 9. Next card

**B-04b — CSP nonce/hash migration** (`PLAN-REVISED.md` §5 B-04, revision-2 split): nonce the remaining inline scripts (including the fixed gtag snippet), externalise the 53 `onclick` handlers and 12 inline script blocks, add the map `frame-src` allowlist, ship report-only first, then enforce with browser QA. B-04 is not complete until B-04b passes.

---

## 10. Post-apply verification (parent session, 2026-10-27)

The 19 B-04a files were copied into `D:\Web 59` after isolated verification. The real `.env.production` was not modified.

- **Backup:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04a-apply-backup-20261027`
- **Full suite after apply:** **306 passed / 1,442 assertions** (73.27 s).
- **PHP lint:** 0 errors on the 7 changed/new PHP files.
- **Node syntax:** `node --check` passed for both JS files.
- **CSP:** still untouched; `script-src 'unsafe-inline'` remains until B-04b.
- **Browser QA:** still **NOT RUN**; B-04b must run editor/superadmin browser payload QA before CSP enforcement.

---

**Verification statement:** every PASS above corresponds to a command run in the isolated copy and stored under `evidence/`. Browser QA and MySQL/git checks are explicitly **NOT RUN** with reasons. `D:\Web 59` and the real `.env.production` were not written to or read during the isolated run; the reviewed files were applied afterwards and re-verified.
