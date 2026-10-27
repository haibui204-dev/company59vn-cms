# B04C-REPORT.md — residual uploader sinks, report-only strict gate, Swagger CDN scoping

**Card:** B-04c only (`PLAN-REVISED.md` §0.8, §5 B-04; audit `OPENCODE-CMS-AUDIT.md` P0-4)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (code/tests)** — the report-only policy is now a WARN that
fails `--strict`, `image-uploader.js` has no HTML-string sink, and `unpkg.com`
is scoped to `/api/docs`. CSP enforcement is deliberately **not** flipped and
browser QA is still **NOT RUN** (hard constraint of the card).
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04c-apply-backup-20261027`
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b04c-20261027-143200`
**App root in copy:** `...\c59-b04c-20261027-143200\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited** (read-only)
**Baseline:** `353 passed / 1,729 assertions`
**Final suite:** `360 passed / 1,759 assertions`, exit 0 (75.12 s)
**Out of scope / not started:** B-05..B-18.
**Real `.env.production`:** excluded from the copy by `robocopy /XF`, never read,
copied or modified. No production access, DB, mail send or deployment.

---

## 1. Result

| Objective | Before | After |
|---|---|---|
| `public/js/image-uploader.js` HTML-string sinks | **11** `innerHTML` assignments (0 `outerHTML`, 0 `insertAdjacentHTML`, 0 `document.write`) | **0** of all four; DOM nodes + `textContent`/safe properties |
| Attacker-controlled filename/error interpolation | `item.file_name`, `file.name`, `err.message`, gallery `path` concatenated into HTML | `textContent`; `img.src` validated by `safeMediaUrl()` (same-origin relative or absolute HTTP(S) only) |
| `JavaScriptDomSinkTest` guard | command palette + media picker | **+ `image-uploader.js`** (3 provider cases; fails on any HTML-string sink) |
| `deploy:verify` CSP row with report-only and no script `unsafe-inline` | **PASS** (incorrect) | **WARN** → `--strict` exits 1 |
| `deploy:verify` CSP row with script `unsafe-inline` or missing nonce | WARN | **FAIL** (even without `--strict`) |
| `deploy:verify` CSP row with enforcing header + nonce | PASS | **PASS** |
| `https://unpkg.com` | global `script_src_extra`, sent on every response | appended by `SecurityHeaders` only for `/api/docs` |
| Default mode | report-only | **report-only retained** (`CSP_REPORT_ONLY=true`) |
| Tests | 353 / 1,729 | **360 / 1,759** (+7 tests, +30 assertions) |

The previous strict-gate contradiction is closed: a clean fixture with the
default report-only policy can no longer pass `--full --strict`.

---

## 2. Files changed (10 modified; 1 report + evidence added)

### JavaScript

1. `company59-cms/public/js/image-uploader.js`
   - Added `safeMediaUrl()`: allows only same-origin relative paths and
     absolute `http:`/`https:` URLs; rejects `javascript:`, `data:` and other
     schemes before assigning `img.src`.
   - Added `renderUploadStatus()`: builds the status line with
     `createElement`, `createTextNode` and `textContent` (optional `<strong>`
     segment), then `replaceChildren()`.
   - Replaced all 11 `innerHTML` writes (single uploader selection/upload/error,
     gallery rendering, gallery status/batch progress).
   - Gallery item is built as `<img>` + `<button>` nodes; `alt`, `title` and
     button text use safe properties/`textContent`.

### Server-side CSP / deployment gate

2. `company59-cms/app/Http/Middleware/SecurityHeaders.php`
   - `policy(?Request $request = null)` appends `https://unpkg.com` only when
     `$request->is('api/docs')`; the origin list is de-duplicated.
3. `company59-cms/config/security.php`
   - Removed `https://unpkg.com` from the global `security.csp.script_src_extra`;
     documented the request-scoped exception.
