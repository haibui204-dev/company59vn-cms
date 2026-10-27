# BASELINE-B.md — Company59 CMS baseline and evidence pack (B0 / B-01)

**Task:** B0 (freeze, pin, baseline) + B-01 (evidence, CI and audit gate)
**Author:** implementation slice run by an OpenCode subagent for `c59-lead`
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** baseline captured; B-01 gate and CI definitions added; critical advisory still open by design (B-07)
**Plan:** `PLAN-REVISED.md` §5 (B0, B-01), §7.3, §9; audit `OPENCODE-CMS-AUDIT.md` P0-1 and go-live gate

> No production system, production database, mail send, deployment or owner
> checkout was touched during evidence capture. The owner checkout `D:\Web 59` was
> read only while the commands below ran in the isolated copy recorded in §1. The
> B-01 files were applied to `D:\Web 59` after verification; see `B01-REPORT.md`
> and the backup path recorded there.

---

## 1. Workspace and provenance

| Item | Value |
|---|---|
| Owner checkout (read-only) | `D:\Web 59` (repo root), app `D:\Web 59\company59-cms` |
| Isolated copy | `C:\Users\roman\AppData\Local\Temp\opencode\c59-b01-20261027-100735` |
| Copy command | `robocopy "D:\Web 59" "<copy>" /E /XD ".git" "storage\logs" /XF ".env.production"` |
| Robocopy exit | `1` (success: files copied; `<= 7` accepted) |
| Pinned commit | `a52f3e31d3fce628597e3f96e701a364785a9de4` |
| PIN source | read read-only from `D:\Web 59\.git\refs\heads\main` and `.git/HEAD` (`ref: refs/heads/main`) |
| `git rev-parse HEAD^{tree}` | **NOT RUN** — no `git` binary on this host (`git`/`where git` absent) |
| `git status --short` | **NOT RUN** — same reason. Owner dirt (`AGENTS.md`, `docs/agents/`) was copied as part of the working tree and is not committed anywhere. |
| `composer.lock` SHA-256 | `1D05DA15985F033764888585E484A2E012AAC277D89C520A2996542D1CB81F5A` |
| Branch | `main` (from `.git/HEAD`) |
| Audited-SHA caveat | `a52f3e3` is the current local baseline, **not** a proven audited revision (plan §0.6, NV-6). |

### 1.1 App metadata at the pin

`company59-cms/composer.json` (`require`):

- `php ^8.1`
- `laravel/framework ^10.0`
- `laravel/sanctum ^3.2`, `laravel/tinker ^2.8`, `guzzlehttp/guzzle ^7.2`, `mews/purifier ^3.4`
- `config.audit.block = false` — unchanged by B-01

`company59-cms/phpunit.xml`:

- testsuites `Feature` and `Unit`
- `APP_ENV=testing`, `BCRYPT_ROUNDS=4`, `CACHE_DRIVER=array`, `SESSION_DRIVER=array`
- `QUEUE_CONNECTION=sync`
- `DB_CONNECTION=sqlite`, `DB_DATABASE=database/testing.sqlite`

Test files: 45 `*Test.php` files, 215 static `public function test_` methods
(data providers explain the higher runtime total).

### 1.2 Environment file handling

- The real `company59-cms/.env.production` was **not copied**. The owner
  `.env` was copied as part of the tree copy; it was never opened for
  inspection or printed. Its values were read once in memory only to prove that
  none leaked into generated artifacts (§9). No value is reproduced in this
  document or any artifact.
- A **synthetic, non-secret** `company59-cms/.env.production` exists only in the
  isolated copy, to exercise `deploy:verify` and the env-template test. Variable
  names present: `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL`,
  `LEGACY_HASH_MIGRATION`, `LEGACY_HASH_MIGRATION_UNTIL`, `DB_CONNECTION`,
  `DB_DATABASE`, `DB_PREFIX`, `SESSION_DRIVER`, `CACHE_DRIVER`,
  `QUEUE_CONNECTION`, `LOG_CHANNEL`. The `APP_KEY` is deliberately invalid
  (not `base64:`) to reproduce the known readiness failure. Values are not
  reproduced here.
