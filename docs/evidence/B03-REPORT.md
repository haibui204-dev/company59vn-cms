# B03-REPORT.md — Demo seeding gate and production data check (P0-2)

**Card:** B-03 only (`PLAN-REVISED.md` §5 B-03, §7.3, §9; audit `OPENCODE-CMS-AUDIT.md` P0-2)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete** (code/config/test slice; owner-gated production content is intentionally **not** supplied)
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b03-apply-backup-20261027`
**Baseline:** `276 passed / 1,182 assertions` (reproduced in the isolated copy before changes)
**Final suite:** `291 passed / 1,358 assertions`, exit 0
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b03-20261027-112242`
**App root in copy:** `...\c59-b03-20261027-112242\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**. No production access, production DB, mail send or deployment.
**B-04..B-18:** not started.

---

## 1. Seeder inventory and classification

Machine-readable manifest: `company59-cms/database/seeders/demo-content-manifest.php`.
`DatabaseSeeder` and `ProductionSeeder` are orchestrators; every data seeder is listed below.

| # | Seeder | Classification | Allowed environments | Marker / signature | Owner sign-off | Why |
|---|---|---|---|---|---|---|
| 1 | `LanguageSeeder` | real baseline | local, testing, staging, production | — | structural | Fixed vi/en language reference rows. |
| 2 | `UserSeeder` | real baseline | local, testing, staging, production | — | structural | Bootstrap superadmin; refuses production without `BOOTSTRAP_ADMIN_PASSWORD`; never resets an existing password. |
| 3 | `DemoUserSeeder` | demo | local, testing | `editor`, `editor@company59.vn` | not approved | Disposable editor account (existing production guard kept). |
| 4 | `SettingSeeder` | demo | local, testing | `G-COMPANY59`, `company59.vn/pictures` | not approved | Fake Google Analytics property and legacy external logo URLs; contact/brand values need OD-14. |
| 5 | `LangSeeder` | real baseline | local, testing, staging, production | — | structural | Frontend UI translation keys. |
| 6 | `MenuSeeder` | real baseline | local, testing, staging, production | — | structural | Navigation tree and slugs. |
| 7 | `HeroSlideSeeder` | unverified | local, testing | — | not approved | Marketing slides assert ISO/HSE/ESG claims and use placeholder hero images. |
| 8 | `VideoSeeder` | demo | local, testing | `ScMzIvxBSi4`, `ysz5S6PUM-U` | not approved | Placeholder YouTube sample videos, not Company 59 footage. |
| 9 | `CopyrightSeeder` | unverified | local, testing | — | not approved | Footer legal/branding claims. |
| 10 | `CategorySeeder` | real baseline | local, testing, staging, production | — | structural | Content taxonomy. |
| 11 | `GioithieuSeeder` | unverified | local, testing | — | not approved | Company profile narrative and 49-year/ISO claims. |
| 12 | `LeadershipSeeder` | demo | local, testing | `Nguyễn Văn A`, `Trần Văn B`, `Lê Thị C` (+ ASCII variants) | not approved | Placeholder leadership names and fabricated counts. |
| 13 | `EquipmentSeeder` | unverified | local, testing | — | not approved | Fleet quantities/models/availability. |
| 14 | `HistoryTimelineSeeder` | unverified | local, testing | — | not approved | Historical milestones and dates. |
| 15 | `CapacityReportSeeder` | unverified | local, testing | — | not approved | Report PDFs and fabricated download counters. |
| 16 | `CongtythanhvienSeeder` | unverified | local, testing | — | not approved | Branch addresses/phones/emails. |
| 17 | `CongtrinhxaydungSeeder` | unverified | local, testing | — | not approved | Project claims, investors, scales, stock hero images. |
| 18 | `DuandautuSeeder` | unverified | local, testing | — | not approved | Investment capital/land/status claims. |
| 19 | `NewsSeeder` | demo | local, testing | `company59.vn/pictures` | not approved | Demo articles with legacy image URLs. |
| 20 | `RecruitmentSeeder` | demo | local, testing | sample salary bands | not approved | Demo jobs and sample application form. |
| 21 | `AwardSeeder` | unverified | local, testing | — | not approved | Award claims and years. |
| 22 | `DemoDataEnrichmentSeeder` | demo | local, testing | — | not approved | Fabricated defence-contract/award news, projects, investments, subsidiaries, capacity reports. |

Demo/unverified seeders throw outside `local`/`testing`, including a direct
`db:seed --class=...`. `DatabaseSeeder` filters by the same manifest; in production it
delegates to `ProductionSeeder` and never calls a demo/unverified seeder.

### 1.1 Production baseline (OD-14 still pending)

`ProductionSeeder` seeds only the five **real baseline** structural seeders and then fails with an
explicit OD-14 message. `production_content_seeders` is deliberately empty; no company content was
invented. The owner must supply the truthful baseline and approve the manifest in a reviewed change.

---

## 2. Files changed (32: 22 modified, 10 new)

**New**
1. `company59-cms/database/seeders/demo-content-manifest.php` — inventory/classification, marker and demo-ID manifest, scan allowlist, OD-14 contract.
2. `company59-cms/database/seeders/SeederInventory.php` — manifest loader and environment/order queries.
3. `company59-cms/database/seeders/Concerns/GuardsDemoContent.php` — fail-closed environment guard.
4. `company59-cms/database/seeders/ProductionSeeder.php` — structural-only production path + clear OD-14 failure.
5. `company59-cms/app/Services/ProductionDataCheck.php` — read-only structured findings; PII tables excluded.
6. `company59-cms/app/Console/Commands/AuditDemoContentCommand.php` — `cms:demo-content-audit` dry run (`--json`).
7. `company59-cms/tests/Feature/ProductionDataCheckTest.php` — clean fixture, planted markers/rows, demo account, PII exclusion, full/strict gates.
8. `company59-cms/tests/Feature/SeederEnvironmentGateTest.php` — inventory completeness, gating, prod seeding.
9. `company59-cms/tests/Support/CleanDatabaseFixture.php` — fast throwaway clean SQLite fixture.
10. `docs/deployment/demo-content-cleanup.md` — owner-gated cleanup runbook (no auto-purge).

**Modified**
11. `company59-cms/database/seeders/DatabaseSeeder.php`
12–28. `AwardSeeder`, `CapacityReportSeeder`, `CongtrinhxaydungSeeder`, `CongtythanhvienSeeder`, `CopyrightSeeder`, `DemoDataEnrichmentSeeder`, `DemoUserSeeder`, `DuandautuSeeder`, `EquipmentSeeder`, `GioithieuSeeder`, `HeroSlideSeeder`, `HistoryTimelineSeeder`, `LeadershipSeeder`, `NewsSeeder`, `RecruitmentSeeder`, `SettingSeeder`, `VideoSeeder` — guard + manifest classification.
29. `company59-cms/app/Console/Commands/VerifyProductionReadinessCommand.php` — demo WARN → real FAIL.
30. `company59-cms/tests/Feature/ProductionConfigLayerTest.php` — hermetic full/strict tests with a clean fake data check.
31. `README.md` — production seeding rules, demo audit, no `migrate:fresh` on existing DB.
32. `docs/deployment/production-runbook.md` — `ProductionSeeder` only; OD-14 warning; full/strict diagnostics.

No change to `composer.json`, `composer.lock`, `phpunit.xml`, routes, views, controllers, migrations,
or the real `.env.production`. No schema change.

---

## 3. Implementation notes

### 3.1 `ProductionDataCheck`
- Hard **FAIL** on `G-COMPANY59`, `company59.vn/pictures`, placeholder YouTube IDs, placeholder
  leadership names, seeded demo record ranges (with signature guard), and demo/fixture accounts.
- Demo IDs only fail while the seeder's signature value is still present (image path, PDF path,
  salary band), so real content replaced in place is not flagged by ID alone.
- Scans 47 content tables. `contact`, `contact_enquiries`, `contact_locations`,
  `contact_location_translations`, `job_applications`, `formtuyendung`, tokens and audit logs are
  explicitly excluded and never queried. Test `test_pii_tables_are_excluded_from_the_scan` plants a
  marker in `contact` and proves the check still passes.
- Read-only; structured findings `{code, severity, table, marker, label, count, sample}`.

### 3.2 `deploy:verify --full`
- Demo Content Markers is now a hard **FAIL**; CSP remains **WARN** (B-04).
- `--strict` still promotes every WARN to a failure. On the clean fixture the only warning is CSP.
- Demo findings include a pointer to `cms:demo-content-audit` and the cleanup runbook.

### 3.3 Test hermeticity
`ProductionConfigLayerTest` binds a fake `ProductionDataCheck` returning no findings for the
config-only full/strict tests. The real check is covered separately by `ProductionDataCheckTest`
against a row-empty schema fixture (not the shared demo-seeded `testing.sqlite`).

---

## 4. Commands and raw results

Raw outputs are in `evidence/`. `PASS`/`FAIL`/`NOT RUN` are literal.

| # | Command | Result |
|---|---|---|
| 1 | Baseline `artisan test --compact` (before changes) | **PASS** — 276 tests / 1,182 assertions |
| 2 | Final `artisan test --compact` | **PASS** — **291 tests / 1,358 assertions**, exit 0 (59.70 s) |
| 3 | `migrate:fresh --seed` on the copy’s `database/testing.sqlite` (`APP_ENV=local`) | **PASS** — exit 0; demo data present (15 news, 19 works, 8 investments, 6 subsidiaries, 4 capacity reports, 4 hero slides, 2 videos, 4 leaders, 8 equipment, 4 milestones, 3 jobs, 3 awards, 117 settings, admin + editor) |
| 4 | `APP_ENV=production` migrate on a fresh DB | **PASS** — exit 0 |
| 5 | `APP_ENV=production` `db:seed --class=ProductionSeeder` | **FAIL (expected)** — exit 1, OD-14 message; only structural rows written: 2 languages, 6 categories, 15 menu rows, 23 UI labels, 1 admin; **0** settings/news/works/investments/subsidiaries/capacity/hero/video/leadership/recruitment/awards |
| 5b | `APP_ENV=production` `db:seed --class=DatabaseSeeder` | **FAIL (expected)** — exit 1, same OD-14 gate; **0** demo rows. Proves `DatabaseSeeder` delegates to `ProductionSeeder` and never calls a demo/unverified seeder in production. |
| 6 | `cms:demo-content-audit` on the demo DB | **FAIL (expected)** — exit 1; **23 findings**: 11 `demo_marker`, 11 `demo_record`, 1 `demo_user`; read-only |
| 7 | `cms:demo-content-audit --json` on the demo DB | **FAIL (expected)** — exit 1; structured JSON; `od14.status=pending` |
| 8 | `cms:demo-content-audit` on the clean fixture | **PASS** — exit 0, “no demo content…” |
| 8b | `cms:demo-content-audit` on the production-seeded DB | **PASS** — exit 0; only structural rows |
| 9 | `deploy:verify --env=production --full` on the demo DB | **FAIL (expected)** — exit 1; 21 PASS / 1 WARN (CSP) / **1 FAIL (demo content, 23 findings)** |
| 10 | `deploy:verify --env=production --full` on the clean fixture | **PASS** — exit 0; 22 PASS / 1 WARN (CSP) / 0 FAIL |
| 10b | `deploy:verify --env=production --full` on the production-seeded DB | **PASS** — exit 0; 22 PASS / 1 WARN (CSP) / 0 FAIL. Proves `ProductionSeeder` leaves no demo content; OD-14 content is still required for a content-complete site. |
| 11 | `deploy:verify --env=production --full --strict` on the clean fixture | **FAIL (expected)** — exit 1; exactly 1 warning (CSP) promoted |
| 12 | `deploy:verify --env=production --full --strict` on the demo DB | **FAIL (expected)** — exit 1; demo FAIL + CSP WARN |
| 13 | `php -l` on 34 PHP files (29 changed/new + the 5 unchanged inventory seeders) | **PASS** — 0 syntax errors |
| 14 | Secret scan of generated artifacts | **PASS** — 0 matches (see §6) |
| 15 | MySQL 8 suite | **NOT RUN** — no MySQL listener on this host; CI `test-mysql` must run |
| 16 | GitHub Actions execution | **NOT RUN** — no runner/dispatch from this host |
| 17 | Real production `.env.production` / production DB | **NOT RUN** — owner-managed, out of scope (OD-15) |
| 18 | `git diff --check` / tracked-file proof | **NOT RUN** — no `git` binary on this host |
| 19 | Browser QA | **NOT RUN** — no user-visible change in B-03 (CLI/config/tests only) |

### 4.1 Clean/demo gate detail

- Clean fixture (`database/clean.sqlite`): row-empty copy of the migrated schema; demo check PASS,
  CSP WARN, `--strict` exit 1 for the CSP WARN only.
- Demo DB: `migrate:fresh --seed` output; demo check FAIL with 23 findings; exit 1.
- The production-seeded DB has structural rows only and no demo content.

---

## 5. Evidence files

`evidence/`: `artisan-test-final.txt`, `migrate-fresh-seed.txt`, `demo-counts.txt`,
`demo-audit-demo.txt`, `demo-audit-demo.json`, `demo-audit-clean.txt`,
`demo-audit-prodseed.txt`,
`deploy-verify-full-demo.txt`, `deploy-verify-full-demo-strict.txt`,
`deploy-verify-full-clean.txt`, `deploy-verify-full-clean-strict.txt`,
`deploy-verify-full-prodseed.txt`,
`production-migrate.txt`, `production-seed.txt`, `production-database-seeder.txt`,
`prod-counts.txt`, `prod-counts-after-database-seeder.txt`, `php-lint.txt`,
`change-manifest.sha256`, `secret-scan.txt`.

---

## 6. Secret / PII hygiene

- The real `.env` values were never printed, copied into the report or included in evidence. The
  copy contains a **synthetic, non-secret** `.env.production` (gitignored) used only for the
  `--env=production` gate. It was never added to the change manifest.
- In-memory scan: sensitive `.env`/`.env.production` keys (`APP_KEY`, `*PASSWORD*`, `*SECRET*`,
  `*TOKEN*`) were searched across generated artifacts and changed files. **0 matches**; only key
  names and counts are printed (`evidence/secret-scan.txt`).
- No PII was queried or copied. `ProductionDataCheck` never touches candidate/contact/CV/token
  tables; a regression test proves it.
- No production access, database connection, mail send or deployment occurred.

---

## 7. Owner decisions still needed

| Decision | Why it still blocks | B-03 state |
|---|---|---|
| **OD-14 — truthful production content baseline** | `ProductionSeeder` cannot write company content without owner-approved truth. | Manifest records `pending`; only structural seeders run; `ProductionSeeder` exits 1 after structural rows. **No content invented.** |
| **OD-19 — internet exposure** | If the CMS is already public, demo/fake defence-contract content is an emergency. | Not probed. The audit command and demo FAIL are ready; cleanup is owner-gated. |
| **OD-15 — deploy authorization** | Cleanup and seeding are write actions on a production DB. | No production write or deploy performed. Runbook prepared. |
| OD-09 / OD-17 | Owned by B-02 / governance. | Not touched. |

---

## 8. Rollback and cleanup

1. **Code rollback:** revert the 22 modified files and delete the 10 new files (manifest in
   `evidence/change-manifest.sha256`). `php artisan config:clear` afterwards if config is cached.
2. **No schema/migration change**, so no DB rollback is needed for the code.
3. **If ProductionSeeder was ever run in production:** it writes structural rows only. Remove them
   only if the owner requires a pristine DB; otherwise keep the languages/taxonomy/menu/labels/admin.
4. **If cleanup was applied:** restore the verified pre-cleanup backup (owner). Do not rerun seeders
   to reconstruct data.
5. **Copy cleanup:** the isolated copy can be deleted after review. It contains synthetic test DBs
   (`testing.sqlite`, `clean.sqlite`, `prodseed.sqlite`) and a synthetic `.env.production`; none
   contains real credentials or production PII. Do not copy those files into the repository.

---

## 9. Next card

**B-04 — P0-4 stored XSS and CSP.** It clears the remaining CSP WARN so
`deploy:verify --full --strict` can pass at G5-B. B-03’s demo FAIL is already enforced; B-05/B-06 can
run in parallel where files do not overlap.

---

## 10. Post-apply verification (parent session, 2026-10-27)

The B-03 files were copied into `D:\Web 59` after isolated verification. The owner `.env.production` was **not** modified.

- **Backup:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b03-apply-backup-20261027`
- **Full suite after apply:** **291 passed / 1,358 assertions** (64.70 s).
- **`cms:demo-content-audit` on the real `testing.sqlite`:** **29 findings**, read-only. The isolated copy reported 23 because its test DB had less accumulated fixture data (leadership translations and 15 demo/fixture users). The extra findings are the same code path, not a regression. No production/owner data was queried.
- **Real production env:** `deploy:verify --env=production` still fails `APP_KEY` and the local MySQL connection. The real `.env.production` remains owner-managed; OD-14 content is still pending.
- **No schema change** and no production DB write occurred.

---

**Verification statement:** every PASS/FAIL above corresponds to a command executed in the isolated copy and stored under `evidence/`. Checks that could not run are marked **NOT RUN** with the reason; none is reported as passing by inference. `D:\Web 59` was not written to during the isolated run; the reviewed B-03 files were applied afterwards and re-verified.
