# B10-B17-MERGE-REPORT.md — B-10 (auth) + B-17 (ops readiness) merged onto the B-08 tree

**Cards:** B-10 and B-17 only (`PLAN-REVISED.md` §0.8, §5 B-10/B-17, §9 OD-12/OD-21).
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (code/tests, isolated copy)** — browser QA, MySQL, external
WAF/CDN, real alert delivery, DB grants, TLS/HSTS probes and production are **NOT RUN**.
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b10-b17-merge-20261027-175242`
**App root in copy:** `...\c59-b10-b17-merge-20261027-175242\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**. The real `.env.production` is absent
from the copy and was not read, printed, copied or modified (metadata unchanged:
2,890 bytes, last write 2026-10-22 09:24:20).
**Out of scope / not started:** B-11..B-16 and B-18. No production access, DB, mail
send, WAF/CDN change or deployment.

---

## 1. Result

| Item | Value |
|---|---|
| Base (B-08/B-05/B-09/B-12/B-04b/c/B-06 tree) | **442 passed / 2,944 assertions** (112.03 s) |
| After B-10 | **478 / 3,206**, exit 0 (+36 / +262 — exactly B-10's recorded delta) |
| After B-17 (final) | **490 / 3,268**, exit 0 (75.40 s; +12 / +62 — exactly B-17's recorded delta) |
| Total delta | **+48 tests / +324 assertions**, 0 failures, 0 errors |
| Focused B-10 | **36 / 244** |
| Focused B-17 | **12 / 62** |
| Focused regressions | B-08 **22 / 177**, B-05 **26 / 745**, B-09 **17 / 85**, B-12 **72 / 356** — all PASS |
| Files applied | **49** tracked source/docs files (25 added, 24 modified); plus B-10/B-17 reports and merge evidence |
| PHP lint | **389 files, 0 failures** |
| Blade compile | **PASS** (`view:cache`, then `view:clear`) |
| `ops:check` | **PASS**, exit 0, five runtime checks `OK` |
| `/health` HTTP | **200** all checks `ok`; controlled DB failure **503**, no detail leaked |
| Secret/PII scan | **PASS** — 0 source secrets, 0 artifact secrets, 0 artifact PII, production env absent |
| Composer | unchanged (`composer.json` / `composer.lock` hashes identical to base) |

B-10 MFA remains **disabled by default** (`MFA_ENABLED=false`); OD-12 is still open.
B-17 controls remain **disabled/placeholders** (`OPS_*`); OD-21 is still open.

---

## 2. Inputs and merge method

- **Base:** `D:\Web 59`, copied with
  `robocopy "D:\Web 59" "<workspace>" /E /XD ".git" "storage\logs" /XF ".env.production"`
  → exit **1** (files copied, ≤ 7). The copy has no `.env.production` (`Test-Path` false).
- **B-10 source:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b10-20261027-170159`
  (report baseline **429 / 2,782**, matching the B-09 tree; its manifest/routes
  contain no B-08 slug work).
- **B-17 source:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b17-20261027-164458`
  (report baseline **414 / 2,703**, built on the B-12 merge tree).
- **Reports:** `B10-REPORT.md`, `B17-REPORT.md` copied to the workspace root;
  `docs/evidence/b10` and `docs/evidence/b17` copied under `docs/evidence/`.
- **Manifests:** B-10's 40-path SHA-256 manifest and B-17's 12-path manifest were
  verified file by file.

**Why a blind copy was unsafe.** B-10 was built on B-09 **without B-08**; B-17 was
built on the B-12 merge copy **without B-08/B-09**. Copying either
`RouteServiceProvider` or `.env*` template wholesale would have deleted the B-08
`public-detail` limiter and `PUBLIC_DETAIL_RATE_LIMIT`, and B-17 would also have
deleted the B-09 cache/counter block. The merge therefore used the B-10/B-17
manifests, copied only files whose diff against the current tree was purely
additive, and manually reconciled the overlap files below.

Method:

1. Baseline full suite on the untouched copy: **442 / 2,944**, exit 0.
2. Applied B-10 first: 19 added files copied; all 21 modified paths applied
   (20 copied after diff verification, `RouteServiceProvider` and
   `.env.production.example` merged by hand, `database/testing.sqlite` migrated
   with `php artisan migrate`).
3. Ran B-10 focused (36/244) and the full suite (**478 / 3,206**) before starting B-17.
4. Applied B-17 second: 6 added files copied; `BackupAlerter` and both docs
   copied after diff verification; `RouteServiceProvider` and both `.env`
   templates merged by hand.
5. Ran B-17 focused (12/62), all focused regressions, and the final full suite
   (**490 / 3,268**).

No Composer package or system package was added. No migration was run against an
owner/production database; only the copy's `database/testing.sqlite` was migrated.

---

## 3. Overlap merge notes

1. **`company59-cms/app/Providers/RouteServiceProvider.php`**
   - Kept B-08 `RateLimiter::for('public-detail', …)` and its
     `PUBLIC_DETAIL_RATE_LIMIT` config.
   - Added B-10 `RateLimiter::for('mfa-challenge', …)` (5/min per pending
     account + IP).
   - Kept B-12 `RateLimiter::for('media-upload', …)`.
   - Added B-17 `GET /health` and `GET /health/live` **outside** the `web` group
     (no session/alias/redirect middleware), so a DB/cache outage returns 503,
     not a 500. The `HealthController` import was added.
   - Route inventory confirms `projects.show`/`news.show` still use `{slug}` +
     `throttle:public-detail`, and `health`/`health.live` have empty middleware.

2. **`company59-cms/app/Http/Kernel.php`**
   - B-10 `AuthenticateSession` inserted immediately after `StartSession`, before
     `ShareErrorsFromSession`.
   - B-10 aliases `mfa` (`RequireMfa`) and `password.change`
     (`ForcePasswordChange`) added.
   - B-09 `public.cache.flush` (`FlushPublicCacheOnWrite`) retained; B-08 uses
     the named `throttle:public-detail` limiter and needs no alias.

3. **`company59-cms/routes/admin.php`**
   - B-10 MFA challenge/setup/recovery/disable routes and user lifecycle routes
     (`users.edit/update/status/force-password-reset/logout-all/reset-mfa`) added.
   - B-05/B-09/B-12 protected group retained; the chain is now
     `admin.auth → mfa → password.change → admin.ability → admin.destructive → public.cache.flush`.
     Authorization still runs after authentication/MFA and before the controller;
     cache flushing stays last.
   - `users.manage` remains the ability for lifecycle actions; the B-05 matrix
     and `AdminRouteInventoryTest` pass (26 tests / 745 assertions).

4. **`company59-cms/routes/api.php`**
   - B-10 `mfa` and `password.change` added to the API-admin group.
   - B-05 `admin.ability`/`admin.destructive` and B-09 `public.cache.flush`
     retained.

5. **`company59-cms/.env.production.example`**
   - Preserved B-04b CSP, B-06 backup, B-09 cache/counters, B-08 detail limit and
     B-12 AV/rate blocks.
   - Added B-10 `BCRYPT_ROUNDS=12`, `MFA_ENABLED=false`, `MFA_ISSUER`.
   - Added B-17 `OPS_*` block (all disabled/empty/placeholders).
   - **MFA remains false by default**; no secret value was added.

6. **`company59-cms/.env.example`**
   - Preserved B-06 backup, B-09 cache/counters and B-08 detail limit.
   - Added B-17 `OPS_*` block. B-10 only modified the production template, so no
     MFA block was invented here; `config/mfa.php` defaults to false.

7. **`company59-cms/app/Services/Backup/BackupAlerter.php`**
   - B-17 transport via `OperationsAlertHook`; B-06 semantics preserved:
     `event=backup.failed`, `stage`, bounded `error`, allowlisted `context`,
     never throws.
   - Delivery precedence preserved: `OPS_ALERT_WEBHOOK_URL` (when enabled) →
     `BACKUP_ALERT_WEBHOOK_URL` (B-06 fallback) → log-only.
   - B-06 backup tests and B-17 operations tests both pass.

8. **`docs/deployment/production-runbook.md` and `backup-restore.md`**
   - B-17 §9 operational-readiness sections and the backup-alert precedence text
     added; B-06/B-12 content retained. Verified by unified diff: only B-17 hunks.

9. **`company59-cms/app/Support/helpers.php`, `app/Providers/AppServiceProvider.php`,
   `routes/web.php`, `config/slugs.php`**
   - **Byte-identical to the base.** B-08 `detail_url()`, slug generation and
     301/slug routes, and B-09 public-cache events are untouched.

10. **`company59-cms/database/testing.sqlite`**
    - Migrated in the copy only. It now carries the six B-10 columns
      (`mfa_secret`, `mfa_enabled_at`, `mfa_recovery_codes`, `mfa_last_used_step`,
      `must_change_password`, `session_version`) and both 2026-10-27 migrations:
      `2026_10_27_000002_add_auth_hardening_to_user_table` and the B-08
      `2026_10_27_000002_add_slug_to_content_tables`. The duplicate timestamp is
      legal; they touch different tables.
    - `database/b03-clean-template.sqlite` is regenerated by the test helper from
      `testing.sqlite`; it is a generated fixture (git-ignored), not a merge source.

11. **B-10 controllers/views/models/policies**
    - Copied from the verified B-10 source. B-05 authorization (`UserPolicy`,
      `AdminPermissions`, ability matrix) is preserved; B-10 adds lifecycle
      guards and audit rows but does not weaken the B-05 matrix.

12. **`company59-cms/tests/TestCase.php`**
    - B-10 `actingAs()` clears only the password-hash/session-version markers.
      No B-08/B-09/B-12 test fixture behavior was changed; all those suites pass.

---

## 4. Files changed

Full SHA-256 manifest with base/merged hashes:
`docs/evidence/b10-b17-merge/merge-manifest.txt` (**49** entries: 24 modified,
25 added).

- **B-10 (40 manifest paths / 39 source-doc paths):** 19 added (MFA controller, three
  middleware, UserUpdateRequest, Mfa/Totp services, AuthSession, `config/mfa.php`,
  auth-hardening migration, three MFA views, user edit view, five test files);
  21 modified (four admin controllers, Kernel, UserStoreRequest, User, UserPolicy,
  RouteServiceProvider, AuditLogService, AdminPermissions, hashing, phpunit,
  three views, admin/api routes, TestCase, production env template, testing DB).
- **B-17 (12 paths):** 6 added (`OperationsCheckCommand`, `HealthController`,
  `HealthChecker`, `OperationsAlertHook`, `config/operations.php`,
  `OperationsReadinessTest`); 6 modified (both env templates,
  RouteServiceProvider, BackupAlerter, runbook, backup-restore).
- **Overlap:** 2 source paths (`.env.production.example`,
  `app/Providers/RouteServiceProvider.php`) + generated `testing.sqlite`.
- **Also copied:** `B10-REPORT.md`, `B17-REPORT.md`, `docs/evidence/b10`,
  `docs/evidence/b17`, and this report's evidence under
  `docs/evidence/b10-b17-merge`.

No `.env` value, credential or PII was copied into the report or evidence.

---

## 5. Commands and results (PASS / FAIL / NOT RUN are literal)

| # | Command | Result | Evidence |
|---|---|---|---|
| 1 | `robocopy "D:\Web 59" "<workspace>" /E /XD .git storage\logs /XF .env.production` | **PASS** — exit 1 (≤ 7); production env absent | this report |
| 2 | Baseline `php artisan test --compact` | **PASS** — 442 / 2,944, exit 0 (112.03 s) | `baseline-tests.txt` |
| 3 | B-10 focused (5 files) | **PASS** — 36 / 244 | `focused-b10.txt` |
| 4 | Full suite after B-10 | **PASS** — 478 / 3,206, exit 0 (73.50 s) | `b10-tests.txt` |
| 5 | B-17 focused | **PASS** — 12 / 62 | `focused-b17.txt` |
| 6 | Final full suite | **PASS** — **490 / 3,268**, exit 0 (75.40 s) | `final-tests.txt` |
| 7 | B-08 regressions (`SlugLookupAndCanonicalRedirectTest`, `NewsAndSlugResolutionTest`) | **PASS** — 22 / 177 | `focused-b08.txt` |
| 8 | B-05 regressions (`AuthorizationMatrixTest`, `AdminRouteInventoryTest`, `AdminNavigationVisibilityTest`) | **PASS** — 26 / 745 | `focused-b05.txt` |
| 9 | B-09 regressions (`PublicQueryBoundsAndCachingTest`, `CacheAndLocalizationTest`) | **PASS** — 17 / 85 | `focused-b09.txt` |
| 10 | B-12 regressions (media/PDF/AV/assets/CSP/webroot) | **PASS** — 72 / 356 | `focused-b12.txt` |
| 11 | `php -l` on all `app/config/routes/tests/database` PHP | **PASS** — 389 files, 0 failures | `php-lint.txt` |
| 12 | `php artisan view:cache` → `view:clear` | **PASS** | `blade-compile.txt` |
| 13 | `php artisan deploy:verify --full` | **FAIL (expected for this local env)** — existing APP_DEBUG/APP_ENV/mail/session/proxy/HTTPS/demo-content failures; 3 warnings; **no B-10/B-17-specific failure**. Real `.env.production` untouched. | `deploy-verify.txt` |
| 14 | `php artisan ops:check` | **PASS** — exit 0, five checks `OK`, controls disabled | `ops-check.txt` |
| 15 | `php artisan ops:check --json` | **PASS** — exit 0, valid JSON | `ops-check-json.txt` |
| 16 | HTTP `GET /health` (isolated `artisan serve`, 127.0.0.1:8099) | **PASS** — **200**, all five checks `ok` | `health-http-200.txt` |
| 17 | HTTP `GET /health` with unreachable MySQL (127.0.0.1:3399) | **PASS** — **503**, `database: failed`, no error detail/DSN | `health-http-503.txt` |
| 18 | `php artisan config:cache` → `ops:check` → `config:clear` | **PASS** — exits 0; health paths cache cleanly | `config-cache.txt` |
| 19 | `php artisan route:list --json` | **PASS** — 229 routes / 215 named / 0 duplicate names; `projects.show` = `{slug}` + `public-detail`; `health`/`health.live` ungrouped | `route-inventory.json` |
| 20 | `php artisan schedule:list` | **PASS** — backup/cleanup schedule unchanged (01:30 DB, 02:30 Sunday full) | `schedule-list.txt` |
| 21 | Tested SQLite schema | **PASS** — auth columns present; both 2026-10-27 migrations recorded; B-08 slug migration retained | `testing-db-schema.txt` |
| 21b | `php artisan migrate` on a fresh scratch SQLite | **PASS** — exit 0; both `2026_10_27_000002` migrations apply in filename order; auth columns present | `migrate-fresh-scratch.txt` |
| 22 | Secret/PII scan of changed source, docs, reports and evidence | **PASS** — 0 secrets, 0 artifact secrets, 0 artifact PII; production env absent | `secret-scan.txt` |
| 23 | Composer / owner integrity | **PASS** — `composer.json`/`composer.lock` identical; real `.env.production` metadata unchanged and absent from copy | `owner-checkout-and-composer.txt` |
| 24 | Browser QA | **NOT RUN** — no connected browser; new B-10 users/MFA views still need a real desktop + 320 px pass | — |
| 25 | MySQL suite | **NOT RUN** — no MySQL listener on this host (same as B-05/B-09/B-12) | — |
| 26 | Production DB migration | **NOT RUN** — owner-managed; apply `2026_10_27_000002_add_auth_hardening_to_user_table` after a verified backup | — |
| 27 | Real WAF/CDN, alert receiver, log shipping, TLS/HSTS, DB grants | **NOT RUN** — OD-21 open; no provider/production access | — |
| 28 | Real `.env.production`, mail send, deployment | **NOT RUN** — forbidden by the card; owner-managed | — |

`deploy:verify --full` failing is not a merge regression: it is the same local
configuration gate reported by B-05/B-09/B-10/B-12/B-17 (debug/local env, log
mailer, plaintext session, empty proxies, HTTP URL, demo content). `ops:check`
complements it with runtime probes and passes.

---

## 6. Behavior reconciled during the merge

1. **B-08 must survive B-10/B-17.** Both source trees predate B-08. Their
   `RouteServiceProvider` deletes `public-detail`; their `.env` templates delete
   the B-08 detail-limit block. Merged: all three limiters (`public-detail`,
   `mfa-challenge`, `media-upload`) coexist, and the B-08 env block is retained.
2. **B-09 must survive B-17.** B-17's env template replaces the B-09 cache block.
   Merged: B-09 cache/counter variables and B-08 detail limit are followed by the
   B-17 `OPS_*` block; nothing was dropped.
3. **B-05 authorization order.** The B-10 `mfa`/`password.change` middleware is
   inserted **before** `admin.ability`/`admin.destructive`; the existing B-05
   matrix remains the authorization gate, and all 26 B-05 regression tests pass.
4. **B-12 assets/upload.** `helpers.php`, `AssetVersion`, media-download route,
   upload scanning and `media-upload` limiter are unchanged; 72 B-12 tests pass.
5. **B-17 health probes.** Registered outside `web`; a DB outage produces a real
   503 (verified over HTTP), not a 500 from session/alias middleware.
6. **B-06 backup alerts.** B-06's direct webhook is now delivered through the
   shared operations hook, with the B-06 URL retained as fallback; both B-06 and
   B-17 alert tests pass.
7. **Duplicate migration timestamp.** B-08 and B-10 both use
   `2026_10_27_000002_*`; they touch different tables and both were applied on a
   clean test DB. Ordering is deterministic by filename.
8. **MFA default.** `MFA_ENABLED=false` in `config/mfa.php`, `phpunit.xml` and
   `.env.production.example`; no mandatory-for-admins policy was enabled (OD-12).
9. **Ops default.** Every `OPS_*` control is disabled/empty; `ops:check` reports
   `not configured`/`disabled` and exits 0.

No behavior had to be weakened or removed to resolve an overlap.

---

## 7. Rollback

No production data was moved. The schema change is additive and reversible.

1. **Code:** restore the 24 modified paths from `D:\Web 59` using the base hashes
   in `merge-manifest.txt`; delete the 25 added paths; remove the B-10/B-17
   reports and `docs/evidence/b10*`/`b17*` if a clean tree is required.
2. **Test DB:** restore `database/testing.sqlite` from the base tree, or run
   `php artisan migrate` on the copy's fixture. Do not roll back an owner DB
   without a verified backup.
3. **Schema (only if applied to a real DB):** after a backup, inspect
   `php artisan migrate:status` batches before rolling back. On the copy's test DB
   the B-10 auth-hardening migration is its own batch, so
   `migrate:rollback --step=1` removes only it. On a **fresh** install both
   `2026_10_27_000002_*` migrations share a batch, so a step rollback would also
   remove the B-08 slug columns — roll back the auth migration deliberately and
   never roll back the slug migration without a backup. B-10 tested `down()` on
   scratch SQLite.
4. **MFA fast rollback:** set `MFA_ENABLED=false`; routes 404 and the columns stay
   inert. Do not enable it in production until `APP_KEY` is valid and
   `SESSION_ENCRYPT=true`.
5. **Ops fast rollback:** set `OPS_ALERTS_ENABLED=false`, clear
   `OPS_ALERT_WEBHOOK_URL`, leave `BACKUP_ALERT_WEBHOOK_URL` for B-06 fallback;
   `OPS_LOG_SHIPPING_ENABLED=false`; do not run `audit:prune`.
6. Clear `config:clear` / `view:clear` after any rollback.

---

## 8. Residuals and next card

- **Browser QA NOT RUN** for the B-10 users/MFA/change-password views; required
  before G5-B. B-17 is JSON-only.
- **MySQL suite NOT RUN** (whole B programme).
- **OD-12 pending:** mandatory MFA for admins, IP/VPN allowlist, recovery-code
  custody and WebAuthn. Current default remains optional and disabled.
- **OD-21 pending:** WAF/CDN provider, alert receiver, log shipping/SIEM, DB
  least-privilege accounts, TLS/HSTS preload and incident contacts. The code and
  runbook are ready; external controls are **NOT RUN**.
- **Production migration pending:** apply the auth-hardening migration after a
  verified backup. No production DB was touched.
- **`deploy:verify` gate:** still fails for pre-existing local/production config
  reasons (APP_KEY/session/debug/mail/proxies/HTTPS/demo content); owner window
  required.
- **AdminAuth testing bypass:** pre-existing; production enforces status, and
  B-10 adds `session_version` revocation.
- `database/b03-clean-template.sqlite` is a generated test fixture and will be
  rebuilt from `testing.sqlite` on the next suite run.

**Next card:** **B-14** (auth UX/OD-12 follow-on) or **B-11**/**B-13** after their
owner decisions; **B-07** remains the highest-risk framework/PHP upgrade. B-18
owns log shipping/SIEM. Do not start B-11..B-16/B-18 from this merge card.

---

## 9. Evidence index

`docs/evidence/b10-b17-merge/`:

- `baseline-tests.txt`, `b10-tests.txt`, `final-tests.txt`
- `focused-b10.txt`, `focused-b17.txt`, `focused-b08.txt`, `focused-b05.txt`,
  `focused-b09.txt`, `focused-b12.txt`
- `php-lint.txt`, `blade-compile.txt`
- `deploy-verify.txt`, `ops-check.txt`, `ops-check-json.txt`
- `health-http-200.txt`, `health-http-503.txt`
- `config-cache.txt`, `route-list-health.txt`, `route-inventory.json`,
  `schedule-list.txt`
- `testing-db-schema.txt`, `migrate-fresh-scratch.txt`, `merge-manifest.txt`,
  `secret-scan.txt`, `owner-checkout-and-composer.txt`
- `diffs/` — unified diffs used to classify every overlap
- `tools/secret-scan.ps1`

Source evidence retained at `docs/evidence/b10/` and `docs/evidence/b17/`.

**Verification statement:** every PASS/FAIL above corresponds to a command
executed in the isolated copy; raw output is in the evidence folder. Browser QA,
MySQL, external providers, production DB/mail/deploy and real `.env.production`
are explicitly **NOT RUN** with reasons. `D:\Web 59` and the real
`.env.production` were not written to or read during this run.
