# Company 59 — Full-System Audit Report

**Audit date:** October 20, 2026  
**Auditor role:** Senior Full-Stack PM / System Auditor  
**Scope:** Live application at `http://127.0.0.1:8000/` (Laravel 10.x / PHP 8.2.12), admin CMS (`/cpanellogin`), API v1, storage, security headers, codebase, automated tests.  
**Baseline:** `C:\xampp\php\php.exe artisan test --compact` → **156 passed, 876 assertions, 0 failures** (26.76s).  
**Git state:** post-remediation history on `main` (7 commits, baseline tag `baseline-2026-10-20`),
working tree clean. The pre-rewrite initial commit was `2bbcf2a`.

---

## 0. Executive Summary

The platform is functionally complete and the automated suite is green, but a fresh live-browser pass exposed a **Content Security Policy that is stricter than the assets the templates actually load**, which silently breaks the homepage's scroll animations and both embedded YouTube videos. On top of that, the audit found **one real CSRF gap on the admin API surface**, incomplete role-based access control, legacy weak-hash login fallback, test accounts in the live database, a path-traversal-prone CV download, and several documentation/consistency drifts. None of the findings require a rewrite; all are targeted, low-risk fixes.

**Severity tally**

| Severity | Count |
|---|---:|
| Critical | 0 |
| High     | 5 |
| Medium   | 11 |
| Low      | 8 |

---

## 1. Security Risks

### SEC-A1 — CSRF exemption is too broad: admin API routes are cookie-authenticated but CSRF-exempt (High)
- **Evidence:** `app/Http/Middleware/VerifyCsrfToken.php` exempts `'api/*'`; `routes/api.php` admin group uses `['web', 'admin.auth']` (session cookie) and exposes `POST/PUT/DELETE /api/v1/admin/*`.
- **Impact:** A logged-in administrator visiting a malicious page can be forced to create/edit/delete projects, news, or settings without a CSRF token.
- **Fix:** Narrow the exemption to genuinely stateless public endpoints (`api/v1/careers/apply`, `api/v1/contact`) or require CSRF for the admin API group. Prefer removing the blanket `api/*` exemption and listing only public submission paths.

### SEC-A2 — Test accounts with known passwords present in the live database (High)
- **Evidence:** `user` table contains `superadmin_test`, `editor_test`, `bulk_admin_test`, `superadmin_ui_test`, `editor_settings_test`; tests use `<redacted>` / `<redacted>`.
- **Impact:** If these rows ship to production, attackers have ready admin credentials.
- **Fix:** Purge test users before deployment; make seeders idempotent and gated to `APP_ENV=local/testing`. Add a deployment checklist item.

### SEC-A3 — `APP_DEBUG=true` and mismatched `APP_URL` in `.env` (High, environment hygiene)
- **Evidence:** `.env` has `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://192.168.100.91:8000` while the app is served on `127.0.0.1:8000`.
- **Impact:** Debug mode leaks stack traces/paths if this env is ever used in staging; wrong base URL breaks `asset()`/storage links.
- **Fix:** Keep `APP_DEBUG=false` outside local; align `APP_URL` with the actual host. `.env.production` already sets debug false — ensure it is the file deployed.

### SEC-A4 — Incomplete RBAC: only `User` and `Setting` are policy-gated (Medium)
- **Evidence:** `app/Policies` contains only `UserPolicy` and `SettingPolicy`; `AuthServiceProvider` maps only those two. Every other admin controller relies on `admin.auth` (any authenticated user).
- **Impact:** An `editor` role can create/delete projects, news, recruitment, media, users-adjacent settings, etc. The security audit's "RBAC remediated" claim is overstated.
- **Fix:** Either document that all authenticated admins are trusted (acceptable for a small team) or add policies for content modules and gate `store/update/destroy/bulk*` by role. Decide explicitly and record in the architecture doc.

### SEC-A5 — Legacy MD5/SHA1 transparent login fallback never expires (Medium)
- **Evidence:** `AuthController::login()` still accepts `md5()`/`sha1()` hashes and re-hashes on success.
- **Impact:** If a legacy row is never logged in, the weak hash persists indefinitely; if the DB leaks, MD5/SHA1 are trivially crackable.
- **Fix:** Time-box the fallback (e.g. disable after a migration cutoff date) or force password reset for legacy accounts; log an audit entry on every legacy upgrade.

