# PII inventory — Company 59 CMS

**Card:** B-11 (data integrity and MySQL search) · **Date:** 2026-10-27
**Status:** inventory and proposed retention. **OD-13 (PII retention/migration) is PENDING.**
No data was read, exported or deleted while producing this inventory; only aggregate
counts and column names were inspected.

This document lists every store that can contain personal data, where it is used,
who can reach it, where it is exported or backed up, and what still needs an owner
decision. It is the checklist for the B-11 "PII inventory" verification item.

## 1. In-use PII stores

| # | Table / field group | Data | Purpose | Admin surface | Export | Backup | Retention status |
|---|---|---|---|---|---|---|---|
| 1 | `contact.fullname`, `email`, `phone`, `subject`, `message`, `ip_address` | Website inquiry PII | Reply to a contact request | `admin.contact.index` (pii.view) | `admin.export.csv?module=contact` (pii.export + exports.run) | Daily DB backup (B-06) | **OD-13 pending** |
| 2 | `formtuyendung.fullname`, `phone`, `email`, `position`, `note`, `cv_file` | Candidate PII + CV path | Recruitment review | `admin.formtuyendung.index` (pii.view) | `admin.export.csv?module=formtuyendung` / `candidates`; single CV download; ZIP download (pii.export) | Daily DB + weekly full backup including `storage/app/private/cv` | **OD-13 pending**; missing-file repair proposed below |
| 3 | `user.username`, `email`, `fullname`, `password`, `remember_token`, `mfa_secret`, `mfa_recovery_codes` | Admin account data and authentication secrets | CMS login / MFA | `admin.users.*` (users.manage, superadmin only) | Never exported as CSV | Daily DB backup; secrets are not printed | Password/MFA retention follows B-10 |
| 4 | `audit_logs.username`, `user_id`, `ip_address`, `user_agent`, `details` | Security audit trail (can contain identifiers) | Forensics, compliance | `admin.audit-logs.index` (audit.view, superadmin) | `admin.audit-logs.export` (audit.export) | Daily DB backup | **No automatic prune without policy**; `audit:prune` refuses when `AUDIT_RETENTION_DAYS=0` |
| 5 | `password_reset_tokens.email`, `token`, `created_at` | Account recovery | Password reset | none | No | Daily DB backup | Tokens should expire; B-10 owns the reset lifecycle |
| 6 | `redirects` / `url_alias_description` | Public URL text only | SEO | `admin.redirects.*`, `admin.url-alias.*` (seo.*) | No PII export | Daily DB backup | Not personal data |

`cv_file` is a relative path, not the file itself. The file lives under
`storage/app/private/cv` (or the guarded legacy `public/uploads`/`public/cv`
fallback until B-06/B-12 migration completes).

## 2. Unused / legacy PII stores (dual-schema drift)

The checked database has 93 tables. The application uses the legacy `oc_*`
content schema; the target schema created by the `2026_08_14_*` migrations is
mostly empty and unused. Two target tables can still hold PII:

| Table | Rows in local DB | Used by app? | Risk | Proposed disposition |
|---|---:|---|---|---|
| `contact_enquiries` | **4,683** | **No** (no model/controller/route) | Real inquiry PII outside the admin UI, retention policy, export and audit trail | Freeze writes, then archive encrypted + verify, then drop/rename after **OD-13** approval |
| `job_applications` | 0 | No | Future candidate PII store; schema present | Keep empty; do not seed; decide before any future use |
| `contact_locations` / `contact_location_translations` | 1 / 2 | No (contact page uses settings) | Office contact data (not personal) | Keep as reference or drop with the target schema |

See `docs/data/DUAL-SCHEMA-PII-INVENTORY.md` for the full table inventory and the
owner-approved migration/archive/drop plan.

## 3. PII flows and controls

| Flow | Control | Evidence |
|---|---|---|
| Contact inbox | `pii.view` before query; `pii_view` audit row | `ContactAdminController::index` |
| Candidate list | `pii.view` before query; `pii_view` audit row | `FormtuyendungController::index` |
| CV download / ZIP | `pii.export`; `cv_download` / `bulk_cv_zip_download` audit rows; PathContainment | `FormtuyendungController` |
| CSV export of contact/candidate | `exports.run` + `pii.export`; `export` audit row | `DataExchangeController::export` |
| Audit read / export / prune | `audit.view` / `audit.export` / `audit.prune` (superadmin default) | `AuditLogController` |
| Public forms | Server-side validation, honeypot/time guard, rate limits | B-14/B-05 |
| Backups | Encrypted archive; `.env` excluded | B-06 |
| Local data quality | `cms:data-integrity` flags NULL messages and missing CV files by record ID | B-11 |

## 4. Local data-quality findings (flag only, not repaired)

These are aggregate counts from the owner-local `database/database.sqlite` copy,
read read-only. No values were printed.

| Finding | Count | Meaning | Action |
|---|---:|---|---|
| `contact.message` NULL/empty | **7 / 7** | Historical rows submitted before the field mapping was fixed; the legacy payload was not stored | Flagged by `cms:data-integrity`; cannot be reconstructed. Owner decides archive/delete after retention policy |
| `formtuyendung.cv_file` points to a missing file | **4 / 4** | CV metadata exists without the file (legacy `public/` path not migrated or file deleted) | Flagged by `cms:data-integrity`; ask candidates to re-upload or mark the record; do not silently null the path |
| `user_roles` rows with a missing user | **66** | Orphaned role grants from legacy user deletion | Flagged by `cms:data-integrity`; review and delete only after a backup |
| `url_alias_description` rows | 0 | Local DB has no aliases (the test fixture has 379) | No action locally |
| `contact_enquiries` rows | **4,683** | Unused target PII store | OD-13 disposition plan |

## 5. Owner decisions required (OD-13)

1. Retention period for contact inquiries and candidate applications/CVs.
2. Disposition of `contact_enquiries` (migrate to `contact`, archive, or drop).
3. Whether the four missing CVs are re-uploaded, marked unavailable, or deleted.
4. Whether the seven NULL-message contact rows are archived or deleted.
5. Whether orphaned `user_roles` rows are purged.
6. Legal review of PII storage location and cross-border backup (B-17/B-18).

Until these are answered, `cms:data-integrity --strict` is expected to report the
flags above and no automatic repair or delete runs.
