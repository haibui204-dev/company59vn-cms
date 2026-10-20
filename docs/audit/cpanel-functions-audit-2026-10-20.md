# CPanel (Admin) Functions — Audit & Analysis

**Document ID:** `docs/audit/cpanel-functions-audit-2026-10-20.md`
**System:** Company 59 CMS (Laravel) — Admin Panel (`/cpanellogin`)
**Audit date:** 2026-10-20
**Auditor persona:** Senior Full-Stack Developer / System Auditor / Cybersecurity Consultant
**Scope:** All administrative ("cPanel") functions: authentication, dashboard, CRUD modules, media, settings, users, audit logs, data exchange, search, batch operations, redirects/aliases.
**Verification:** `php artisan test --compact` → **172 passed, 893 assertions, 0 failures** (re-run during this audit).

---

## 1. Executive Summary

The cPanel is a **feature-complete, Laravel-idiomatic back-office** for a bilingual corporate CMS. It covers ~33 controllers and ~160 routes, supports bilingual content, media management, SEO redirects/aliases, audit logging, and CSV import/export. The test suite is green and broad.

However, viewed as a **production-grade control plane**, it has four structural weaknesses that must be addressed before sign-off:

1. **Authorization is shallow and inconsistent.** Only `User` and `Setting` have policies; most modules rely on `admin.auth` alone, so *any* authenticated administrator (including `editor`) can create/edit/delete core content. PII export is endpoint-specific: `DataExchangeController` already rejects editors, while `AuditLogController::export` and CV download remain exposed. Single-record `destroy()` is *not* gated by the `AuthorizesDestructiveActions` trait that gates bulk delete - an editor can delete one record but not many.
2. **Stored-XSS surface remains live, but must be described precisely.** The raw tracking-code sink (`config_google_analytics` rendered with `{!! !!}` on every public page) is the priority vector. The normal rich-text path first uses HTMLPurifier with the `company59_content` allowlist; the regex cleaner is only a fail-open fallback, so fallback-only bypass claims are conditional and need execution evidence. `sanitizeIframe()` has a real hostname-boundary weakness (`maps.google.com.evil.invalid` matches), though current CSP `frame-src` can block the hostile frame and this is not by itself parent-page script execution. Additionally, an editor can bypass `SettingService`'s superadmin restriction by writing `config_google_analytics` through `HomepageSectionController`, which accepts and stores arbitrary posted keys.
3. **File/path handling is string-matching, not containment.** Traversal guards exist but are inconsistent (drive-letter rejection exists in only one of four paths) and do not use `realpath()` containment or decode encoded traversal.
4. **Maintainability is eroded by copy-paste CRUD.** ~20 controllers repeat near-identical index/store/edit/update/destroy/bulk methods with divergent primary keys and authorization. A change to business rules must be applied in 20+ places.

**Verdict:** *Feasible and logically sound for the intended CMS workload, but not production-ready as a security boundary until the P0 items in §8 are closed.*

---

## 2. Scope & Inventory

### 2.1 Surface

| Item | Count |
|---|---|
| Admin controllers (`app/Http/Controllers/Admin`) | 33 |
| Admin routes (`routes/admin.php`) | 160 |
| FormRequest classes (Admin) | 26 |
| Domain policies | 2 (`UserPolicy`, `SettingPolicy`) |
| Services used by admin | 12+ (`BulkActionService`, `DataExchangeService`, `UploadValidator`, `AuditLogService`, …) |
| Feature tests touching admin | 19 of 31 |

### 2.2 Controller inventory

