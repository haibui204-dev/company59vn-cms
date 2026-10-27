# B11-REPORT.md — Data integrity and MySQL search

**Card:** B-11 only (`PLAN-REVISED.md` §0.8, §5 B-11, §9 OD-13; audit P1 database section)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (code/tests, isolated copy)** — MySQL runtime, browser QA, production DB/data moves and OD-13 approval remain **NOT RUN / PENDING**.
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b11-20261027-181828`
**App root in copy:** `...\c59-b11-20261027-181828\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**; used read-only for the copy, schema inspection and tree comparison.
**Real `.env.production`:** excluded from the copy by `robocopy /XF`; absent from the copy (`Test-Path` false), never read or modified. Owner original metadata unchanged (2,890 bytes, last write 2026-10-22 09:24:20).
**Out of scope / not started:** B-13..B-18. No production access, DB, mail send, deployment or destructive data cleanup.

---

## 1. Result

| Item | Before | After |
|---|---|---|
| Full suite | **490 passed / 3,268 assertions** (reproduced in the copy) | **503 passed / 3,364 assertions**, exit 0 (75.56 s) |
| Delta | — | **+13 tests / +96 assertions**, 0 failures, 0 errors |
| Focused B-11 suite | — | **13 tests / 96 assertions** |
| B-05/B-08/B-09/B-10 preservation focus | — | **92 tests / 1,216 assertions**, exit 0 |
| PHP lint | — | **395 files, 0 failures** |
| Blade compile | — | **PASS** (`view:cache` → `view:clear`) |
| Routes | 229 | **229** (no route/ability change) |
| Migration up/down/up (scratch SQLite) | — | **PASS**; indexes removed and recreated |
| MySQL 8 runtime | — | **NOT RUN** — no listener on `127.0.0.1:3306`; `pdo_mysql` loaded; static compatibility **21/21 PASS** |
| Secret/PII scan | — | **51 files, 0 secret hits, 0 PII hits**; production env absent |
| Apply to `D:\Web 59` | — | **NOT APPLIED** (parent session owns the apply) |

---

## 2. What was fixed

### 2.1 MySQL search bug — `contact.title` → `contact.subject`

`SearchAdminController::quickSearch()` queried `contact.title`, but the `contact`
migration creates **`subject`** (there is no `title` column). SQLite silently
treated the missing double-quoted identifier as a string literal, so the suite
stayed green; MySQL throws `Unknown column 'title'` when the contact group is
reached. The same class of bug existed for equipment: the query and export
referenced `manufacturer`/`capacity`/`year_made`, none of which exist on
`equipment` (the real columns are `origin`, `operational_status`, `quantity`).

Changes:

- Contact search now filters and displays **`subject`**.
- Equipment search now filters **`origin`** and displays it.
- Equipment CSV export/import now uses **`origin`**, description **`specs`**,
  `quantity` and `operational_status`; the phantom columns are gone. The legacy
  trailing “Năm SX” column is accepted and ignored on import (no column exists).
- A shared `ContentSearch` helper applies the MySQL FULLTEXT strategy with a
  LIKE fallback for SQLite and terms shorter than 3 characters.
- Regression tests assert the subject-only contact result, the origin-only
  equipment result, schema/column presence and the absence of the phantom
  identifiers in the actual query log and source.

**Note:** this closes the audit's specific `contact.title` finding and the same
drift class on `equipment`. It is not a general SQL-compatibility proof.

### 2.2 Alias prefix bug — `1` vs `10`

The four delete paths used:

```php
UrlAliasDescription::where('query', 'LIKE', "%congtrinhxaydung_id={$id}%")->delete();
```

`id=1` matched `id=10`, deleting an unrelated entity's aliases. Fix:

- `SlugService::entityIdFromQuery()` is now public and is the single parser used
  by the alias resolver and cleanup.
- `SlugService::deleteAliasesForEntity()` fetches candidate rows with the
  prefix index and filters them with the exact parser, then deletes by primary
  key. No prefix wildcard reaches the delete.
- All four call sites now use it: `ProjectService::deleteProject`,
  `NewsService::deleteNews`, `NewsController::bulkDelete`,
  `CongtrinhxaydungController::bulkDelete`.
- Tests create projects/news `9101` and `91010` (and `9201`/`92010`) with aliases
  and prove deleting the shorter id leaves the longer id's alias and entity
  intact.

### 2.3 CSV import atomicity and export formula injection

- `DataExchangeService::importEquipmentCsv()` no longer commits every 200 rows.
  The whole file is one `DB::transaction`; any failure rolls back every insert,
  and the response reports `imported = 0` and “no rows were written”.
