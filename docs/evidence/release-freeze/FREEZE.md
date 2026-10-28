# Release-candidate freeze — Company 59 CMS B-hardening

**Date:** 2026-10-28 (Asia/Ho_Chi_Minh)
**Branch:** `release/b-hardening-12.70.1`
**Candidate commit:** `7ec4322` (`7ec432278d6be668fd766995d36936d3bd160f35`)
**Tag:** `release-candidate-2026-10-28` (annotated)
**Previous baseline tag:** `baseline-2026-10-20`
**Status:** **frozen candidate, local verification only — NOT a release authorization.**

---

## 1. What this freeze means

This pins the exact tree produced by cards **B-01..B-18** so later verification
(browser QA, MySQL 8, CI, independent review) can be run against one immutable
revision instead of a moving working tree.

It does **not** mean the candidate is production-ready. CSP remains report-only,
operational controls remain disabled, and every gate in
[`../CURRENT-STATUS.md`](../../CURRENT-STATUS.md) still applies.

---

## 2. Environment used

| Item | Value |
|---|---|
| OS / shell | Windows, Git Bash |
| PHP | **8.2.12** (ZTS, XAMPP) |
| Laravel | **12.70.1** |
| Composer | 2.10.2 |
| Database | SQLite (`database/testing.sqlite` for tests) |
| MySQL 8 | **not available / NOT RUN** |
| Git | 2.53.0.windows.3 |

Evidence: [`environment.txt`](environment.txt).

---

## 3. Verification run on the frozen tree

| Check | Result | Evidence |
|---|---|---|
| Full PHPUnit suite | **PASS — 570 tests / 4,410 assertions**, exit 0 | [`full-suite.txt`](full-suite.txt) |
| PHP syntax lint (changed/added PHP) | **PASS — 353 files, 0 failures** | [`php-lint.txt`](php-lint.txt) |
| `php artisan config:cache` | PASS | [`cache-warm.txt`](cache-warm.txt) |
| `php artisan route:cache` | PASS | [`cache-warm.txt`](cache-warm.txt) |
| `php artisan view:cache` | PASS | [`cache-warm.txt`](cache-warm.txt) |
| `composer audit` | **PASS — 0 advisories, 0 abandoned** | [`composer-audit.json`](composer-audit.json) |
| `php artisan ops:check` | **PASS** — app/db/cache/queue/storage OK; provider controls disabled | [`deploy-verify-ops-check.txt`](deploy-verify-ops-check.txt) |
| `php artisan deploy:verify --full` | **FAIL (expected locally)** — `APP_ENV=local`, `APP_DEBUG=true`, log mailer, `SESSION_ENCRYPT=false`, empty `TRUSTED_PROXIES`, HTTP URL, report-only CSP, demo-content markers | [`deploy-verify-ops-check.txt`](deploy-verify-ops-check.txt) |

The `deploy:verify` failures are environment/owner gates, not code regressions.
The command is expected to pass only on a correctly provisioned staging/production
host with a real `.env.production`.

---

## 4. Commit contents and exclusions

| Item | Value |
|---|---|
| Files changed in candidate commit | **874** (53,973 insertions, 3,465 deletions) |
| Tracked files after commit | 3,000 |
| Branch/tree state after commit | clean (`git status --porcelain` empty) |

**Excluded from the commit** (verified with `git check-ignore` and a staged-path scan):

- `company59-cms/.env.production` — owner-managed, ignored, never read or copied.
- `company59-cms/.env` — ignored.
- `*.sqlite` runtime/test databases — ignored.
- `company59-cms/vendor/`, `node_modules/`, `composer.phar` — ignored.
- `storage/logs/`, framework cache/sessions/views, `bootstrap/cache/` — ignored.
- Backup keys (`storage/backup-keys/`, `*.key`) and archives (`*.zip`, `*.enc`) — ignored.

**Additional hygiene action:** removed
`docs/evidence/b10-b17-merge/diffs/b10_database__testing.sqlite.diff`
(1.4 MB binary SQLite diff; no evidentiary value and unnecessary fixture exposure)
before committing.

**Scans before commit:**

- `.env.example` and `.env.production.example` contain **placeholders only**
  (`APP_KEY`, `DB_PASSWORD`, `MAIL_PASSWORD`).