| Controller | CRUD | Bulk ops | FormRequest | Policy/AuthZ | Notes |
|---|---|---|---|---|---|
| AuthController | login/logout/change-password | — | inline | throttle + admin.auth | legacy hash gate (see SEC) |
| DashboardController | read | - | - | admin.auth | live counts (no caching) |
| UserController | create/delete | — | UserStoreRequest | UserPolicy | **no update method** |
| SettingController | read/update | — | SettingUpdateRequest (`*` nullable) | SettingPolicy | arbitrary keys accepted |
| MenuController | full | — | inline | admin.auth | |
| LangController | read/update | — | inline | admin.auth | |
| HeroSlideController | full | bulk delete/status | HeroSlide*Request | trait (bulk only) | |
| SubpageBannerController | read/update/reset | — | inline | admin.auth | path guard partial |
| VideoController | full | bulk delete/status | Video*Request | trait (bulk only) | YouTube whitelist on store |
| CopyrightController | read/update | — | inline | admin.auth | |
| CategoryController | full | bulk delete | Category*Request | trait (bulk only) | |
| GioithieuController | read/update | — | inline | admin.auth | |
| LeadershipController | full | bulk delete | Leadership*Request | trait (bulk only) | |
| HistoryController | full | bulk delete | History*Request | trait (bulk only) | |
| CapacityReportController | full | bulk delete | inline | trait (bulk only) | |
| EquipmentController | full | bulk delete | Equipment*Request | trait (bulk only) | |
| CongtythanhvienController | full | bulk delete/status | Subsidiary*Request | trait (bulk only) | |
| CongtrinhxaydungController | full | bulk delete/status/category | Project*Request | trait (bulk only) | |
| DuandautuController | full | bulk delete/status | Investment*Request | trait (bulk only) | |
| NewsController | full | bulk delete/status/category | News*Request | trait (bulk only) | |
| UrlAliasController | create/delete | bulk delete | inline | trait (bulk only) | |
| FormtuyendungController | read/delete/download | bulk delete/download ZIP | inline | trait (bulk only) | CV path handling |
| ContactAdminController | read/delete | bulk delete | inline | trait (bulk only) | |
| RecruitmentController | full | bulk delete/status | Recruitment*Request | trait (bulk only) | |
| AwardController | full | bulk delete | Award*Request | trait (bulk only) | |
| MediaController | read/upload/sync/delete | bulk delete | inline | trait (bulk only) | |
| HomepageSectionController | read/update | — | none | admin.auth | writes any posted key |
| RedirectController | create/delete | bulk delete | inline | trait (bulk only) | |
| SearchAdminController | read (JSON) | — | none | admin.auth | |
| AuditLogController | read/export/prune | — | inline | prune: superadmin only | export: any admin |
| ImageUploadController | upload | - | inline (ImageUploadRequest exists but controller type-hints Request) | admin.auth | |
| BatchOperationController | batch | — | none | admin.auth | |
| DataExchangeController | export/import | — | inline | superadmin/admin | |

---

## 2.3 Reviewed candidate baseline (unpinned)

The reviewed source is the working tree based on HEAD `2bbcf2a54466dc8d85a17b21d7bc212723f83f01` with substantial uncommitted changes; HEAD alone does not identify the audited candidate. This audit should be accompanied by an immutable source/diff artifact or file-hash manifest and its scope so corrected/resolved findings are not mixed with historical source. Reviewer-provided hashes: `docs/audit/cpanel-functions-audit-2026-10-20.md` SHA-256 `95890ea850fb0f6080055750b704f8cf82f3bbe39253f272b2fee68dca58488b` (v2), source controllers `CategoryController.php` `026d651f042f8fdabea39084b7073e7442166bcad06f0a355cd551d92306f266`, `VideoController.php` `45480982f366ab841eb480889c8da405919bd158c01efba94d77ea7e91366caa`.

## 3. Feasibility Assessment

### 3.1 Verdict: Feasible for the intended CMS workload

The panel supports the full content lifecycle for a bilingual corporate site: create/edit/publish/hide, categorization, media, SEO redirects/aliases, and reporting. Upload pipeline, pagination, search, and audit logging are present. The 172-test suite exercises the main flows.

### 3.2 Feasibility gaps

