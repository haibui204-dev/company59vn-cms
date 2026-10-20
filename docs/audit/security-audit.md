# Comprehensive Cybersecurity & OWASP Forensic Audit Report

**Project:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Classification:** Military Enterprise Website & Content Management System  
**Audit Date:** August 18, 2026  
**Auditor:** Lead Cybersecurity Architect & Principal Forensic Auditor  
**Standard:** OWASP Top 10 (2021), Vietnam Cybersecurity Law & Military Information Security Standards  

---

## 1. Executive Summary & Vulnerability Status Matrix

| ID | Vulnerability / OWASP Category | Severity | Component | Status | Verification Evidence |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **SEC-01** | **A01: Broken Access Control** (CSRF Protection) | **Critical** | Core Kernel / Web Routing | **RESOLVED & HARDENED** | `VerifyCsrfToken` middleware active in `web` group. Verified by `SecurityAndCsrfTest`. |
| **SEC-02** | **A01: Broken Access Control** (Private CV File Storage) | **Critical** | File Storage / Privacy | **RESOLVED & HARDENED** | Stored on `private` disk (`storage/app/private/cv/`), accessible only via auth download route. |
| **SEC-03** | **A01: Broken Access Control** (RBAC Enforcement) | **High** | Admin CMS / Auth | **RESOLVED & HARDENED** | Editors prevented from mutating system settings or deleting superadmins. |
| **SEC-04** | **A03: Injection** (Stored XSS via SVG Upload) | **High** | Media Upload API | **RESOLVED & HARDENED** | SVG format rejected by `ImageUploadController` (`mimes:jpeg,png,jpg,webp,gif`). |
| **SEC-05** | **A04: Insecure Design** (Rate Limiting on Public Endpoints)| **High** | Public Forms & Auth | **RESOLVED & HARDENED** | `throttle:admin-login` (5/lockout) & `throttle:10,1` on CV/Contact forms. |
| **SEC-06** | **A03: Injection** (Stored XSS via Admin Rich Text) | **Medium** | Content Management | **RESOLVED & HARDENED** | `HtmlSanitizerService` strips malicious tags (`<script>`, `onerror`) while allowing Google Maps iframe. |
| **SEC-07** | **A05: Security Misconfiguration** (Missing Security Headers)| **Medium** | HTTP Pipeline | **RESOLVED & HARDENED** | `SecurityHeaders` middleware injects CSP, X-Frame-Options, HSTS, X-Content-Type-Options. |
| **SEC-08** | **A07: Identification & Authentication** (Legacy MD5 Password Hashes)| **Medium** | User Management | **RESOLVED & HARDENED** | Transparent runtime upgrade from legacy OpenCart MD5 to Bcrypt on login. |
| **SEC-09** | **A08: Software & Data Integrity** (Missing SRI Hashes on CDN Assets)| **Medium** | Frontend Assets | **OPEN / LOW RISK** | CDN scripts (FontAwesome, AOS, GLightbox) lack subresource integrity (`integrity=...`). |
| **SEC-10** | **A09: Security Logging & Monitoring** (Audit Trail on Sensitive Actions)| **Medium** | Admin CMS | **PARTIALLY MITIGATED** | Critical actions logged via `Log::info()`; dedicated audit trail table recommended. |

---

## 2. Deep-Dive Forensic Findings & Evidence

### SEC-01: Cross-Site Request Forgery (CSRF) Hardening
- **Severity:** Critical (Previously Vulnerable, Currently Secured)
- **Area:** Security / Core
- **Evidence:** `app/Http/Kernel.php` lines 24 registers `\App\Http\Middleware\VerifyCsrfToken::class` in the `web` middleware group. All POST/PUT/DELETE web requests require a valid CSRF token.
- **Verification:** `Tests\Feature\SecurityAndCsrfTest::test_csrf_protection_is_active_on_post_requests` passes.

### SEC-02: Candidate CV Privacy & Storage Isolation
- **Severity:** Critical (Previously Vulnerable, Currently Secured)
- **Area:** Security / Privacy / Data Protection
- **Evidence:** 
  - `CareerController::apply()` stores candidate files via `$path = $file->store('cv', 'private');`.
  - `config/filesystems.php` defines `'private'` disk at `storage_path('app/private')`.
  - `FormtuyendungController::downloadCv()` enforces auth check and stream downloads via `Storage::disk('private')->download($submission->file_cv)`.
- **Verification:** `Tests\Feature\PublicFormSubmissionTest::test_career_application_saves_cv_file_securely_in_private_storage` passes.

