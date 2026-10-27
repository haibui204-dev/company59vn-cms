# Database least privilege — CMS

**Card:** B-11 (policy + templates) · **Runbook owner:** B-17 (OD-21)
**Date:** 2026-10-27 · **Status:** template only — **no grant was executed.**
No production DB was touched; no password is recorded here.

## 1. Requirement

The application must not connect as `root`, and backup/reporting must not share
the application account. The checked local configuration uses the default
`DB_USERNAME`/`DB_PASSWORD`; production values are owner-managed and were not
read for this card.

## 2. Accounts

| Account | Used by | Scope | Never allowed |
|---|---|---|---|
| `c59_app` | PHP-FPM/web app | CMS schema, DML only | `GRANT`, `DROP DATABASE`, `FILE`, `SUPER`, `PROCESS`, `REPLICATION` |
| `c59_backup` | B-06 backup job | `SELECT`, `LOCK TABLES`, `SHOW VIEW`, `EVENT`, `TRIGGER` on the CMS schema | `INSERT`/`UPDATE`/`DELETE`, `DROP` |
| `c59_readonly` (optional) | reporting/BI | `SELECT` only, read replica | writes |
| owner/admin | maintenance window only | separately custodied | day-to-day app use |

Use one schema per environment (`company59_cms`), a strong unique password per
account, TLS (`REQUIRE SSL`), and rotate on staff change. Do not reuse the
OpenCart account and do not grant global privileges.

## 3. Grant templates (run by the owner/B-17, not by this card)

```sql
-- Application
CREATE USER 'c59_app'@'%' IDENTIFIED BY '<from-secret-manager>';
GRANT SELECT, INSERT, UPDATE, DELETE ON company59_cms.* TO 'c59_app'@'%';

-- Backup
CREATE USER 'c59_backup'@'%' IDENTIFIED BY '<from-secret-manager>';
GRANT SELECT, LOCK TABLES, SHOW VIEW, EVENT, TRIGGER ON company59_cms.* TO 'c59_backup'@'%';

-- Optional reporting
CREATE USER 'c59_readonly'@'%' IDENTIFIED BY '<from-secret-manager>';
GRANT SELECT ON company59_cms.* TO 'c59_readonly'@'%';

FLUSH PRIVILEGES;
```

`GRANT OPTION` is never used. The passwords are created in the provider's secret
manager, not in this repository, a ticket, or a shell history.

## 4. Verification checklist (B-17 / G5-B)

- [ ] `SELECT CURRENT_USER()` from the app returns `c59_app@…`, not `root`.
- [ ] `SHOW GRANTS FOR CURRENT_USER()` contains only the DML grants above.
- [ ] `SELECT ... INTO OUTFILE` fails for the app account.
- [ ] `CREATE DATABASE` / `DROP DATABASE` fails for the app account.
- [ ] Backup account can `SELECT` and `LOCK TABLES` but cannot `DELETE`.
- [ ] TLS is required for both accounts (`SHOW STATUS LIKE 'Ssl_cipher'`).
- [ ] Credentials rotate on a documented schedule; old passwords are revoked.
- [ ] `.env` is excluded from backups (B-06) and never printed by deploy checks.

## 5. Relationship to B-11 and B-17

- B-11 adds the **integrity checks** (`cms:data-integrity`) and documents the
  split. It does not create users or change grants.
- B-17 owns the provider-specific runbook, WAF/monitoring and the actual grant
  execution. OD-21 remains open.
- `config/database.php` already supports separate credentials via env; nothing
  in the application needs a code change for the split.