| # | Gap | Evidence | Impact |
|---|---|---|---|
| F1 | **No user update flow.** `UserController` exposes only `index/store/destroy`; administrators cannot be edited (role, email, status) without delete+recreate. | `app/Http/Controllers/Admin/UserController.php` | Operational friction; audit trail shows delete+create instead of update |
| F2 | **Role matrix is implicit.** Roles are strings (`superadmin/admin/editor`) checked ad-hoc; no documented matrix; `editor` can edit all content. | `AuthorizesDestructiveActions`, `UserStoreRequest` | Unclear least-privilege posture |
| F3 | **Single-delete vs bulk-delete authorization mismatch.** `destroy()` methods do not call `authorizeDestructive()`, so an `editor` can delete individual records but is blocked from bulk delete. | e.g. `CategoryController::destroy` vs `bulkDelete` | Inconsistent, surprising authorization |
| F4 | **Audit-log tampering.** `AuditLogController::prune` was gated to superadmin (good), but `export` is available to any `admin.auth` user, allowing forensic/PII exfiltration by editors. | `AuditLogController::export` | Compliance gap |
| F5 | **Contact data-loss history (verify closure).** Current `ContactService` now maps `message`/`content` and `ip_address`, so the code defect appears corrected; remaining work is migration/backfill verification for historical NULL rows and regression coverage. | `ContactService.php:15-23`, `Contact` model | Verification + audit gap |
| F6 | **Career API contract (verify closure).** Current controller returns `formtuyendung_id`; confirm deployed snapshot and add contract test. | `CareerApiController.php:43` | Verification |
| F7 | **Equipment import is the only import.** Data exchange supports CSV export for 9 modules but import only for equipment. | `DataExchangeController` | Asymmetric capability |
| F8 | **No soft deletes / restore.** All deletes are hard; no recycle bin. | migrations/models | Irreversible data loss |
| F9 | **No workflow/versioning.** Content changes are immediate; no draft/approval/history beyond audit log. | — | Acceptable for this CMS size, but limits |
| F10 | **Admin prefix inconsistency.** `.env.production` defines `ADMIN_PREFIX=cpanellogin`, but `routes/admin.php` hardcodes `Route::prefix('cpanellogin')`. | `routes/admin.php:33` | Deploy/config drift risk |

---

## 4. Logical Assessment

### 4.1 What is logically sound

- Routing is cleanly split: `web` + `admin` middleware groups; `admin.auth` gate on protected routes; login POST throttled (`throttle:admin-login`, 5/min/IP).
- CRUD controllers use Eloquent with bound parameters; no raw SQL interpolation observed in admin paths.
- Bulk operations are wrapped in `DB::transaction` and log to `AuditLogService`.
- Upload validation uses server-side `finfo` + `getimagesize` + an allowlist; GD re-encode is attempted but its return value is ignored by both upload controllers, so content normalization is best-effort rather than guaranteed.
- CSV export neutralizes formula injection (`csvCell`) and adds UTF-8 BOM; import caps at 2000 rows.
- CV download has a private-disk canonical path with a guarded legacy fallback and `realpath` containment.

### 4.2 Logical defects / inconsistencies

