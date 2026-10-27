# Comprehensive System Current State Forensic Report

> **HISTORICAL AUDIT (2026-08-18) — NOT CURRENT.**
> The framework/test/security statements below describe the code at the audit
> date and are superseded. The current tree runs **Laravel 12.70.1** with a
> **542-test / 4,107-assertion** SQLite suite; see
> [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md). Do not use this document as a
> deployment checklist.

**Project:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG (Company 59 - Ministry of National Defence)  
**System Type:** Corporate Website & Content Management System (CMS)  
**Audit Date:** August 18, 2026  
**Auditor:** Lead Software Architect & Forensic System Auditor  
**Runtime Environment (at audit date):** PHP 8.2.12 / Laravel 10.x / SQLite 3 (Dev/Staging) / MySQL 5.7+ (Target Production) / Windows Server & cPanel Linux  

---

## 1. Executive Summary & Architectural Overview

The Company 59 web platform is a unified hybrid application comprising a **Server-Side Rendered (SSR) Public Frontend** and a **Custom Administrative CMS Control Panel** built on Laravel 10.x at the audit date (now Laravel 12.70.1). It replaces a legacy OpenCart 1.x/2.x website (stored in `legacy/public_html`), maintaining data continuity with historical database tables (`oc_*` prefix) while establishing modernized REST API v1 endpoints and cloud storage integration.

```mermaid
graph TD
    Client[Public Browser / Mobile User] -->|HTTP/HTTPS| WebServer[Web Server / Nginx / Apache cPanel]
    AdminUser[CMS Administrator / Editor] -->|/cpanellogin| WebServer
    
    WebServer -->|public/index.php| Kernel[Laravel HTTP Kernel]
    
    subgraph Global Middleware Pipeline
        Kernel --> ReqId[AssignRequestId: X-Request-ID]
        ReqId --> SecHeaders[SecurityHeaders: CSP, X-Frame, HSTS]
        SecHeaders --> CleanInput[TrimStrings & ConvertEmptyStringsToNull]
    end
    
    subgraph Web Routing Pipeline
        CleanInput --> Session[Session & Cookie Encryption]
        Session --> CSRF[VerifyCsrfToken Middleware]
        CSRF --> Lang[SetLanguage: VI / EN]
        Lang --> SEOAliases[UrlAlias & 301 UrlRedirectMiddleware]
        
        SEOAliases -->|Public Routes| PublicControllers[Public Controllers: Home, Projects, News, About, etc.]
        SEOAliases -->|/cpanellogin| AdminAuth[AdminAuth Middleware + RBAC Gate]
        AdminAuth --> AdminControllers[24 Admin CMS Controllers]
    end

    subgraph API v1 Routing Pipeline
        CleanInput --> ApiThrottle[Throttle: 60/min]
        ApiThrottle --> ApiControllers[API Controllers: Projects, News, Careers, Contact, Nav]
    end

    subgraph Data & Storage Layer
        PublicControllers --> Services[Service Layer: ProjectService, NewsService, SettingService, etc.]
        AdminControllers --> Services
        ApiControllers --> Services
        
        Services --> Eloquent[Eloquent Models: 39 oc_* models + 10 target models]
        Eloquent --> SQLite[(Database: SQLite / MySQL)]
        
        Services --> PublicDisk[Disk: public /uploads/media/]
        Services --> PrivateDisk[Disk: private storage/app/private/cv/]
    end
```

---

## 2. Repository Layout & Component Map

| Directory / Layer | Purpose | Key Files & Artifacts | Status |
| :--- | :--- | :--- | :--- |
| **Root Configuration** | System instructions, governance & scripts | `HERMES_PROJECT_GUIDE.md`, `GEMINI.md`, `.gitignore` | **Active & Enforced** |
| **`company59-cms/`** | Core Laravel 10 Application (at audit date; now Laravel 12.70.1) | `app/`, `config/`, `database/`, `resources/`, `routes/`, `tests/` | **Historical** |
| **`app/Http/Controllers/`** | 10 Public Controllers, 24 Admin CMS Controllers, 6 API v1 Controllers | `NewsFrontendController.php`, `ProjectController.php`, `CategoryController.php`, etc. | **Operational** |
| **`app/Http/Middleware/`** | 7 Custom Middleware classes | `SecurityHeaders.php`, `AssignRequestId.php`, `VerifyCsrfToken.php`, `UrlRedirectMiddleware.php` | **Active in Kernel** |
| **`app/Models/`** | 39 Eloquent Models | `Congtrinhxaydung.php`, `News.php`, `Duandautu.php`, `Category.php`, `User.php`, etc. | **Configured with Table Prefixes** |
| **`app/Services/`** | Business Logic & Domain Services | `NewsService.php`, `ProjectService.php`, `LanguageService.php`, `BulkActionService.php`, `HtmlSanitizerService.php` | **Transactional & Defended** |
| **`database/`** | Migrations, Seeders, SQLite DB, Legacy SQL | `database.sqlite`, `company59_export.sql`, 32 migration files | **Dual-Schema Synced** |
| **`resources/views/`** | 22 Frontend Blade views, 38 Admin CMS views | `layouts/main.blade.php`, `layouts/admin.blade.php`, `projects/`, `news/`, `admin/` | **Bilingual & Responsive** |
| **`tests/`** | 18 Test Suites (98 tests, 579 assertions) at audit date; current baseline 542 / 4,107 | `tests/Feature/FullSystemQATest.php`, `tests/Feature/NewsAndSlugResolutionTest.php`, etc. | **Historical snapshot** |
| **`legacy/public_html/`** | Original OpenCart source & assets | OpenCart 1.5 codebase for historical asset & URL comparison | **Read-Only Reference** |

