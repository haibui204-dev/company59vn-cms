# Comprehensive API Error Inventory & Contract Assessment

**Project:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Module:** REST API v1 & Internal AJAX Endpoints  
**Audit Date:** August 18, 2026  
**Auditor:** Lead Software Architect & API Designer  
**Scope:** `routes/api.php`, `routes/admin.php`, `app/Http/Responses/ApiResponse.php`, `app/Http/Controllers/Api/v1/*`

---

## 1. API Response Envelope Standardization

The API v1 layer implements a unified JSON envelope defined in [`App\Http\Responses\ApiResponse`](file:///d:/Web%2059/company59-cms/app/Http/Responses/ApiResponse.php):

```json
{
  "success": true,
  "data": { ... },
  "message": "Operation completed successfully.",
  "meta": {
    "requestId": "req_66c2459b7df1",
    "timestamp": "2026-08-18T15:00:00+07:00",
    "locale": "vi"
  },
  "error": null
}
```

When an error occurs (validation failure, resource not found, unauthorized, server exception), the error envelope is standardized:

```json
{
  "success": false,
  "data": null,
  "message": "The given data was invalid.",
  "meta": {
    "requestId": "req_66c2459b7df1",
    "timestamp": "2026-08-18T15:00:00+07:00",
    "locale": "vi"
  },
  "error": {
    "code": "VALIDATION_ERROR",
    "details": {
      "vi_name": ["Vui lòng nhập tên công trình (Tiếng Việt)."]
    }
  }
}
```

---

## 2. API Endpoint Inventory & Error Catalog

| Endpoint | Method | Auth | Rate Limit | Happy Status | Potential Error Statuses | Error Code / Root Cause |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `/api/v1/health` | GET | Public | None | `200 OK` | `500 Internal Error` | Database connection lost (`DB_UNAVAILABLE`) |
| `/api/v1/config` | GET | Public | 60/min | `200 OK` | `500 Internal Error` | Missing settings table (`SETTINGS_UNAVAILABLE`) |
| `/api/v1/navigation` | GET | Public | 60/min | `200 OK` | `500 Internal Error` | Menu table unseeded or cache serialization failure |
| `/api/v1/projects` | GET | Public | 60/min | `200 OK` | `422 Invalid Param` | Invalid pagination page / non-integer category ID |
| `/api/v1/projects/{id}` | GET | Public | 60/min | `200 OK` | `404 Not Found` | Project ID does not exist or `status != 1` |
| `/api/v1/news` | GET | Public | 60/min | `200 OK` | `422 Invalid Param` | Invalid category filter param |
| `/api/v1/news/{id}` | GET | Public | 60/min | `200 OK` | `404 Not Found` | News article ID does not exist or inactive |
| `/api/v1/careers` | GET | Public | 60/min | `200 OK` | `500 Internal Error` | Recruitment table query failure |
| `/api/v1/careers/apply` | POST | Public | 10/min | `201 Created` | `422 Validation Error`<br>`429 Too Many Req`<br>`413 File Too Large` | Missing required fields, disallowed CV mime type, rate limit exceeded, upload > 10MB |
| `/api/v1/contact` | POST | Public | 10/min | `201 Created` | `422 Validation Error`<br>`429 Too Many Req` | Missing email/phone/name, invalid email syntax, rate limit exceeded |
| `/api/v1/admin/projects` | POST | Session/Auth | Admin | `201 Created` | `401 Unauthorized`<br>`403 Forbidden`<br>`422 Validation Error` | Unauthenticated admin session, non-admin role, missing required `vi_name` / `en_name` |
| `/api/v1/admin/projects/{id}` | PUT | Session/Auth | Admin | `200 OK` | `401 Unauthorized`<br>`404 Not Found`<br>`422 Validation Error` | Session expired, target project not found, invalid payload |
| `/api/v1/admin/projects/{id}` | DELETE | Session/Auth | Admin | `200 OK` | `401 Unauthorized`<br>`403 Forbidden`<br>`404 Not Found` | Session expired, editor unauthorized, project ID not found |
| `/api/v1/admin/news` | POST | Session/Auth | Admin | `201 Created` | `401 Unauthorized`<br>`422 Validation Error` | Missing required `category_id`, `image`, `vi_name`, `en_name` |
| `/api/v1/admin/news/{id}` | PUT | Session/Auth | Admin | `200 OK` | `401 Unauthorized`<br>`404 Not Found`<br>`422 Validation Error` | Missing news record, invalid input |
| `/api/v1/admin/news/{id}` | DELETE | Session/Auth | Admin | `200 OK` | `401 Unauthorized`<br>`404 Not Found` | Target news record does not exist |
| `/api/v1/admin/settings` | PUT | Session/Auth | Superadmin | `200 OK` | `401 Unauthorized`<br>`403 Forbidden` | Editor attempted to mutate global system settings |

---

## 3. Discovered API Defects & Forensic Analysis

### API-01: Inconsistent Error Format between API v1 and Web AJAX Bulk Endpoints
- **Severity:** Medium
- **Area:** API / Architecture
- **Evidence:** Web admin bulk delete endpoints (e.g. `POST /cpanellogin/categories/bulk-delete`) return JSON format `{ success: true, count: 3, message: "..." }`, while API v1 returns `{ success: true, data: { count: 3 }, message: "...", meta: { ... } }`.
- **Root Cause:** BulkActionService was developed for web controller consumption before the API v1 envelope was formalized.
- **Impact:** Third-party consumers or headless frontends integrating with both web AJAX and v1 API must handle two distinct response schema shapes.
- **Recommended Fix:** Refactor `BulkActionService` to return standardized `ApiResponse` envelopes when `request()->wantsJson()` is true.
- **Risk of Changing:** Low. Covered by `AdminBulkActionsTest`.
- **Dependencies:** `BulkActionService.php`, `Admin/*Controller.php`.

### API-02: Missing OpenSearch / Public Search Endpoint in API v1
- **Severity:** Low
- **Area:** API / Features
- **Evidence:** `routes/api.php` does not expose `GET /api/v1/search`, whereas `routes/web.php` exposes `GET /tim-kiem`.
- **Root Cause:** Search was implemented as an SSR Blade view (`SearchController@index`) without registering a corresponding API controller.
- **Impact:** Headless applications cannot execute full-text multi-model searches through REST API v1.
- **Recommended Fix:** Create `SearchApiController` delegating to search service and registering `GET /api/v1/search`.
- **Risk of Changing:** Minimal.
- **Dependencies:** `routes/api.php`, `SearchController.php`.

### API-03: Lack of OpenAPI 3.0 (Swagger) Specification
- **Severity:** Low
- **Area:** API / Documentation
- **Evidence:** There is no `openapi.json` or `swagger.yaml` document in the repository describing the API v1 contract.
- **Root Cause:** The CMS was initially designed as an SSR monolithic application with API v1 introduced in later stages.
- **Impact:** API consumers must read source code to determine request/response schemas.
- **Recommended Fix:** Generate an OpenAPI 3.0 specification in `docs/api/openapi.yaml`.
- **Risk of Changing:** None (Documentation only).
- **Dependencies:** `docs/api/`.

---

## 4. API Reliability & Fault-Tolerance Verification

1. **Correlation Tracking (`X-Request-ID`):** All responses (both JSON API and HTML views) automatically include a unique `X-Request-ID` header generated by `AssignRequestId` middleware for end-to-end log tracing.
2. **Rate Limit Throttling:** `throttle:10,1` on career and contact submissions prevents denial-of-service and database flooding.
3. **Automated API Coverage:** Tested in [`tests/Feature/ApiV1EndpointsTest.php`](file:///d:/Web%2059/company59-cms/tests/Feature/ApiV1EndpointsTest.php) (8 passed, covering health, config, projects, news, validation errors, 404s, CV uploads).
