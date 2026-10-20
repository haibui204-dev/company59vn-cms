# Backend Target Architecture & Refactoring Guide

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
