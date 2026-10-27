# Company 59 Website & CMS — Current-State Map & Forensic Architecture Report

> **HISTORICAL AUDIT (2026-08-17) — NOT CURRENT.**
> This map predates B-01..B-18. It is retained as an audit record; use
> [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md) for the current architecture,
> framework version and verification status. Statements about "Laravel 10",
> "72 tests" and "100% pass" are as-of the audit date and are superseded.

**Document ID:** `docs/audit/project-current-state.md`  
**System:** Cổng Thông Tin Điện Tử & CMS Quản Trị — Tổng Công ty 59 (Bộ Quốc Phòng)  
**Role:** Lead Engineer & Technical Project Manager  
**Audit Date:** August 17, 2026  
**Operating Standard:** `HERMES_PROJECT_GUIDE.md` & `GEMINI.md`

---

## 1. Executive Summary

This current-state map establishes the baseline technical forensic audit of the Company 59 web platform across all architectural tiers: public frontend portal, domain-driven CMS admin panel, RESTful API v1 suite, data modeling & storage subsystems, ETL migration pipeline, automated test coverage, and deployment pipelines.

The codebase is an active, hybrid Laravel application designed to cleanly replace a legacy OpenCart 1.x/2.x system while preserving SEO authority, military branding, and multi-language content integrity. At this audit date it ran Laravel 10.50.2; it now runs Laravel 12.70.1 (B-07).

---

## 2. Comprehensive Subsystem Forensic Matrix

| Subsystem Area | Status | Evidence Observed | Risk Level |
|---|:---:|---|:---:|
| **1. Architecture** | **Healthy (historical)** | Clean 3-layer separation (Directives / Orchestration / Execution) with domain-isolated Laravel MVC core, unified ApiResponse formatting, and distinct staging ETL boundaries. Framework is now Laravel 12.70.1. | **Low** |
| **2. Frontend** | **Healthy** | Server-Side Rendered (SSR) Blade architecture with Vanilla CSS design tokens (`style.css`), Vanilla ES6 interactive components (`main.js`, `image-uploader.js`), accessible navigation drawer, and zero heavy JS framework dependencies. | **Low** |
| **3. Backend** | **Healthy (historical)** | At audit date: Laravel 10.50.2 / PHP 8.2.12 (PHP 8.1+ compatible). Current: Laravel 12.70.1, PHP 8.2.12, target PHP 8.3. Strict middleware stack (`SecurityHeaders`, `CspNonce`, `SetLanguage`, `UrlAliasMiddleware`, `UrlRedirectMiddleware`, `AssignRequestId`, `VerifyCsrfToken`). | **Low** |
| **4. Database** | **Healthy** | Local development runs on SQLite 3 (`d:/Web 59/company59-cms/database/database.sqlite`), production target MySQL 8.x InnoDB (`utf8mb4`). 32 migration files, 44 Eloquent models with composite key fixes and bilingual relations. | **Medium** *(Target schema dual-model synchronization)* |
| **5. API** | **Healthy (historical)** | Standardized `/api/v1` routes with correlation IDs (`X-Request-Id`), uniform response envelope `{success, data, meta, error}`, throttling (`10 req/min` at audit; API `60/min` now), and a historical contract test pass recorded at the audit date. | **Low** |
| **6. CMS** | **Healthy** | 22 functional admin modules under `/cpanellogin`, custom military UI styling, reusable bulk-delete floating toolbar across 15+ modules, and AJAX confirmation modals. | **Low** |
| **7. Authentication** | **Healthy** | Custom session guard backed by `oc_user`. Dual-layer anti-brute-force rate limiting (`throttle:admin-login`), auto-hash upgrade from legacy MD5 to Bcrypt upon login, and token regeneration. | **Low** |
| **8. Authorization** | **Healthy** | Role-Based Access Control (RBAC) in `AdminAuth` & controllers. Editors restricted from privilege escalation, user deletion, or system settings mutation. | **Low** |
| **9. Storage** | **Healthy** | `config/filesystems.php` configured with `local`, `public`, and `private` disks. CV vault strictly isolated in `storage/app/private/cv/` with authenticated streaming downloads. Defensive missing-file handling active. | **Low** |
| **10. Migration** | **Healthy** | Python ETL pipeline (`01_discover_inventory.py` → `04_dry_run_analysis.py`) with legacy HTML sanitization, media remapping, and protected domain boundaries (`oc_menu`, `oc_user` isolated). | **Medium** *(Ongoing batch sync with production)* |
| **11. Testing** | **Historical snapshot** | At audit date: 16 test files (15 Feature, 1 Unit), 72 tests, 352 assertions. Current baseline: 79 test files, 542 tests / 4,107 assertions on SQLite; MySQL/CI/browser QA **NOT RUN**. | **Medium** |
| **12. Deployment** | **Warning** | Standalone directory workspace (no active local git repo). cPanel packaging automated via `execution/build_cpanel_package.py`. Production config requires manual `.env` file generation and symlink creation. | **Medium** |