- Secret-pattern scan of changed/added text files: **0 live secrets**.
- Email scan of `docs/evidence`: only `company59.vn` and `company59.test`.
- Pre-existing tracked fixture `storage/migration/company59/test_migration.sqlite`
  was checked read-only: `oc_contact`, `oc_contact_enquiries`, `oc_formtuyendung`,
  `oc_user` all have **0 rows**.

---

## 5. Reproduce the verification

```bash
cd "D:/Web 59/company59-cms"
C:/xampp/php/php.exe artisan test --compact
C:/xampp/php/php.exe composer.phar audit --format=json
C:/xampp/php/php.exe artisan config:cache && C:/xampp/php/php.exe artisan route:cache && C:/xampp/php/php.exe artisan view:cache
C:/xampp/php/php.exe artisan config:clear && C:/xampp/php/php.exe artisan route:clear && C:/xampp/php/php.exe artisan view:clear
C:/xampp/php/php.exe artisan ops:check
C:/xampp/php/php.exe artisan deploy:verify --full
```

---

## 6. Rollback

| Scenario | Action |
|---|---|
| Revert only the freeze commit | `git revert 7ec4322` on a new branch |
| Return to the pre-hardening baseline | `git checkout baseline-2026-10-20` (or branch from it) |
| Keep the candidate but drop the tag | `git tag -d release-candidate-2026-10-28` |
| File-level recovery | Backups remain under `C:\Users\roman\AppData\Local\Temp\opencode\c59-*-apply-backup-*` |

Migrations added by the candidate (`2026_10_27_000002..000004`) are
**not** applied to any owner/production database by this freeze. A production
rollback must revert `composer.lock` and code together if the app is deployed.

---

## 7. Still NOT RUN (blocking release)

1. Browser QA and Lighthouse (desktop/320 px, CSP report-only review).
2. MySQL 8 suite, index behavior, B-06 dump/restore and B-11 runtime checks.
3. GitHub Actions (workflow has never executed).
4. DAST and load testing.
5. `deploy:verify --full --strict` on a real production-like environment.
6. Independent `c59-review` of commit `7ec4322`.
7. Real `.env.production` provisioning (key, mail, session encryption, proxies, queue).
8. PHP 8.3/8.4 runtime execution.
9. Offsite backup, key custody, alert delivery, WAF/CDN/SIEM/TLS/DB grants (OD-11/OD-21).
10. OD-08..OD-22 owner decisions, including OD-13 schema/data approval and OD-15 release authorization.

---

## 8. Post-browser-QA re-freeze (2026-10-28)

Browser QA ran after the first freeze and found six code defects. They were
fixed, covered by regression tests, and verified again:

| Fix | Test |
|---|---|
| Empty `img src` on the project modal and admin media thumb | Static view test |
| Nine icon-only project zoom buttons had no accessible name | B-14 accessibility test |
| Every `route()` leaked `?locale=` into internal links | 4 locale URL tests |
| Foreign-origin `<picture>` variants broke English news images | 2 image-delivery tests |
| Unmapped legacy OpenCart routes rendered the homepage with 200 | 2 redirect tests |
| Missing runtime banner upload produced a 404 background | 2 banner tests |

**Verification after fixes:**

- Full suite: **582 tests / 4,450 assertions**, exit 0.
- PHP lint: 14/14 changed files clean.
- Config, route and view caches warm; `composer audit` 0.
- Browser QA: core public/admin pages clean; **0 CSP violations** on 15 tested
  pages with `CSP_REPORT_ONLY=false` and a matching `APP_URL`.
- QA database was a migrated **copy**; it was deleted after the run. The owner
  database was not migrated or modified.

**Updated gates:** browser QA is now **PASS for tested pages**; 320 px,
screenshots, screen readers, Firefox/Safari, staging CSP and production-origin
checks remain **NOT RUN**. MySQL 8, GitHub Actions, DAST/load, independent review
and production deployment remain **NOT RUN**.

**Candidate revision:** code commit `1f866c0`; the annotated tag
`release-candidate-2026-10-28` points at the documentation commit that records
this re-freeze and this report. Sections 8-14 describe the successive re-freezes.

