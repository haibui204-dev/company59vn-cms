# B02-REPORT.md — Production configuration (B-02 code/config layer)

**Card:** B-02 only (P0-3 production configuration)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete** (code/config slice; environment-bound checks **NOT RUN**, owner decisions still open)
**Plan:** `PLAN-REVISED.md` §5 B-02, §7.3, §9; audit `OPENCODE-CMS-AUDIT.md` P0-3
**Baseline report:** `B01-REPORT.md` / `BASELINE-B.md`
**Pinned baseline:** `a52f3e31d3fce628597e3f96e701a364785a9de4` (from B-01; not re-resolved — no `git` binary on this host)
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b02-20261027-104130`
**App root in copy:** `...\c59-b02-20261027-104130\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited** (read-only; see §6)

B-03..B-18 were **not started**. No application feature, route, view, controller, seeder, Composer package or real `.env.production` was changed. No production access, production database, mail send or deployment occurred.

---

## 1. Files changed (15)

| # | Path | Type | Why |
|---|---|---|---|
| 1 | `.gitignore` | modified | Targeted negation `!company59-cms/.env.production.example` so the non-secret template is committable while `.env.production` stays ignored |
| 2 | `company59-cms/.env.example` | modified | Adds `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE`, `TRUSTED_HOSTS` |
| 3 | `company59-cms/.env.production.example` | **new** | Non-secret production template (placeholders only; empty credentials) |
| 4 | `company59-cms/config/mail.php` | **new** | Env-driven SMTP/SES/Mailgun/Postmark/Sendmail/log/array/failover/roundrobin mailers; no provider chosen |
| 5 | `company59-cms/config/queue.php` | **new** | `sync`, `database`, `redis`, `sqs`, `beanstalkd`; failed/batching tables; `database` preferred for production |
| 6 | `company59-cms/database/migrations/2026_10_27_000001_create_queue_tables.php` | **new** | Standard additive `jobs`, `job_batches`, `failed_jobs` tables |
| 7 | `company59-cms/config/logging.php` | modified | Real `daily` channel with `LOG_DAILY_DAYS` retention; existing channels preserved |
| 8 | `company59-cms/config/session.php` | modified | `encrypt => env('SESSION_ENCRYPT', false)`, env-driven `http_only`/`same_site` with safe defaults; driver documented |
| 9 | `company59-cms/config/app.php` | modified | `trusted_hosts` config entry (`TRUSTED_HOSTS`) |
| 10 | `company59-cms/app/Http/Middleware/TrustHosts.php` | **new** | Rejects forged `Host` headers; APP_URL host/subdomains + `TRUSTED_HOSTS` |
| 11 | `company59-cms/app/Http/Kernel.php` | modified | Registers `TrustHosts` as the first global middleware |
| 12 | `company59-cms/app/Providers/AppServiceProvider.php` | modified | `URL::forceRootUrl(config('app.url'))` so reset links never inherit a forged Host |
| 13 | `company59-cms/app/Console/Commands/VerifyProductionReadinessCommand.php` | modified | Adds `--full` / `--strict`; 10 B-02 checks; preserves all 13 existing checks and output style |
| 14 | `company59-cms/tests/Feature/ConfigCacheSmokeTest.php` | modified | Reads committed `.env.production.example`, normalises CRLF, fails with a clear message if the template is missing |
| 15 | `company59-cms/tests/Feature/ProductionConfigLayerTest.php` | **new** | 9 regression tests / 46 assertions for the config layer, full gate, strict gate, TrustHosts and URL generation; self-heals the queue tables on a fresh testing DB |

`composer.json`, `composer.lock`, `phpunit.xml`, `.github/workflows/ci.yml`, routes, views, controllers and seeders are **unchanged** (SHA-256 compared against the owner checkout).

### 1.1 Deliberate choices

- **Mail:** default remains `log` so a local/testing checkout never connects out. `deploy:verify --full` **FAILs** on `log`/`array`; OD-09 chooses the real provider. No credentials are in the repository.
- **Queue:** local/testing default remains `sync`; production is expected to use `database`. The database connection and tables were exercised end-to-end with a real worker (§3, row 10). `sync` is a documented deliberate choice, not an accidental null config.
- **Session driver:** `file` remains the documented single-server default. `SESSION_ENCRYPT=true` is required by the gate; `database`/`redis` are documented alternatives.
- **Trusted proxies/hosts:** the code is env-driven; the owner must supply the actual proxy IPs and vhost names at deploy (OD-15/OD-19).