- A `bulk_import_failed` audit row records the failed row and error class
  (never a message that could contain row data).
- `App\Support\Csv` is the single formula guard (`=`, `+`, `-`, `@`, TAB, CR →
  leading apostrophe). **Every** export row now goes through it:
  projects, investments, news, equipment, candidates, contacts and the
  audit-log export. The audit export also writes an `audit_export` audit row.
- Tests plant `=SUM(1,1)` in every export module and assert the neutralised
  value is present and the raw formula is absent. The atomicity test injects a
  failure on the third inserted row and asserts the equipment count is
  unchanged, no description rows exist and no success audit row was written.
- **Idempotency:** atomicity is guaranteed; repeat-importing the same file still
  creates duplicates because `equipment` has no natural key. A staging/upsert
  key is an OD-13 data decision, not silently invented here.

### 2.4 Audit coverage and retention

Added audit rows (B-10's existing auth/MFA events preserved):

| Action class | Event(s) | Where |
|---|---|---|
| Authentication | `login_failed`, `login_locked`, `login_legacy_blocked`, `mfa_failed` (plus B-10 `login`/`logout`/`mfa_login`/`password_*`) | `AuthController`, `MfaController` |
| User/role changes | B-10 `user_created`, `user_updated`, `user_role_changed`, `user_enabled/disabled`, reset/revoke/MFA | `UserController` (unchanged, tested) |
| Settings/tracking | `settings_updated` with key names and `tracking_changed` flag; **values are never logged** | `SettingService` |
| PII views/downloads | `pii_view` (contact inbox, candidate list); existing `cv_download`, `bulk_cv_zip_download` | `ContactAdminController`, `FormtuyendungController` |
| Exports | existing `export` + new `audit_export` | `DataExchangeController`, `AuditLogController` |
| Destructive | `delete` for single project/news/contact/candidate/equipment; existing `bulk_delete`, `bulk_status_toggle` | services/controllers |
| Retention | `prune` / `prune_all` (existing) | `audit:prune`, audit UI |

Retention:

- New `config/audit.php`: `AUDIT_RETENTION_DAYS` (default **0 = no policy**),
  `AUDIT_PRUNE_ENABLED` (default **false**), `AUDIT_PRUNE_AT`.
- `audit:prune` **refuses to delete** when no retention policy is configured,
  unless an operator passes `--days` explicitly for a one-off logged action;
  `--all` requires `--force`; `--dry-run` is available.
- The scheduler registers `audit:prune --force` **only** when
  `AUDIT_PRUNE_ENABLED=true` **and** `AUDIT_RETENTION_DAYS > 0`. Default =
  no automatic deletion.
- `OPS_AUDIT_RETENTION_DAYS=90` (B-17 readiness metadata) does **not** enable
  pruning; only the `AUDIT_*` values do. This is documented in the config and
  env templates.
- The manual superadmin audit UI prune remains an explicit, audited action; it
  is not the automated path. B-17 owns the retention/offsite runbook.

### 2.5 Schema, indexes, FULLTEXT and orphan checks

New migration `2026_10_27_000003_add_data_integrity_indexes`:

- **14 composite indexes** for status/sort lists, contact/candidate status,
  alias `query` and audit `action/module + created_at`.
- **5 MySQL-only FULLTEXT indexes** (skipped on SQLite): project/news/investment
  descriptions (`name, intro`), equipment descriptions (`name, specs`) and
  recruitment descriptions (`title, department, requirements, benefits,
  description`). Column lists match `ContentSearch` exactly.
- Additive and reversible; `down()` drops the indexes. Verified up → down → up
  on a scratch copy of the testing DB. **OD-13 is still pending.**

Why no new foreign keys on legacy tables: every legacy child key is a signed
`INT` while the parent key is `BIGINT UNSIGNED`; MySQL rejects the constraint and
adding it requires a destructive column rebuild. The target-schema FKs already
exist. B-11 therefore adds a **read-only integrity command** and a weekly
schedule instead of unsafe FKs.

`cms:data-integrity` (new):

- contact rows with NULL/empty message (IDs only);
- CV records whose file is missing or unsafe (IDs only, no path);
- orphan checks for 23 legacy relations (descriptions, images, menus, users,
  audit, candidates, …);
- duplicate non-empty slugs (four content tables + categories);
- empty/orphan aliases (exact parser);
- unused target PII stores (`contact_enquiries`, `job_applications`,
  `contact_locations`);
- audit coverage and configured retention;
- `--json`, `--fail` (integrity errors), `--strict` (also data-quality flags).

Scheduled weekly (`cms:data-integrity`, Monday 04:00, output appended to
`storage/logs/data-integrity.log`). It never prints PII.

### 2.6 Dual-schema / PII drift (plan only)

`docs/data/DUAL-SCHEMA-PII-INVENTORY.md` records the legacy vs target schema,
the 4,683 `contact_enquiries` rows, the unused target tables, and a
freeze → encrypt/archive → verify → migrate-or-drop plan. **No archive, drop,
migration or delete was executed.** `docs/data/PII-INVENTORY.md` lists every PII
store, admin surface, export, backup and retention status.

### 2.7 Local data quality (flagged, not destroyed)

Owner-local `database/database.sqlite` (read-only aggregate inspection):

| Finding | Count | Disposition |
|---|---:|---|
| `contact.message` NULL/empty | **7 / 7** | Historical payload lost; cannot reconstruct. `cms:data-integrity` flags record IDs. Owner archives/deletes under OD-13. |
| `formtuyendung.cv_file` missing file | **4 / 4** | Ask for re-upload or mark unavailable; do not silently null the path. |
| `user_roles` rows with missing user | **66** | New finding; flagged as an integrity error. Review + delete only after a verified backup. |
| `contact_enquiries` rows | **4,683** | Unused PII store; archive/drop plan awaits OD-13. |
| Duplicate slugs / empty aliases | 0 / 0 | No action. |

The test fixture (`testing.sqlite`) has its own accumulated drift from earlier
cards (orphaned descriptions/images, missing synthetic CVs, test audit users).
It is **not** owner data and is not reported as a production finding.

### 2.8 DB least privilege

`docs/deployment/database-least-privilege.md` defines separate `c59_app` (DML),
`c59_backup` (SELECT/LOCK TABLES/SHOW VIEW/EVENT/TRIGGER), optional
`c59_readonly`, no `root`, no `GRANT OPTION`, TLS and rotation. **No grant or
production change was executed**; B-17 (OD-21) owns execution.

---

## 3. Files changed

### 3.1 Added (9 source/docs + environment templates)

1. `company59-cms/app/Support/Csv.php`
2. `company59-cms/app/Support/ContentSearch.php`
3. `company59-cms/app/Console/Commands/CheckDataIntegrityCommand.php`
4. `company59-cms/config/audit.php`
5. `company59-cms/database/migrations/2026_10_27_000003_add_data_integrity_indexes.php`
6. `company59-cms/tests/Feature/DataIntegrityAndMySqlSearchTest.php`
7. `docs/data/PII-INVENTORY.md`
8. `docs/data/DUAL-SCHEMA-PII-INVENTORY.md`
9. `docs/deployment/database-least-privilege.md`

### 3.2 Modified (21 source/docs + 2 env templates)

- **Search / MySQL:** `SearchAdminController`, `SearchApiController`,
  `SearchController`, `ContentSearch` consumers.
- **Alias:** `SlugService`, `ProjectService`, `NewsService`,
  `NewsController`, `CongtrinhxaydungController`.
- **CSV/audit:** `DataExchangeService`, `AuditLogController`,
  `AuthController`, `MfaController`, `SettingService`,
  `ContactAdminController`, `FormtuyendungController`, `EquipmentController`.
- **Scheduling/config:** `Console/Kernel.php`, `PruneAuditLogsCommand.php`,
  `config/cms.php`.
- **Tests:** `AdminCollectiveOperationsTest` (phantom `title`/`content` fixture →
  `subject`/`message`), `AuditLogAndSwaggerTest` (same).
- **Env templates:** `.env.example`, `.env.production.example` (audit retention
  and `CONTENT_FULLTEXT_SEARCH` documented; no secret added).

Evidence: `company59-cms/docs/evidence/b11/` (29 files: suite outputs, lint,
migration up/down/status, MySQL static check, integrity reports, tree diff,
secret/PII scan, schedule/route inventories, tools).

Machine-readable manifest: `docs/evidence/b11/tree-diff.txt` —
**21 changed / 9 added / 0 missing** in the declared source roots.

---

## 4. Commands and results

PASS / FAIL / NOT RUN are literal. Raw output is under `docs/evidence/b11/`.

| # | Command | Result |
|---|---|---|
| 1 | `robocopy "D:\Web 59" "<copy>" /E /XD ".git" "storage\logs" /XF ".env.production"` | **PASS** — exit 1 (≤ 7); production env absent |
| 2 | Baseline `php artisan test --compact` | **PASS** — **490 / 3,268**, exit 0 (107.89 s) |
| 3 | Final `php artisan test --compact` | **PASS** — **503 / 3,364**, exit 0 (75.56 s) |
| 4 | Focused `DataIntegrityAndMySqlSearchTest` | **PASS** — **13 / 96** |
| 5 | B-05/B-08/B-09/B-10 preservation focus | **PASS** — **92 / 1,216** |
| 6 | Search API focus | **PASS** — **15 / 101** |
| 7 | `php -l` (app/config/routes/tests/database) | **PASS** — **395 files, 0 failures** |
| 8 | `php artisan view:cache` → `view:clear` | **PASS** |
| 9 | `php artisan migrate --force` (copy testing DB) | **PASS** — new migration batch 7 |
| 10 | `migrate:rollback --step=1` → `migrate` (scratch SQLite) | **PASS** — indexes removed and recreated |
| 11 | `php artisan cms:data-integrity` (owner DB copy) | **PASS (report)** — 32 checks, **1 error** (66 orphan `user_roles`), **3 flags** (7 NULL messages, 4 missing CVs, 4,683 unused PII rows) |
| 12 | `php artisan cms:data-integrity` (testing DB) | **report only** — fixture drift; not owner data |
| 13 | `php artisan schedule:list` | **PASS** — `cms:data-integrity` weekly; `audit:prune` **not** registered (policy disabled) |
| 14 | `AUDIT_PRUNE_ENABLED=true AUDIT_RETENTION_DAYS=90 php artisan schedule:list` | **PASS** — `audit:prune --force` registered at 03:15 |
| 15 | `php artisan ops:check` | **PASS** — exit 0; config cache round-trip clean |
| 16 | `php artisan route:list --json` | **PASS** — 229 routes |
| 17 | MySQL static compatibility `mysql-static-check.php` | **PASS** — **21/21**; `MYSQL_RUNTIME=NOT RUN`, `pdo_mysql=loaded` |
| 18 | Secret/PII scan of changed source + artifacts + report | **PASS** — 51 files, 0 secret hits, 0 PII hits, production env absent |
| 19 | Tree comparison vs `D:\Web 59` | **PASS** — 21 changed / 9 added / 0 missing |
| 20 | **MySQL 8 suite / production-like DB** | **NOT RUN** — no MySQL listener on this host (TCP probe false); SQLite is the verification target |
| 21 | **Browser QA** | **NOT RUN** — no desktop browser attached; B-11 is server-side/data only |
| 22 | **Production DB migration / archive / drop / grants** | **NOT RUN** — OD-13/OD-21 pending; owner-managed; prohibited by the card |
| 23 | **Apply to `D:\Web 59`** | **NOT DONE** — parent session owns the apply |

---

## 5. New test coverage (13)

1. Contact quick-search returns a subject-only match, and its SQL contains
   `subject`, never `title`.
2. Equipment quick-search returns an origin-only match, never `manufacturer`.
3. Source/schema static test: `contact.subject` exists, `title` does not;
   `equipment.origin` exists, phantom columns do not.
4. Project delete (`9101`) leaves the alias and entity for `91010` intact.
5. News delete (`9201`) leaves the alias and entity for `92010` intact.
6. Failed equipment CSV import (failure on the 3rd row) leaves the table count
   unchanged and writes no success audit row.
7. Successful equipment import writes `origin` and description `specs` to the
   real columns.
8. Every CSV export neutralises `=SUM(1,1)` (projects, news, equipment,
   candidates, contacts, audit log) and the audit export is audited.
9. Audit rows exist for `login_failed`, `pii_view`, `settings_updated`,
   `export` and single `delete`.
10. `audit:prune` refuses to run without a configured policy and accepts an
    explicit `--days`.
11. B-11 indexes exist on SQLite and `ContentSearch` correctly disables
    FULLTEXT off-MySQL.
12. `cms:data-integrity --json --fail` reports a planted orphan and the
    expected check IDs.
13. `docs/data/PII-INVENTORY.md` covers every PII store.

---

## 6. OD-13 decisions still needed

1. **Approve the index/FULLTEXT migration** (14 composite + 5 MySQL FULLTEXT).
   It is additive and reversible, but it is a schema change.
2. **Approve audit retention**: `AUDIT_RETENTION_DAYS` (e.g. 90/180/365),
   `AUDIT_PRUNE_ENABLED=true`, and whether the manual UI prune stays available.
3. **Disposition of `contact_enquiries` (4,683 rows):** archive encrypted and
   drop, or migrate into `contact` first.
4. **Missing CVs (4):** re-upload, mark unavailable, or delete the records.
5. **NULL-message contacts (7):** archive or delete under the retention policy.
6. **Orphan `user_roles` (66):** review + purge after a verified backup.
7. **DB least-privilege accounts:** approve `c59_app`/`c59_backup` and the
   rotation owner (B-17).

No destructive action was taken on any of these.

---

## 7. Rollback

1. Restore the 21 changed files from `D:\Web 59` using `docs/evidence/b11/tree-diff.txt`;
   delete the 9 added source/docs files (or restore the pre-change tree).
2. Remove the `AUDIT_*` and `CONTENT_FULLTEXT_SEARCH` blocks from both env
   templates; the config defaults are inert even if left in place.
3. Run `php artisan migrate:rollback --step=1` **only** after a verified backup.
   The migration is additive and its `down()` was verified on a scratch SQLite
   copy; it drops only the B-11 indexes/FULLTEXT.
4. Run `php artisan config:clear` and `view:clear`.
5. The copy's `database/testing.sqlite` is migrated; restore it from the base
   tree or run the migration on a test DB. Do **not** roll back an owner DB
   without a verified backup. `b03-clean-template.sqlite` is regenerated.
6. Fast behavior rollback: `CONTENT_FULLTEXT_SEARCH=false` (LIKE path),
   `AUDIT_PRUNE_ENABLED=false` (no automatic prune). No data move is involved.

---

## 8. Residual risk / notes

1. **MySQL runtime is unverified.** The FULLTEXT DDL and `MATCH … AGAINST` path
   were validated statically (21 checks) but not executed; index build locks
   and relevance ranking need a MySQL 8 run in B-17/G5-B.
2. **Short search terms** (<3 chars) use LIKE even on MySQL (InnoDB minimum
   token size); this is deliberate.
3. **Fulltext relevance differs from substring matching.** Admin quick-search is
   capped at 5 rows per group; public search is capped at 15–20. Re-tune
   against production content.
4. **Audit PII-view rows grow** with admin browsing. Retention is deliberately
   disabled until OD-13; B-17 owns offsite shipping.
5. **Manual audit UI prune** can delete without a configured policy; it is an
   explicit superadmin action with its own audit row. The automated CLI path is
   policy-gated.
6. **CSV import is atomic but not content-idempotent** (no natural key).
7. **Legacy tables have no new FKs** (type mismatch). Orphan checks are
   read-only; the 66 orphan `user_roles` and 4 missing CVs remain until the
   owner decides.
8. **`contact_enquiries` still holds 4,683 PII rows.** The archive/drop plan is
   documented but not executed.
9. **Equipment export format changed**: “Năm sản xuất” was removed because no
   column exists; imports still accept and ignore that trailing field.
10. **Test-fixture drift** in `testing.sqlite` (orphaned descriptions, synthetic
    CVs) is pre-existing and not a production finding.
11. **`public/storage` junction** is dereferenced in the copy; never apply it as
    a B-11 change.
12. **No browser QA.** B-11 has no user-visible template change; the admin CSV
    download/quick-search behavior is covered by HTTP tests.

---

## 9. B-05 / B-08 / B-09 / B-10 preservation

- **B-05:** quick-search still checks `pii.view` before any candidate/contact
  query; editor still gets non-PII results and no PII groups. `AuthorizationMatrixTest`,
  `AdminRouteInventoryTest`, `AdminNavigationVisibilityTest` pass.
- **B-08:** slug lookups, 301s, sitemap and collision behavior unchanged;
  alias cleanup uses the same parser. `SlugLookupAndCanonicalRedirectTest`,
  `NewsAndSlugResolutionTest` pass.
- **B-09:** `PublicCache`, view-counter throttling, sitemap/redirect/alias cache
  untouched; `PublicQueryBoundsAndCachingTest`, `CacheAndLocalizationTest` pass.
- **B-10:** auth/MFA/session tests pass; new audit rows do not alter auth
  decisions or MFA defaults (`MFA_ENABLED=false`).

---

## 10. Next card

- **B-13** — SEO remediation (parent session decides; B-13..B-18 were out of
  scope for this card).
- Before B-13, run the B-11 migration on a MySQL 8 staging DB and answer OD-13
  for the PII/audit decisions above.

---

**Verification statement:** every PASS above corresponds to a command executed
in the isolated copy; raw output is under `company59-cms/docs/evidence/b11/`.
MySQL runtime, browser QA, production data migration/archive/drop and DB grants
are explicitly **NOT RUN** with reasons; none is reported as passing by
inference. `D:\Web 59` and the real `.env.production` were not written to, read
or modified.