| # | Issue | Evidence | Severity |
|---|---|---|---|
| L1 | **Resolved in current candidate.** `CategoryController::destroy` deletes `Category` and `CategoryDescription` in a transaction; bulk callback also deletes descriptions. Reclassify as resolved; keep only genuinely divergent single/bulk authorization findings. | `CategoryController::destroy:187-192`, `bulkDelete:206-214` | Resolved/verification |
| L2 | **Equipment import partial commits.** Commits every 200 rows inside the loop; a later failure leaves earlier rows committed despite the catch's `rollBack()` (the transaction was already committed). | `DataExchangeService::importEquipmentCsv` | Medium |
| L3 | **HomepageSection writes arbitrary keys.** `update()` iterates `$request->except(['_token','_method'])` and calls `Setting::setKey($key, …)` for every submitted key, including unknown/attacker-supplied ones. | `HomepageSectionController::update` | Medium (integrity) |
| L4 | **Settings accepts arbitrary keys.** `SettingUpdateRequest` rules `'*' => 'nullable'`; `SettingService` only special-cases two keys. Any key can be created/overwritten. | `SettingUpdateRequest`, `SettingService` | Medium |
| L5 | **Slug uniqueness O(n) loop.** `while (Category::where('slug', $slug)->exists())` issues one query per collision; minor. | `CategoryController::store/update` | Low |
| L6 | **Resolved for omission case.** `VideoController::update` calls `validatedYoutubeUrl()` only when `youtube_script` is present, otherwise preserves the existing URL; `video_type` uses `sometimes|in:youtube,mp4,webm`. Mark the unconditional null-overwrite finding resolved. Any explicit-null behavior needs separate triggering evidence. | `VideoController::update:82-96` | Resolved/verification |
| L7 | **Resolved in current candidate (upload path).** `MediaController::upload` stores server-detected MIME from `UploadValidator` (finfo + getimagesize + allowlist), not client-supplied `getClientMimeType()`. Keep any sync-specific MIME concern scoped to `MediaController::sync()` with evidence. | `MediaController::upload:85-94,122` | Resolved/verification |
| L8 | **AuditLog `prune('all')` uses `truncate()`.** Resets auto-increment and bypasses model events; minor forensic nuance. | `AuditLogController::prune` | Low |
| L9 | **Search query without grouping.** `Formtuyendung`/`Contact` searches chain `where…orWhere` without a wrapping `where`, so combining with other filters could widen results (currently no other filters). | `SearchAdminController` | Low (latent) |
| L10 | **Category item counts only for 2 modules.** `items_count` is 0 for investments/recruitment/etc. | `CategoryController::index` | Low (UX) |

---

## 5. Ease-to-Maintain Assessment

### 5.1 Strengths

- Consistent folder layout (`Controllers/Admin`, `Requests/Admin`, `Services`).
- `HandlesBulkActions` and `AuthorizesDestructiveActions` traits reduce duplication for bulk ops.
- `BulkActionService` centralizes transactional bulk delete/status/category transfer with audit logging.
- `UploadValidator` and `HtmlSanitizerService` provide shared security utilities.
- FormRequests exist for most CRUD modules; validation is declarative.

### 5.2 Maintainability debt

| # | Debt | Evidence | Cost |
|---|---|---|---|
| M1 | **Copy-paste CRUD across ~20 controllers.** Each repeats index/store/edit/update/destroy/bulkDelete/bulkStatus with different PK names and authorization. A rule change (e.g., add audit logging to single delete) must be applied N times. Refactor incrementally with shared helpers and pilot tests; defer PK renaming and soft deletes to separate compatibility/privacy decisions. | `*Controller.php` | High |
| M2 | **Inconsistent authorization idioms.** Some controllers use traits, some FormRequest `authorize()`, some none. No single RBAC chokepoint. | multiple | High |
| M3 | **Mixed data access.** Eloquent and `DB::table` are interleaved within the same controller; primary keys vary (`id`, `category_id`, `congtrinhxaydung_id`, …). | multiple | Medium |
| M4 | **No service layer for CRUD.** Controllers contain transaction/business logic; harder to unit-test. | multiple | Medium |
| M5 | **No base admin controller / resource.** Common concerns (pagination, search, sorting) are re-implemented. | — | Medium |
| M6 | **Vietnamese + English mixed in code.** Variable names and messages mix languages; acceptable but reduces navigability for new devs. | multiple | Low |
| M7 | **Test coverage is broad but shallow.** 31 feature tests are mostly end-to-end/QA; limited unit tests for services; many controllers have no dedicated test. Regressions in untested paths are likely. | `tests/` | Medium |
| M8 | **Config drift.** Hardcoded `cpanellogin` prefix vs `.env` `ADMIN_PREFIX`; `.env` (local) differs from `.env.production`. | `routes/admin.php`, `.env*` | Medium |
| M9 | **Resolved in current candidate.** The dead `'svg'` match arm is already absent from `MediaController::sync()`; only the legacy `file_cv` blade cleanup remains historical. | `MediaController.php:182-191` | Resolved/verification |

