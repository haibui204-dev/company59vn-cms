# B07-REPORT.md — Supported framework/runtime upgrade (P0-1)

**Card:** B-07 only (B-15/B-16/B-18 not started)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **needs_work** — the Laravel 12 upgrade is installed and fully green in an isolated copy, but the production/staging runtime (PHP 8.3/8.4), MySQL 8, load test, DAST and staging smoke are **NOT RUN** on this host, and OD-08/OD-19 are still open.
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b07-apply-backup-20261027`
**Post-apply result:** Laravel 12.70.1, `composer audit` 0, **542 tests / 4,107 assertions** on PHP 8.2.12.
**Isolated workspace:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b07-20261027-200755`
**Owner tree `D:\Web 59`:** **not modified** (verified by hash — see §9)
**Upgrade branch:** not a git branch (no `git` binary and no task-owned repo); the upgrade exists as the isolated copy above, ready to be applied as one commit.

---

## 1. Decision

| Question | Answer | Evidence |
|---|---|---|
| Minimum target that clears all five audit records | **Laravel 12.69.0** (we installed **12.70.1**, latest 12.x) | `composer audit` → 0 advisories; §4 |
| Recommended deployment target now | **Laravel 12.70.1 on PHP 8.3** (8.4 also resolves; 8.2.12 still runs it) | §5, §6 |
| Alternative if a longer runway is required | **Laravel 13.38.0 on PHP 8.3** (resolution proven, install/test **NOT RUN**) | §5.3 |
| Was Laravel 13 needed to clear the advisories? | **No.** All five advisories are fixed at 12.69.0+. | advisory ranges, §3.2 |
| Runtime install required for 12.x? | **No.** Laravel 12 requires PHP `^8.2`; it installed and ran on the only local binary, 8.2.12. | §4.1 |

**Why not go straight to 13:** Laravel 13 requires PHP `^8.3`; this host has only PHP 8.2.12, so an L13 install cannot be executed or tested here — it would be an unverified change. It also forces `laravel/tinker ^3`, `spatie/laravel-ignition ^2.12`, `brick/math ^0.14`, `laravel/serializable-closure ^2`. Those resolves are proven (`§5.3`) but the code/test surface is not.

**Support-runway caveat the owner must weigh (OD-08):**

| Version | PHP | Bug fixes until | Security fixes until | Source |
|---|---|---|---|---|
| 10 (current) | 8.1–8.3 | 2024-08-06 | **2025-02-04 (EOL)** | laravel.com/docs/12.x/releases |
| 12 (proposed) | 8.2–8.5 | 2026-08-13 (passed) | **2027-02-24** | same |
| 13 (alternative) | 8.3–8.5 | Q3 2027 | **Q1 2028** | same |

Laravel 12 is **security-fixes-only** today and reaches EOL on 2027-02-24 (~4 months). PHP 8.2 also reaches security EOL on 2026-12-31 (~2 months). Recommendation: **ship 12.70.1 on PHP 8.3 now** (smallest verified change, clears the critical advisory immediately) and schedule the 12 → 13 jump before 2027-02-24. If staging already runs PHP 8.3+, doing 13.38 directly is defensible, but it must be tested on an 8.3 runtime first.

---

## 2. Baseline (measured in the isolated copy before any change)

| Item | Value |
|---|---|
| PHP | `PHP 8.2.12 (cli) (ZTS Visual C++ 2019 x64)` — the only installed binary |
| Composer | 2.10.2 (`company59-cms/composer.phar`) |
| Laravel | **10.50.2** |
| `composer.lock` SHA-256 | `1d05da15985f033764888585e484a2e012aac277d89c520a2996542d1cb81f5a` (308,732 bytes) |
| Suite | **542 passed / 4,095 assertions** in 116.11 s |
| Audit | **5 records / 4 GHSA groups / 5 title strings**, exit 1 |
| MySQL | **NOT RUN** — 127.0.0.1:3306 closed |

The baseline matches the card's figure (542 / 4,095); the plan's older 429 / 2,782 predates B-09/B-10/B-12/B-13-B-14.