---

## 2. `deploy:verify` extension

`php artisan deploy:verify` keeps its 13 existing checks, categories, statuses and final message. `--full` appends:

| Check | Severity | Behaviour |
|---|---|---|
| Mail Transport | **FAIL** | `mail.default` must exist, resolve to a configured mailer, use a delivering transport, and have a host for `smtp` |
| Mail Sender Address | **FAIL** | `MAIL_FROM_ADDRESS` must be non-empty |
| Queue Connection | **FAIL** | `queue.default` must resolve; `database` additionally requires the `jobs` table |
| Daily Logging Channel | **FAIL/WARN** | `daily` must exist with retention ≥ 1; a non-daily default is **WARN** |
| Session Encryption | **FAIL** | `session.encrypt` must be `true` |
| Trusted Proxies | **FAIL/WARN** | empty is **FAIL**; `*` is **WARN** |
| Trusted Hosts Middleware | **FAIL** | `TrustHosts` must be registered globally |
| HTTPS Application URL | **FAIL** | `APP_URL` must start with `https://` |
| Content Security Policy | **WARN** | `script-src`/`style-src` `unsafe-inline` is owned by B-04 |
| Demo Content Markers | **WARN** | `G-COMPANY59`, `company59.vn/pictures` markers are owned by B-03 |

`--strict` implies `--full` and converts **every** `WARN` in the table (base and full) into a failure. This is the G5-B shape.

---

## 3. Commands and raw results

Raw outputs are in `evidence/` at the copy root. Every number below comes from those files.

| # | Command | Result |
|---|---|---|
| 1 | `php -v` | **PASS** — PHP 8.2.12 (ZTS) |
| 2 | Baseline `artisan test --compact` (before changes, synthetic env) | **PASS** — 267 tests / 1,136 assertions |
| 3 | Final `artisan test --compact` | **PASS** — **276 tests / 1,182 assertions**, exit 0 (27.02 s) |
| 4 | Final suite **without** `.env.production` | **PASS** — **276 / 1,182**, exit 0 (28.13 s) |
| 5 | `artisan deploy:verify` (local env) | **FAIL (expected)** — 2 pre-existing FAIL (`APP_DEBUG`, `APP_ENV=local`), 1 WARN (7 historical NULL contact rows), exit 1; no new rows |
| 6 | `artisan deploy:verify --env=production` | **PASS** — 13/13 existing checks, exit 0 |
| 7 | `artisan deploy:verify --env=production --full` | **PASS** — 21 PASS / **2 WARN** / 0 FAIL, exit 0; WARN = CSP and demo content only |
| 8 | `artisan deploy:verify --env=production --full --strict` | **FAIL (expected)** — exit 1; only the same 2 WARNs are promoted |
| 9 | `php -l` on all 12 changed/new PHP files | **PASS** — no syntax errors |
| 10 | Database queue probe (`QUEUE_CONNECTION=database`) | **PASS** — dispatch → `queue:work --once` → `DONE`; marker written; `queue:failed` empty |
| 11 | Queue failure/dead-letter probe | **PASS** — failing closure recorded in `failed_jobs`, then `queue:flush` cleared it |
| 12 | Mail probe (`Mail::raw`, `array` and `log` only) | **PASS** — array transport collected 1 message; log transport resolved; **no real send** |
| 13 | Session encryption probe (file driver) | **PASS** — `Illuminate\Session\EncryptedStore`; session file does not contain the plaintext marker |
| 14 | Forged `Host` probe (local app, production env) | **PASS** — allowed host 200 + HSTS; `evil.example` 404; `127.0.0.1:8899` 404; `cms…evil.example` 404 |
| 15 | MySQL 8 suite | **NOT RUN** — no MySQL listener on port 3306; CI `test-mysql` job must run |
| 16 | GitHub Actions execution | **NOT RUN** — no runner/dispatch from this host |
| 17 | `git check-ignore` / tracked-file proof | **NOT RUN** — no `git` binary; see §5 |
| 18 | Real password-reset delivery / provider auth | **NOT RUN** — OD-09 provider/credentials; no send allowed |
| 19 | Production `.env.production` values read/modified | **PASS (not touched)** — absent from the copy; synthetic file only |
| 20 | Secret values in generated artifacts | **PASS** — local and synthetic `APP_KEY`: **0 matches** across 1,067 text artifacts (see §4) |