**Recommendation (maintainability):** introduce an `AdminCrudController` base (or a trait) parameterized by model/PK/module name; move validation to FormRequests for the remaining controllers; standardize on one authorization chokepoint (policy per module or a single `AdminAuthorization` service); extract business logic into services; add a controller-level test matrix.

---

## 6. Security Assessment

Severity scale: **Critical / High / Medium / Low**. Evidence references are relative to `company59-cms/`.

### 6.1 Authentication & session

| ID | Finding | Severity | Evidence |
|---|---|---|---|
| SEC-A1 | **Test/seed accounts (conditional).** Handover docs reference `*_test` / `bulk_*` accounts; this environment's DB has only `admin`/`editor`. Treat as a deployment/account-hygiene risk, not proof of exposure. Additionally, `status=0` login restriction does not revoke existing sessions because `AdminAuth` only checks `Auth::check()`; active-session/remember-token revocation or per-request active-account enforcement is required. | High (if seeded) / Medium (revocation gap) | `AdminAuth.php:13-17`, `AuthController.php:48`, seeders/docs |
| SEC-A2 | **Legacy hash gate (verify closure).** Config defaults to `false` and controller uses `config('auth.legacy_hash_migration', false)`; remaining risk is operational enablement via env during a migration window and absence of a forced-reset sunset. | Medium | `config/auth.php:30`, `AuthController.php:68` |
| SEC-A3 | **No MFA.** Single password factor for an admin control plane handling PII. | Medium | — |
| SEC-A4 | **Session posture.** `SESSION_LIFETIME=120`, `same_site=lax`, `SESSION_ENCRYPT=false`, `SESSION_SECURE_COOKIE` only in prod. Acceptable but should be documented and enforced. | Low | `config/session.php`, `.env.production` |
| SEC-A5 | **Password policy.** Change-password requires 12 chars + complexity; `UserStoreRequest` requires 12 + complexity. Good. But no reset flow and no reuse/rotation policy. | Low | `AuthController::changePassword`, `UserStoreRequest` |
| SEC-A6 | **Login throttling.** 5 attempts/min/IP; no per-account lockout; potential distributed brute force. | Low | `RouteServiceProvider::configureRateLimiting` |

### 6.2 Authorization & RBAC

| ID | Finding | Severity | Evidence |
|---|---|---|---|
| SEC-B1 | **RBAC is partial, not absent.** `DataExchangeController` already blocks editors from export, but most content modules have no policy and `AuditLogController::export` remains ungated; editors can CRUD all content except where FormRequest `authorize()` exists. | High | `UserController`, `SettingController`, `DataExchangeController:20-23`, `AuditLogController::export` |
| SEC-B2 | **Single-delete not gated (confirmed).** `destroy()` methods do not call `authorizeDestructive()`; editors can delete individual records while bulk delete is blocked. | High | `CategoryController::destroy:187-200` |
| SEC-B3 | **Audit-log export open to editors.** `export` has no role check; editors can exfiltrate forensics/PII. | Medium-High | `AuditLogController::export` |
| SEC-B4 | **Settings arbitrary keys.** `SettingUpdateRequest` accepts `*` nullable; `SettingService` only special-cases two keys; arbitrary settings can be created/overwritten. | Medium | `SettingUpdateRequest`, `SettingService` |
| SEC-B5 | **HomepageSection arbitrary keys (cross-endpoint bypass).** Writes every submitted key to settings, allowing an editor to set `config_google_analytics` and bypass `SettingService`'s superadmin restriction, reaching the raw tracking-code sink. | High (chained) | `HomepageSectionController:20-48`, `SettingService:25-27` |
| SEC-B6 | **Tracking-code stored XSS.** `config_google_analytics` is rendered with `{!! !!}` on every public page. The demonstrated editor write path is `HomepageSectionController` (bypassing `SettingService`/`SettingPolicy`); the settings endpoint itself remains restricted to superadmin/admin and skips the key for non-superadmins. | High | `frontend/layouts/main.blade.php`, `SettingService`, `SettingPolicy`, `HomepageSectionController` |