---

## 9. Database portability re-freeze (2026-10-28)

The MySQL-family gate ran on **MariaDB 10.4.32** (the only MySQL-compatible
engine on this host; MySQL 8 itself and Docker/WSL are unavailable).

**Results:**

- `migrate:fresh --seed --force`: **PASS**.
- Full suite on seeded MariaDB: **581 passed, 1 skipped, 0 failed / 4,438
  assertions**.
- Clean seeded SQLite: **582 passed / 4,445 assertions**.
- Default SQLite: **582 passed / 4,450 assertions**.
- `cms:data-integrity` on a fresh MariaDB seed: **0 errors, 0 flags**.

**Real fixes:** composite-key description saves (`where id is null`), encrypted
MFA secret width, CI MySQL bootstrap missing `--seed`/client tools, and five
test-portability assumptions. Details:
[`../mariadb-compat/REPORT.md`](../mariadb-compat/REPORT.md).

**Still NOT RUN:** MySQL 8.0 itself, GitHub Actions, MySQL/offsite backup restore,
production migration and PHP 8.3/8.4. The CI `test-mysql` job must be the
authoritative MySQL 8 evidence.

---

## 10. Independent-review re-freeze — URL safety (2026-10-28)

The independent review of `e126cbf` found a P0 stored-XSS class: editor-controlled
`href`/`src` values could emit `javascript:` URLs, and CSP is still report-only.
A second finding was a destructive MFA rollback.

**Fixed:**

- Added `safe_url()`, `safe_media_url()` and `safe_youtube_embed()`.
- Patched subsidiary websites, footer/social/webmail links, menu/hero links,
  project/news/investment galleries, capacity PDFs, banner backgrounds, logos,
  about images and the video embed.
- Added `https://` validation to social/website settings and subsidiary forms.
- Made the MFA widening migration's `down()` a no-op instead of truncating
  ciphertext back to `varchar(255)`.
- Added `UrlSafetyTest` (6 tests): helper payloads and rendered pages for
  subsidiary, footer, news gallery, capacity PDF, banner and video embed.

**Verification:**

- SQLite: **588 tests / 4,486 assertions**.
- MariaDB 10.4 seeded: **587 passed, 1 skipped, 0 failed / 4,474 assertions**.
- Browser recheck: 10 pages, 0 console errors, 0 `javascript:` URLs, 0 broken
  images, 0 empty-locale links.
- PHP lint: **431 files, 0 failures**; secret scan 0 matches over 2,428 files.

**Still NOT RUN:** MySQL 8.0, GitHub Actions, DAST/load, 320 px/screen readers,
offsite restore, production migration and PHP 8.3. CSP remains report-only.

---

## 11. Final review re-freeze (2026-10-28)

The independent reviewer re-reviewed `31eecbe` and returned **`approve-with-gates`**:
P0 URL XSS, P1 MFA rollback, settings links and tag/status mismatch were closed.
Three follow-ups were then fixed:

1. **Missing-image fallback** — `safe_image_url()` restores the local
   `file_exists()` fallback for main images/logos/PDFs; galleries keep their
   historical no-existence behavior so admin-created rows still render.
2. **Production SQL baseline** — `database/company59_production_clean.sql` had
   **254 `VARCHAR` columns without a length**, which MySQL 8/MariaDB reject.
   Added `VARCHAR(255)` to the length-less declarations; imported into MariaDB:
   **88 tables, 0 errors**, expected row counts. A guard test prevents regression.
3. **Backslash open-redirect** — `safe_url()`/`safe_media_url()` now reject
   backslashes and the `/\host` browser-normalisation bypass.

CI now also triggers on `release/**` branches; the MySQL job still has never run.

**Final local results:**

| Run | Result |
|---|---|
| SQLite | **589 passed / 4,493 assertions** |
| MariaDB 10.4 seeded | **588 passed, 1 skipped, 0 failed / 4,481 assertions** |
| PHP lint | **431 files, 0 failures** |
| Production SQL import | **88 tables, 0 errors** |
| Secret scan | 0 matches / 2,428 tracked source files |
| Browser recheck | 10 pages, 0 console errors, 0 `javascript:` URLs, 0 broken images |

