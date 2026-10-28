# Database portability gate — MariaDB 10.4 (MySQL-family)

**Date:** 2026-10-28 (Asia/Ho_Chi_Minh)
**Candidate:** `release-candidate-2026-10-28` + portability fixes
**Result:** **PASS on MariaDB 10.4.32**; **MySQL 8 remains NOT RUN** (no MySQL 8 binary,
Docker/Podman/WSL unavailable on this host). MariaDB is a MySQL-family proxy, not a
substitute for the CI `mysql:8.0` job.

---

## 1. Environment

| Item | Value |
|---|---|
| Engine | **MariaDB 10.4.32** (XAMPP), not MySQL 8 |
| PHP | 8.2.12 |
| Database | dedicated `company59_ci_mariadb`, `utf8mb4_unicode_ci` |
| Owner DBs | **not touched**; no owner/legacy database was migrated or dropped |
| Binaries | `mysqldump`/`mysql` from `C:\xampp\mysql\bin` via `BACKUP_*_BINARY` |
| Seed baseline | `migrate:fresh --seed --force` (same as CI) |

---

## 2. Results

| Run | Result | Evidence |
|---|---|---|
| Migrations + demo seeders | **PASS** | `migrate-fresh-seed.txt` |
| `cms:data-integrity` on fresh seed | **0 errors / 0 flags** | `data-integrity-fresh.txt` |
| Full suite (seeded MariaDB) | **587 passed, 1 skipped, 0 failed / 4,474 assertions** | `full-suite-mariadb-after-url-safety.txt` |
| Full suite (default SQLite) | **588 passed / 4,486 assertions** | `../release-freeze/full-suite-after-url-safety-fixed.txt` |
| Full suite (clean seeded SQLite) | **582 passed / 4,445 assertions** (pre-URL-safety run) | `../clean-seed-suite/full-suite-clean-sqlite-final.txt` |

The one skip is intentional: `test_restore_drill_restores_into_scratch_sqlite_only`
is SQLite-only; MySQL/MariaDB use the `mysqldump` restore path.

---

## 3. Defects found and fixed

### 3.1 Composite-key description models (real data-loss bug)

All 16 localized description models use `(entity_id, language_id)` primary keys and
declare `$incrementing = false`. Eloquent still defaulted the save key to `id`, so
`updateOrCreate()`/`save()` issued `where id is null`:

- **SQLite:** silently matched zero rows; English descriptions were never updated.
- **MariaDB/MySQL:** `SQLSTATE[42S22] Unknown column 'id'`.
- The demo seeder crashed on MariaDB and produced silently incomplete data on SQLite.

**Fix:** `App\Models\Concerns\HasCompositeKey` + `$compositeKey` on each description
model. Saves/deletes now constrain on the declared key columns. Regression test:
`test_composite_key_description_updates_persist_without_an_id_column`.

### 3.2 Encrypted MFA secret too long for MySQL

`mfa_secret` was `varchar(255)`, but Laravel's encrypted payload is ~300 chars.
SQLite ignores the limit; MariaDB raised `SQLSTATE[22001] Data too long`.

**Fix:** original migration now uses `text`; additive
`2026_10_28_000001_widen_mfa_secret_column` widens existing databases. Verified up
on MariaDB and SQLite.

### 3.3 CI MySQL job would have failed

`.github/workflows/ci.yml` bootstrapped MySQL with `migrate:fresh --force` (no
`--seed`), reproducing the 35 fixture-dependent failures found in the first run.
The job also relied on client tools for backup tests.

**Fix:** `migrate:fresh --seed --force` and an explicit `mysql-client` install step.
The job has still **never executed on GitHub**.

### 3.4 Test portability

| Test | Fix |
|---|---|
| Index existence queried `sqlite_master` unconditionally | `information_schema.statistics` on MySQL |
| Contact search asserted double-quoted `"subject"` | normalise `"`/`` ` `` before asserting |
| Slug `EXPLAIN` probed a missing slug (MariaDB optimises to “Impossible WHERE”) | probe an existing active slug and assert the unique index |
| SQLite scratch restore drill ran on MySQL | explicit skip unless `sqlite` |
| Backup audit asserted driver `sqlite` | assert the live connection driver |
| Leadership test user had no role → 403 | fixture now has `role = superadmin` |

---

## 4. Reproduce

```bash
# MariaDB / MySQL-family
cd company59-cms
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
DB_DATABASE=company59_ci_mariadb DB_USERNAME=root DB_PASSWORD= \
BACKUP_MYSQLDUMP_BINARY="C:/xampp/mysql/bin/mysqldump.exe" \
BACKUP_MYSQL_BINARY="C:/xampp/mysql/bin/mysql.exe" \
php artisan migrate:fresh --seed --force
DB_CONNECTION=mysql ... php artisan test --compact
```

For the CI gate, use the `test-mysql` job (MySQL 8.0 service) after this commit;
it is the authoritative MySQL 8 result.

---

## 5. Still NOT RUN

1. **MySQL 8.0** execution — this report is MariaDB 10.4 only.
2. GitHub Actions — the fixed workflow has not run.
3. Offsite/MySQL backup restore drill with a real dump (SQLite drill was exercised).
4. Production DB migration and grants.
5. PHP 8.3/8.4 runtime.

No production database, `.env.production`, mail, deployment or owner data was
touched. The dedicated MariaDB test database can be dropped with:
`DROP DATABASE company59_ci_mariadb;`