### 2.1 Current direct constraints and installed versions

| Package | composer.json (before) | Installed (before) | Constraint support |
|---|---|---|---|
| `laravel/framework` | `^10.0` | 10.50.2 | EOL |
| `laravel/sanctum` | `^3.2` | 3.3.3 | `illuminate/* ^9.21\|^10.0` — hard blocker |
| `laravel/tinker` | `^2.8` | 2.11.1 | supports `^6`–`^12` only |
| `mews/purifier` | `^3.4` | 3.4.4 | supports `^5.8`–`^13` |
| `nunomaduro/collision` | `^7.0` | 7.12.0 | **conflicts `laravel/framework >=11.0`** |
| `phpunit/phpunit` | `^10.1` | 10.5.64 | 11.5 required by collision 8 |
| `spatie/laravel-ignition` | `^2.0` | 2.9.1 | supports `^10\|^11\|^12` |
| `guzzlehttp/guzzle` | `^7.2` | 7.15.3 → framework requires `^7.8.2` | compatible |
| PHP | `^8.1` | 8.2.12 | 12.x requires `^8.2` |

### 2.2 The five audit records (raw)

| Advisory | Severity | Affected | Fixed in |
|---|---|---|---|
| `PKSA-b41t-wbzk-9q51` / CVE-2026-114509 (TokenGuard auth bypass) | **critical** | `<12.68.0 \| >=13.0.0,<13.29.0` | 12.68.0 / 13.29.0 |
| `PKSA-3r5d-mb8f-1qw9` (CRLF e-mail rule) | **high** | `<12.60.0 \| >=13.0.0,<=13.9.0` | 12.60.0 / 13.10.0 |
| `PKSA-mdq4-51ck-6kdq` / CVE-2026-48019 (duplicate CRLF record) | `null` (fail-closed) | `>=9,<12.60.0 \| >=13,<13.10.0` | 12.60.0 / 13.10.0 |
| `PKSA-m5cs-t1y6-qpcs` (temporary signed URL path confusion) | medium | `<12.61.1 \| >=13.0.0,<13.12.0` | 12.61.1 / 13.12.0 |
| `PKSA-d5tc-s1qs-h781` / CVE-2026-102279 (debug page XSS) | low | `<12.69.0 \| >=13.0.0,<13.30.0` | 12.69.0 / 13.30.0 |

**Overall fix threshold: 12.69.0+ or 13.30.0+.** `composer audit` confirms 5 records → 4 GHSA groups (the two CRLF entries share `GHSA-5vg9-5847-vvmq`).

---

## 3. Compatibility spike

### 3.1 `composer why-not` (baseline tree)

`why-not laravel/framework 12.69.3` and `12.70.1` returned the same blockers:

1. root `company59/cms` requires `laravel/framework ^10.0` (constraint change needed);
2. `laravel/sanctum 3.3.3` requires `illuminate/* ^9.21|^10.0` → **Sanctum 4.x mandatory**;
3. `nunomaduro/collision 7.12.0` conflicts with `laravel/framework >=11.0` → **collision 8.x mandatory**;
4. transitive majors: `laravel/prompts ^0.3` (0.1.25 installed), `nesbot/carbon ^3.8.4` (2.73.0), `nunomaduro/termwind ^2.0` (1.17.0), `symfony/* ^7.2` (6.4.x).

`why-not laravel/framework 13.30.1` adds:

5. `laravel/framework 13.30.1 requires php ^8.3 but 8.2.12 is installed` — **hard runtime blocker on this host**;
6. `laravel/tinker 2.11.1` supports only up to `illuminate ^12` → tinker 3 required;
7. `spatie/laravel-ignition 2.9.1` supports up to `^12` → 2.12 required;
8. `brick/math ^0.14+`, `laravel/serializable-closure ^2.0.10`.

### 3.2 Package support matrix (checked against Packagist metadata)