### 3.1 Full-gate output (synthetic env)

`deploy-verify-full.txt`:

- Existing 13 checks: **all PASS**.
- Mail Transport: PASS (`smtp`, synthetic non-delivering host).
- Mail Sender Address: PASS (synthetic placeholder).
- Queue Connection: PASS (`database`, jobs table present).
- Daily Logging Channel: PASS (14-day retention).
- Session Encryption: PASS.
- Trusted Proxies: PASS (1 configured).
- Trusted Hosts Middleware: PASS.
- HTTPS APP_URL: PASS.
- Content Security Policy: **WARN** (`script-src` and `style-src` still allow `unsafe-inline`, B-04).
- Demo Content Markers: **WARN** (`G-COMPANY59` setting and legacy picture URL, B-03).
- Final: `✔ ALL PRODUCTION READINESS CHECKS PASSED…`, exit 0.

### 3.2 Strict output

`deploy-verify-full-strict.txt`:

```
⚠ STRICT MODE: 2 warning(s) detected. Warnings are treated as failures.
✖ STRICT MODE: warnings are treated as failures. Resolve the items above before G5-B.
EXIT 1
```

The table still shows the same 21 PASS / 2 WARN rows; `--strict` does not rewrite statuses, it exits 1 by promoting those warnings. No other WARN exists.

### 3.3 Negative probes (checks actually fail)

| Override | Row | Result |
|---|---|---|
| `MAIL_MAILER=log` | Mail Transport | **FAIL** — `log` cannot deliver (OD-09) |
| `SESSION_ENCRYPT=false` | Session Encryption | **FAIL** — plaintext sessions |
| `TRUSTED_PROXIES=,` | Trusted Proxies | **FAIL** — empty list |
| `QUEUE_TABLE=missing_jobs` | Queue Connection | **FAIL** — table missing, run `php artisan migrate` |

All four exit 1. Raw: `deploy-verify-full-negative.txt`, `...-proxy-fail.txt`, `...-queue-fail.txt`.

### 3.4 Forged Host probe — detail

Local server: `php -S 127.0.0.1:8899 -t public public/index.php` with `APP_ENV=production` (synthetic `.env.production`). Results (`host-probe-status.txt`):

| `Host` header | HTTP | Interpretation |
|---|---|---|
| `cms.company59.test` | **200** | Allowed; HSTS header present (proves production `APP_URL` was loaded) |
| `evil.example` | **404** | Rejected. Laravel maps `SuspiciousOperationException` to 404 “Bad hostname provided” (`Handler.php:493`) |
| `127.0.0.1:8899` | **404** | Not in the production allowlist (localhost is trusted only in local/testing) |
| `cms.company59.test.evil.example` | **404** | Suffix attack rejected |

The 404 (not 400) is Laravel’s deliberate mapping of the Symfony exception; the allowed-host 200 vs forged-host 404 is the control working.

### 3.5 Test-hermeticity defect — fixed

Pre-existing defect from B-01: `ConfigCacheSmokeTest` read `base_path('.env.production')`, which CI never creates. B-01 recorded **1 failed / 266 passed / 1,132 assertions** when the file was absent. In this copy the first pre-fix run, with a CRLF synthetic file present, reproduced **1 failed / 266 passed / 1,133 assertions** because `^…$` did not match `\r\n`.

Fix:

- Added `company59-cms/.env.production.example` with LF line endings and placeholders only.
- Test reads the committed template, asserts it exists with a clear message, and normalises `\r\n` → `\n`.
- Root `.gitignore` negates `company59-cms/.env.production.example`.
- Final suite **with** and **without** `.env.production` is 276/1,182 green.