---

## 3. Detailed Forensic Area Breakdown

### 3.1. Architecture & Repository Organization
- **Structure:**
  - `company59-cms/`: Core Laravel application (Laravel 10 at the audit date; now 12.70.1).
  - `legacy/public_html/`: Legacy OpenCart source files for route & asset auditing (read-only).
  - `directives/`: Standard Operating Procedures for deployments and operations.
  - `execution/`: Deterministic Python scripts for audits, packaging, and QA benchmarks.
  - `docs/`: Centralized architecture, audit, security, migration, QA, and API documentation.
  - `.agents/skills/`: Custom Hermes workspace skills for specialized workflows.
  - `.tmp/`: Transient working files, intermediate dumps, and benchmark outputs (never committed).
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.2. Frontend Subsystem
- **Engine:** Laravel Blade Server-Side Rendering (SSR).
- **Styling:** Custom Vanilla CSS (`public/css/style.css`, 59KB). Design system uses CSS custom properties (`--primary: #002b66`, `--accent: #e31837`, `--bg-light: #f8fafc`).
- **Scripts:** Vanilla JavaScript (`public/js/main.js`, `public/js/image-uploader.js`). Responsive drawer, modal overlays, hero carousel slider, and client-side canvas WebP image compression.
- **Defect Remediation:** Pagination SVG sizing fixed by switching to custom military pagination component and global CSS bounding rules (`svg { max-width: 100%; }`).
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.3. Backend Subsystem
- **Runtime:** At audit date PHP 8.2.12 CLI / Laravel 10.50.2. Current: PHP 8.2.12 / Laravel 12.70.1; target PHP 8.3 (OD-08).
- **Middleware Pipeline:**
  - `SecurityHeaders`: Enforces HSTS, CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy.
  - `AssignRequestId`: Attaches UUID correlation header `X-Request-Id` to all responses.
  - `SetLanguage`: Manages bilingual session/cookie toggle (`vi` default, `en` secondary).
  - `UrlAliasMiddleware` & `UrlRedirectMiddleware`: Matches legacy OpenCart slugs and issues 301 permanent redirects.
  - `VerifyCsrfToken`: Enforces CSRF token verification across all web mutations.
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.4. Database & ORM Subsystem
- **Engines:** SQLite (dev) / MySQL 8.x InnoDB `utf8mb4` (prod).
- **Data Models:** 44 Eloquent Models (`Congtrinhxaydung`, `Duandautu`, `News`, `Congtythanhvien`, `Leadership`, `HistoryTimeline`, `Award`, `CapacityReport`, `Equipment`, `Recruitment`, `Media`, etc.).
- **Composite Key Handling:** Dual-language tables (`*_description`) override composite key updating behaviors to prevent `WHERE id IS NULL` runtime errors.
- **Status:** **Healthy**
- **Risk:** **Medium** (Preserving schema synchronization between legacy `oc_*` tables and new target domain tables).