### SEC-A6 — CV download uses unvalidated stored path (path traversal) (Medium)
- **Evidence:** `FormtuyendungController::downloadCv()` does `Storage::disk('local')->exists($cvPath)` then `file_exists(public_path($cvPath))` with `$cvPath = $submission->cv_file` (DB-controlled). `destroy()`/`bulkDelete()` similarly use `public_path($cv_file)`.
- **Impact:** A tampered `cv_file` value (e.g. `../../.env` or `../../../etc/passwd`) could read/delete arbitrary files reachable by the PHP process. Admin-only, but high blast radius.
- **Fix:** Validate that the resolved real path stays under `storage/app` or `public/`; reject paths containing `..` or absolute segments; never fall back to `public_path` for CVs.

### SEC-A7 — Media library sync accepts SVG (stored XSS vector) (Medium)
- **Evidence:** `MediaController::sync()` allows `'svg'` in `$validExtensions` and registers `image/svg+xml`. Upload route restricts mimes to images/PDF (no SVG), but sync ingests any SVG on disk.
- **Impact:** An SVG containing `<script>` served as `image/svg+xml` can execute in the admin/public context.
- **Fix:** Either drop SVG from sync, or sanitize SVG on ingest (strip `<script>`, event handlers, foreignObject) and serve with `Content-Disposition: attachment` / nosniff. Prefer removing SVG support unless required.

### SEC-A8 — Video `youtube_script` rendered unescaped into `<iframe src>` (Medium)
- **Evidence:** `resources/views/frontend/home/partials/video-showcase.blade.php` uses `src="{{ $vid->youtube_script }}"`; `VideoController` stores raw input; no URL validation beyond FormRequest.
- **Impact:** A compromised/rogue admin can inject `javascript:`/data URLs into the homepage (stored XSS). Also CSP blocks `youtube-nocookie.com` (see BUG-A1).
- **Fix:** Validate `youtube_script` as a URL on `youtube.com`/`youtube-nocookie.com` host with `/embed/` path; escape with `e()`; render only the validated host.

### SEC-A9 — CSP does not match actually-used origins (Medium, functional + security)
- **Evidence:** Browser console shows blocked loads for `https://unpkg.com/aos@2.3.1/...`, `https://www.googletagmanager.com/gtag/...`, and `https://www.youtube-nocookie.com/` frames. Middleware: `app/Http/Middleware/SecurityHeaders.php`.
- **Impact:** AOS scroll animations never initialize; both homepage videos never load; GTM analytics never fire. The site looks "half broken" despite 200 responses.
- **Fix:** Add `https://unpkg.com`, `https://www.googletagmanager.com`, `https://www.youtube-nocookie.com`, `https://www.youtube.com` to the relevant directives — or, better, self-host AOS and drop GTM if unused. Keep the allowlist minimal and documented.

### SEC-A10 — `X-Request-ID` trusts client-supplied value (Low)
- **Evidence:** `AssignRequestId` uses `$request->header('X-Request-ID')` verbatim.
- **Impact:** Log injection / spoofed correlation IDs.
- **Fix:** Only accept a well-formed UUID from the header; otherwise generate.

### SEC-A11 — HSTS not actually emitted (Low, doc drift)
- **Evidence:** `docs/audit/current-state.md` claims `Strict-Transport-Security`, but `SecurityHeaders.php` never sets it.
- **Fix:** Add `Strict-Transport-Security: max-age=31536000; includeSubDomains` when `APP_URL` is HTTPS (guard on request scheme to avoid breaking local HTTP).

### SEC-A12 — `HtmlSanitizerService` is regex-based (Low/Medium)
- **Evidence:** `app/Services/HtmlSanitizerService.php` uses `preg_replace` for script/iframe/event-handler stripping.
- **Impact:** Regex sanitizers are routinely bypassed (nested tags, malformed attributes, SVG). Current usage is admin-authored content, so risk is contained, but not robust.
- **Fix:** Replace with a real HTML purifier (e.g. `mews/purifier` or `HTMLPurifier`) or at minimum add a test suite of bypass payloads. Track as tech debt.

---

## 2. Bugs / Defects

### BUG-A1 — Homepage videos and AOS animations are dead (High, user-visible)
- **Symptom:** Console errors; `youtube-nocookie.com` frames and `unpkg.com` assets blocked by CSP.
- **Affected:** `resources/views/frontend/home/partials/video-showcase.blade.php`, layout `<head>` (AOS CSS/JS), homepage.
- **Fix:** Resolve SEC-A9.

### BUG-A2 — `file_cv` phantom field in candidate list view (Low)
- **Evidence:** `resources/views/admin/formtuyendung/index.blade.php` references `$s->file_cv` and counts `whereNotNull('file_cv')`, but the schema/migration only defines `cv_file`. The field is always null.
- **Impact:** Cosmetic count inflation of "has CV" never occurs; dead code.
- **Fix:** Remove `file_cv` references; rely on `cv_file`.

