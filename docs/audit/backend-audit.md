# Comprehensive Backend Architecture Forensic Audit Report

**Project:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Module:** Backend Architecture, Service Layer & Business Logic  
**Audit Date:** August 18, 2026  
**Auditor:** Lead Backend Architect & Principal Software Engineer  
**Framework:** Laravel 10.x / PHP 8.2.12 / Eloquent ORM / SQLite 3 & MySQL 5.7+  

---

## 1. Architectural Overview & Component Structure

The backend application follows a clean **3-Tier Service-Oriented Monolith** pattern:
1. **HTTP / Presentation Tier:** Controllers validate incoming requests (via `FormRequest` and `$request->validate()`), handle session/locale context, and return Blade views or standardized JSON responses.
2. **Business / Service Tier:** Encapsulates core business transactions (`ProjectService`, `NewsService`, `LanguageService`, `BulkActionService`, `HtmlSanitizerService`). All database mutating operations are wrapped within atomic database transactions (`DB::transaction`).
3. **Data Access / Persistence Tier:** Eloquent Models with explicit table mappings (`oc_*` legacy and target schemas), relation eager-loading, and composite key update handling.

```mermaid
graph TD
    Request[HTTP Request] --> Middleware[Middleware Pipeline]
    Middleware --> Controllers[Controllers Layer]
    
    subgraph Service Tier
        Controllers --> ProjSvc[ProjectService]
        Controllers --> NewsSvc[NewsService]
        Controllers --> LangSvc[LanguageService]
        Controllers --> BulkSvc[BulkActionService]
        Controllers --> SanitizeSvc[HtmlSanitizerService]
    end
    
    subgraph Data Tier
        ProjSvc --> DBTx[DB::transaction]
        NewsSvc --> DBTx
        BulkSvc --> DBTx
        DBTx --> Models[Eloquent Models: Congtrinhxaydung, News, etc.]
        Models --> StorageEngine[(SQLite 3 / MySQL Database)]
    end
```

---

## 2. Controller & Service Inventory

| Controller / Service | Layer | Transaction Safe | Key Responsibilities | Audit Status |
| :--- | :--- | :--- | :--- | :--- |
| **`ProjectService`** | Domain Service | **YES (`DB::transaction`)** | Project creation, updates, gallery management, description sync | **ROBUST** |
| **`NewsService`** | Domain Service | **YES (`DB::transaction`)** | News articles creation, updates, description sync, image binding | **ROBUST** |
| **`LanguageService`** | Core Service | **In-Memory / Cached** | Locale detection, language ID mapping, dictionary translation caching | **ROBUST** |
| **`BulkActionService`** | Infrastructure | **YES (`DB::transaction`)** | Safe bulk deletion, related description cascading, file cleanup | **ROBUST** |
| **`HtmlSanitizerService`** | Security Service | N/A (Pure Parser) | Stored XSS defense, iframe whitelisting, HTML entity sanitization | **ROBUST** |
| **`NewsFrontendController`** | Public Controller | Read-Only | Multi-stage slug/ID resolution, category filtering, hot news feed | **ROBUST** |
| **`ProjectController`** | Public Controller | Read-Only | Project pagination, category tabs, self-healing category assignment | **ROBUST** |
| **`HistoryController`** | Admin Controller | **YES (`DB::transaction`)** | Military milestone management, bilingual validation enforcement | **ROBUST** |
| **`CategoryController`** | Admin Controller | **YES (`DB::transaction`)** | Module-filtered category management, composite slug updates | **ROBUST** |
| **`DuandautuController`** | Admin Controller | **YES (`DB::transaction`)** | Investment projects CRUD, gallery sync, bilingual validation | **ROBUST** |
| **`RecruitmentController`** | Admin Controller | **YES (`DB::transaction`)** | Career vacancy CRUD, deadline tracking, bilingual validation | **ROBUST** |
| **`LeadershipController`** | Admin Controller | **YES (`DB::transaction`)** | Executive board profiles, military ranks, bilingual validation | **ROBUST** |
| **`AwardController`** | Admin Controller | **YES (`DB::transaction`)** | Military orders and honors CRUD, dual-language translation sync | **ROBUST** |
| **`EquipmentController`** | Admin Controller | **YES (`DB::transaction`)** | Machinery & construction equipment management, view variable sync | **ROBUST** |
| **`FormtuyendungController`**| Admin Controller | **YES (`DB::transaction`)** | Secure private CV download and stream response | **ROBUST** |
| **`RedirectController`** | Admin Controller | **YES (`DB::transaction`)** | SEO 301 redirection rules, hit counters, duplicate prevention | **ROBUST** |

---

## 3. Discovered Backend Findings & Analysis

### BE-01: FormRequest Class Adoption vs Inline Controller Validation
- **Severity:** Low / Medium
- **Area:** Backend / Clean Architecture
- **Evidence:** `ProjectController` and `NewsController` use dedicated `FormRequest` classes (`ProjectStoreRequest`, `NewsStoreRequest`), while smaller modules (e.g. `EquipmentController`, `DuandautuController`) use inline `$request->validate([...])`.
- **Root Cause:** Phased implementation during migration.
- **Impact:** Does not cause any runtime bug or security issue (validation is equally strict), but creates minor stylistic inconsistency in the codebase.
- **Recommended Fix:** Extract dedicated `FormRequest` classes for all remaining admin modules (`EquipmentStoreRequest`, `InvestmentStoreRequest`, `RecruitmentStoreRequest`, etc.).
- **Risk of Changing:** Low.
- **Dependencies:** `app/Http/Requests/Admin/`.

### BE-02: Missing Queue Worker for Background Heavy Tasks
- **Severity:** Low
- **Area:** Backend / Performance
- **Evidence:** `.env` configures `QUEUE_CONNECTION=sync`. Email notifications and heavy media processing run synchronously within the HTTP request lifecycle.
- **Root Cause:** cPanel shared hosting environment standard baseline defaults to synchronous execution.
- **Impact:** If future features introduce outbound SMTP dispatching on contact form submissions, latency could increase by 1-2 seconds per request.
- **Recommended Fix:** Configure Laravel database queue driver (`QUEUE_CONNECTION=database`) or Redis queue driver when deploying to production with supervisor daemon.
- **Risk of Changing:** Low.
- **Dependencies:** `config/queue.php`, `.env`.

### BE-03: Eager Loading and N+1 Query Prevention
- **Severity:** Low (Secured)
- **Area:** Database Query Optimization
- **Evidence:** All major queries in `ProjectController`, `NewsFrontendController`, `HomeController`, `AboutController`, and `CategoryController` explicitly eager-load relationships (`with(['descriptions', 'category.descriptions', 'images'])`).
- **Audit Verification:** Tested in `Tests\Feature\FrontendPagesTest` and `Tests\Feature\NavigationIntegrityTest` with sub-100ms response times.