**Not run:** MySQL 8.0, GitHub Actions, DAST/load, 320 px/screen readers,
offsite restore, production migration, PHP 8.3/8.4. CSP remains report-only.

---

## 12. CI re-freeze — GitHub Actions and MySQL 8 (2026-10-28)

The release branch and tag were pushed to `origin`. GitHub Actions run
**40629300216** completed **success** on commit `607d8ac`:

| Job | Result |
|---|---|
| Composer audit gate | PASS |
| PHP syntax (changed files) | PASS |
| Tests (SQLite, PHP 8.3) | **589 passed / 4,488 assertions** |
| Tests (MySQL 8.0, PHP 8.3) | **588 passed, 1 skipped, 0 failed / 4,481 assertions** |
| Static analysis (advisory) | PASS (placeholder) |

The MySQL skip is the SQLite-only scratch restore drill; MySQL uses the
`mysqldump` path (also exercised by the backup tests). This closes the
**MySQL 8**, **GitHub Actions** and **PHP 8.3 test-execution** gates.

CI surfaced and the candidate fixed three environment-only failures:
scheduler quote style, an empty `LEGACY_HASH_MIGRATION_UNTIL` under
`config:cache`, and a missing `storage:link`/`.htaccess` plus the SQLite fixture
in the MySQL job.

**Still NOT RUN:** DAST/load, 320 px/screenshots/screen readers, staging CSP
enforcement, MySQL/offsite restore drill, production migration, real
`.env.production`, provider WAF/SIEM/TLS/DB grants, and owner decisions.
CSP remains report-only.

Evidence: [`../ci/README.md`](../ci/README.md).

---

## 13. MySQL-family restore drill (2026-10-28)

B-06's missing MySQL restore proof was executed on a dedicated MariaDB scratch
database using an encrypted database backup of the seeded test database:

| Check | Result |
|---|---|
| Archive + SHA-256 sidecar | PASS |
| Encrypted envelope + HMAC | PASS |
| Extraction / path traversal | PASS |
| Manifest / checksums / file groups | PASS |
| No `.env` in archive | PASS |
| Database restore | **PASS — 92 tables** |
| Scratch DB isolation / cleanup | PASS |

RPO 24 h / RTO 8 h. The scratch database and the temporary key/archive were
deleted after the drill; the application database was not touched.

Evidence: [`../b06-restore-drill/README.md`](../b06-restore-drill/README.md).

**Still NOT RUN:** offsite provider upload, object lock, key custody/escrow and a
production-size restore window (**OD-11**).

---

## 14. Accessibility/SEO and 320 px re-freeze (2026-10-28)

**Lighthouse (desktop form factor, clean seeded DB):** **14/14 page families at
100/100/100** for Accessibility, Best Practices and SEO. Evidence:
[`../lighthouse/README.md`](../lighthouse/README.md).

**320 px (CDP device metrics, 320×900):** `/`, `/lien-he`, `/tin-tuc` and
`/cpanellogin/login` show **no horizontal overflow** (`scrollWidth` 305–320);
screenshots and raw metrics in
[`../browser-qa-2026-10-28/320/`](../browser-qa-2026-10-28/320/README.md).

Fixes in this pass:

- darker `--orange-text` token (4.5:1+), privacy link darkened;
- 44 px footer social touch targets;
- sequential heading levels in widgets, footer, news/project cards, gallery;
- correct 195×62 logo dimensions with `width:auto`;
- descriptive “Read more: {title}” link text;
- responsive news layout (inline `3fr 1fr` removed) and banner horizontal padding;
- admin-login meta description.

Full suite after the changes: **589 tests / 4,493 assertions**.

**Still NOT RUN:** real iOS/Android devices, screen-reader output, Firefox/
Safari, mobile Lighthouse scoring, staging CSP with production assets, DAST/load.

---

## 15. Local load/stability smoke (2026-10-28)

Five public pages (300 requests each, concurrency 10) and the news API (100
requests, concurrency 5) were exercised against the **single-worker** PHP
development server (the workers env var was ignored without `--no-reload`) and
SQLite.

