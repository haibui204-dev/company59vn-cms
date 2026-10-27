# Demo-content cleanup runbook (B-03 / P0-2)

**Scope:** removing demo or unverified seeded content from an **existing** database.
**Owner gate:** OD-14 (which content is truthful) and the owner performs or explicitly
approves every write. This runbook is documentation only — no automatic purge command
exists on purpose.

## Hard rules

- **No `migrate:fresh` against an existing database.** It destroys real content and PII.
- **Take a verified, restorable backup first** (B-06 owns the backup/restore drill). Keep it
  off the application server and restrict access — it contains production data.
- **Read-only inventory first.** The audit command never writes:
  ```bash
  php artisan cms:demo-content-audit
  php artisan cms:demo-content-audit --json > demo-audit-before.json
  ```
- **Never copy candidate/contact/CV data into tickets or reports.** The audit service does not
  query `contact`, `contact_enquiries`, `job_applications`, `formtuyendung`, tokens or audit logs.
- **One writer.** Run cleanup in a maintenance window; stop content editors from creating rows
  while the cleanup and verification run.
- Do not reuse deleted IDs for real content. Seeded IDs are recorded in
  `database/seeders/demo-content-manifest.php`; keeping them free keeps the audit unambiguous.

## 1. Inventory and owner review

1. Run the audit command and attach the JSON to the change record.
2. For every finding (`demo_marker`, `demo_record`, `demo_user`), export the affected rows to a
   review file **without PII**, for example:
   ```sql
   SELECT news_id, image FROM oc_news WHERE news_id BETWEEN 1 AND 15;
   SELECT setting_id, `group`, `key`, `value` FROM oc_setting
    WHERE `key` IN ('config_logo','config_logo_en','config_logo_min','config_logo_en_min','config_google_analytics');
   SELECT user_id, username, role, status FROM oc_user WHERE username = 'editor';
   ```
3. The owner marks each row **keep / replace / delete**. Replacing content in place is allowed;
   the audit's demo-ID check only fails while the seeder's signature value (image path, PDF path,
   salary band, etc.) is still present.

## 2. Replace fake settings (preferred for brand/tracking)

`SettingSeeder` is demo content because it installs the fake `G-COMPANY59` property and the legacy
`company59.vn/pictures` logo URLs. Replace the values through the admin UI (Settings) with the
owner-approved values:

- `config_logo`, `config_logo_en`, `config_logo_min`, `config_logo_en_min` → uploaded local assets.
- `config_google_analytics` → the real GA4 snippet, or empty if tracking is not approved.
- Contact, hotline and social values → owner-verified values.

Do **not** run `SettingSeeder` in production.

## 3. Delete demo rows (owner-approved, transactional)

Take the backup, then (MySQL example):

```sql
START TRANSACTION;

DELETE FROM oc_news_description WHERE news_id BETWEEN 1 AND 15;
DELETE FROM oc_news_image       WHERE news_id BETWEEN 1 AND 15;
DELETE FROM oc_news             WHERE news_id BETWEEN 1 AND 15;

DELETE FROM oc_congtrinhxaydung_description WHERE congtrinhxaydung_id BETWEEN 1 AND 19;
DELETE FROM oc_congtrinhxaydung_image       WHERE congtrinhxaydung_id BETWEEN 1 AND 19;
DELETE FROM oc_congtrinhxaydung             WHERE congtrinhxaydung_id BETWEEN 1 AND 19;

DELETE FROM oc_duandautu_description WHERE duandautu_id BETWEEN 1 AND 8;
DELETE FROM oc_duandautu_image       WHERE duandautu_id BETWEEN 1 AND 8;
DELETE FROM oc_duandautu             WHERE duandautu_id BETWEEN 1 AND 8;

DELETE FROM oc_congtythanhvien_description WHERE congtythanhvien_id BETWEEN 1 AND 6;
DELETE FROM oc_congtythanhvien             WHERE congtythanhvien_id BETWEEN 1 AND 6;

DELETE FROM oc_capacity_report_description WHERE report_id BETWEEN 1 AND 4;
DELETE FROM oc_capacity_report             WHERE report_id BETWEEN 1 AND 4;

DELETE FROM oc_hero_slide_description WHERE hero_slide_id BETWEEN 1 AND 4;
DELETE FROM oc_hero_slide             WHERE hero_slide_id BETWEEN 1 AND 4;

DELETE FROM oc_video_description WHERE video_id BETWEEN 1 AND 2;
DELETE FROM oc_video             WHERE video_id BETWEEN 1 AND 2;

DELETE FROM oc_leadership_description WHERE leadership_id BETWEEN 1 AND 4;
DELETE FROM oc_leadership             WHERE leadership_id BETWEEN 1 AND 4;

DELETE FROM oc_equipment_description WHERE equipment_id BETWEEN 1 AND 8;
DELETE FROM oc_equipment             WHERE equipment_id BETWEEN 1 AND 8;

DELETE FROM oc_history_timeline_description WHERE timeline_id BETWEEN 1 AND 4;
DELETE FROM oc_history_timeline             WHERE timeline_id BETWEEN 1 AND 4;

DELETE FROM oc_recruitment_description WHERE recruitment_id BETWEEN 1 AND 3;
DELETE FROM oc_recruitment_form        WHERE recruitment_id BETWEEN 1 AND 3;
DELETE FROM oc_recruitment             WHERE recruitment_id BETWEEN 1 AND 3;

DELETE FROM oc_user WHERE username = 'editor' AND email = 'editor@company59.vn';

COMMIT;
```

Adjust the prefix (`oc_`) to `DB_PREFIX`. Confirm the exact child-table names against the live
schema before running (`SHOW TABLES LIKE 'oc_%'`); do not guess in production.

If the site reads the newer normalized tables (`oc_news_articles`, `oc_projects`, `oc_investments`,
`oc_subsidiaries`, `oc_capacity_reports`, translations), clean those rows in the same transaction
after the legacy rows, using the audit JSON as the inventory. Keep the owner-approved rows.

## 4. Verify

```bash
php artisan cms:demo-content-audit          # expect PASS, exit 0
php artisan deploy:verify --full            # expect demo content PASS; CSP may remain WARN until B-04
php artisan deploy:verify --full --strict   # still exit 1 only while the B-04 CSP WARN exists
```

Then run the browser QA for the public pages that showed the removed rows.

## 5. Rollback

Restore the verified pre-cleanup backup. Do not attempt to reconstruct deleted rows from seeders —
the seeders are demo content and must not be run in production.

## 6. Owner decisions

- **OD-14:** approve the truthful production baseline. Until then `ProductionSeeder` seeds structural
  rows only and fails before writing content.
- **OD-15:** authorize any production write window / deployment.
- **OD-19:** confirm internet exposure; demo content on a public host is an emergency, not a cosmetic issue.