- `.env.production` is gitignored (`D:\Web 59\.gitignore`) and verified absent
  from `.git/index`; it is not part of any change set produced by B-01.

---

## 2. Environment baseline

| Check | Command | Result |
|---|---|---|
| PHP | `C:\xampp\php\php.exe -v` | **PASS** — PHP 8.2.12 (cli) (ZTS Visual C++ 2019 x64) |
| Composer | `C:\xampp\php\php.exe composer.phar --version` (in app dir) | **PASS** — Composer 2.10.2 2026-07-01 |
| Framework | `C:\xampp\php\php.exe artisan --version` (in app dir) | **PASS** — Laravel Framework 10.50.2 |

Raw output: `docs/evidence/raw/php-version.txt`,
`composer-version.txt`, `laravel-version.txt`.

PHP 8.2 security support ends 2026-12-31 (audit P0-1); the runtime is EOL for
security fixes after that date and is owned by B-07/OD-08.

---

## 3. Commands and results

All commands ran from `C:\Users\roman\AppData\Local\Temp\opencode\c59-b01-20261027-100735\company59-cms`
unless stated otherwise.

### 3.1 Test suite

**3.1.1 With the synthetic production env present (baseline gate)**

```
C:\xampp\php\php.exe artisan test --compact
```

| Metric | Value |
|---|---|
| Result | **PASS** (exit 0) |
| Tests | **267 passed** |
| Assertions | **1,136** |
| Duration | 23.13 s (final verification run; earlier runs 30.44 s and 50.64 s) |

Matches the audit's claimed 267 / 1,136. Raw output:
`docs/evidence/raw/artisan-test-baseline.txt`.

**3.1.2 Without `.env.production` (isolation artefact, recorded not fixed)**

```
Move-Item .env.production <outside the app>
C:\xampp\php\php.exe artisan test --compact
Move-Item <back> .env.production
```

| Metric | Value |
|---|---|
| Result | **FAIL** (exit 2) |
| Tests | **1 failed, 266 passed** |
| Assertions | **1,132** |
| Failing test | `Tests\Feature\ConfigCacheSmokeTest::test_production_env_template_disables_debug_and_legacy_migration` |
| Cause | `file_get_contents(base_path('.env.production'))` — file is gitignored and absent |
| Raw output | `docs/evidence/raw/artisan-test-without-production-env.txt` |

**Pre-existing CI defect (not introduced by B-01).** `.env.production` is not in
`.git/index` and the baseline `.github/workflows/ci.yml` never creates it.
Therefore the existing `test` job is red at this SHA regardless of B-01. This is
a test-hermeticity/evidence defect; the fix belongs with production-env
provisioning (B-02/OD-09) or a dedicated test change — B-01 does not edit tests.

### 3.2 Composer audit

```
C:\xampp\php\php.exe composer.phar audit --format=json
```

| Metric | Value |
|---|---|
| Exit | `1` (advisories found) |
| Records | **5** |
| Unique advisory IDs | **5** |
| Distinct vulnerability groups (GHSA) | **4** |
| Raw distinct title strings | 5 (the two CRLF records differ only in source/title wording) |
| Raw output | `docs/evidence/raw/composer-audit-baseline.json` |
| CI parity (`--locked`) | **PASS** — same 5 advisory IDs (`docs/evidence/raw/composer-audit-locked.json`) |

| Advisory ID | Severity | CVE | Fixed in | Title |
|---|---|---|---|---|
| `PKSA-b41t-wbzk-9q51` | **critical** | CVE-2026-114509 | 12.68.0+ / 13.29.0+ | Laravel TokenGuard authentication bypass through non-string API credentials |
| `PKSA-3r5d-mb8f-1qw9` | **high** | — | 12.60.0+ / 13.10.0+ | Laravel Framework: CRLF injection in default email rule |
| `PKSA-mdq4-51ck-6kdq` | **unknown** (`null` in composer output) | CVE-2026-48019 | 12.60.0+ / 13.10.0+ | Laravel CRLF injection in default email rule (duplicate source for the same GHSA) |
| `PKSA-m5cs-t1y6-qpcs` | medium | — | 12.61.1+ / 13.12.0+ | Laravel Framework: Temporary Signed URL Path Confusion |
| `PKSA-d5tc-s1qs-h781` | low | CVE-2026-102279 | 12.69.0+ / 13.30.0+ | Laravel: XSS in Debug Page Information |