### SEC-03: Role-Based Access Control (RBAC) Enforcement
- **Severity:** High (Secured)
- **Area:** Security / Authorization
- **Evidence:** 
  - `SettingController::update()` and `SettingApiController::update()` check `$user->isSuperAdmin()`. Editors receive HTTP 403 Forbidden.
  - `UserController::destroy()` prevents deleting superadmin users or self-deletion.
- **Verification:** `Tests\Feature\SecurityAndCsrfTest::test_editor_cannot_access_or_delete_superadmin_users` passes.

### SEC-04: Malicious File Upload & SVG XSS Prevention
- **Severity:** High (Secured)
- **Area:** Security / Uploads
- **Evidence:** `ImageUploadController` validates:
  `$request->validate(['file' => 'required|file|mimes:jpeg,png,jpg,webp,gif|max:5120']);`
  SVG uploads are rejected at the HTTP boundary, eliminating XML External Entity (XXE) and Stored DOM XSS vectors.
- **Verification:** `Tests\Feature\SecurityAndCsrfTest::test_svg_upload_is_rejected_by_image_uploader` passes.

### SEC-05: Rate Limiting & Denial-of-Service Defense
- **Severity:** High (Secured)
- **Area:** Security / Availability
- **Evidence:**
  - Admin login: `Route::middleware('throttle:admin-login')->group(...)` in `routes/admin.php` configured with 5 attempts per minute with exponential backoff lockout.
  - Public contact submission: `->middleware('throttle:10,1')` in `routes/web.php` and `routes/api.php`.
  - Public career submission: `->middleware('throttle:10,1')`.
- **Verification:** `Tests\Feature\SecurityHardeningTest::test_login_rate_limiter_locks_out_after_five_failed_attempts` passes.

### SEC-06: Rich Text HTML Sanitization
- **Severity:** Medium (Secured)
- **Area:** Security / Content Injection
- **Evidence:** `HtmlSanitizerService` parses HTML inputs, strips `<script>`, `<object>`, `<embed>`, inline event handlers (`onerror`, `onload`), while whitelisting verified Google Maps iframe embed URLs.
- **Verification:** `Tests\Feature\SecurityHardeningTest::test_html_sanitizer_removes_xss_vectors_and_unsafe_tags` passes.

### SEC-07: Security Headers & Transport Security
- **Severity:** Medium (Secured)
- **Area:** Security / HTTP Configuration
- **Evidence:** `SecurityHeaders` middleware injects:
  - `X-Frame-Options: SAMEORIGIN` (prevents Clickjacking)
  - `X-Content-Type-Options: nosniff` (prevents MIME type sniffing)
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Strict-Transport-Security: max-age=31536000; includeSubDomains`
  - `Content-Security-Policy` with authorized frame-src for Google Maps and YouTube embeds.
- **Verification:** `Tests\Feature\SecurityHardeningTest::test_security_headers_are_present_on_all_responses` passes.

### SEC-08: Transparent Password Hashing Migration
- **Severity:** Medium (Secured)
- **Area:** Security / Cryptography
- **Evidence:** `AuthController::login()` validates input against Bcrypt hash; if password matches legacy OpenCart MD5 (`md5($password . $salt)`), the system automatically updates the database record to standard `bcrypt($password)` and clears the legacy salt.
- **Verification:** `Tests\Feature\SecurityHardeningTest::test_legacy_md5_hash_is_transparently_upgraded_to_bcrypt_on_login` passes.

### SEC-09: Subresource Integrity (SRI) on External CDN Scripts
- **Severity:** Low / Medium
- **Area:** Frontend / Assets
- **Evidence:** `resources/views/frontend/layouts/main.blade.php` includes external scripts (FontAwesome, AOS, GLightbox) without `integrity="..."` hashes.
- **Root Cause:** External CDN links were added without computing cryptographic sha384 hashes.
- **Impact:** If an upstream CDN edge is compromised, malicious JavaScript could theoretically be served to users.
- **Recommended Fix:** Either vendor all third-party CSS/JS locally into `public/vendor/` or add standard SRI `integrity` attributes with `crossorigin="anonymous"`.
- **Risk of Changing:** Minimal.
- **Dependencies:** `resources/views/frontend/layouts/main.blade.php`.

### SEC-10: Persistent Audit Logging for Privileged Operations
- **Severity:** Low / Medium
- **Area:** Security / Audit & Compliance
- **Evidence:** Admin operations currently output to Laravel's file log (`Log::info(...)`) rather than a dedicated, queryable database table (`audit_logs`).
- **Root Cause:** Standard Laravel logging was used during initial migration.
- **Impact:** Administrators cannot review audit logs directly inside the CMS dashboard.
- **Recommended Fix:** Introduce an `audit_logs` database migration and service to store user ID, IP address, action, target entity, and timestamp.
- **Risk of Changing:** Low.
- **Dependencies:** Database migration, `Admin/*Controller.php`.
