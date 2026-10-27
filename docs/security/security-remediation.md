# Security Remediation & Hardening Implementation

> **HISTORICAL IMPLEMENTATION NOTE — NOT A CURRENT TEST RESULT.**
> The test counts below are from the August 2026 build and are superseded by the
> **542-test / 4,107-assertion** SQLite suite. Current status, open decisions and
> evidence: [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

This document details the exact technical remedies applied to resolve all vulnerabilities identified in `docs/security/security-audit.md`.

---

## 1. Authentication Hardening

### 1.1 Login Rate Limiting & Account Lockout
- **Remedy:** Implemented dual-layer brute force protection:
  1. Route-level middleware `throttle:admin-login` (5 attempts / minute).
  2. Controller-level `RateLimiter::tooManyAttempts($throttleKey, 5)` in `AuthController::login()` with dynamic lockout duration reporting.
  3. Structured audit logging (`Log::warning('Failed admin login attempt')` and `Log::info('Admin user logged in')`).

### 1.2 Zero-Downtime Transparent Password Migration
- **Remedy:** Added legacy hash fallback in `AuthController::login()`:
  - If a user record still has a legacy MD5/SHA1 hash, on first successful login the application verifies the hash, immediately upgrades it to a secure Bcrypt hash (`Hash::make()`), updates the database record, and authenticates the user.

### 1.3 Session Hardening & Fixation Neutralization
- **Remedy:**
  - `request()->session()->regenerate()` is executed upon every authentication event.
  - `request()->session()->invalidate()` and `regenerateToken()` are executed on logout.
  - Configured `http_only => true`, `same_site => 'lax'`, and 120-minute idle timeout in `config/session.php`.

---

## 2. Authorization & RBAC Enforcement

### 2.1 Policy-Based Authorization
- **`UserPolicy`**: Only `superadmin` can create, update, or delete administrator accounts. Self-deletion and deletion of the last remaining admin account are strictly prohibited.
- **`SettingPolicy`**: Only `superadmin` and `admin` roles are authorized to view or update global system settings. `editor` role access is blocked (`HTTP 403`).

---

## 3. File Uploads & Execution Prevention

### 3.1 Script Execution Blockade in Uploads Directory
- **Remedy:** Placed `.htaccess` inside `company59-cms/public/uploads/` with:
  ```apache
  <FilesMatch "(?i)\.(php|phtml|phar|pl|py|cgi|asp|aspx|js|sh|exe|shtml|bat|cmd)$">
      Require all denied
  </FilesMatch>
  Options -ExecCGI -Indexes
  RemoveHandler .php .phtml .phar
  ```

### 3.2 Candidate CV Storage Isolation
- **Remedy:**
  - CVs are saved to private storage disk: `storage/app/private/cv/` with UUID names.
  - Downloads are gated behind authenticated admin route `GET /cpanellogin/formtuyendung/download/{id}` via `Storage::download()`.
  - When an application record is deleted, the physical file is automatically purged from disk.

### 3.3 SVG & Executable File Rejection
- **Remedy:** Prohibited `svg` in `ImageUploadRequest`. Validated server-side MIME types via `fileinfo` (`mimes:jpeg,jpg,png,gif,webp|max:5120`).

---

## 4. Content Security & XSS Sanitization

### 4.1 Global Security Headers
- **Middleware:** `App\Http\Middleware\SecurityHeaders` attaches:
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN`
  - `X-XSS-Protection: 1; mode=block`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - `Content-Security-Policy: default-src 'self'; frame-ancestors 'self'; ...`

### 4.2 HTML Sanitizer Service (`HtmlSanitizerService`)
- Neutralizes dangerous `<script>`, `<object>`, `<embed>` tags, `onload=/onclick=` inline event handlers, and `javascript:` URIs.
- Strictly validates Google Maps iframe sources and strips unauthorized external iframes.

---

## 5. Secrets & Apache Hardening

### 5.1 Root `.htaccess` Protection
- Blocks direct HTTP access to `.env*`, `.git*`, `composer.*`, `package.*`, `phpunit.xml`, `artisan`, `*.sql`, `*.bak`, `*.log`, `*.md`, and `storage/app/private/`.

---

## 6. Automated Security Test Suite Verification

Ran `php artisan test`:

```
   PASS  Tests\Feature\AdminCmsCompositeKeyTest (1 test)
   PASS  Tests\Feature\ApiV1EndpointsTest (8 tests)
   PASS  Tests\Feature\CacheAndLocalizationTest (2 tests)
   PASS  Tests\Feature\FrontendPagesTest (7 tests)
   PASS  Tests\Feature\PublicFormSubmissionTest (2 tests)
   PASS  Tests\Feature\SecurityAndCsrfTest (3 tests)
   PASS  Tests\Feature\SecurityHardeningTest (6 tests)
   PASS  Tests\Unit\LanguageServiceUnitTest (1 test)

  Tests:    30 passed (126 assertions)
  Duration: 5.13s
```

All 30 security and feature tests passed in that August 2026 run. This is a
historical test count, not the current baseline; the current suite is 542 tests /
4,107 assertions on SQLite, with MySQL/CI/browser QA still **NOT RUN**.
