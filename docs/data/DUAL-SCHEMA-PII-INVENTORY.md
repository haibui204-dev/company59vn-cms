# Dual-schema / PII drift inventory and disposition plan

**Card:** B-11 · **Date:** 2026-10-27 · **Status:** PLAN ONLY — **OD-13 PENDING**
**Source:** owner-local SQLite copy, read read-only. Aggregate counts only; no PII value was read or copied.
**No archive, drop, migration or delete was executed.** This document is the owner approval input.

## 1. What the drift is

The CMS reads and writes the **legacy OpenCart-style `oc_*` tables** (the `oc_`
prefix is the configured DB prefix; the logical names are unprefixed). The
`2026_08_14_*` migrations also created a **target schema** (`projects`,
`investments`, `news_articles`, `contact_enquiries`, `job_applications`, …).
Most target tables are empty and have no model, controller, route or view. The
architecture document describes the target schema as if it were live.

Two consequences:

1. **PII outside the application:** `oc_contact_enquiries` contains **4,683**
   real inquiry rows that the admin UI, export, audit trail and retention policy
   never see.
2. **Schema confusion:** a future developer can add code against an empty target
   table and believe content is missing. `docs/architecture/*` needs a truth
   update (B-18 owns the documentation sweep).

## 2. Table inventory (local owner DB)

### 2.1 Legacy tables actually used

| Domain | Tables | Rows |
|---|---|---:|
| Projects | `congtrinhxaydung`, `_description`, `_image` | 21 / 124 / 30 |
| Investments | `duandautu`, `_description`, `_image` | 185 / 314 / 276 |
| News | `news`, `_description`, `_image` | 153 / 330 / 305 |
| Subsidiaries | `congtythanhvien`, `_description` | 6 / 12 |
| Contact | `contact` | 7 |
| Candidates | `formtuyendung` | 4 |
| Audit | `audit_logs` | 4 |
| Settings / users | `setting`, `user`, `user_roles` | 184 / 74 / 75 |

### 2.2 Target tables with data (drift)

| Table | Rows | App usage | Contains PII? | Disposition |
|---|---:|---|---|---|
| `contact_enquiries` | **4,683** | none | **Yes** (name, email, phone, subject, message, IP, notes) | owner decision: archive/drop |
| `contact_locations` | 1 | none | Office contact (not personal) | keep or drop with target schema |
| `contact_location_translations` | 2 | none | No | keep or drop |
| `job_applications` | 0 | none | Schema for candidate PII | keep empty; do not seed |
| `projects` / `project_translations` | 0 / 38 | none | No | target schema; unused |
| `investments` / `investment_translations` | 185 / 314 | none | No | target schema; unused |
| `news_articles` / `news_article_translations` | 150 / 239 | none | No | target schema; unused |
| `leadership_members` / translations | 260 / 433 | none | Names/roles (public staff) | target schema; unused |
| `job_positions` / translations | 46 / 92 | none | No | target schema; unused |
| `media` | 28 | none | May reference uploaded files | keep; private CVs are separate |

> The target content tables were populated by the legacy migration command but
> are not read by the application. They are shadow copies; the live content is
> still the `oc_*` legacy tables. Do not "fix" content in both schemas.

## 3. Local data-quality findings

| Finding | Count | Evidence | Proposed action |
|---|---:|---|---|
| `contact.message` NULL/empty | **7 / 7** | `cms:data-integrity` → `contact.empty_message` | Cannot reconstruct; owner archives or deletes under the retention policy |
| `formtuyendung.cv_file` missing file | **4 / 4** | `cms:data-integrity` → `cv.file_presence` | Re-upload or mark unavailable; do not silently null the path |
| `user_roles` orphaned user | **66** | `cms:data-integrity` → `orphan.user_roles.user_id` | Review + delete after verified backup |
| `url_alias_description` rows | 0 | local DB | none (fixture has 379 for tests) |
| Legacy contact rows | 7 | `contact` | keep until retention decision |

## 4. Why no foreign keys on the legacy tables

The parent keys are `BIGINT UNSIGNED` (`$table->id('..._id')`) while every child
key is a signed `INT` (`$table->integer('..._id')`). MySQL rejects a foreign key
on mismatched types, and changing the child columns is a destructive table
rebuild. On SQLite, adding an FK also requires a table rebuild. B-11 therefore:

- adds **indexes** (safe, additive) via `2026_10_27_000003_add_data_integrity_indexes`;
- adds a **periodic orphan/integrity check** (`cms:data-integrity`, scheduled
  weekly) instead of unsafe FKs;
- relies on the **existing target-schema FKs** where they already exist;
- leaves the type change and any FK adoption to OD-13.

## 5. Proposed disposition plan (requires OD-13 approval)

### Phase 0 — freeze and evidence (owner-approved window)

1. Stop writes to `contact_enquiries` (no app code writes today; confirm no
   legacy OpenCart process is still connected).
2. Take a verified backup (B-06) and a per-table checksum.
3. Record row counts and a schema hash. Do **not** copy PII into tickets.

### Phase 1 — archive

1. Export `contact_enquiries` to an encrypted archive on the offsite backup
   target (B-06) with access limited to the owner/DPO.
2. Verify the archive (row count + checksum) and document the key custody.
3. Keep the source table read-only for an agreed observation window.

### Phase 2 — migrate or drop

- **If the owner wants the inquiries in the admin UI:** write an idempotent
  migration into `contact` (map `subject`, `message`, `ip_address`, timestamps;
  preserve `status` as a display flag), verify counts, then archive and drop
  `contact_enquiries`.
- **If the owner does not:** drop/rename `contact_enquiries` after the archive
  verification and a second backup. Drop only the unused target tables that are
  confirmed empty (`job_applications` stays as an empty schema until a decision).

### Phase 3 — verify

1. `cms:data-integrity --json` shows `legacy_pii.unused_store.count = 0`.
2. Admin contact list and export contain the migrated rows (if migrated).
3. Backup restore drill includes the archive (B-06).
4. Update `docs/architecture` to state the legacy schema is live and the target
   schema is not (B-18).

### Rollback

- Keep the pre-change dump and the encrypted archive.
- Recreate the table from the dump if Phase 2 is reversed.
- No code deploy is needed for the archive step; the app never reads the table.

## 6. Commands used (read-only)

```powershell
# Aggregate-only inventory (no PII values)
php docs/evidence/b11/tools/data-quality.php database/database.sqlite .

# Full integrity report
php artisan cms:data-integrity --json

# Orphan/duplicate/PII checks only, exit non-zero on an integrity error
php artisan cms:data-integrity --fail
```

`cms:data-integrity` never prints names, emails, phones, messages, CV paths or
tokens. `--json` is intended for the owner/reviewer, not for public artifacts.