### 3.6 Secrets hygiene incident (recorded)

An early PHPUnit failure on the old CRLF template dumped the synthetic `.env.production` body (including the **synthetic, non-secret** `APP_KEY`) into `baseline-test.txt`. That file was deleted, and the final scan is 0 matches. The committed template has an empty `APP_KEY`, so a future test failure cannot dump a key. No real credential was ever in the copy’s synthetic file.

---

## 4. Secret / PII hygiene

- No real `.env.production` was read, printed, copied or modified. The copy has a synthetic, non-secret file only.
- Synthetic `.env.production` uses `cms.company59.test`, a local SQLite test DB, a throwaway `base64:` key, and no credentials. It is gitignored and not part of the change manifest.
- No secret value was printed in this report or evidence. Non-secret placeholders (driver names, the synthetic `cms.company59.test` host, status codes) appear as command output by design.
- Scan: every sensitive value from the local `.env` and the synthetic `.env.production` (`APP_KEY`, DB/mail/bootstrap passwords; only APP_KEY was populated) was searched in 1,067 text artifacts outside `vendor/`, `database/` and the env files. Result: **0 matches**.
- No PII was queried, printed or copied. `deploy:verify` on the synthetic env used `database/testing.sqlite`; the owner-local `database.sqlite` (which contains local contact rows) was **not** used for the full gate.
- One non-secret local URL appears in `deploy-verify-local.txt` because the existing command prints `APP_URL`; the public `APP_NAME` string also appears in pre-existing docs and in the template. Neither is a credential; no secret value matched.

---

## 5. Committability of `.env.production.example` — local limit

Root `.gitignore` ignores `.env.*` but now contains:

```gitignore
.env.*
!company59-cms/.env.production.example
```

`company59-cms` is not itself ignored, so the negation re-includes the template while `.env.production` remains ignored. The test fails with an explicit message if the file is missing from a checkout, so a CI run on the branch is the practical proof that it was committed.

**NOT RUN locally:** `git check-ignore -v company59-cms/.env.production.example` and `git ls-files --error-unmatch …` — no `git` binary on this host. The parent session should confirm after applying:

```powershell
git check-ignore -v company59-cms/.env.production.example   # expect no output / not ignored
git ls-files --error-unmatch company59-cms/.env.production.example
```

If the negation is rejected by policy, move the fixture to `company59-cms/tests/fixtures/env.production.example` and update the test path; the template content does not change.

---

## 6. Isolation / diff scope

- Copy command: `robocopy "D:\Web 59" "<copy>" /E /XD ".git" "storage\logs" /XF ".env.production"` — exit **1** (`<= 7` accepted).
- File-hash comparison against `D:\Web 59` found exactly the 15 intended files (9 modified, 6 new). No other application file changed.
- `composer.json`, `composer.lock`, `phpunit.xml` and `.github/workflows/ci.yml` hashes are unchanged.
- `D:\Web 59` was not written to. The real `.env.production` was excluded from the copy and never opened.
- The app diff does not include `B02-REPORT.md` or `evidence/`; both live at the copy root for review.

Change manifest: `evidence/change-manifest.sha256`.

---

## 7. Owner decisions still needed

| Decision | Why it still blocks | What B-02 did / did not do |
|---|---|---|
| **OD-09 — mail provider, sender domain, credentials, rotation** | Real SMTP auth, SPF/DKIM/DMARC, password-reset delivery | Added provider-neutral `config/mail.php`; default remains `log`; synthetic `smtp` is non-delivering. **No provider or credential chosen.** Real delivery **NOT RUN**. |
| **OD-19 — internet exposure** | If B is already public, the confirmed critical TokenGuard advisory is an emergency and B-07 moves first | B-02 did not probe or change production exposure. `deploy:verify --full` does not test the advisory. |
| **OD-17 — governance-doc disposition** | `AGENTS.md` / `docs/agents/` are owner state | Copied as working-tree state; **not committed or modified** by B-02. |
| **OD-15 — deploy authorization** | Queue migration, config values and trusted hosts/proxies are deploy-time changes | Code/config prepared and verified in isolation; **no deploy performed**. |
| **OD-13 (scope note)** | The queue migration is additive schema | `jobs`/`job_batches`/`failed_jobs` only; no PII/content schema change. Confirm this falls under the deploy approval rather than OD-13. |

