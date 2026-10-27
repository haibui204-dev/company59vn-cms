# Backup and restore runbook (Company 59 CMS)

Card: **B-06 / P0-6**. Status: code and configuration applied; offsite provider,
key custody and final RPO/RTO sign-off remain **OD-11**. The MySQL restore path
is implemented but **NOT RUN** on this workstation because no MySQL server is
running. This is not a launch-readiness attestation; see
[`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

Incident handling around a failed backup/restore:
[`../operations/incident-response.md`](../operations/incident-response.md) §5.5.

## 1. Objectives and schedule

| Item | Default | Configuration |
|---|---|---|
| RPO (maximum data loss) | **24 hours** | `BACKUP_RPO_HOURS` |
| RTO (restore service) | **8 hours** | `BACKUP_RTO_HOURS` |
| Daily database backup | **01:30** Asia/Ho_Chi_Minh | `BACKUP_DATABASE_AT` |
| Weekly full backup | **Sunday 02:30** Asia/Ho_Chi_Minh | `BACKUP_FULL_AT`, `BACKUP_FULL_DAY` (0 = Sunday) |
| Local retention | 30 days, minimum 7 archives | `BACKUP_LOCAL_RETENTION_DAYS`, `BACKUP_LOCAL_KEEP_MINIMUM` |
| Offsite retention | 90 days (provider lifecycle) | `BACKUP_OFFSITE_RETENTION_DAYS` |
| Overlap guard | 180 minutes | `BACKUP_OVERLAP_MINUTES` |

The schedules are registered in `app/Console/Kernel.php`:

```text
30 1 * * *   php artisan app:backup --type="database"
30 2 * * 0   php artisan app:backup --type="full"
```

Verify with `php artisan schedule:list`. The production host must invoke
`php artisan schedule:run` every minute (cron or the hosting control panel).
`schedule:list` showing the jobs is not proof that the scheduler is running;
check the host cron and the backup audit rows.

## 2. What a backup contains

A **full** archive contains:

- `database/` — SQLite snapshot (`VACUUM INTO`) or `mysql.sql` from
  `mysqldump --single-transaction --routines --triggers` (schema + data).
- `private/cv/` — candidate CVs from `storage/app/private/cv` (or
  `BACKUP_PRIVATE_CV_PATH`). These are PII and are never web-served.
- `uploads/` — public uploads from `public/uploads`, including dotfiles such as
  `uploads/.htaccess` (`.env*` remains excluded).
- `storage/public/` — the Laravel public storage disk, when present.
- `config/runtime.json` — non-secret runtime settings only.
- `manifest.json` — counts, hashes, database metadata, RPO/RTO.
- `checksums.sha256` — one SHA-256 per archived file.

A **database** archive contains the database dump plus the manifest/checksums
and runtime configuration; it is the daily job.

**Environment files are never archived.** `.env`, `.env.*` and any file whose
basename starts with `.env` are skipped at every level, including inside media
directories. The manifest records `environment_files.included = false`. Do not
"fix" a failed restore by adding `.env` to an archive; rebuild configuration
from `.env.production.example` and the secret store.

Backups contain candidate PII. Treat every archive as **Restricted**: encrypted
at rest, access limited to the backup operators, no copies in email or chat.

## 3. Encryption and key custody

Default method: `openssl-aes-256-ctr-hmac-sha256`.

- AES-256-CTR for confidentiality, HMAC-SHA256 over the ciphertext for
  integrity/authenticity (encrypt-then-MAC), HKDF-SHA256 key separation.
- Every archive has a random 16-byte salt and IV. A modified or truncated
  archive fails authentication; decryption writes to a `.part` file and never
  publishes a partial plaintext archive.
- The encrypted artifact is `...zip.enc`; the sidecar `...zip.enc.sha256`
  carries the archive-level SHA-256.

The key is a 32-byte value, accepted as 32 raw bytes or base64. Generate it
**once** with the application, then move it off-host:

```bash
php artisan cms:backup-key --path=/etc/company59/backup/backup.key
```

Rules:

1. The key path must be **outside the public web root**. The command refuses a
   path under `public/` and the encryptor re-checks on every read/write.
2. Store at least two offline escrow copies (e.g. sealed envelope in a safe and
   a password manager entry held by a second custodian). The server copy is a
   working copy, not the escrow.
3. Never commit the key, paste it into a ticket, or include it in the backup.
   `storage/backup-keys/`, `*.key` and `*.enc` are git-ignored.
4. Record `BACKUP_ENCRYPTION_KEY_ID` when rotating. The key id is stored in the
   envelope header and manifest, so old archives identify their key.
5. Rotation: create the new key, take a fresh backup with it, verify a restore
   drill, retain the old key until all archives encrypted with it have expired,
   then destroy the old key through the escrow procedure.
6. **Losing every copy of a key makes its backups unrecoverable.** There is no
   back door.

`BACKUP_ENCRYPTION_METHOD=none` is accepted only in local/testing, or in
production with the explicit `BACKUP_ALLOW_UNENCRYPTED=true` exception. Do not
use it for production data.

## 4. Offsite copy (OD-11 pending)

Offsite upload is **disabled by default** (`BACKUP_OFFSITE_ENABLED=false`) until
OD-11 supplies the provider, bucket, credentials, key custody and retention.
When enabled, the encrypted archive and its `.sha256` sidecar are uploaded to
the configured Laravel filesystem disk (S3-compatible or equivalent); the local
copy is retained. The hook verifies that the objects exist and that their size
matches the local files.

3-2-1 requirement:

- **3** copies: production data + local backup + offsite backup.
- **2** media/hosts: application host and object storage.
- **1** offsite copy, ideally with **object lock / immutability** for at least
  the retention window. Object lock is a provider bucket policy; the
  `BACKUP_OFFSITE_OBJECT_LOCK_DAYS` value is recorded for the provider setup and
  is not a substitute for enabling the policy.

Enable only after the provider decision:

```dotenv
BACKUP_OFFSITE_ENABLED=true
BACKUP_OFFSITE_DISK=s3
BACKUP_OFFSITE_PATH=company59/backups
BACKUP_OFFSITE_OBJECT_LOCK_DAYS=90
BACKUP_OFFSITE_RETENTION_DAYS=90
```

The S3 disk uses the existing `filesystems.disks.s3` configuration. Use a
dedicated write-only backup credential, not the application's general bucket
credential. Test with a non-production bucket first. The offsite object must
still be present and immutable after the retention test; a successful upload
message is not sufficient evidence.

## 5. Failure alerting

Every failure:

- writes a `critical` log line (`Backup failure`);
- records `backup_failed` in `audit_logs` with the type and a bounded error;
- sends a secret-free `backup.failed` event through the B-17 operations hook.

Delivery precedence (B-17):

1. `OPS_ALERT_WEBHOOK_URL` when `OPS_ALERTS_ENABLED=true` — the shared
   operations receiver for backup, 5xx, mail, queue and login alerts;
2. otherwise `BACKUP_ALERT_WEBHOOK_URL` (B-06 fallback while OD-21 is open);
3. otherwise log-only (no network call).

Production requires an HTTPS receiver. The payload contains `event`,
`severity`, `application`, `environment`, `stage`, a bounded error string, a
small allowlisted context and a timestamp. Secret-looking keys (`password`,
`token`, `api_key`, `authorization`, `cookie`, `dsn`, …) are dropped and
secret-looking values are redacted by `App\Services\Operations\OperationsAlertHook`.
A webhook failure never masks the backup failure. B-17 wires the real receiver
and escalation policy; until then, monitor the critical log and the
`backup_failed` audit rows. The full alert-rule table is in
[`docs/deployment/production-runbook.md`](production-runbook.md) §9.6.

A backup run is only successful when the command exits 0 and `backup_created`
is present. A skipped offsite copy is not a failure while OD-11 is open, but it
is a **G5-B blocker** until the provider is configured.

## 6. Routine commands

```bash
# Full backup (database + private CVs + public uploads)
php artisan app:backup --type=full

# Daily database-only backup
php artisan app:backup --type=database

# Skip offsite or pruning for a one-off maintenance run
php artisan app:backup --type=full --no-offsite --no-prune

# Local/testing last resort only; not restorable with standard tooling
php artisan app:backup --type=full --json-fallback

# Verify an archive and restore it into a scratch target
php artisan cms:restore-drill
php artisan cms:restore-drill storage/app/backups/<archive>.zip.enc \
  --scratch-db=storage/app/temp/drill.sqlite --force

# MySQL drill: explicitly named, empty scratch database (never the app DB)
php artisan cms:restore-drill <archive>.zip.enc --scratch-db=company59_restore_drill

# Keep/extract for inspection
php artisan cms:restore-drill <archive>.zip.enc --keep --extract-to=/secure/inspection
```

The drill never writes to the configured application database. For SQLite it
refuses a scratch path equal to the configured database; for MySQL it refuses
the configured database name. `--require-db-restore` makes a skipped database
restore a failure, which is the right setting for a release drill.

## 7. Restore drill (before launch and monthly)

A drill is evidence, not a demo. Record date, operator, archive name, archive
SHA-256, key fingerprint, checksum count, database table count and the PASS /
FAIL / NOT RUN result.

1. Copy the archive and its `.sha256` sidecar to an isolated host or scratch
   directory. Do not restore over production.
2. Verify the sidecar:
   - Linux: `sha256sum -c <archive>.sha256`
   - Windows: `Get-FileHash <archive> -Algorithm SHA256`
3. Decrypt and verify all internal checksums during the drill. The drill checks
   authentication, manifest, every `checksums.sha256` entry, absence of `.env`,
   private-CV/public-upload counts and the database restore.
4. SQLite: verify `PRAGMA integrity_check = ok` and the table count. MySQL:
   restore into an empty, explicitly named scratch database and compare the
   table count. If no MySQL server/client is available, mark the MySQL path
   **NOT RUN** with the reason; never call it PASS.
5. Verify at least one private CV downloads through the admin flow after the
   restored files are placed in a scratch copy of the application. Do not open
   candidate files outside the authorised process.
6. Record the result in the release evidence. A drill with an unrecoverable
   archive is a failed gate, not a warning.

## 8. Restore procedure (incident)

**Stop writes first.** Announce maintenance, stop the queue worker and web
traffic, and take a safety copy of the current database/files before changing
anything.

### 8.1 Get the material

- Newest local archive, or the offsite object if the host is lost.
- The matching `.sha256` sidecar.
- The encryption key from escrow (verify the key id/fingerprint).
- This runbook and the incident ticket.

Verify the sidecar, then decrypt into a scratch directory. The
`cms:restore-drill` command performs decryption and checksum verification
without touching the application database; use `--extract-to` to keep the
verified tree.

### 8.2 Restore the database

**SQLite**

1. Stop PHP-FPM/web and queue workers.
2. Preserve the current `database/database.sqlite` (rename with a timestamp).
3. Copy the extracted `database/database.sqlite` into place.
4. Set ownership/permissions to the application user; keep the directory
   outside the web root.
5. Run `PRAGMA integrity_check` and a table count before starting the app.
6. Start the app, run `php artisan config:clear`, and verify login, a CV
   download, an upload and the public pages.

**MySQL/MariaDB**

1. Create an empty database (or use the recovery instance), with the same
   charset/collation (`utf8mb4` / `utf8mb4_unicode_ci`) and a dedicated user.
2. Import the extracted `database/mysql.sql` with the `mysql` client. Use an
   option file for credentials, never `-p<password>` on the command line.
3. Verify table count, routines/triggers, and run a small read query per core
   module.
4. Point the application at the restored database, clear config/cache, and
   verify login, CV download, uploads and public pages.
5. Keep the old database untouched until the incident is closed.

### 8.3 Restore files

1. `private/cv/` → `storage/app/private/cv/` (owner/group = application user,
   not web-readable).
2. `uploads/` → `public/uploads/` (preserve the existing `.htaccess` execution
   deny).
3. `storage/public/` → `storage/app/public/`.
4. Compare counts and hashes with the manifest/checksums; do not skip a mismatch
   because the site "looks fine".
5. Rebuild caches (`php artisan config:clear`, `php artisan cache:clear`) and
   re-run the backup command once the restored system is stable.

### 8.4 Post-restore

- `php artisan deploy:verify --full` (expect the documented pre-existing
  warnings only).
- Confirm the scheduler runs and the first post-restore backup completes.
- Confirm the offsite copy exists (once OD-11 is live).
- Record actual RPO/RTO achieved; if RTO was exceeded, open an incident action.
- Rotate any credential that may have been exposed during the incident.

## 9. Troubleshooting

| Symptom | Action |
|---|---|
| `Backup encryption key not found` | Restore the key from escrow to `BACKUP_ENCRYPTION_KEY_PATH`; do not generate a new key over an old archive. |
| `Backup authentication failed` | Archive was modified/truncated or the wrong key was used. Try the escrowed copy; do not restore it. |
| `mysqldump could not be executed` | Set `BACKUP_MYSQLDUMP_BINARY` to the absolute client path; verify DB privileges. JSON fallback is local/testing only. |
| `SQLite snapshot failed` | Stop writes and inspect disk space; use the documented stop-copy path, not a live file copy. |
| `Offsite upload failed` | Local archive is retained. Fix credentials/bucket policy and re-run the upload or a fresh backup. |
| Scheduler not running | Check host cron `* * * * * php /path/artisan schedule:run`; `schedule:list` only shows registration. |
| Restore drill says `NOT RUN` for MySQL | Start a scratch MySQL/MariaDB instance or supply an empty `--scratch-db`; this is not a pass. |

## 10. Open decisions (OD-11)

1. Offsite provider, region, bucket and credential owner.
2. Object-lock mode and retention (e.g. governance/compliance, 90 days).
3. Encryption-key custody: named custodians, escrow location, rotation window.
4. Final RPO/RTO acceptance; if 24 h/8 h are insufficient, change the schedule
   and document the cost.
5. Alert receiver and escalation route (B-17).

Until these are answered, the implementation is complete at the code/config
boundary: encryption, local backup, schedule, manifest/checksums, restore drill
and failure hook are in place; the offsite provider/key custody remain
placeholders and must not be represented as launch-ready.
