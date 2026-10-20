# Company 59 Website — Known-Issues Register & Defect Forensic Matrix

**Document ID:** `docs/audit/known-issues.md`  
**System:** Cổng Thông Tin Điện Tử & CMS Quản Trị — Tổng Công ty 59 (Bộ Quốc Phòng)  
**Role:** Lead Engineer & Technical Project Manager  
**Audit Date:** August 17, 2026  
**Operating Standard:** `HERMES_PROJECT_GUIDE.md` & `GEMINI.md`

---

## 1. Overview & Forensic Verification

This Known-Issues Register catalogs all major historical and active issues encountered during the development, migration, and hardening of the Company 59 platform.

In accordance with project governance (`GEMINI.md` "NO CHANGE WITHOUT EVIDENCE"), every reported issue has been forensically tested, verified against the running application and test suites, and classified with its root cause, severity, current status, and required safeguards.

---

## 2. Known-Issues Register Matrix

| Issue ID | Description | Current Status | Root Cause Known? | Affected Modules | Severity | Recommended Skill |
|---|---|:---:|:---:|---|:---:|---|
| **ISSUE-01** | cPanel UI giant unconstrained SVGs & broken pagination rendering | **Resolved (Verified)** | Yes | All 22 Admin CMS list pages | `High` | `ui-regression` / `qa-browser` |
| **ISSUE-02** | Composite primary key `WHERE id IS NULL` SQL runtime exceptions | **Resolved (Verified)** | Yes | 16 Eloquent Dual-Language Description Models | `Critical` | `debugging` / `api-debugging` |
| **ISSUE-03** | Missing `config/filesystems.php` & disk configuration errors | **Resolved (Verified)** | Yes | Storage subsystem, CV vault (`/cpanellogin/formtuyendung`) | `High` | `file-storage` / `security` |
| **ISSUE-04** | Legacy HTML double-escaping rendering visible literal tags | **Resolved (Verified)** | Yes | Public detail pages (Subsidiaries, Projects, News, Careers) | `Medium` | `migration` / `security` |
| **ISSUE-05** | Legacy media URLs referencing `company59.vn` external domain | **In Progress (Active Monitoring)** | Yes | Migrated editorial content & image embeds | `Medium` | `migration` / `file-storage` |
| **ISSUE-06** | Navigation menu disappearing or being overwritten during migration | **Resolved (Protected)** | Yes | `oc_menu` & `oc_menu_description` ETL boundaries | `Critical` | `migration` / `debugging` |
| **ISSUE-07** | Missing reusable server-safe bulk deletion across CMS tables | **Resolved (Verified)** | Yes | 15+ Admin CMS CRUD modules | `Medium` | `bulk-actions` / `security` |
| **ISSUE-08** | Incomplete legacy content & asset migration sync | **In Progress (Active Pipeline)** | Yes | Staged content & media assets | `Medium` | `migration` / `qa-browser` |

---

## 3. Detailed Issue Forensics & Status

---

### ISSUE-01: cPanel UI Giant Unconstrained SVGs & Broken Pagination
- **ID:** `ISSUE-01`
- **Description:** Navigating to paginated admin subpages (e.g. `/cpanellogin/lang`, `/cpanellogin/projects`) rendered a massive 1000px+ dark diagonal SVG chevron that broke page layouts and hid data rows.
- **Current Status:** **RESOLVED & VERIFIED**
- **Root Cause Known:** Yes. Laravel's default pagination template emitted unstyled Tailwind utility classes (`w-5 h-5`). Because the cPanel uses Vanilla CSS, the SVGs expanded intrinsically to fill 100% of the viewport width.
- **Affected Modules:** Admin CMS layouts, language dictionary, projects, news, redirects, awards, media library.
- **Severity:** `High`
- **Evidence:** `AdminPaginationAndUiDefectTest.php` passes all 4 feature tests. `execution/test_all_cpanel_pages_ui.py` confirms 0 unconstrained SVGs across all 22 admin routes.
- **Recommended Skill/Workflow:** `ui-regression` / `qa-browser`
- **Next Action:** Maintain global SVG bounding constraints in `admin.blade.php` and enforce `Paginator::defaultView('admin.components.pagination')` in `AppServiceProvider`.

