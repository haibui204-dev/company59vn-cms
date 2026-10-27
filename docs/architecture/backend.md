# Backend Target Architecture & Refactoring Guide

**Current implementation:** Laravel **12.70.1** on PHP **8.2.12** (target PHP
**8.3**, OD-08); SQLite for tests, MySQL 8 as the production target. The local
SQLite suite is **542 tests / 4,107 assertions**; MySQL, CI and browser QA are
**NOT RUN**. This is not a production-readiness statement. Current card state:
[`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

## 0. Implemented operational controls (2026-10-27)

| Control | Implementation | Status / residual |
|---|---|---|
| CSP nonce | `CspNonce` before `SecurityHeaders`; `csp_nonce()` in Blade | **Report-only**; `style-src 'unsafe-inline'` residual; enforcement not flipped |
| Security headers / HSTS | `SecurityHeaders` | HSTS only when HTTPS; edge header must not duplicate/conflict |
| Session hardening | `AuthenticateSession`, `session_version`, bcrypt 12 | MFA disabled (`MFA_ENABLED=false`, OD-12) |
| Admin authorization | `admin.auth → mfa → password.change → admin.ability → admin.destructive`; `AdminPermissions` matrix | OD-10 matrix pending owner confirmation |
| Public cache | `public.cache.flush` after admin writes; versioned fragment/sitemap/redirect/alias cache | 600–900 s staleness window; non-project homepage sections uncached |
| Slug canonical URLs | Indexed `slug`; `throttle:public-detail`; one-hop 301 via `UrlRedirectMiddleware` | Migration/backfill proposed under OD-13; production migration NOT RUN |
| Upload/PDF | `UploadValidator`, `PathContainment`, `.htaccess` execution deny, attachment headers | Live ClamAV NOT RUN; AV disabled by default |
| Health / ops | `/health`, `/health/live`, `ops:check` | Verified locally (200/503); provider monitoring NOT RUN |
| Backup | Encrypted `app:backup`, checksums, schedule | MySQL restore NOT RUN; offsite/key custody OD-11 |
| SEO / locale | `SeoPresenter`, `LocalizeRoutes`, slug sitemap | External crawl/Search Console NOT RUN |

## 1. Overview & Architecture Design

The backend of Company 59 CMS follows a layered architecture designed for separation of concerns, high throughput, zero regressions, and enterprise security compliance.

```
┌────────────────────────────────────────────────────────┐
│                   HTTP Entrypoint                      │
│   (AssignRequestId, VerifyCsrfToken, SetLanguage)       │
└──────────────────────────┬─────────────────────────────┘
                           │
┌──────────────────────────▼─────────────────────────────┐
│             Thin Controller Layer                      │
│   (Requests validation, Policy check, Response DTO)    │
└──────────────────────────┬─────────────────────────────┘
                           │
┌──────────────────────────▼─────────────────────────────┐
│             Domain Services Layer                      │
│   (ProjectService, NewsService, CareerService, etc.)   │
│   - DB Transactions                                    │
│   - Structured Logging (X-Request-ID Context)          │
│   - File Storage Vaults                                │
└──────────────────────────┬─────────────────────────────┘
                           │
┌──────────────────────────▼─────────────────────────────┐
│          Eloquent ORM & Cache Layer                    │
│   (Composite PK Resolvers, Redis/Array Cache, Storage) │
└────────────────────────────────────────────────────────┘
```

---

## 2. Core Architectural Components

### A. Request Correlation & Structured Logging
- **Middleware:** `App\Http\Middleware\AssignRequestId`
- Generates a UUID for every incoming request if not provided in the `X-Request-ID` header.
- Automatically pushes `request_id`, `ip`, `method`, and `uri` into Laravel's structured logging context (`Log::withContext(...)`).
- Attaches `X-Request-ID` to all HTTP responses.

### B. Standardized API Envelopes (`ApiResponse`)
All JSON responses (both API v1 and AJAX frontend calls) adhere to a predictable structure:

#### Success Envelope (HTTP 200 / 201):
```json
{
  "success": true,
  "data": { ... },
  "meta": {
    "timestamp": "2026-08-14T07:00:00+00:00",
    "version": "v1.0"
  },
  "error": null
}
```

#### Error Envelope (HTTP 4xx / 5xx):
```json
{
  "success": false,
  "data": null,
  "meta": {
    "timestamp": "2026-08-14T07:00:00+00:00",
    "version": "v1.0"
  },
  "error": {
    "code": "ERROR_CODE",
    "message": "Human readable message",
    "details": {}
  }
}
```

### C. Standardized Exception Handling (`Handler.php`)
- Standardized handlers for:
  - `ValidationException` -> `422 VALIDATION_FAILED`
  - `AuthenticationException` -> `401 UNAUTHENTICATED`
  - `AuthorizationException` -> `403 PERMISSION_DENIED`
  - `ModelNotFoundException` / `NotFoundHttpException` -> `404 RESOURCE_NOT_FOUND`
  - `ThrottleRequestsException` -> `429 RATE_LIMIT_EXCEEDED`
  - `Throwable` -> `500 INTERNAL_SERVER_ERROR`
- **Stack Trace Suppression:** When `APP_DEBUG=false`, internal stack traces, file paths, and SQL queries are completely stripped from error payloads.

### D. Authorization Policies
- Dedicated policies registered in `AuthServiceProvider`:
  - `UserPolicy`: Restricts Superadmin user creation, editing, and deletion. Prevents deleting oneself or deleting the last remaining administrative account.
- B-05 adds an ability matrix (`AdminPermissions`) enforced by `admin.ability` and
  `admin.destructive` middleware on every protected admin/API-admin route. PII,
  audit, settings, user management, exports and destructive actions are
  role-scoped; the matrix is documented in `docs/evidence/B05-REPORT.md` and is
  subject to owner confirmation (OD-10).
- B-10 adds `mfa` and `password.change` before the ability check, and session
  versioning for revocation. MFA is disabled by default (OD-12).

### E. Domain Services Layer & Helpers
- **`ProjectService`**: Handles construction project public listings, category filtering, transactional creation/updates with composite descriptions, gallery image sync (`CongtrinhxaydungImage`), and SEO alias cleanup.
- **`NewsService`**: Handles public news, hot news, related news, transactional CRUD with composite descriptions, multi-image event gallery synchronization (`NewsImage`), and SEO cleanup.
- **`CareerService`**: Handles active job queries and stores candidate CVs into private disk storage (`storage/app/private/cv/`) with randomized UUIDs.
- **`ContactService`**: Handles visitor inquiries with client IP tracking, rate limiting, and structured logging.
- **`SettingService`**: Manages configuration updates with immediate cache invalidation (`Cache::forget`).
- **`HtmlSanitizerService`**: Whitelist-based HTML purifier preventing stored XSS while preserving legitimate styles and embeds.
- **`BannerHelper`**: Dynamic multi-language subpage banner helper providing custom titles, subtitles, and background URLs with fallback defaults.

### F. Dual-Scope Organizational Hierarchy (`Leadership`)
- Model `App\Models\Leadership` implements clean query scopes:
  - `scopeBoard()`: Filters Board of Directors (`leadership_group = 'board'`).
  - `scopeDepartmentHeads()`: Filters Functional Department Chiefs (`leadership_group = 'department_heads'`).

---

## 3. Database Integrity & Composite Primary Key Standards

For tables with composite primary keys (e.g. `(entity_id, language_id)`):
```php
// Standard Deterministic Update Pattern
$viData = ['name' => $data['vi_name'], 'description' => $data['vi_desc']];

if (ModelDescription::where('entity_id', $id)->where('language_id', 1)->exists()) {
    ModelDescription::where('entity_id', $id)->where('language_id', 1)->update($viData);
} else {
    ModelDescription::create(array_merge(['entity_id' => $id, 'language_id' => 1], $viData));
}
```
All mutations across multiple tables are wrapped inside `DB::transaction(function() { ... })`.

B-08 adds a nullable, uniquely indexed `slug` to the four public entity tables
(projects, news, investments, subsidiaries) and a supporting index on
`redirects.target_path`. B-11 adds the integrity checks/indexes and the
MySQL-safe search path. B-14 adds additive consent/workflow columns and indexes.
These migrations are **not** applied to a production database; OD-13 remains
open. The MySQL runtime suite is **NOT RUN**.

---

## 4. Public caching and read-path bounds

- `PublicCache` (B-09) owns versioned fragments: homepage projects/categories
  (600 s), sitemap/redirect/alias (900 s), with a master switch.
- Invalidation seams: Eloquent `saved`/`deleted` events, `public.cache.flush` on
  successful admin writes, and explicit service/bulk flushes.
- API `per_page` is clamped to 50; the homepage project grid is clamped to 9
  (service) / 6–12 (controller). Slug detail routes are throttled at 120/min/IP.
- Negative alias/redirect lookups are deliberately not cached, to bound keys.

## 5. Health and operations interface

`GET /health` and `GET /health/live` are registered outside the `web` group so a
database/cache outage returns a structured 503 instead of a middleware 500.
`HealthChecker` checks app key, database, cache, queue and storage without
leaking DSNs or exception text. `php artisan ops:check [--json]` exposes the same
checks plus the `OPS_*` control state (never the webhook URL).

Backup, incident response, dependency review and log/SIEM guidance are separate
runbooks: [`../deployment/backup-restore.md`](../deployment/backup-restore.md),
[`../operations/incident-response.md`](../operations/incident-response.md),
[`../operations/dependency-review.md`](../operations/dependency-review.md),
[`../operations/logging-retention-siem.md`](../operations/logging-retention-siem.md).
