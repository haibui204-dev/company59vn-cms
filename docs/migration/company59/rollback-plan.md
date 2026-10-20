# Company 59 Data Migration Rollback & Recovery Plan

## 1. Executive Summary & Rollback Philosophy
The migration from `https://company59.vn/` is designed with strict idempotency and reversibility guarantees:
- **Zero In-Place Mutation**: No existing, unrelated records in the CMS are touched or overwritten.
- **Migration Tagging**: Every migrated entity is tagged with `migration_source = 'company59'` and a deterministic `migration_source_key` (derived from the source URL).
- **Atomic Execution**: All imports execute within database transactions (`DB::beginTransaction()`). If any single step fails, the entire batch rolls back automatically.

---

## 2. Pre-Import Backup & Snapshot Procedure

Before running the production import command, execute an automated backup snapshot:

```bash
# 1. Export MySQL Database Dump
mysqldump -u root -p company59 > storage/migration/company59/backups/pre_migration_backup.sql

# 2. Snapshot Public Media Folder
powershell -Command "Copy-Item -Path 'public/uploads' -Destination 'storage/migration/company59/backups/uploads_snapshot' -Recurse"
```

---

## 3. Targeted Rollback Mechanism

If the migration needs to be reversed after a successful import, run the dedicated rollback artisan command or script:

### Reversible SQL Targets:
```sql
-- 1. Rollback Projects and cascaded translations
DELETE FROM oc_congtrinhxaydung_description WHERE congtrinhxaydung_id IN (
    SELECT congtrinhxaydung_id FROM oc_congtrinhxaydung WHERE migration_source = 'company59'
);
DELETE FROM oc_congtrinhxaydung WHERE migration_source = 'company59';

-- 2. Rollback Investments
DELETE FROM oc_duandautu_description WHERE duandautu_id IN (
    SELECT duandautu_id FROM oc_duandautu WHERE migration_source = 'company59'
);
DELETE FROM oc_duandautu WHERE migration_source = 'company59';

-- 3. Rollback News Articles
DELETE FROM oc_news_description WHERE news_id IN (
    SELECT news_id FROM oc_news WHERE migration_source = 'company59'
);
DELETE FROM oc_news WHERE migration_source = 'company59';

-- 4. Rollback Leadership
DELETE FROM oc_leadership_description WHERE leadership_id IN (
    SELECT leadership_id FROM oc_leadership WHERE migration_source = 'company59'
);
DELETE FROM oc_leadership WHERE migration_source = 'company59';

-- 5. Rollback Member Subsidiaries
DELETE FROM oc_congtythanhvien_description WHERE congtythanhvien_id IN (
    SELECT congtythanhvien_id FROM oc_congtythanhvien WHERE migration_source = 'company59'
);
DELETE FROM oc_congtythanhvien WHERE migration_source = 'company59';

-- 6. Rollback Awards
DELETE FROM oc_award_translations WHERE award_id IN (
    SELECT id FROM oc_awards WHERE migration_source = 'company59'
);
DELETE FROM oc_awards WHERE migration_source = 'company59';

-- 7. Rollback 301 Redirects
DELETE FROM oc_redirects WHERE migration_source = 'company59';
```

---

## 4. Disaster Recovery Scenarios

| Failure Scenario | Mitigation / Recovery Action | Recovery Time Objective (RTO) |
|---|---|---|
| **Partial Import Failure** | Database transaction rolls back instantly (`DB::rollBack()`). Zero database state changes persist. | `< 1 second` |
| **Data Quality Issue Discovered Post-Import** | Execute Targeted Rollback SQL script targeting `migration_source = 'company59'`. Non-migration records remain 100% untouched. | `< 2 minutes` |
| **Catastrophic Database Corruption** | Restore `pre_migration_backup.sql` snapshot. | `< 5 minutes` |