| Package | Version chosen | Why |
|---|---|---|
| `laravel/framework` | `^12.69` → **12.70.1** | fixes all five; PHP `^8.2` |
| `laravel/sanctum` | `^4.3` → **4.3.3** | `illuminate ^11\|^12\|^13`; API unchanged |
| `laravel/tinker` | `^2.11` → 2.11.1 | `^6`–`^12` support |
| `mews/purifier` | `^3.4` → 3.4.4 | already supports `^13`; no change |
| `nunomaduro/collision` | `^8.9` → 8.9.5 | requires `laravel/framework ^11.48\|^12.56\|^13.20` |
| `phpunit/phpunit` | `^11.5` → 11.5.57 | **mandatory**: collision 8.9 conflicts `phpunit <11.5.50` (collision 8.9.0–8.9.5 + phpunit 10.5 is unsolvable) |
| `spatie/laravel-ignition` | `^2.12` → 2.12.1 | `^11\|^12\|^13`; 2.9.1 stops at 12 |
| `guzzlehttp/guzzle` | `^7.8.2` → 7.16.1 | framework minimum |
| `nesbot/carbon` | 3.15.1 (transitive) | Carbon 3 sign changes are irrelevant: no `diffIn*` in `app/` (checked) |

### 3.3 Resolution spikes (no install)

| Spike | Platform PHP | Result |
|---|---|---|
| L13 + tinker 3 + ignition 2.12 + collision 8.9 | `8.3.0` | **PASS** — locks `laravel/framework v13.38.0`, sanctum 4.3.3, tinker 3.0.2, symfony 7.4; no `ext-intl` requirement |
| L12.69 + PHP 8.4 | `8.4.0` | **PASS** — locks `laravel/framework v12.70.1`, same package set |
| L12.69 on real PHP 8.2.12 | none | **PASS** — see §4 |

---

## 4. Upgrade attempt (isolated only) — DONE

### 4.1 `composer.json` diff (only the constraint block changed)

```diff
-        "php": "^8.1",
-        "guzzlehttp/guzzle": "^7.2",
-        "laravel/framework": "^10.0",
-        "laravel/sanctum": "^3.2",
-        "laravel/tinker": "^2.8",
+        "php": "^8.2",
+        "guzzlehttp/guzzle": "^7.8.2",
+        "laravel/framework": "^12.69",
+        "laravel/sanctum": "^4.3",
+        "laravel/tinker": "^2.11",
-        "nunomaduro/collision": "^7.0",
-        "phpunit/phpunit": "^10.1",
-        "spatie/laravel-ignition": "^2.0"
+        "nunomaduro/collision": "^8.9",
+        "phpunit/phpunit": "^11.5",
+        "spatie/laravel-ignition": "^2.12"
-            "block": false
+            "block": true
```

`mews/purifier ^3.4`, `fakerphp/faker`, `laravel/pint`, `laravel/sail`, `mockery/mockery` unchanged.

### 4.2 Install result

- `composer update --with-all-dependencies` → **exit 0**; `package:discover` succeeded; 78 packages installed/upgraded; `vendor:publish --tag=laravel-assets` reports nothing to publish (no new assets).
- Laravel **12.70.1**, Sanctum **4.3.3**, PHPUnit **11.5.57**, Collision **8.9.5**, Ignition **2.12.1**, Carbon **3.15.1**, Symfony **7.4.x**.
- `composer validate --no-check-publish` → valid.
- `composer check-platform-reqs` → all extensions satisfied on PHP 8.2.12.
- `composer.lock` SHA-256: `20ccf345e263837f761c9bcfa5e4a9566a17f836f299758a2dff7022786aac94`.

### 4.3 Code changes required by the framework

**Exactly one source/test change.** Laravel 12 stores an **HMAC-SHA256 of the password hash** in the session (`SessionGuard::hashPasswordForCookie`) instead of the raw hash:

```
-'$2y$04$…'        (Laravel 10 stored the bcrypt hash)
+'606cd62b…'       (Laravel 12 stores hash_hmac('sha256', $passwordHash, $hashKey))
```

This broke `Tests\Feature\AuthSessionHardeningTest::test_login_stores_the_password_hash_and_session_version`, which asserted the raw hash. The assertion now derives the expected value from the guard:

```php
$guard = $this->app['auth']->guard('web');
$response->assertSessionHas(
    AuthSession::PASSWORD_HASH_PREFIX . 'web',
    $guard->hashPasswordForCookie($user->password)
);
```

**Security property preserved:** the middleware still validates the session marker and still logs out on mismatch. Laravel 12 also accepts the **legacy raw-hash format** (`validatePasswordHash` falls back to `hash_equals($passwordHash, $storedValue)`), which is why the three "stolen session" tests that seed `withSession([... => $oldHash])` still pass. Consequence: existing L10 sessions survive the cutover; a rollback to L10 will log users out once (L10 cannot validate the HMAC) — safe, no data loss.

No app, route, view, config, migration or Blade change was needed. No new migrations appeared (42 before / 42 after); Sanctum 4 does not require a migration publish.

### 4.4 Verification plan status

| Check | Result |
|---|---|
| `composer audit` | **PASS** — 0 advisories |
| `composer audit --locked` | **PASS** — 0 advisories |
| `security/audit-gate.php` on new audit JSON | **PASS** — 0 records, 0 allowlisted |
| `security/audit-gate.php --self-test` | **PASS** — 13/13 |
| Full suite (SQLite) | **PASS** — 542 tests / 4,107 assertions (87.85 s; final confirmation run 97.64 s, same result) |
| Full suite (MySQL 8) | **NOT RUN** — no MySQL server on 3306 |
| `config:cache` / `route:cache` / `view:cache` | **PASS** — all three |
| Route inventory | **PASS** — 233 entries (`route:list --json`) |
| `schedule:list` | **PASS** — 4 scheduled commands, next-due computed |
| HTTP smoke (copy, dev DB) | **PASS** — `/` 200 (104 KB), `/cpanellogin/login` 200, unknown path 404 |
| `deploy:verify --full` | **Runs** (inventory intact); 7 FAIL / 3 WARN, **all pre-existing B-02/B-03 production-config gaps** (APP_DEBUG, APP_ENV, mail log transport, SESSION_ENCRYPT, TRUSTED_PROXIES, https URL, demo-content markers) |
| PHP lint | **PASS** — changed test file + `security/audit-gate.php` |
| Deprecation sweep | 0 `Deprecated` entries in `storage/logs`; PHPUnit 11 warns about doc-comment metadata in 6 test methods (not failures; move to attributes before PHPUnit 12) |
| PHP 8.3 / 8.4 runtime | **NOT RUN** — no binary installed |
| Load test / DAST / staging smoke / browser QA | **NOT RUN** — no staging, no DAST tool |
| Secret scan of generated artefacts | **PASS** — 4 env values ≥8 chars; 1 benign hit (`APP_URL` in the deploy:verify table); 0 credential hits |

### 4.5 Why the suite is green but the status is `needs_work`

The card's definition of done requires MySQL, a load test, DAST, staging smoke, `deploy:verify --full --strict` on production config, and an approved target (OD-08). None of those ran here. Only the SQLite suite and the local runtime are proven.

---

## 5. Target matrix and blockers

### 5.1 Laravel 12.70.1 (recommended, installed)

| Field | Value |
|---|---|
| PHP | 8.2–8.5 (docs); verified on 8.2.12 only |
| Advisories | 0 |
| Effort | **Low** — 1 test assertion, 5 files |
| Risk | Carbon 3 / Symfony 7 major bumps; no `diffIn*` usage; suite green |
| EOL | security **2027-02-24** |

### 5.2 PHP runtime (OD-08)

- PHP **8.2.12** is the only local binary and reaches security EOL **2026-12-31**.
- Laravel 12 runs on it, but the *supported* runtime target should be **PHP 8.3** (or 8.4). Resolution for 8.3/8.4 proven; execution **NOT RUN**.
- `ext-intl` is absent locally and not required by the resolved set; confirm on staging if the host enables extra packages.

### 5.3 Laravel 13.38.0 (alternative, not installed)

