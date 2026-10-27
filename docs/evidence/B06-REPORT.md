# B06-REPORT.md — Backup and restore hardening (B-06 / P0-6)

**Card:** B-06 only (backup/restore hardening)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete** (code/config slice; MySQL dump/restore path **NOT RUN**; OD-11 provider/key custody still open)
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b06-apply-backup-20261027`
**Plan:** `PLAN-REVISED.md` §0.8, §5 B-06, §7.3, §9 (OD-11); audit `OPENCODE-CMS-AUDIT.md` P0-6
**Baseline:** `a52f3e31d3fce628597e3f96e701a364785a9de4` (from B-01; not re-resolved — `.git` is excluded from the isolated copy)
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b06-20261027-135030`
**App root in copy:** `...\c59-b06-20261027-135030\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited** (read-only; B-06 only)
**Evidence:** `...\c59-b06-20261027-135030\docs\evidence\b06\`

B-04b and B-07..B-18 were **not started**. No production access, production database, mail send or deployment occurred. The real `.env.production` was not copied, read, printed or modified. No real offsite provider or production encryption key was configured; all keys/archives in this evidence are throwaway test fixtures.

---

## 1. What changed (18 intentional files)

| # | Path | Type | Why |
|---|---|---|---|
| 1 | `company59-cms/config/backup.php` | **new** | Env-driven local target, retention, encryption method/key path, private-CV/public-upload paths, mysqldump options, offsite hook, alert webhook, schedule, RPO/RTO |
| 2 | `company59-cms/app/Services/Backup/BackupEncryptor.php` | **new** | Streaming AES-256-CTR + HMAC-SHA256 (encrypt-then-MAC over header + ciphertext), HKDF key separation, authenticated envelope, key generation and public-root guard |
| 3 | `company59-cms/app/Services/Backup/DatabaseDumper.php` | **new** | MySQL native `mysqldump --single-transaction --routines --triggers` via short-lived option file; SQLite `VACUUM INTO`; explicit local/testing JSON fallback only |
| 4 | `company59-cms/app/Services/Backup/BackupManager.php` | **new** | Orchestrates dump, media, manifest/checksums, encryption, local move, sidecar, offsite hook and retention |
| 5 | `company59-cms/app/Services/Backup/BackupAlerter.php` | **new** | Critical log + audit-friendly failure hook; optional secret-free webhook (B-17 receiver) |
| 6 | `company59-cms/app/Services/Backup/OffsiteUploader.php` | **new** | Disabled-by-default S3-compatible/object-lock upload hook for archive + `.sha256` sidecar; verifies existence and size |
| 7 | `company59-cms/app/Services/Backup/RestoreDrill.php` | **new** | Scratch SQLite/MySQL restore, HMAC/sidecar/checksum verification, `.env` exclusion, path-traversal guard, table-count and media-count checks |
| 8 | `company59-cms/app/Console/Commands/BackupApplicationCommand.php` | modified | Rewritten `app:backup`: no `.env`, private CVs + uploads, manifest, encryption, offsite, pruning; keeps `--include-uploads` as a legacy alias |
| 9 | `company59-cms/app/Console/Commands/RestoreDrillCommand.php` | **new** | `cms:restore-drill` CLI, human/JSON output, explicit scratch target, no production DB writes |
| 10 | `company59-cms/app/Console/Commands/GenerateBackupKeyCommand.php` | **new** | `cms:backup-key` operator key generation outside `public/`; never prints key material |
| 11 | `company59-cms/app/Console/Kernel.php` | modified | Daily DB backup at 01:30 and weekly full backup Sunday 02:30 (Asia/Ho_Chi_Minh), overlap guard |
| 12 | `company59-cms/tests/Feature/BackupHardeningTest.php` | **new** | 8 tests: no `.env`, CVs/uploads, checksums, encryption/tamper/header tamper, scratch restore, failure alert, offsite hook, schedule, key custody |
| 13 | `company59-cms/tests/Feature/BackupCommandTest.php` | modified | Uses a temporary test key/target and database-only backup; still asserts `backup_created` |
| 14 | `company59-cms/.env.example` | modified | Commented backup variables (no secrets) |
| 15 | `company59-cms/.env.production.example` | modified | Commented backup variables; offsite remains disabled until OD-11 |
| 16 | `.gitignore` | modified | Ignore `storage/backup-keys/`, `*.key`, `*.enc` |
| 17 | `docs/deployment/backup-restore.md` | **new** | RPO/RTO, key custody/rotation, offsite/object lock, schedule, failure alerts, restore drill and incident restore procedure |
| 18 | `docs/deployment/production-runbook.md` | modified | Links the backup/restore runbook and states the drill evidence requirement |

`composer.json`, `composer.lock`, routes, views, controllers, migrations, seeders and `phpunit.xml` are unchanged. The file-level change list is `docs/evidence/b06/change-manifest.txt` and the per-file SHA-256 manifest is `docs/evidence/b06/change-manifest.sha256`; there is no `git diff` because the copy intentionally excludes `.git` (B0 workspace rule).

### 1.1 Design notes

- **Database primary path:** MySQL/MariaDB uses the native client with `--single-transaction --routines --triggers --skip-lock-tables --no-tablespaces --hex-blob` and a 0600 temporary option file (password never appears on the command line or in process arguments). SQLite uses `VACUUM INTO` for a consistent single-file snapshot.
- **JSON fallback:** the old in-memory row dump is retained only behind `--json-fallback`, restricted to `local/testing`, marked `restorable=false` in the manifest, and reported as NOT RUN by the drill. It is not a production path.
- **Files:** a full backup includes `storage/app/private/cv` (private candidate PII), `public/uploads`, and `storage/app/public`. `.env`, `.env.*` and any `.env*` basename are skipped at every level. The archive contains no environment file.
- **Manifest/checksums:** `manifest.json` records schema, type, DB metadata, per-group counts, totals, checksum-file hash, encryption method, RPO/RTO and `environment_files.included=false`; `checksums.sha256` contains one SHA-256 per archived file. The sidecar `...zip.enc.sha256` covers the encrypted artifact itself.
- **Encryption:** `openssl-aes-256-ctr-hmac-sha256`; random 16-byte salt/IV, HKDF-SHA256 separation, HMAC over the envelope header and ciphertext, `.part` file only renamed after authentication. The key must be outside `public/`; the encryptor enforces this on every read/write and `cms:backup-key` refuses public paths. No key is committed or printed.
- **Offsite:** disabled by default (`BACKUP_OFFSITE_ENABLED=false`) with the reason `OD-11 pending`. Enabling it uploads the encrypted archive and sidecar to a configured Laravel disk and verifies object existence/size; object lock remains a provider bucket policy.
- **Failure alerting:** every failure writes a `critical` log line, an audit `backup_failed` row and (when configured) a small webhook payload. The payload allowlists only event/stage/type/application/environment/timestamp and contains no credentials or PII.
- **Schedule:** `schedule:list` registers `app:backup --type="database"` daily at 01:30 and `app:backup --type="full"` weekly Sunday at 02:30, each with `withoutOverlapping(180)`.

---

## 2. Verification

Raw outputs are in `docs/evidence/b06/`; every number below is from those files.

| # | Command | Result | Evidence |
|---|---|---|---|
| 1 | Baseline `php artisan test --compact` before changes | **PASS** — 306 tests / 1,442 assertions | B-01/B-02 baseline; re-ran in this copy before edits |
| 2 | Final `php artisan test --compact` | **PASS** — **314 tests / 1,522 assertions**, exit 0 (74.68 s) | `artisan-test-final.txt` |
| 3 | `php -l` on 13 changed PHP files | **PASS** — no syntax errors in any file | `php-lint.txt` |
| 4 | `php artisan schedule:list` | **PASS** — 3 jobs, including daily DB and weekly full | `schedule-list.txt` |
| 5 | Full backup `php artisan app:backup --type=full` | **PASS** — 93 tables, 112 files, 29.05 MB encrypted archive | `backup-run.txt` |
| 6 | Independent archive/checksum inspection | **PASS** — 114 entries, 112/112 checksums, 0 missing/mismatch, 0 `.env`, 0 unsafe paths | `archive-inspection.txt`, `zip-entry-inspection.txt` |
| 7 | Encryption/decryption round-trip + tamper | **PASS** — hash match, no plaintext in ciphertext, tamper detected, no partial output | `encryption-roundtrip.txt` |
| 8 | `php artisan cms:restore-drill <archive> --scratch-db=...` | **PASS** — 12/12 checks; SQLite `integrity_check=ok`, 93 tables; production DB untouched | `restore-drill.txt` |
| 9 | Scratch SQLite direct check | **PASS** — `INTEGRITY=ok`, `TABLES=93` | `scratch-sqlite-check.txt` |
| 10 | MySQL dump/restore path | **NOT RUN** — no server listening; client 10.4.32 present | `mysql-path.txt` |
| 11 | `deploy:verify --full` (local env) | **FAIL (expected)** — pre-existing B-02/B-03 issues (`APP_DEBUG`, `APP_ENV`, mail `log`, session encryption, trusted proxies, HTTPS URL, demo content); no backup failure | `deploy-verify-full-local.txt` |

### 2.1 Full suite

```text
Tests:    314 passed (1522 assertions)
Duration: 74.68s
```

Baseline was 306 / 1,442. Delta: **+8 tests / +80 assertions**, 0 failures, 0 errors. `phpunit.xml` uses SQLite (`database/testing.sqlite`), as in the baseline; MySQL suite remains **NOT RUN** because no MySQL server is available.

### 2.2 PHP lint

13 changed PHP files linted; all returned `No syntax errors detected`:

`config/backup.php`; the six `app/Services/Backup/*` classes; `BackupApplicationCommand`, `RestoreDrillCommand`, `GenerateBackupKeyCommand`; `app/Console/Kernel.php`; the two backup test files.

### 2.3 Schedule

```text
0  0 * * *   php artisan cms:cleanup-temp
30 1 * * *   php artisan app:backup --type="database"
30 2 * * 0   php artisan app:backup --type="full"
```

`Next Due` values in the raw output confirm the timezone is applied. Registration is not proof the host cron runs; the runbook requires host-cron verification and `backup_created` audit evidence.

### 2.4 Backup run

- Type: `full`
- Archive: `company59_backup_full_2026-10-27_142336_loi9.zip.enc`
- Size: **30,463,817 bytes** (29.05 MB)
- Archive SHA-256: `5e5d514cd84f1911b9bd14f1c37bbc55b025ce706b1fb8602d4a816d7993efdd`
- Key fingerprint (throwaway test key): `a9567db6c57ccecd`
- Database: `sqlite / sqlite-snapshot / 93 tables`
- Private CVs: **1** (synthetic `B06_TEST_CV.pdf`, 52 B — not real candidate data)
- Public uploads: **108** files (29.07 MB, including `uploads/.htaccess`)
- Public storage: **1** file (`.gitkeep`)
- Offsite: **SKIPPED (OD-11 pending)**
- Audit: `backup_created` recorded

### 2.5 Archive inspection

- ZIP entries: **114** = 112 checksummed files + `manifest.json` + `checksums.sha256`.
- `.env` entries: **0**; secret-name hits (`APP_KEY`, `DB_PASSWORD`, `MAIL_PASSWORD`, `AWS_SECRET_ACCESS_KEY`, private-key markers): **0**.
- Checksums: **112/112 verified**, 0 missing, 0 mismatched, 0 unlisted.
- Sidecar matches the archive hash.
- `private/cv/B06_TEST_CV.pdf` present; 108 upload files extracted, including `uploads/.htaccess`; 1 public-storage file.
- No absolute paths, no `..` entries, no symlinks in the extracted set.
- `manifest.json` records `environment_files.included=false`; `config/runtime.json` contains non-secret settings only (app/env/debug/timezone, drivers, RPO/RTO).

### 2.6 Encryption round-trip

```text
PLAINTEXT_SHA256=d4a779fabbc9a3716be18e582aefdaeba4eba95f6dde23ad13208cb6b87cadeb
ENCRYPTED_SHA256=2d1ca93b20067252aef40471c6231bf71e4980a3a8d3d855b6153d998e2a71e7
DECRYPTED_SHA256=d4a779fabbc9a3716be18e582aefdaeba4eba95f6dde23ad13208cb6b87cadeb
ROUNDTRIP_MATCH=true
CIPHERTEXT_CONTAINS_PLAINTEXT=false
ENVELOPE_MAGIC=C59BKP02
TAMPER_DETECTED=true
TAMPER_ERROR=Backup authentication failed: the archive was modified or truncated.
TAMPER_OUTPUT_EXISTS=false
```

The PHPUnit test also covers a single-byte ciphertext tamper and a single-byte header tamper, and asserts no output file is left behind. The header is included in the HMAC so salt/IV/method changes cannot silently produce unauthenticated plaintext.

### 2.7 Restore drill (scratch SQLite)

`cms:restore-drill` ran against the full encrypted archive and reported **12/12 PASS**:

- archive readable; sidecar hash matches; encryption MAC verified;
- extraction rejects traversal/symlinks;
- manifest `c59-backup/1`; no `.env`; 112/112 checksums; manifest totals match; file groups match;
- SQLite snapshot restored into `...\b06-evidence\scratch.sqlite`; `integrity_check=ok`; 93 tables (same as manifest);
- temporary extraction cleaned; production/application database not modified.

Direct check of the scratch file: `INTEGRITY=ok`, `TABLES=93`.

### 2.8 MySQL path — NOT RUN

- `C:\xampp\mysql\bin\mysqldump.exe --version` → `mysqldump.exe Ver 10.19 Distrib 10.4.32-MariaDB, for Win64 (AMD64)`.
- `mysqladmin ping` → exit **1**, `Can't connect to MySQL server on 'localhost' (10061)`.
- No MySQL service is registered on this host.
- Therefore the MySQL dump (schema/data/routines/triggers) and MySQL scratch restore are **NOT RUN**. The code path is implemented, linted and covered by the option-list test; it was not executed against a server. It must be run on staging before G5-B.

### 2.9 Failure alerting and offsite hooks

- `test_backup_failure_raises_alert_and_records_audit`: a missing key causes exit 1, a `backup.failed` webhook POST via `Http::fake()`, a `backup_failed` audit row, and no archive.
- `test_offsite_hook_uploads_encrypted_archive_and_sidecar_when_enabled`: with `Storage::fake('backup-offsite')` and offsite enabled, both the archive and `.sha256` sidecar are present at `company59/backups/...`.
- Production default remains **offsite disabled**; the `backup_created` audit row records `offsite.status=skipped` until OD-11 supplies the provider.

### 2.10 No `.env` values in generated artifacts

- The command never adds `.env`/`.env.*`; the archive has **0** environment-file entries.
- The sanitized runtime manifest contains no environment-file content and no secret names/values.
- The report and evidence do not print `.env` values; no credential was read or copied into the copy.
- The only key/archive in evidence are labelled throwaway test fixtures outside `public/`; they are not production material.

---

## 3. Tests added

`tests/Feature/BackupHardeningTest.php` (8 tests):

1. Full archive includes private CVs + public uploads, never `.env`; checksums and manifest verified.
2. Encryption/decryption round-trip, ciphertext contains no plaintext, ciphertext tamper and header tamper detection.
3. Restore drill into a scratch SQLite database; production DB untouched.
4. Backup failure raises webhook alert + `backup_failed` audit; no artifact.
5. Offsite hook uploads encrypted archive + sidecar when enabled (fake disk).
6. Schedule contains daily DB and weekly full jobs at the expected cron expressions.
7. MySQL native dump config includes `--single-transaction`, `--routines`, `--triggers`, `--hex-blob`.
8. Key command writes a 32-byte key outside the web root and refuses a `public/` path.

`tests/Feature/BackupCommandTest.php` was updated to use a temporary test key/target and still asserts the `backup_created` audit trail.

---

## 4. Remaining OD-11 decisions

1. Offsite provider, region, bucket, credential owner and access policy.
2. Object-lock mode and retention (e.g. governance/compliance, 90 days).
3. Encryption-key custody: named custodians, offline escrow location, rotation window.
4. Final RPO/RTO acceptance (defaults 24 h / 8 h; schedule is configurable).
5. Alert receiver/escalation route (B-17 wires the real endpoint).

Until these are answered, the offsite hook remains disabled and the key path is a documented placeholder. Do not report the backup set as production-complete.

---

## 5. Rollback

- **Code/config:** revert the 18 files listed in `docs/evidence/b06/change-manifest.txt`; keep the previous `BackupApplicationCommand` until the new one is accepted. No database migration or production data change was made.
- **Artifacts:** delete generated `storage/app/backups/*.zip.enc`, `*.sha256`, `storage/backup-keys/` and temp drill directories. Do not delete existing production backups.
- **Schedule:** reverting `app/Console/Kernel.php` removes the two `app:backup` events; `cms:cleanup-temp` remains.
- **Old backups:** archives produced by the old command are unencrypted ZIPs without a manifest/checksums; `cms:restore-drill` will warn/fail on them. Keep the old command available until the new format is accepted, as required by the plan.

No production data was changed, so rollback has no data risk.

---

## 6. G2 / limitations

- **Exact workspace:** isolated copy above; owner checkout untouched. `.git` was excluded per B0, so no `git diff --check`; a per-file SHA-256 manifest is attached.
- **Tests:** 314 / 1,522, 0 regressions; SQLite only. MySQL suite/restore **NOT RUN** (no server). Browser QA not applicable (no user-visible UI change).
- **Independent review:** G4 pending (`c59-review`).
- **deploy:verify --full:** local env still FAILs on pre-existing B-02/B-03 items; backup config is not yet part of that gate. G5-B still requires a production-config pass, offsite object present/immutable, and a recorded restore drill (including MySQL/CVs).
- **Offsite object-lock:** provider-side policy is not configured and cannot be tested without OD-11.

---

## 7. Post-apply verification (parent session, 2026-10-27)

- **Applied:** 18 B-06 files copied into `D:\Web 59` after isolated verification; the two env templates were merged with the B-04b CSP block rather than overwritten.
- **Backup:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b06-apply-backup-20261027`
- **Full suite after B-06 apply:** **353 passed / 1,729 assertions**; after B-04c the same tree is **360 / 1,759**.
- **MySQL path:** still **NOT RUN** (no local server). Must run on staging before G5-B.
- **Offsite/key:** still disabled/placeholder until OD-11.
- **Real `.env.production`:** not modified.

## 8. Next cards

- **B-07** (supported Laravel/PHP): depends on this verified backup; still **not started** (critical advisory remains).
- **B-09** (homepage/API limits, sitemap/redirect cache, view-counter throttle): next P1 card.
- **B-12** (AV scanning, PDF headers, execution deny, asset versioning, error pages): upload/CV hardening; coordinate with the private-CV backup path.
- **B-17** (WAF/CDN, monitoring/alerts, DB least privilege, incident runbook): wire the backup-failure webhook/escalation and offsite provider.

Raw evidence: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b06-20261027-135030\docs\evidence\b06\`.