Overall remediation target: **Laravel 12.69+ or 13.30+** (per plan B-07).

**Count clarification for review:** the expected "5 records / 4 distinct titles"
is confirmed as **5 records → 4 GHSA vulnerability groups**. The raw title
strings are 5 because GitHub and FriendsOfPHP publish the CRLF advisory with
slightly different wording. The gate reports `titles` and `groups` separately so
this is never silently rounded.

### 3.3 Production readiness

```
C:\xampp\php\php.exe artisan deploy:verify --env=production
```

(loads the synthetic, non-secret `.env.production`; values not printed)

| Check | Result |
|---|---|
| Application Encryption Key (APP_KEY) | **FAIL** — "Missing or invalid APP_KEY" |
| Application URL (APP_URL) | PASS |
| Database Connection | PASS (sqlite) |
| Required Schema Tables (12) | PASS |
| Writable Directories | PASS |
| Private CV Storage Isolation | PASS |
| OpenAPI 3.0 Specification | PASS |
| Security Headers Middleware | PASS |
| Debug Mode Disabled (APP_DEBUG=false) | PASS |
| Environment is production (APP_ENV=production) | PASS |
| No Active Test/Fixture Accounts | PASS |
| No Legacy MD5/SHA1 Password Hashes | PASS |
| Historical Contact Messages | PASS on the test DB (does **not** reproduce the owner-local 7/7 NULL rows) |

**Result: FAIL (exit 1), 12 PASS / 1 FAIL.** Reproduces the audit's P0-3
`APP_KEY` failure exactly. Raw output:
`docs/evidence/raw/deploy-verify-baseline.txt`.

Note: `deploy:verify` has no checks for mail, queue, logging, session encryption,
trusted proxies, CSP or demo content. Extending it is B-02, not B-01.

### 3.4 Configuration probe (read-only, no mail sent)

A one-shot bootstrap script (created in `storage/app/`, run, deleted) read config
values only; no mail, queue or DB write was performed. Raw:
`docs/evidence/raw/config-probe.txt`.

| Config | Observed | Expected for production |
|---|---|---|
| `app.env` | `local` (local `.env`) | `production` |
| `app.debug` | `true` | `false` |
| `mail.default` | `null` | smtp/transactional |
| `config/mail.php` | absent | required |
| `queue.default` | `null` | database/sync decided |
| `config/queue.php` | absent | required |
| `session.encrypt` | `false` (hardcoded `config/session.php:9`) | `true` |
| `logging.default` | `stack` | `daily` defined |
| `logging.channels` | `stack`, `single`, `null` | includes `daily` |

These confirm the P0-3 static predicates. No outbound mail was attempted.

---

## 4. Static confirmations (B0 item 7)

### 4.1 XSS sinks — all confirmed at `a52f3e3`

| Sink | Location | Evidence | Verdict |
|---|---|---|---|
| Hero slide title, admin list | `resources/views/admin/hero-slides/index.blade.php:44` | `{!! $s->description(1)->title ?? '' !!}` | **CONFIRMED** |
| Homepage section titles | `resources/views/frontend/home/partials/video-showcase.blade.php:6` | `{!! $videoSection['title'] ?? '…' !!}` | **CONFIRMED** |
| " | `resources/views/frontend/home/partials/evidence-metrics.blade.php:6` | `{!! $evidenceSection['title'] ?? '…' !!}` | **CONFIRMED** |
| " | `resources/views/frontend/home/partials/compliance-iso.blade.php:6` | `{!! $complianceSection['title'] ?? '…' !!}` | **CONFIRMED** |
| Command palette `innerHTML` | `public/js/admin-command-palette.js:56, 64, 66-77, 81` | interpolates `${query}`, `${group.group}`, `${item.url}`, `${item.icon}`, `${item.title}`, `${item.subtitle}` into `resultsContainer.innerHTML` | **CONFIRMED** |
| Media picker `innerHTML` | `public/js/media-picker.js:208-221` | interpolates `${item.url}`, `${item.file_name}`, `${ext}`, `${dim}` into `card.innerHTML` | **CONFIRMED** (matches audit citation; no line drift) |
| CSP does not mitigate | `app/Http/Middleware/SecurityHeaders.php:36` | `"script-src 'self' 'unsafe-inline' https://www.googletagmanager.com; "` | **CONFIRMED** |