---

## 3. Technology & Dependency Inventory

| Layer | Dependency / Tool | Version | Evaluation |
| :--- | :--- | :--- | :--- |
| **PHP Runtime** | PHP Core | `8.2.12` | At audit date: Laravel 10 compatible. Current deployment target is PHP 8.3 (OD-08). |
| **Framework** | `laravel/framework` | `v10.48.28` (audit date) | **Superseded** by Laravel 12.70.1 (B-07); 0 Composer advisories. |
| **API Authentication**| `laravel/sanctum` | `v3.3.3` | Installed; ready for token-based mobile/API authentication if required. |
| **HTTP Client** | `guzzlehttp/guzzle` | `^7.2` | Available for external webhook dispatching and HTTP testing. |
| **Test Engine** | `phpunit/phpunit` | `10.5.45` | Configured and running via `artisan test`. |
| **Database Engines** | SQLite 3 / MySQL PDO | SQLite 3.x | Uses table prefix `oc_` matching OpenCart schema with composite key protections. |
| **CSS Architecture** | Custom Vanilla CSS (`style.css`) | 62 KB | Corporate Blue theme (`#0b2545`, `#e65100`), responsive grid, zero bloat. |
| **JS Architecture** | Vanilla ES6 (`main.js`, `image-uploader.js`) | Native | Slider controls, drawer sidemenu, image compressor, modal viewer. |

---

## 4. Current Route Matrix

### 4.1. Public Frontend Routes (`routes/web.php`)
- `GET /` — Homepage with Hero slider, stats, featured projects, latest news, partner logos, footer.
- `GET /gioi-thieu` — Corporate introduction & core values.
- `GET /lich-su-truyen-thong` — Interactive historical milestones timeline.
- `GET /ban-lanh-dao` — Executive Board of Directors profiles.
- `GET /bao-cao-nang-luc` — Capability reports & PDF download center.
- `GET /nang-luc-thiet-bi` — Machinery & construction equipment catalog.
- `GET /cong-trinh` — Construction projects with pagination & category tabs (`?cat=dan-dung`, `?cat=ha-tang`, etc.).
- `GET /cong-trinh/{id_or_slug}` — Project detail with multi-stage slug/ID resolution.
- `GET /du-an-dau-tu` — Real estate & industrial investment projects.
- `GET /du-an-dau-tu/{id_or_slug}` — Investment project detail.
- `GET /cong-ty-thanh-vien` — 6 Member subsidiaries with contact & project information.
- `GET /cong-ty-thanh-vien/{id_or_slug}` — Subsidiary company detail.
- `GET /tin-tuc` — News & events feed.
- `GET /tin-tuc/{id_or_slug}` — News article detail (supports numeric ID, 301 redirect slugs, and title slugs).
- `GET /tuyen-dung` — Career vacancies & online job application modal.
- `POST /tuyen-dung/nop-ho-so` — Secure CV application handler (`throttle:10,1`, private storage).
- `GET /lien-he` — Contact form with Google Maps & office location info.
- `POST /lien-he` — Public inquiry submission handler (`throttle:10,1`, DB persistence).
- `GET /tim-kiem` — Multi-model sitewide search.
- `GET /sitemap.xml` — Dynamic XML Sitemap.

### 4.2. Admin CMS Routes (`routes/admin.php` - Prefix: `/cpanellogin`)
- Auth: `GET /login`, `POST /login` (`throttle:admin-login`), `POST /logout`.
- Core Management: `/dashboard`, `/categories`, `/projects`, `/investments`, `/news`, `/history`, `/recruitment`, `/leadership`, `/awards`, `/subsidiaries`, `/equipment`, `/hero-slides`, `/videos`, `/capacity-reports`.
- SEO & System: `/menu`, `/url-alias`, `/redirects`, `/settings`, `/gioithieu`, `/copyright`, `/homepage-sections`, `/users`, `/contact`, `/formtuyendung`, `/media`.

### 4.3. API v1 Endpoints (`routes/api.php` - Prefix: `/api/v1`)
- Health: `GET /api/v1/health`
- Configuration: `GET /api/v1/config`, `GET /api/v1/navigation`
- Content: `GET /api/v1/projects`, `GET /api/v1/projects/{id}`, `GET /api/v1/news`, `GET /api/v1/news/{id}`, `GET /api/v1/careers`
- Submissions: `POST /api/v1/careers/apply`, `POST /api/v1/contact`
- Protected Admin API: `POST/PUT/DELETE /api/v1/admin/projects`, `POST/PUT/DELETE /api/v1/admin/news`, `PUT /api/v1/admin/settings`.

---

## 5. Security Posture & Baseline Status

- **CSRF Protection:** Active across all web routes via `App\Http\Middleware\VerifyCsrfToken`.
- **Security Headers:** Enforced via `SecurityHeaders` middleware: `Content-Security-Policy`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Strict-Transport-Security`.
- **Rate Limiting:** Active on login (5 attempts / lockout), public career application (10/min), contact form (10/min), and API (60/min).
- **File Storage Isolation:** Candidate CV uploads are stored strictly on the `private` disk (`storage/app/private/cv/`) and only accessible to authenticated administrators via `Storage::download()`.
- **Input Sanitization:** Rich text HTML inputs are sanitized via `HtmlSanitizerService` to neutralize XSS payloads while preserving authorized Google Maps iframes and formatted text.
- **Defensive Error Handling:** Elvis fallback operators (`(!empty($en) ? $en : $vi)`) prevent fatal SQL NOT NULL exceptions across all CMS create/update flows.