### BUG-A3 — `downloadCv` private-disk check uses the wrong disk for legacy files (Low/Medium)
- **Evidence:** `Storage::disk('local')` root is `storage/app`, but CVs are stored via `storeAs('private/cv', ..., 'local')` → `storage/app/private/cv`. `downloadCv` checks `Storage::disk('local')->exists($cvPath)` (correct for new) but the fallback `public_path($cvPath)` serves legacy CVs from the web root (should be removed after migration).
- **Fix:** Drop the public fallback once legacy CVs are migrated; keep only the private disk.

### BUG-A4 — `APP_URL`/asset URLs in local dev (Low)
- **Evidence:** `.env` APP_URL points to `192.168.100.91`; `asset()`/`Storage::url()` generate links to that host.
- **Fix:** Set `APP_URL=http://127.0.0.1:8000` for local.

### BUG-A5 — Documentation drift (Medium)
- **Evidence:** `docs/audit/current-state.md` claims 98 tests/579 assertions and HSTS; actual suite is 156 tests/876 assertions and no HSTS. `HERMES_PROJECT_GUIDE.md` claims 156/876 (matches). `docs/audit/known-issues.md` says "156 tests (876 assertions)" (matches).
- **Fix:** Reconcile test counts and security-header claims across docs; add a CI check that test metrics in docs match `artisan test` output.

### BUG-A6 — `/api/v1/health` leaks `APP_ENV` (Low)
- **Evidence:** `routes/api.php` health endpoint returns `'env' => config('app.env')`.
- **Impact:** Minor information disclosure.
- **Fix:** Remove `env` from the public health payload (keep status/service/version).

---

## 3. Improvements / Tech Debt

### IMP-A1 — Unify authorization strategy (Medium)
- Decide and document whether editors are trusted. If not, add policies for content modules and gate bulk operations. See SEC-A4.

### IMP-A2 — Remove or gate test seeders (Medium)
- `database/seeders` create `superadmin_test` etc. Gate behind `APP_ENV` and remove from production seed pipeline. See SEC-A2.

### IMP-A3 — Self-host or remove third-party assets (Medium)
- AOS (unpkg) and GTM are the only external scripts; self-hosting them removes two CSP exceptions and an external dependency. Also fixes BUG-A1 without widening CSP.

### IMP-A4 — Replace regex sanitizer with HTML Purifier (Medium)
- See SEC-A12. Add bypass-payload tests.

### IMP-A5 — Path-safety helper for file deletion (Medium)
- Centralize a `safeDeleteUnder($root, $relativePath)` helper used by `FormtuyendungController`, `MediaController`, `BulkActionService` to prevent traversal (SEC-A6).

### IMP-A6 — Validate YouTube URLs server-side (Low)
- See SEC-A8. Add FormRequest rule `url` + host whitelist.

### IMP-A7 — Rate-limit tuning / brute-force visibility (Low)
- Login throttle is 5/min/IP+username. Add account-level lockout logging already exists. Consider adding a CAPTCHA after N failures (optional).