No fix applied — B-04 owns the remediation.

### 4.2 PII / authorization gaps — confirmed with one nuance

| Gap | Location | Evidence | Verdict |
|---|---|---|---|
| API admin group lacks destructive middleware | `routes/api.php:52-65` | group middleware is `['web', 'admin.auth']` only | **CONFIRMED** |
| API deletes have no role check | `app/Http/Controllers/Api/v1/ProjectApiController.php::destroy`, `NewsApiController.php::destroy` | each calls the service delete directly, no `authorizeDestructive()` / role test | **CONFIRMED** |
| Candidate PII index unrestricted | `app/Http/Controllers/Admin/FormtuyendungController.php:16-20` | `index()` has no `authorizePiiAccess()`; the only call (line 24) is inside `downloadCv()` | **CONFIRMED** |
| Contact PII index unrestricted | `app/Http/Controllers/Admin/ContactAdminController.php:14-18` | `index()` has no `authorizePiiAccess()` | **CONFIRMED** |
| Quick search exposes PII | `app/Http/Controllers/Admin/SearchAdminController.php` | no role/PII check anywhere in the file; candidate group returns `fullname`, `phone`, `email`; contact group queries at lines 173-177 | **CONFIRMED** |
| Quick search MySQL bug | `SearchAdminController.php:176` | `->orWhere('title', 'like', …)` on the contact model; migration defines `subject` | **CONFIRMED** (static; runtime MySQL reproduction **NOT RUN**) |
| Audit log index unrestricted | `app/Http/Controllers/Admin/AuditLogController.php:15-65` | `index()` has no role check; `prune()` is superadmin-only (line 70), `export()` allows admin/superadmin (line 114) | **CONFIRMED** |

The audit's statement that `FormtuyendungController::index()` lacks
`authorizePiiAccess()` is accurate; an earlier grep appeared to show a check, but
it belongs to `downloadCv()`. No finding was added, removed or re-graded.

---

## 5. CI inventory (B-01 input)

| Path | State at baseline |
|---|---|
| `.github/workflows/ci.yml` | exists: one `test` job, SQLite, `composer validate`, `migrate:fresh --seed`, `deploy:verify`, `artisan test --compact`, PR whitespace check. **No** `composer audit`, **no** MySQL job, **no** `php -l`. |
| `.github/workflows/secret-scan.yml` | exists: gitleaks on push/PR |
| `company59-cms/.github` | **absent** |
| `composer.json` `config.audit.block` | `false` — unchanged (B-07 owns the flip) |

B-01 changes are recorded in `B01-REPORT.md`.

---

## 6. NOT-VERIFIED register — what this slice closes

| # | Status after this slice |
|---|---|
| **NV-7** | **PARTIAL.** Raw test (267/1,136), audit (5 records) and `deploy:verify` (FAIL) outputs attached. HTTP smoke, mail/log delivery and MySQL engine equivalence are **NOT RUN** (no staging, no MySQL, no mail sink). |
| **NV-8** | **CLOSED for the advisory facts.** `CVE-2026-114509` / `PKSA-b41t-wbzk-9q51` critical, 5 records / 4 GHSA groups, fixed 12.69+/13.30+. Raw JSON attached. Do not re-open. |
| **NV-12** | **PARTIAL.** `deploy:verify` reproduces the `APP_KEY` failure with a synthetic production-like env. Real `.env.production` selection on the target host remains unverified (owner/B-02). |
| **NV-14** | **NOT CLOSED.** MySQL is unavailable locally (port 3306 closed, no service). Only the static `contact.title` predicate is confirmed; the MySQL integration job is defined in CI but **NOT RUN**. |
| **NV-15** | **NOT RUN.** Owner-authorized data audit; no production or owner DB was queried. |