- Requires **PHP ^8.3** → unexecutable here. `composer why-not` fails on the PHP platform requirement.
- Resolution against platform 8.3 → **PASS** (`v13.38.0`, tinker 3.0.2, ignition 2.12.1, sanctum 4.3.3, symfony 7.4).
- Additional work unknown: one year of framework changes vs L12; needs an 8.3 staging run before any commitment.
- Justified only if the owner wants a runway past 2027-02.

### 5.4 Blockers (exact)

1. **PHP 8.3/8.4 binary absent** on this host; `php -v` = 8.2.12. No system packages may be installed by this card.
2. **MySQL server absent** (127.0.0.1:3306 closed); `test-mysql` and the MySQL suite are **NOT RUN**.
3. **No staging environment, no DAST tool, no load-test harness** in this workspace.
4. **OD-08 not approved** (L12 vs L13, PHP 8.3 vs 8.4, maintenance window) and **OD-19 not answered** (exposure). If B is internet-reachable, the critical TokenGuard advisory makes this an emergency: take B offline or deploy this branch before the remaining P0 wave.
5. **No `git` binary / no task-owned repo** → "upgrade branch" is a directory, not a commit; the parent must create the branch/commit.
6. **Production `deploy:verify --full --strict` cannot pass** until B-02 (mail/queue/session/proxies/APP_KEY) and B-03 (demo content) are resolved on the real environment — unrelated to the framework version.

---

## 6. Files changed (5 — all in the isolated copy)

| # | Path | Type | Purpose |
|---|---|---|---|
| 1 | `company59-cms/composer.json` | modified | 8 constraint lines + `config.audit.block=true` |
| 2 | `company59-cms/composer.lock` | regenerated | Laravel 12.70.1 lock |
| 3 | `company59-cms/tests/Feature/AuthSessionHardeningTest.php` | modified (1 assertion) | L12 HMAC session hash |
| 4 | `security/audit-allowlist.json` | modified | entries emptied (both B-07 allowlist entries removed) |
| 5 | `.github/workflows/ci.yml` | modified | `php-version` 8.2 → 8.3 (×4) + B-07 header note |

**Not changed:** `app/**`, `routes/**`, `resources/**`, `config/**`, `database/**`, `phpunit.xml`, `.env*`, any migration. `vendor/` is regenerated (untracked).

Hashes (before → after, first 16 hex):

```
company59-cms/composer.json              d4abb2710bb1a53a → 2d8c78fb65b44cb3
company59-cms/composer.lock              1d05da15985f0337 → 20ccf345e263837f
tests/Feature/AuthSessionHardeningTest   2aaed3f5aef00513 → 766fe451fd334c75
security/audit-allowlist.json            70b72cfb6b389fd6 → 35bb70354c4eef0c
.github/workflows/ci.yml                 e4d6570fc1e9b999 → 79fb4d2a936015bf
```

---

## 7. Rollback

- **Keep L10 deployable:** tag `pre-b07-l10` at `a52f3e3` before applying; the L10 `composer.lock` is the original `1d05da15…` and is recoverable from the tag.
- **No schema change** → rollback is code-only. Revert the five files together (`composer.json` + `composer.lock` must move as a pair) and run `composer install`.
- **Sessions:** L10 cannot validate the L12 HMAC marker, so users are logged out once after a rollback. No data loss, no security regression.
- **Blue/green:** deploy the upgraded copy to the green slot, smoke it, switch; the blue slot still runs L10. Rollback = switch back.
- **If L13 is later adopted:** migrations must be backward-compatible or staged (none in this change).

---

## 8. Owner decisions

| ID | Decision needed | Effect if unanswered |
|---|---|---|
| **OD-08** | Approve **Laravel 12.70.1** (or direct 13.38), **PHP 8.3 vs 8.4**, hosting change and maintenance window | Cannot start staging; L10 stays EOL |
| **OD-19** | Is B internet-reachable now? | If public, the critical TokenGuard advisory is an emergency — deploy first, do not wait for B-02…B-06 |
| — | Accept that L12 is security-only and EOL 2027-02-24 (plan the 12→13 jump) | A second upgrade will be needed within 4 months |

The allowlist was emptied, so OD-08 no longer carries the two low/medium risk acceptances that expired 2026-12-31.

---