4. `company59-cms/app/Console/Commands/VerifyProductionReadinessCommand.php`
   - Inspects the enforcing header first, then report-only.
   - Missing header, script `unsafe-inline`, or missing nonce → **FAIL**
     (`$allPassed = false`).
   - Valid report-only policy → **WARN** (strict gate fails).
   - Enforcing nonce policy → **PASS**.

### Tests

5. `company59-cms/tests/Feature/JavaScriptDomSinkTest.php` — adds
   `public/js/image-uploader.js` to the guarded provider and docblock.
6. `company59-cms/tests/Feature/CspNonceTest.php` — home has no `unpkg.com`;
   `/api/docs` does; Swagger policy still has a nonce and no script
   `unsafe-inline`.
7. `company59-cms/tests/Feature/CspRenderSmokeTest.php` — dedicated
   `test_swagger_cdn_origin_is_only_allowlisted_on_api_docs`, plus the existing
   24-route render smoke still passes.
8. `company59-cms/tests/Feature/ProductionConfigLayerTest.php`
   - `--full` on report-only: exit 0 with the CSP WARN.
   - `--full --strict` on report-only: exit **1** (proves the gate cannot pass
     report-only).
   - `--full --strict` with `security.csp.report_only=false`: exit **0**.
   - Legacy `script-src 'unsafe-inline'`: hard **FAIL**, not a promotable WARN.
   - Missing script nonce: hard **FAIL**.
9. `company59-cms/tests/Feature/ProductionDataCheckTest.php`
   - Clean fixture + default report-only: `--full` exit 0, `--full --strict`
     exit **1**.
   - Clean fixture + enforcing CSP: `--full --strict` exit **0**.

### Docs

10. `docs/security/csp-policy.md` — report-only strict-gate matrix, `/api/docs`
    unpkg exception, B-04c state note.