---

## 7. PASS / FAIL / NOT RUN register

| # | Check | Result |
|---|---|---|
| 1 | PHP version captured | **PASS** (8.2.12) |
| 2 | Composer version captured | **PASS** (2.10.2) |
| 3 | Laravel version captured | **PASS** (10.50.2) |
| 4 | Full suite with synthetic production env | **PASS** — 267 tests / 1,136 assertions, 0 failures |
| 5 | Full suite without `.env.production` | **FAIL** — 1 failed / 266 passed / 1,132 assertions (pre-existing, isolation-exposed; recorded not fixed) |
| 6 | `composer audit --format=json` | **FAIL by design** — 5 records / 4 GHSA groups, 1 critical |
| 7 | `composer audit --locked` parity | **PASS** — identical 5 advisory IDs |
| 8 | `deploy:verify` with production-like env | **FAIL** — `APP_KEY` only (exit 1) |
| 9 | Four XSS sink classes confirmed | **PASS** (static) |
| 10 | PII/authorization gaps confirmed | **PASS** (static) |
| 11 | Audit gate self-test | **PASS** — 13/13 |
| 12 | Audit gate on real output | **FAIL by design** — 3 blocking, 2 allowlisted, exit 1 |
| 13 | MySQL 8 suite | **NOT RUN** — no MySQL server locally (`Get-NetTCPConnection -LocalPort 3306` → not listening); job definition added, must run in CI |
| 14 | GitHub Actions execution | **NOT RUN** — no runner/dispatch from this host. Workflow YAML parsed successfully by PyYAML 6.0.3; jobs: `audit`, `php-lint`, `test`, `test-mysql`, `static-analysis-advisory` |
| 15 | HTTP smoke test | **NOT RUN** — outside the bounded B0 list; no server started, no production access |
| 16 | Mail send / password reset | **NOT RUN** — mail config is absent (`mail.default = null`); no send attempted (hard constraint) |
| 17 | DB row counts (`oc_contact_enquiries`, NULL messages, CV files) | **NOT RUN** — owner-local data; B-11/NV-15 |
| 18 | `git rev-parse HEAD^{tree}`, `git status` | **NOT RUN** — no `git` binary |
| 19 | OD-19 exposure status | **NOT RUN** — owner decision; this slice did not probe production |
| 20 | `.env` values in generated artifacts | **PASS** — programmatic scan, 0 matches (§9) |

---

## 8. Reproduction

```powershell
$r = "C:\Users\roman\AppData\Local\Temp\opencode\c59-b01-20261027-100735"
$c = "$r\company59-cms"

# baseline suite + audit
Push-Location $c
C:\xampp\php\php.exe artisan test --compact
C:\xampp\php\php.exe composer.phar audit --format=json
C:\xampp\php\php.exe artisan deploy:verify --env=production
Pop-Location

# gate
C:\xampp\php\php.exe "$r\security\audit-gate.php" --self-test
C:\xampp\php\php.exe "$r\security\audit-gate.php" "$r\docs\evidence\raw\composer-audit-locked.json"
```

Expected: suite 267/1,136 passing; audit exit 1 with 5 records; `deploy:verify`
exit 1 on `APP_KEY`; gate self-test 13/13; gate exit 1 with 3 blocking and 2
allowlisted advisories.

---

## 9. Secrets hygiene

- No `.env` value, credential or PII is present in this document, the reports,
  the workflow, the allowlist or the gate output.
- Verification: every `.env` value of length ≥ 8 was searched across all generated
  artifacts (`docs/evidence/**`, `security/**`, `.github/**`, `B01-REPORT.md`,
  `build/**`); **0 matches**. Matching was performed in memory and no value was
  printed.
- The synthetic `.env.production` contains only placeholders and is gitignored.