### 6.3 Cross-site scripting (XSS)

| ID | Finding | Severity | Evidence |
|---|---|---|---|
| SEC-C1 | **Sanitizer must be described by path.** Normal rich-text path first calls HTMLPurifier with `company59_content` allowlist; regex fallback is only used when `clean()` helper is missing or throws, so fallback-only bypass claims are conditional and need execution evidence. The iframe sanitizer has a real hostname-boundary weakness (`maps.google.com.evil.invalid` matches the alternative), but current CSP `frame-src` can block the hostile frame and this is not by itself parent-page script execution. Use parsed exact hosts and tests for lookalike/entity-encoded URLs. | Medium-High (fallback/CSP-dependent) | `HtmlSanitizerService.php:10-32`, `config/purifier.php:33-40` |
| SEC-C2 | **`strip_tags` retains event attributes (qualified).** `<span onclick=…>` survives `strip_tags`, but output is then passed through `HtmlSanitizerService::clean()` (HTMLPurifier normal path), whose allowlist excludes `span`/event attributes; risk is conditional on Purifier being unavailable or failing open. | Low-Medium (fallback/conditional) | `hero.blade.php:26`, `footer` partial, `HtmlSanitizerService.php:10-23` |
| SEC-C3 | **CSP `unsafe-inline`.** Required by the tracking-code sink; CSP cannot protect against SEC-B6. | Medium (accepted debt) | `SecurityHeaders.php` |
| SEC-C4 | **Resolved in current candidate.** The dead `'svg'` match arm is already absent from `MediaController::sync()`; no action needed. | Low/Resolved | `MediaController.php:182-191` |

### 6.4 File upload & path traversal

| ID | Finding | Severity | Evidence |
|---|---|---|---|
| SEC-D1 | **Inconsistent traversal guards (confirmed).** Drive-letter rejection exists only in `downloadCv`; `destroy`, bulk callback, and ZIP lack it. | Medium | `FormtuyendungController` |
| SEC-D2 | **String matching vs containment, by entry point.** `FormtuyendungController` already constrains the legacy public fallback to `uploads|cv` with `realpath()` containment; `MediaController` delete paths still use weaker string guards. Ordinary PHP filesystem calls do not automatically URL-decode stored percent escapes, so encoded-traversal claims are conditional and require per-entry-point evidence (attacker control, OS interpretation, symlinks). Preserve the existing CV containment when proposing a shared helper; do not recommend blind/double decoding. | Medium | `FormtuyendungController:26,38-42`, `MediaController:235-238,268-271` |
| SEC-D3 | **SubpageBanner path guard is partial.** Rejects `..` and `javascript:` but allows `data:`, `//evil`, absolute URLs, drive letters, backslashes. | Low (img-src context) | `SubpageBannerController::update` |
| SEC-D4 | **Legacy CV fallback remains (guarded).** `downloadCv` still has a guarded legacy public fallback (`uploads|cv` + `realpath` containment); orphaned-file cleanup is partial. Verify migration status and retain containment in any shared helper. | Low | `FormtuyendungController:36-44` |
| SEC-D5 | **No AV scanning / macro ingress.** Career apply allows `doc/docx`; admin downloads them; macro risk is operational. | Low | `CareerApplyRequest` |
| SEC-D6 | **Upload pipeline is mostly solid (best-effort re-encode).** `finfo` + `getimagesize` + allowlist; extension derived from MIME. GD re-encode is attempted but its return value is ignored by `ImageUploadController` and `MediaController`, so normalization is not guaranteed. Keep as reference implementation with a hardening gap. | - (strength, qualified) | `UploadValidator`, `ImageUploadController:26`, `MediaController:89` |