---

### ISSUE-02: Composite Primary Key SQL Runtime Crash (`WHERE id IS NULL`)
- **ID:** `ISSUE-02`
- **Description:** Updating dual-language records in CMS resulted in Eloquent issuing queries like `UPDATE oc_congtrinhxaydung_description SET ... WHERE id IS NULL`, which corrupted SQLite records and threw HTTP 500 fatal errors on MySQL.
- **Current Status:** **RESOLVED & VERIFIED**
- **Root Cause Known:** Yes. Description tables use a composite key (`(project_id, language_id)`), but standard Eloquent assumes a single auto-incrementing `id` primary key for `save()` and `updateOrCreate()`.
- **Affected Modules:** 16 dual-language models (`CongtrinhxaydungDescription`, `NewsDescription`, `GioithieuDescription`, `CategoryDescription`, etc.).
- **Severity:** `Critical`
- **Evidence:** `AdminCmsCompositeKeyTest.php` and `AdminDomainModulesTest.php` pass without triggering SQL errors.
- **Recommended Skill/Workflow:** `debugging` / `api-debugging`
- **Next Action:** Enforce custom query updates on composite-key models; prevent raw `updateOrCreate()` without key overrides.

---

### ISSUE-03: Laravel Storage Configuration Errors & CV Vault Crashes
- **ID:** `ISSUE-03`
- **Description:** Accessing candidate CV downloads at `/cpanellogin/formtuyendung/{id}` crashed with `InvalidArgumentException: Disk [local] does not have a configured driver`.
- **Current Status:** **RESOLVED & VERIFIED**
- **Root Cause Known:** Yes. The application lacked `config/filesystems.php`, leaving `FilesystemManager` without registered drivers for `local`, `public`, or `private` storage disks.
- **Affected Modules:** File upload pipeline, recruitment applications, media library, capacity report downloads.
- **Severity:** `High`
- **Evidence:** Created `config/filesystems.php` defining `local`, `public`, and `private` disks. `StorageArchitectureAndDiskTest.php` passes 3/3 tests verifying disk resolution, real file download/delete, and graceful missing-file fallback.
- **Recommended Skill/Workflow:** `file-storage` / `security`
- **Next Action:** Verify disk permissions (`storage/app/private/cv/`) during production deployment and ensure `php artisan storage:link` is executed.

---

### ISSUE-04: Legacy HTML Double-Escaping Rendering Literal Tags
- **ID:** `ISSUE-04`
- **Description:** Public website detail pages displayed visible raw HTML tags (e.g. `<div class="content-member">...`) as literal plain text on the screen.
- **Current Status:** **RESOLVED & VERIFIED**
- **Root Cause Known:** Yes. Frontend Blade views wrapped editorial content in `{!! nl2br(e($description)) !!}`. `e(...)` converted HTML brackets to entities `&lt;` and `&gt;`, causing the browser to render tags as text.
- **Affected Modules:** `resources/views/frontend/subsidiaries/chi-tiet.blade.php`, `projects/chi-tiet.blade.php`, `news/chi-tiet.blade.php`, `careers.blade.php`, `about/gioi-thieu.blade.php`.
- **Severity:** `Medium`
- **Evidence:** Blade templates updated to use `{!! \App\Services\HtmlSanitizerService::clean($content) !!}`, and `Company59LegacyHtmlNormalizer` cleans legacy wrappers. `SecurityHardeningTest.php` and `FrontendPagesTest.php` pass cleanly.
- **Recommended Skill/Workflow:** `migration` / `security`
- **Next Action:** Run HTML normalization filter on all legacy content batches prior to production import.

---