| Result | Value |
|---|---|
| HTML requests | 1,500; **0 failed, 0 non-2xx, 0 5xx** |
| Throughput | 2.49–2.99 req/s (dev-server bound) |
| API | 52× 200, **48× 429** (expected `throttle:60,1`) |
| Errors / DB locks | none |

Evidence: [`../load/README.md`](../load/README.md).

**This is not a capacity test.** Staging load, soak, PHP-FPM/OPcache, MySQL 8,
CDN/WAF and authenticated/POST traffic remain **NOT RUN**.

---

## 16. HTTP security smoke / DAST-lite (2026-10-28)

Added `scripts/security-smoke.py` (dependency-free) and ran it against the local
candidate:

- **54 checks, 0 failures** — headers, CSP nonce rotation, admin/API auth
  boundaries, `.env`/log/traversal exposure, XSS escaping, SQL-error leakage,
  TRACE/PUT/DELETE/PATCH rejection, CSRF 419, cookie flags, `security.txt` and
  canonical-only sitemap.
- The forged-Host probe is a documented **local skip** because Laravel
  `TrustHosts` skips `local`/`testing`; staging must run
  `python scripts/security-smoke.py https://staging… --strict-host`.

Evidence: [`../security-smoke/README.md`](../security-smoke/README.md).

**Still NOT RUN:** authenticated admin CRUD/upload/MFA abuse, TLS/HSTS/WAF
probes, rate-limit soak and a full DAST/penetration test on staging.

---

## 17. Authenticated RBAC/DAST smoke (2026-10-28)

Added `scripts/authenticated-smoke.py` and ran it on a disposable copy of the
test database with temporary superadmin/editor accounts:

- **26 checks, 0 failures** — anonymous redirect; superadmin dashboard, users,
  contact PII, audit logs, settings and news edit; admin `noindex`; MFA hidden;
  editor allowed content edit; editor denied users/settings/audit/PII/contact
  and candidate routes (403); editor cannot disable a superadmin (403); editor
  cannot PUT the settings API (403); logout invalidates the session.
- Admin login throttle (5/min/IP) was observed during repeated runs; expected.

Combined HTTP security smoke: **80 checks, 0 failures**.
Evidence: [`../security-smoke/AUTHENTICATED.md`](../security-smoke/AUTHENTICATED.md).

**Still NOT RUN:** upload abuse, MFA enrol/verify/recovery, password-reset
session invalidation, destructive CRUD, business-logic abuse, TLS/WAF and a full
DAST/penetration test on staging.


---

## 18. Upload-abuse smoke and locale-redirect fix (2026-10-28)

Added `scripts/upload-smoke.py` and ran it on a disposable database:

- **9 checks, 0 failures** — `.php`, PHP-bytes-as-jpg, SVG script, GIF/PHP
  polyglot and public-CV PHP payloads rejected; valid PNG and PDF accepted;
  no executable artefacts in `public/uploads`; CVs stored outside the webroot.
- The probe found **locale-prefix accumulation** (`/vi/vi/...`) on public form
  redirects when no Referer was present. Fixed by replacing `StartSession` with
  `LocalizedStartSession`, which stores the public path as the previous URL.
  Regression tests cover contact/career validation redirects.
- Combined HTTP security smoke: **89 checks, 0 failures**.
- Full suite after the fix: **592 tests / 4,500 assertions**.

**Still NOT RUN:** near-limit uploads, PDF JavaScript/embedded files, live
ClamAV, concurrent uploads, staging upload paths, MFA/password-reset abuse.


---

## 19. Live password-reset / session revocation (2026-10-28)

Added `scripts/password-reset-smoke.py` and ran it with two independent
sessions on a disposable database:

- **8/8 core checks** — reset email delivered to the log, reset succeeds,
  original and "stolen" sessions are invalidated, old password rejected, new
  password accepted.
- Token reuse, non-enumeration and 60-minute expiry are covered by
  `PasswordResetSecurityTest` / `PasswordResetAndLegacySunsetTest` /
  `AuthSessionHardeningTest`: **19 tests / 96 assertions**.
- Combined security smoke is now **97 checks, 0 failures**.

**Still NOT RUN:** real SMTP/rendered mailbox links, concurrent resets,
MFA+reset interaction, staging/production mail transport.