New: `B04C-REPORT.md` and `docs/evidence/b04c/` (this report's evidence).

---

## 3. Implementation notes

### 3.1 Image uploader DOM construction

Before (examples):

```js
statusText.innerHTML = `<i class="fa-solid fa-circle-check"></i> Đã chọn từ Thư Viện: <strong>${item.file_name}</strong>`;
statusText.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> Lỗi: ${err.message}`;
statusText.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Xử lý (${i + 1}/${imageFiles.length}): ${file.name}...`;
itemDiv.innerHTML = `<img src="${src}" alt="Gallery Image"><button ...>&times;</button>`;
```

After: every status value goes through `renderUploadStatus()` (icon node +
text nodes + optional `<strong>`), and every preview/gallery `src` goes through
`safeMediaUrl()`. No value is parsed as HTML. `file.name`, `item.file_name`,
`err.message`, `result.path` and `data-initial-paths` can no longer introduce
markup or a `javascript:`/`data:` URL into the DOM.

Static count (`docs/evidence/b04c/static-sinks.txt`):

```
file=public/js/image-uploader.js
innerHTML=0
outerHTML=0
insertAdjacentHTML=0
document.write=0
eval(=0
new Function=0
document.createElement=7
textContent=4
replaceChildren=1
safeMediaUrl=5
renderUploadStatus=11
JavaScriptDomSinkTest_mentions_image_uploader=yes
default_CSP_REPORT_ONLY_true=yes
global_script_src_extra_has_unpkg=no
```

### 3.2 CSP gate behavior

`VerifyProductionReadinessCommand` now distinguishes the header that was sent:

| Probe result | Row | Exit with `--full` | Exit with `--full --strict` |
|---|---|---|---|
| `Content-Security-Policy` + nonce + no script `unsafe-inline` | PASS | 0 | **0** |
| `Content-Security-Policy-Report-Only` + nonce + no script `unsafe-inline` | WARN | 0 | **1** |
| script `unsafe-inline` (either header) | FAIL | 1 | 1 |
| no script nonce (either header) | FAIL | 1 | 1 |
| no CSP header | FAIL | 1 | 1 |

Raw probe output in `docs/evidence/b04c/strict-gate.txt`:

```
CASE: report-only, --full
exit=0
| Security | Content Security Policy | WARN | CSP is report-only (not enforced); set CSP_REPORT_ONLY=false after browser QA ... |
⚠ 1 warning(s) detected. Warnings do not fail this command unless --strict is used.
✔ ALL PRODUCTION READINESS CHECKS PASSED. ...

CASE: report-only, --full --strict
exit=1
| Security | Content Security Policy | WARN | CSP is report-only (not enforced); ... |
⚠ STRICT MODE: 1 warning(s) detected. Warnings are treated as failures.

CASE: enforcing, --full --strict
exit=0
| Security | Content Security Policy | PASS | script-src uses a per-request nonce and no 'unsafe-inline' ... |
✔ ALL PRODUCTION READINESS CHECKS PASSED. ...
```

### 3.3 Swagger CDN scoping

`config/security.php` now has only `https://www.googletagmanager.com` in
`script_src_extra`. `SecurityHeaders::policy($request)` appends
`https://unpkg.com` for `api/docs` requests only. Render smoke
(`docs/evidence/b04c/render-smoke.txt`):

```
/          status=200 report_only=yes enforcing=no script_unsafe_inline=no script_unsafe_eval=no nonce=yes unpkg=no
/api/docs  status=200 report_only=yes enforcing=no script_unsafe_inline=no script_unsafe_eval=no nonce=yes unpkg=yes
```

The `/api/docs` page itself still loads Swagger UI from `unpkg.com`; the origin
is now absent from every other page's policy. `CSP_REPORT_ONLY=true` remains
the default.

---

## 4. Commands and raw results

Evidence is in `docs/evidence/b04c/`. PASS/FAIL/NOT RUN are literal.

| # | Command | Result |
|---|---|---|
| 1 | Baseline `artisan test --compact` (copy, before changes) | **PASS** — 353 tests / 1,729 assertions, exit 0 |
| 2 | Final `artisan test --compact` | **PASS** — **360 / 1,759**, exit 0 (75.12 s) |
| 3 | Focused suite (`JavaScriptDomSinkTest`, `CspNonceTest`, `CspRenderSmokeTest`, `ProductionConfigLayerTest`, `ProductionDataCheckTest`) | **PASS** — 58 tests / 305 assertions, exit 0 |
| 4 | `php -l` on 8 changed PHP files | **PASS** — 0 syntax errors |
| 5 | `node --check public/js/image-uploader.js` | **PASS** — exit 0 |
| 6 | Static sink count, `image-uploader.js` | **PASS** — `innerHTML`/`outerHTML`/`insertAdjacentHTML`/`document.write` = 0; `eval(`/`new Function` = 0 |
| 7 | Static guard coverage | **PASS** — `JavaScriptDomSinkTest` includes `public/js/image-uploader.js` |
| 8 | CSP render smoke (`/`, `/api/docs`) | **PASS** — report-only, nonce present, no script `unsafe-inline`/`unsafe-eval`; home `unpkg=no`, `/api/docs` `unpkg=yes` |
| 9 | Strict gate, default report-only, clean fixture (`--full`) | **PASS (WARN)** — exit 0 |
| 10 | Strict gate, default report-only, clean fixture (`--full --strict`) | **EXPECTED FAIL** — exit 1 (CSP WARN only) |
| 11 | Strict gate, `CSP_REPORT_ONLY=false`, clean fixture (`--full --strict`) | **PASS** — exit 0 |
| 12 | Legacy `script-src 'unsafe-inline'` regression test | **PASS** — hard FAIL (exit 1 without `--strict`) |
| 13 | File-hash comparison vs `D:\Web 59` | **PASS** — exactly 10 modified files; 11 evidence files (incl. manifest) + `B04C-REPORT.md` added |
| 14 | Secret scan of generated artifacts | **PASS** — 0 pattern matches; `.env.production` absent from the copy |
| 15 | `robocopy` copy check | **PASS** — exit 1 (`<= 7` accepted) |
| 16 | **Browser QA** | **NOT RUN** — no desktop browser is connected to this session. The kernel-level render smoke is not a substitute. |
| 17 | CSP enforcement | **NOT RUN** — deliberately not flipped; gated on row 16. |
| 18 | MySQL 8 suite | **NOT RUN** — out of B-04c scope; no MySQL listener on this host. |
| 19 | `git diff`/`git diff --check` | **NOT RUN** — the workspace is not a git repository and no `git` binary is available. |
| 20 | Real `.env.production` / production DB / mail / deploy | **NOT RUN** — owner-managed and out of scope. |

### 4.1 Test delta

| File | Tests before → after |
|---|---|
| `JavaScriptDomSinkTest` | 2 → 3 (adds uploader case) |
| `CspNonceTest` | 8 → 9 (unpkg scoping) |
| `CspRenderSmokeTest` | 24 → 25 (unpkg scoping) |
| `ProductionConfigLayerTest` | 9 → 12 (report-only strict + enforcing strict; unsafe-inline and missing nonce are hard failures) |
| `ProductionDataCheckTest` | 8 → 9 (enforcing strict on clean fixture) |
| **Total** | **353 → 360** (+7 tests, +30 assertions) |

### 4.2 Test-database note

`database/testing.sqlite` and `database/b03-clean-template.sqlite` are generated
test databases in the copy. Running the suite changes them; they are not part of
the change manifest and must not be copied back to the repository.

---

## 5. Residuals and new findings (not fixed — B-04c scope)

1. **Browser QA for the CSP and the uploader is still missing.** Enforcement
   must stay off until the checklist in `docs/security/csp-policy.md` is run on
   staging.
2. **`style-src 'unsafe-inline'`** — accepted residual for the ~1,600 inline
   `style=""` attributes. `CSP_STYLE_UNSAFE_INLINE` remains `true`.
3. **Swagger UI may still emit CSP violations** (it injects styles and may use
   eval in some builds). Report-only will surface them on `/api/docs`; validate
   during browser QA before enforcement.
4. **`img-src https:`** is broad (any HTTPS image host). `safeMediaUrl()` blocks
   non-HTTP(S) schemes in the uploader, but the policy itself is unchanged.
5. **Other legacy `innerHTML` writes** remain in `public/js/admin.js` and
   `public/js/main.js` for internal/static strings (counts, labels, icons).
   They are outside the B-04c sink list; no attacker-controlled value was found
   in them during this card. A follow-up should migrate them if any become
   response-derived.

---

## 6. Rollback

1. Revert the 10 modified files (hashes in
   `docs/evidence/b04c/change-manifest.sha256`). Delete `B04C-REPORT.md` and
   `docs/evidence/b04c/` if the evidence is not retained.
2. CSP-only rollback: set `CSP_REPORT_ONLY=true` (already the default). The
   strict gate will then fail by design; that is the desired pre-enforcement
   state.
3. Run `php artisan view:clear` and `php artisan config:clear` after reverting.
4. No schema, data or migration change is involved.
5. Delete the isolated copy after review. Do not copy `database/*.sqlite` or
   `.env*` from it.

---

## 7. Next card

**B-05 — P0-5 authorization matrix and PII access** (`PLAN-REVISED.md` §5 B-05;
OD-10 gate). B-04c does not start B-05..B-18. CSP enforcement remains a separate
owner/browser step after B-04c is reviewed.

---

## 8. Secret / PII hygiene

- The workspace was copied with `robocopy … /XF ".env.production"`; the real
  production env file is **not** in the copy (`Test-Path` → false).
- No `.env*` value, credential or PII was printed, read into evidence or copied.
- The generated-artifact scan looked for secret markers only and found **0**
  matches; only names/counts are reported.
- No production system, database, mail send or deployment was touched.

---

**Verification statement:** every PASS above corresponds to a command executed
in the isolated copy and stored under `docs/evidence/b04c/`. Browser QA, CSP
enforcement, MySQL, git and production checks are explicitly **NOT RUN** with
reasons; none is reported as passing by inference. `D:\Web 59` and the real
`.env.production` were not written to or read during this run.