### 6.5 Data protection & PII

| ID | Finding | Severity | Evidence |
|---|---|---|---|
| SEC-E1 | **CSV exports include PII** (contacts, candidates) with formula-injection guard; gated to superadmin/admin. Good, but audit-log export is open to editors (SEC-B3). | Medium | `DataExchangeController`, `AuditLogController::export` |
| SEC-E2 | **Resolved in current candidate.** `ContactService` maps `message`/`content` and `ip_address`, and the model fillable agrees. Remaining work is historical backfill verification and regression coverage. | Resolved/verification | `ContactService:15-23`, `Contact` model |
| SEC-E3 | **No CAPTCHA/honeypot** on public forms; rate-limited only. | Low-Medium | `CareerApplyRequest`, `ContactService` |
| SEC-E4 | **Media files served inline from webroot** (PDFs bypass `nosniff`/disposition hardening). | Low | `public/uploads` |

### 6.6 Infrastructure & configuration

| ID | Finding | Severity | Evidence |
|---|---|---|---|
| SEC-F1 | **HSTS scheme detection (low/verification).** Production `.env` sets `APP_URL=https://...`, so HSTS emits via the configured-URL branch. Trusted-proxy handling remains relevant for scheme correctness of generated URLs/redirects, but HSTS absence is not demonstrated. | Low (verification) | `SecurityHeaders.php:48-53`, `.env.production` |
| SEC-F2 | **API docs exposure (verify deployment).** Routes gate API docs/spec outside local/testing to superadmin; verify production config and access controls rather than assuming open exposure. | Low-Medium (verification) | `routes/web.php:59-76` |
| SEC-F3 | **APP_URL/APP_DEBUG local-only.** `.env` is gitignored; deploy must use `.env.production` values; add a deploy-verify gate. | Low-Medium (process) | `.env`, `.env.production` |
| SEC-F4 | **Remote CDN/GTM.** `script-src` allows GTM (remote code execution by design) but not unpkg; `docs.blade.php` references unpkg, implying a separate CSP compatibility issue. No SRI. | Low-Medium | `SecurityHeaders.php:36`, `docs.blade.php` |
| SEC-F5 | **SQLite in dev.** Production uses MySQL; schema/migration parity should be verified in CI. | Low | `.env` |

---

## 7. Risk Matrix (consolidated)

| Severity | Count | IDs |
|---|---|---|
| Critical | 0 | — |
| High | 6 | SEC-B1, SEC-B2, SEC-B6, SEC-C1, SEC-E2, SEC-A1 (if seeded) |
| Medium | 12 | SEC-A2, SEC-A3, SEC-B3, SEC-B4, SEC-B5, SEC-D1, SEC-D2, SEC-E1, SEC-F1, SEC-F2, L1, L2 |
| Low | 15+ | remaining |

No unauthenticated RCE is demonstrated. The worst items require an authenticated admin account, which loops back to test-account hygiene (SEC-A1) and RBAC (SEC-B1/B2).

---

## 8. Prioritized Remediation Plan

### P0 — before production (or explicit written acceptance)