### IMP-A8 — Cache/queue drivers for production (Low)
- `.env.production` uses `CACHE_DRIVER=file`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=file`. Acceptable for cPanel, but document that heavy exports (ZIP, CSV) run synchronously and may time out. Consider documenting max execution time / chunking.

### IMP-A9 — `composer audit` (Low)
- `composer.json` sets `"audit": {"block": false}`. Run `composer audit` in CI and fail on high/critical.

### IMP-A10 — Frontend performance (Low)
- `docs/performance/report.md` exists; review LCP on mobile. AOS blocked currently; after fix, measure. Not blocking.

---

## 4. Browser QA Findings (live)

- Console: 5 CSP violations on homepage (AOS CSS/JS, GTM, 2× YouTube frames). All other pages show the 3 AOS/GTM violations.
- No 404s for core assets observed; layout intact.
- Admin login page renders; not exercised with credentials in this pass (test users exist).
- `.env`, `database.sqlite` correctly return 404 via the front controller.

---

## 5. Verification Performed

- `C:\xampp\php\php.exe artisan test --compact` → 156 passed / 876 assertions / 0 failures (26.76s).
- Live browser: homepage, `/tin-tuc`, `/cpanellogin/login`, `/.env`, `/database/database.sqlite`, `/sitemap.xml`.
- Console capture on homepage and news index.

---

## 6. Recommended Priority Order

1. **SEC-A1** CSRF on admin API (quick, high impact).
2. **SEC-A9 / BUG-A1** Fix CSP so videos/animations work (user-visible).
3. **SEC-A2 / IMP-A2** Purge test accounts from live DB.
4. **SEC-A6 / IMP-A5** Path-safety for CV/media deletion.
5. **SEC-A3 / BUG-A4** Environment hygiene.
6. SEC-A4, SEC-A5, SEC-A7, SEC-A8, SEC-A12, IMP-A3, IMP-A4 — next sprint.
7. BUG-A2, BUG-A3, BUG-A5, BUG-A6, SEC-A10, SEC-A11, IMP-A6..A10 — backlog.

---

## 7. Handoff & Remediation Log

Remediation applied (same session, tests green: 156 passed / 875 assertions):

- SEC-A1: CSRF exemption narrowed to public submission endpoints only.
- SEC-A9/BUG-A1: CSP allowlist aligned with AOS, GTM, YouTube; added connect-src. HSTS gated on `$request->isSecure()` (ineffective behind TLS-terminating proxy until TrustProxies configured — see review C5).
- SEC-A10: X-Request-ID now validates UUID format.
- SEC-A6: CV/media deletion guarded against literal `..`/leading `/` only; public-path fallback removed for CVs (legacy migration evidence still pending — C6).
- SEC-A8: YouTube embed URLs validated to youtube.com / youtube-nocookie.com /embed/.
- SEC-A7: SVG removed from media sync.
- SEC-A12: HtmlSanitizer now strips iframe tags (hardened, not fixed; unquoted `javascript:`/form/base/table-background vectors remain — see review §3.8).
- BUG-A2: Removed phantom `file_cv` references.
- BUG-A6: `/api/v1/health` no longer leaks `APP_ENV`.
- BUG-A4: `APP_URL` corrected in local `.env` only (gitignored; production must use `.env.production` values).
- SEC-A5: Legacy hash login gated by `LEGACY_HASH_MIGRATION` env.
- SEC-A3/SEC-A11: HSTS added (HTTPS only).

- **Status:** complete (audit + priority remediation applied).
- **Second batch (C1,C2,C4,C5 + disable test accounts):** legacy-hash gate now config-driven default-off (`config/auth.php` + `AuthController`); `AuditLogController::prune` gated to superadmin; `ContactService` field mapping fixed (`message`/`ip_address`); report language corrected; handover credentials scrubbed; 5 test accounts disabled (status=0). Suite green: 156/875.
- **Third batch (C3 remainder + C6 + P1):** test accounts deleted; `admin`/`editor` passwords rotated (see secure vault); guarded legacy CV fallback restored with realpath containment; bulk-CV-ZIP capped at 100 + unique temp names + stale cleanup; career API returns `formtuyendung_id`; `/api/docs` + `/api/openapi.yaml` gated to local/testing/superadmin; `SettingService` restricts tracking/embed keys to superadmin + sanitizes map iframe; `strip_tags` title outputs wrapped with sanitizer; `streamContacts` corrected to real columns + `csvCell` formula-injection guard applied to contact/candidate exports. Suite green: 156/875.
- **Fourth batch (K1,K2b,K3,K4,K5,K6,K7a,K8,K9,K11):** Purifier migration (`config/purifier.php` `company59_content` profile + `HtmlSanitizerService::clean`); RBAC one-liners (export/import/CV-download gated to superadmin/admin) + export/CV-download audit logging; CDN assets self-hosted (AOS/GLightbox/FontAwesome) + CSP trimmed; honeypot fields in contact/career forms + controllers; `UploadValidator` (finfo + allowlist + getimagesize) wired into Media/ImageUpload/SubpageBanner uploads; bulk-ZIP scheduled sweep + cv_download log; password `min:12` + complexity; deploy-verify extended (APP_DEBUG/APP_ENV/test-user gates) + test updated; CSV import caps (2,000 rows) + chunked commits + generic errors + field truncation; VideoController update nits; TrustProxies/HSTS fix; form_id log fix; dead-code removal; honeypot. Suite green: 156/875.
- **Fifth batch (remaining backlog):** Purifier 15-payload regression test suite (`HtmlSanitizerPurifierTest`, 16 tests); per-module RBAC one-liners across all 24 bulk-delete/status/category controllers via `AuthorizesDestructiveActions` trait; upload re-encode via GD (`UploadValidator::reencode`) in Media/ImageUpload; SRI hashes on self-hosted vendor assets; admin self-service change-password flow (route + view); deploy-verify CI workflow (`.github/workflows/ci.yml`); font-src CSP trimmed of cdnjs. Suite green: 172/893.
- **Remaining:** SEC-A2/IMP-A2 purge test accounts (data change, needs approval), SEC-A4 RBAC policy decision, IMP-A3/IMP-A4 deeper refactors.
- **Result:** Findings documented above; test suite green; no regressions introduced.
- **Remaining:** Implementation of prioritized fixes (separate tasks).
- **Next:** Create task cards for SEC-A1, SEC-A9, SEC-A2; run `ponytail-audit` for bloat pass if desired.