### 3.5. REST API v1 Subsystem
- **Prefix:** `/api/v1`
- **Response Format:** Uniform JSON envelope (`ApiResponse` helper):
  ```json
  {
    "success": true,
    "data": { ... },
    "meta": {
      "timestamp": "2026-08-17T08:54:00+07:00",
      "request_id": "c1f7a2d4-...",
      "version": "v1"
    },
    "error": null
  }
  ```
- **Endpoints:** Health check, public config, navigation tree, projects, news, careers, job application with CV upload, contact form, and admin protected CRUD endpoints.
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.6. CMS Admin Panel
- **Entry Point:** `/cpanellogin`
- **Modules (22):** Dashboard, Media Manager, Projects, Categories, Investments, Member Units, News, Awards, Capacity Reports, Equipment, Homepage Sections, Hero Slides, Videos, Contact Inbox, Job Postings, CV Submissions, SEO 301 Redirects, Navigation Menus, Footer Copyright, System Settings, Language UI Translator, Admin Users.
- **Bulk Action System:** Reusable floating selection toolbar with indeterminate checkboxes, selected item counters, confirmation modals, server-side transaction safety, and file cleanup.
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.7. Authentication & Security
- **Auth Guard:** Custom session guard on `oc_user`.
- **Password Security:** Transparent auto-upgrade from legacy MD5 hashes to Bcrypt on successful login.
- **Rate Limiting:** `throttle:admin-login` (max 5 attempts with exponential lockout) and `throttle:10,1` on public form submissions.
- **HTML Sanitization:** Server-side `HtmlSanitizerService` strips unsafe XSS tags (`<script>`, `<iframe>`, `onerror`) while allowing whitelisted Google Maps and video embeds.
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.8. Authorization & Access Control (RBAC)
- **Roles:** Superadmin (`user_group_id = 1`) and Editor (`user_group_id = 2`).
- **Policy Enforcement:** Server-side validation blocks Editors from accessing User Management (`/cpanellogin/users`), modifying System Settings (`/cpanellogin/settings`), or escalating permissions.
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.9. File Storage & Media Management
- **Disk Configuration:**
  - `local`: `storage/app` (Internal application storage).
  - `public`: `storage/app/public` (Public assets mapped to `public/storage` or legacy `public/uploads`).
  - `private`: `storage/app/private` (Secure candidate CV repository `storage/app/private/cv/`).
- **Defensive Handling:** Missing CV files handled with flash warnings instead of HTTP 500 crashes.
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.10. Migration & Legacy ETL Pipeline
- **Pipeline:** Python scripts in `company59-cms/scripts/migration/company59/`.
- **Normalization:** `Company59LegacyHtmlNormalizer` strips legacy wrappers, removes inline presentation styles, decodes entities, and rewrites media links to local paths.
- **Protected Domains:** Strict isolation policy guarantees ETL scripts cannot overwrite `oc_menu`, `oc_user`, `oc_user_group`, or `oc_setting`.
- **Status:** **Healthy**
- **Risk:** **Medium** (Tracking missing media during incremental legacy crawls).

### 3.11. Testing & QA Infrastructure
- **PHPUnit / Artisan Test:** At audit date: 16 test classes, 72 tests (352 assertions). Current baseline: 542 tests / 4,107 assertions (SQLite). MySQL, CI and browser QA are **NOT RUN**.
- **Python Diagnostics:** Standalone scripts in `execution/` for storage integrity verification, query performance benchmarks, and automated cPanel UI checks.
- **Status:** **Healthy**
- **Risk:** **Low**

### 3.12. Deployment & Operations
- **Packaging:** Deterministic script `execution/build_cpanel_package.py` creates deployable `.zip` archive.
- **Environment:** Dedicated `.env.production` template prepared for cPanel shared hosting.
- **Status:** **Warning**
- **Risk:** **Medium** (Requires verifying shared hosting PHP extension availability: `pdo_mysql`, `gd`/`imagick`, `fileinfo`).