1. **Establish immutable baseline.** Pin the reviewed source snapshot/diff; current HEAD plus substantial uncommitted changes makes findings ambiguous. *(process, ~0.5 day)*
2. **Account hygiene + revocation.** Disable/rotate seed accounts, scrub handover credentials, gate seeders to `local`/`testing`, and implement active-session/remember-token revocation or per-request active-account enforcement (do not equate login restriction with revoking existing access). *(~1-2 days)*
3. **Close editor → homepage settings → raw tracking code chain.** Allowlist homepage settings keys and enforce superadmin for tracking-code writes; this is a concrete cross-endpoint bypass of `SettingService`. *(~1 day)*
4. **Consistent destructive/PII authorization.** Add one shared authorization chokepoint for single delete, bulk delete, exports, and audit-log export; prune remains superadmin-only. *(~1-2 days)*
5. **Fail-closed sanitization verification.** Verify current HTMLPurifier normal path, document fallback behavior, and remove/secure fail-open fallback; fix `sanitizeIframe()` hostname boundary using parsed exact hosts and add lookalike/entity-encoded tests. *(~1-2 days)*
6. **Legacy hash sunset.** Keep config default `false`, define dated window, forced reset, then remove branch; verify under `config:cache`. *(~0.5-1 day)*
7. **Contact/career verification.** Backfill-check historical NULL rows, add contract/regression tests for contact storage and `application_id`. *(~0.5-1 day)*

### P1 — next sprint

8. **Path containment.** Unify guards across entry points while preserving the existing CV `realpath()` containment; strengthen weaker Media delete guards; avoid blind/double decoding. *(~1-2 days)*
9. **Role-by-endpoint negative tests.** Editor cannot delete, export PII, or write tracking-code keys. *(~1 day)*
10. **Validated settings schema.** Replace `'*' => 'nullable'` with an allowlisted schema; reject unknown keys. *(~1 day)*
11. **Batch operation authorization.** Add role gate to `BatchOperationController` (audit logging already exists in `SeoSlugService`/`LegacyMediaCleanerService`); verify regenerate/cleanup permissions. *(~0.5 day)*
12. **Production config verification.** Assert API docs/spec access, HSTS/header behavior, and proxy/scheme handling under production config. *(~0.5-1 day)*
13. **Maintainability pilot.** Prefer small shared authorization/validation/service helpers and explicit controller responsibilities over a metadata-heavy generic base CRUD controller; pilot two genuinely similar modules with regression tests. Defer PK renaming to a separate migration/compatibility effort. Soft deletes require explicit retention/privacy, relation, slug, restore/export/query, and physical-file decisions; do not add as a blanket trait. *(~2-4 days)*

### P2 — hardening backlog

CAPTCHA/honeypot + storage quotas on public forms; unify upload pipeline (finfo → allowlist → `getimagesize` → re-encode → server MIME); `attachment` disposition + server-level `nosniff` for PDFs; bulk-ZIP caps/unique temp names/scheduled cleanup; `min:12` + complexity + reset flow; self-host CDN assets + SRI; deploy-verify gate (`APP_DEBUG`, `APP_ENV`, no `*_test` users); trusted-proxy config for HSTS; remove dead SVG arm.

---

## 9. Verification & Test Gaps

- Suite is green (172 passed / 893 assertions), but coverage is broad/shallow. Recommended additions:
  - Authorization matrix tests: editor cannot delete single records, export audit logs, or change settings keys.
  - XSS regression dataset (15 payloads) against `HtmlSanitizerService::clean()` and the tracking-code render path.
  - Contact round-trip test asserting stored `message` + `ip_address`.
  - Path-traversal tests for `downloadCv`, `MediaController::destroy`, bulk delete, and bulk ZIP.
  - `config:cache` smoke test asserting legacy-hash gate is off.
  - Deploy-verify test asserting `APP_DEBUG=false`, `APP_ENV=production`, no `*_test` users.

---

## 10. Conclusion

The cPanel is **feasible and logically coherent** for the Company 59 CMS workload and is supported by a green, reasonably broad test suite. Its **security boundary is currently too soft** (RBAC, stored XSS, path traversal, audit-log tampering) and its **maintainability is eroding** under copy-paste CRUD. None of the findings require a rewrite; the P0 set is small and independently verifiable. Acceptance should be gated on P0 completion and the report corrections above, not on the current "complete" handoff language.

---

*Verification note: this audit re-ran the full suite (172 passed / 893 assertions), inspected all 33 admin controllers, routes, services, and the live SQLite database. No repository code was modified.*