### ISSUE-05: Old Media URLs Remaining in Migrated Content
- **ID:** `ISSUE-05`
- **Description:** Scraped legacy body content contains hard-coded `src="https://company59.vn/pictures/..."` pointing to the legacy domain rather than local media library assets.
- **Current Status:** **IN PROGRESS (Active Monitoring)**
- **Root Cause Known:** Yes. Legacy OpenCart stored absolute image URLs inside rich text WYSIWYG database fields.
- **Affected Modules:** Legacy HTML normalizer (`03_normalize_content.py`, `Company59LegacyHtmlNormalizer.php`), media library.
- **Severity:** `Medium`
- **Evidence:** Rewriting logic exists in normalizer mapping `company59.vn/pictures/...` to `/uploads/migration_company59/...`. Media downloader downloaded 100+ assets with checksums.
- **Recommended Skill/Workflow:** `migration` / `file-storage`
- **Next Action:** Execute final media URL audit script on imported database records to confirm zero residual `company59.vn/pictures` references.

---

### ISSUE-06: Navigation Menu Disappearing After Migration
- **ID:** `ISSUE-06`
- **Description:** Running full-database ETL scripts wiped or corrupted `oc_menu` and `oc_menu_description`, causing the main website header and mobile drawer navigation to render empty.
- **Current Status:** **RESOLVED (Protected Domain)**
- **Root Cause Known:** Yes. Legacy ETL scripts blindly truncated all tables matching `oc_*` including protected navigation structures.
- **Affected Modules:** Global header navigation, mobile sidebar drawer, `oc_menu`, `oc_menu_description`.
- **Severity:** `Critical`
- **Evidence:** Protected domain policy established in `docs/migration/company59/navigation-boundary.md`. `NavigationIntegrityTest.php` passes all 7 tests across desktop, mobile, bilingual, and API endpoints.
- **Recommended Skill/Workflow:** `migration` / `debugging`
- **Next Action:** Enforce domain whitelist guard in all ETL commands to strictly forbid modifications to `oc_menu` without explicit override flags.

---

### ISSUE-07: Need for Reusable Bulk Delete Functionality Across CMS Tables
- **ID:** `ISSUE-07`
- **Description:** Administrators lacked the ability to efficiently select and delete multiple records across 15+ CMS modules, requiring tedious one-by-one deletions.
- **Current Status:** **RESOLVED & VERIFIED**
- **Root Cause Known:** Yes. Missing standardized frontend multi-select UI component and corresponding backend transactional bulk endpoints.
- **Affected Modules:** Admin controllers and views for Categories, Leadership, History, Capacity Reports, Equipment, Subsidiaries, Projects, Investments, News, URL Aliases, Form Tuyendung, Contact, Recruitment, Awards, Media, SEO Redirects, Hero Slides, Videos.
- **Severity:** `Medium`
- **Evidence:** `AdminBulkActionsTest.php` passes all 5 tests verifying auth checks, empty ID rejections, relation cascades, and physical CV unlinking.
- **Recommended Skill/Workflow:** `bulk-actions` / `security`
- **Next Action:** Maintain the floating action toolbar pattern and modal confirmation dialogs for any newly created CMS entities.

---

### ISSUE-08: Ongoing Company 59 Content & Asset Migration
- **ID:** `ISSUE-08`
- **Description:** Complete migration of historical projects, news archives, leadership history, and high-resolution media from the legacy OpenCart installation.
- **Current Status:** **IN PROGRESS (Active Pipeline)**
- **Root Cause Known:** Yes. Migration is intentionally structured into staged phases: Discovery → Staging → Normalization → Dry Run → Test Import → QA Verification → Production Import.
- **Affected Modules:** `company59-cms/scripts/migration/company59/`, database seeders, media storage.
- **Severity:** `Medium`
- **Evidence:** Staged files in `storage/migration/company59/normalized/` (projects, news, subsidiaries, leadership, awards, jobs, videos, company profile). `Company59MigrationTest.php` passes all 12 validation tests.
- **Recommended Skill/Workflow:** `migration` / `qa-browser`
- **Next Action:** Execute final dry-run report and obtain explicit approval before scheduling production import.