Real password reset end-to-end, provider authentication, MySQL parity and CI execution remain **NOT RUN** by design or environment.

---

## 8. Rollback

1. **Code/config:** revert the 9 modified files and delete the 6 new files (manifest in §6). Run `php artisan config:clear`; if the app uses `config:cache`, rebuild it after reverting. No Composer change.
2. **Queue migration (only if applied):** drain the queue, then `php artisan migrate:rollback --step=1` to drop `failed_jobs`, `job_batches`, `jobs`. Revert `QUEUE_CONNECTION` to `sync` if the database worker is removed. No content/data loss; tables are new and empty at deploy.
3. **TrustHosts / forced root URL:** remove `TrustHosts` from `Kernel::$middleware` and the `URL::forceRootUrl` block, or set `TRUSTED_HOSTS`/`APP_URL` to the real vhosts. A wrong allowlist produces 404s, not data loss.
4. **Session encryption:** set `SESSION_ENCRYPT=false` and delete `storage/framework/sessions/*` if a rollback to plaintext is required. Changing the key/encryption invalidates sessions (acceptable pre-launch; schedule a re-login).
5. **No rollback needed for `.env.production`:** it is not part of the change set; the synthetic copy file is gitignored.

---

## 9. Risks and staging notes

- **TrustHosts allowlist must match the real topology.** `APP_URL` host + subdomains and `TRUSTED_HOSTS` are the allowlist. A missing `www`/legacy vhost will 404. Verify on staging before production.
- **`URL::forceRootUrl`** makes generated absolute URLs (password reset, notifications) use `APP_URL`. Existing tests pass; staging should confirm reset links land on the canonical origin.
- **Queue worker is not scheduled.** B-02 adds the tables/config and verifies a worker locally; B-17/B-06 own supervision/alerts. Production must set `QUEUE_CONNECTION=database` and run `php artisan queue:work`.
- **CSP and demo content remain WARN** until B-04/B-03. `--strict` correctly fails at G5-B until those land.
- **MySQL/SQLite parity** for the new tables and `Schema::hasTable` is **NOT RUN** locally; the CI `test-mysql` job must run.
- **Strict mode counts base WARNs too**, including the historical contact-NULL row; a clean production DB is required for G5-B.

---

## 10. Next card

Per plan §3.3/§5:

1. **B-03** — P0-2 seeder inventory/gating, `ProductionSeeder`, production data check (clears the demo WARN).
2. **B-04** — P0-4 XSS/CSP (clears the CSP WARN and `--strict` failure).
3. **B-05/B-06** — authorization matrix and backup/restore, in parallel where files do not overlap.
4. **B-07** — framework/runtime upgrade last **unless OD-19 confirms B is already internet-reachable**, in which case it moves to the first wave.

---

## 11. Post-apply verification (parent session, 2026-10-27)

The 15 files in §1 were copied into `D:\Web 59` after isolated verification. The owner `.env.production` was **not** modified.

- **Backup:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b02-apply-backup-20261027`
- **Full suite after apply:** **276 passed / 1,182 assertions** (22.87 s).
- **Queue migration on the test DB:** applied to `company59-cms/database/testing.sqlite` only; the owner local `database.sqlite` was not migrated.
- **Test self-containment:** `ProductionConfigLayerTest` now runs the queue migration in `setUp()` if `jobs` is missing. Verified by dropping the queue tables and the migration record, then re-running the class: **9 passed / 46 assertions**.
- **Real production env check:** `artisan deploy:verify --env=production` still fails `APP_KEY` and the local MySQL connection. That is expected: the real `.env.production` is owner-managed and the production DB is not reachable from this host. The synthetic-env results in §3 are the code/config proof; real env provisioning remains OD-09/OD-15.

---

**Verification statement:** every PASS/FAIL above corresponds to a command executed in the isolated copy and stored in `evidence/`. Checks that could not run are marked **NOT RUN** with the reason; none is reported as passing by inference. No production system, real credential, owner `.env.production`, mail send or deployment was touched.