## 9. Isolation and hygiene

- Copy created with the prescribed `robocopy … /XD ".git" "storage\logs" /XF ".env.production"` (exit 1 = success). That command copies the dev `.env`; its values were read **in memory only** by the secret scan and were never printed, quoted or written to any artefact. The real `.env.production` was excluded.
- `D:\Web 59\company59-cms\composer.json` SHA-256 still `d4abb2710bb1a53a…` and `composer.lock` still `1d05da15…`; modification timestamps unchanged (2026-10-20). The owner tree is byte-identical on the B-07 surface.
- Real `.env.production` was neither copied nor modified. No production DB, mail send or deployment.
- Temporary `config.php` cache (contains env values) was removed with `php artisan optimize:clear`; only `packages.php`/`services.php` remain in `bootstrap/cache`.

---

## 10. Staging runbook (exact next commands)

```bash
# 0. Prereq: staging has PHP 8.3 (or 8.4) CLI+FPM and MySQL 8 reachable.
php -v

# 1. Branch and apply the five files (from the temp copy / this report's diffs)
git checkout -b b07/laravel-12
# copy: company59-cms/composer.json, composer.lock, tests/Feature/AuthSessionHardeningTest.php,
#       security/audit-allowlist.json, .github/workflows/ci.yml

# 2. Install exactly the lock
cd company59-cms
composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev

# 3. Prove the audit is clean and the gate passes
composer audit --locked --format=json > ../build/composer-audit.json
php ../security/audit-gate.php ../build/composer-audit.json

# 4. Build caches (must all succeed)
php artisan config:cache && php artisan route:cache && php artisan view:cache

# 5. No new migrations expected: confirm nothing pending, then run
php artisan migrate:status
php artisan migrate --force

# 6. Full suite on MySQL 8 (this is the acceptance test that is NOT RUN here)
DB_CONNECTION=mysql DB_HOST=… DB_DATABASE=company59_test DB_USERNAME=… DB_PASSWORD=… \
  php artisan test --compact

# 7. Production-config gate (will still FAIL until B-02/B-03 are done on the real env)
php artisan deploy:verify --full --strict

# 8. Load test + DAST against staging
#    k6/ab: home, project detail, news detail, /api/v1/*, admin login
#    OWASP ZAP baseline: authenticated + anonymous

# 9. Browser QA: admin login, dashboard, project CRUD, media upload, public pages

# 10. Blue/green cutover; keep the L10 tag; watch logs/queue for 24 h.
```

CI after the merge: `audit` (green, empty allowlist), `php-lint`, `test` (SQLite, PHP 8.3), `test-mysql` (MySQL 8, PHP 8.3). Mark `audit` and `test-mysql` as required checks.

---

## 11. Effort

| Phase | Effort |
|---|---|
| Spike + isolated upgrade + SQLite verification (this card) | **~0.5 pd** (measured) |
| Staging PHP 8.3/MySQL, load test, DAST, browser QA, cutover | **~3–6 pd** |
| Plan estimate for full B-07 acceptance | 15–25 pd (includes the full regression/DAST programme) |

---

## 12. Evidence index

Under `_b07/` in the workspace:

`composer-audit-baseline.json`, `composer-audit-after.json`, `composer-audit-locked-after.json`, `composer-audit-final.json`,
`composer-update-dryrun-12.txt`, `composer-update-12.txt`, `l13-resolution.txt`, `l12-php84-resolution.txt`,
`test-baseline.txt`, `test-after-12.txt`, `test-after-12-run2.txt`, `test-final.txt`, `deploy-verify-after-12.txt`,
`routes-after-12.json`, `php-modules.txt`, `serve-out.txt`, `serve-err.txt`,
`B07-UPGRADE.patch`, `baseline/composer.json`, `baseline/composer.lock`, `changed-files.json`,
`l13-spike/composer.json`, `l12-php84-spike/composer.json`.

**Verification statement:** every PASS above is backed by a command executed in the isolated copy and stored in that index. MySQL, PHP 8.3/8.4 execution, load, DAST and staging are **NOT RUN** and are not claimed.
