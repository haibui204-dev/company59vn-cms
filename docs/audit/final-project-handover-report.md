# CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG
## Final Project Handover & Architectural Modernization Report

> **HISTORICAL DOCUMENT — NOT A CURRENT STATUS OR RELEASE AUTHORIZATION.**
> This report is an August 2026 snapshot. Its blanket launch-readiness and
> zero-defect language is withdrawn: later audits found P0/P1 issues and the
> remediation programme (B-01..B-18) is still in progress. Use
> [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md) for the current state, open owner
> decisions and evidence. The test metrics and access inventory below are
> historical and must not be used as a go-live checklist.

**Document ID:** DOC-59-FINAL-HANDOVER  
**Version:** 1.0.0 (Final Release — historical)  
**Date:** August 18, 2026  
**Auditor / Architect:** Lead Enterprise Software Architect & Security Auditor  
**Document status:** **HISTORICAL / SUPERSEDED** — no production authorization is implied.  

---

## 1. Executive Summary

This historical handover described the stabilization, security hardening, architectural normalization, and automated quality assurance work completed by August 2026 for **CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG** (Company 59 - Ministry of National Defence).

It recorded the work known at that date. It did **not** constitute an independent
security review, a production penetration test or a release authorization. Later
audits (including the OpenCode CMS audit and the B-01..B-18 programme) found
additional issues; see [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

---

## 2. Key Accomplishments Across 5 Phases

### Phase 1: Security Hardening & Defect Baseline
- **OWASP Compliance:** Activated global CSRF protection, Content Security Policy (CSP), HTTP Strict Transport Security (HSTS), and `X-Frame-Options: SAMEORIGIN`.
- **Private CV Storage Vault:** Replaced public upload exposure with a dedicated private storage disk (`storage/app/private/cv`), ensuring candidate resumes are only downloadable by authenticated administrators.
- **Rate Limiting:** Guarded public contact forms, career applications, and administrative login endpoints against brute-force attacks and abuse.
- **Transparent Password Modernization:** Implemented automatic on-login hash upgrades from legacy MD5 to modern `bcrypt`.
- **Multi-Stage SEO & Slug Resolution:** Upgraded frontend controllers (`News`, `Projects`, `Investments`, `Subsidiaries`) to resolve numeric IDs, title slugs, and legacy OpenCart URL aliases seamlessly.

### Phase 2: FormRequest & Schema Normalization
- **Strongly Typed FormRequests:** Extracted 16 dedicated `FormRequest` classes across all CMS modules, eliminating inline controller validation.
- **Bilingual Rule Enforcement:** Preserved mandatory Vietnamese and English field requirements with custom validation banners and database constraint fallbacks.
- **Dual-Schema Compatibility:** Designed models and migrations to run identically on both SQLite (local development/testing) and MySQL 8.0 / MariaDB (staging/production).

### Phase 3: REST API v1 & Interactive Swagger Documentation
- **Headless Search API:** Implemented `GET /api/v1/search?q={keyword}&locale={vi|en}` with categorized results across Projects, News, and Careers.
- **OpenAPI 3.0.3 Contract:** Published complete specification at [`docs/api/openapi.yaml`](file:///d:/Web%2059/docs/api/openapi.yaml).
- **Interactive Swagger UI:** Deployed standalone API documentation explorer at `http://192.168.100.91:8000/api/docs`.

### Phase 4: Production Diagnostics & Deployment Runbook
- **Automated Diagnostic Command:** Built `php artisan deploy:verify` to automate pre-flight checks on encryption keys, database connectivity, table schema, runtime permissions, private storage isolation, and security headers.
- **Production Operations Runbook:** Compiled [`docs/deployment/production-runbook.md`](file:///d:/Web%2059/docs/deployment/production-runbook.md) covering cPanel, Nginx/Apache, MySQL 8.0, and crontab automation.

### Phase 5: Audit Trail & Automated Disaster Recovery
- **Administrative Audit Logging:** Created queryable `audit_logs` system (`/cpanellogin/audit-logs`) tracking user actions, IP addresses, timestamps, and payload metadata.
- **Automated Backup CLI (`php artisan app:backup`)**: Generated resilient, timestamped snapshots of the database and configuration for rapid disaster recovery.

---

## 3. Automated Test Suite Metrics (historical, August 2026)

```
Total Test Suites : 22 Test Suites
Total Tests Passed: 112 passed
Total Assertions  : 633 assertions
Failed / Errors   : 0
Execution Time    : ~30 seconds
```

> These numbers are from August 2026 and are **superseded**. The current baseline
> is **542 tests / 4,107 assertions** on Laravel 12.70.1/PHP 8.2/SQLite; MySQL,
> CI and browser QA are **NOT RUN**. See [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

### Complete Test Catalog:
1. `AdminBulkActionsTest` — Bulk deletion safety and CV unlinking.
2. `AdminCmsCompositeKeyTest` — Composite logical key updates without null ID errors.
3. `AdminDomainModulesTest` — CRUD operations across Awards, Media, Sections, SEO redirects.
4. `AdminPaginationAndUiDefectTest` — Clean pagination rendering without unconstrained SVGs.
5. `ApiV1EndpointsTest` — REST API v1 endpoints and `ApiResponse` envelopes.
6. `AuditLogAndSwaggerTest` — Audit logging, Swagger UI, and OpenAPI specs.
7. `BackupCommandTest` — Automated disaster recovery backups.
8. `BilingualValidationTest` — Dual-language form validation and database fallbacks.
9. `CacheAndLocalizationTest` — Cache invalidation and multi-language dictionary.
10. `CategoryManagementTest` — Dynamic category management across modules.
11. `Company59MigrationTest` — Data migration verification from legacy OpenCart dump.
12. `FormRequestAndSearchApiTest` — FormRequest validation classes & Search API.
13. `FrontendPagesTest` — 18 canonical frontend public routes.
14. `FullSystemQATest` — End-to-end full system QA.
15. `LegacyMigrationTest` — Idempotent migration command execution.
16. `NavigationIntegrityTest` — Hierarchical navigation tree and dropdown links.
17. `NewsAndSlugResolutionTest` — Multi-stage SEO slug and ID resolution.
18. `ProductionReadinessCommandTest` — Automated deployment pre-flight verification.
19. `PublicFormSubmissionTest` — Contact and recruitment submissions.
20. `SecurityAndCsrfTest` — CSRF protection, RBAC, and SVG file filtering.
21. `SecurityHardeningTest` — Security headers, rate limiting, and HTML sanitizer.
22. `StorageArchitectureAndDiskTest` — Private/public filesystem disk isolation.

---

## 4. Live Access Inventory & Credentials

| Service / View | URL | Access / Credentials |
| :--- | :--- | :--- |
| **Public Website** | `http://192.168.100.91:8000/` | Public Access (Bilingual VI / EN) |
| **Admin CMS** | `http://192.168.100.91:8000/cpanellogin/login` | Superadmin: `admin` / (see secure credential vault)<br>Editor: `editor` / (see secure credential vault) |
| **Audit Logs Viewer** | `http://192.168.100.91:8000/cpanellogin/audit-logs` | Superadmin only |
| **Swagger UI Docs** | `http://192.168.100.91:8000/api/docs` | Local/testing or superadmin only |
| **OpenAPI 3.0 Spec** | `http://192.168.100.91:8000/api/openapi.yaml` | Local/testing or superadmin only |
| **Search API** | `http://192.168.100.91:8000/api/v1/search?q=59` | REST API v1 Endpoint |

> Seeded credentials are never committed. Production seeding requires
> `BOOTSTRAP_ADMIN_PASSWORD`; local/testing generates random passwords. Rotate the
> admin/editor passwords in the credential vault after handover and run
> `php artisan deploy:verify` to confirm no active `*test*`/`bulk_*` accounts remain.

---

## 5. Operations & Maintenance Cheatsheet

```bash
# 1. Verify Deployment Readiness
php artisan deploy:verify

# 2. Create Disaster Recovery Backup
php artisan app:backup
php artisan app:backup --include-uploads

# 3. Warm & Optimize Cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Run Automated Regression Tests
php artisan test
```

---

## 6. Handover Sign-off Certification (historical template — unsigned)

This section was drafted as a handover template in August 2026. It is **not a
current release sign-off**. No independent review, staging validation, MySQL run,
browser QA, CSP enforcement or production authorization has been completed. The
current gate list and evidence links are in
[`../CURRENT-STATUS.md`](../CURRENT-STATUS.md) and
[`../deployment/production-runbook.md`](../deployment/production-runbook.md).

An actual sign-off must name the reviewer, date, evidence paths and the owner
release decision (OD-15).
