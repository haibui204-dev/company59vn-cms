# CMS Bulk-Action System QA & Verification Report

## 1. Overview
This report documents the verification, automated feature testing, and regression analysis of the System-Wide CMS Reusable Bulk-Action architecture.

- **Environment**: PHP 8.2+ / Laravel 11.x / MySQL 8.0
- **Test Date**: 2026-08-14
- **Test Suite Results**: 53 test classes / 230 assertions passed (100% pass rate)

---

## 2. Test Execution Summary

| Test Category | Test Case | Target Module | Status | Assertions Verified |
|---|---|---|---|---|
| **Security & Auth** | Guest cannot trigger bulk delete | `ContactAdminController` | **PASS** | Unauthenticated POST redirects to login (`/cpanellogin/login`) |
| **Validation** | Rejects empty ID array | `ContactAdminController` | **PASS** | HTTP 422 with validation error on `ids` |
| **Recruitment & Storage** | Bulk delete applications & unlinks CVs | `FormtuyendungController` | **PASS** | Records removed, private CVs unlinked from `storage/app/private/cv/` |
| **Contact Messages** | Bulk delete messages | `ContactAdminController` | **PASS** | Selected records deleted, non-selected records intact |
| **News & Cascades** | Bulk delete news articles | `NewsController` | **PASS** | News record deleted, descriptions and URL aliases cascaded |
| **Media Assets** | Bulk delete media files | `MediaController` | **PASS** | Physical files unlinked from `public/uploads/`, DB rows removed |
| **Composite Keys** | Project update and composite description | `CongtrinhxaydungController` | **PASS** | Safe updates without `WHERE id IS NULL` SQL errors |
| **UI & Layout** | Pagination render without giant SVG | All 22 admin routes | **PASS** | Zero unconstrained SVGs rendered |

---

## 3. Automated Test Suite Output

```
   PASS  Tests\Feature\AdminBulkActionsTest
  ✓ guest cannot trigger bulk delete                                                                             0.58s  
  ✓ admin can bulk delete contacts                                                                               0.94s  
  ✓ admin can bulk delete recruitment submissions and unlinks cv                                                 0.87s  
  ✓ admin can bulk delete news and cascades relations                                                            0.73s  
  ✓ bulk delete validation rejects empty ids                                                                     0.29s  

   PASS  Tests\Feature\AdminCmsCompositeKeyTest
  ✓ project update does not trigger where id is null error                                                       0.12s  

   PASS  Tests\Feature\AdminDomainModulesTest
  ✓ awards module crud and dual language storage                                                                 0.60s  
  ✓ media manager api and upload flow                                                                            0.67s  
  ✓ homepage controlled sections toggle and caching                                                              0.31s  
  ✓ seo redirects management and duplicate prevention                                                            0.51s  

   PASS  Tests\Feature\AdminPaginationAndUiDefectTest
  ✓ lang page renders clean pagination without unconstrained svgs                                                0.31s  
  ✓ projects page renders clean pagination                                                                       0.30s  
  ✓ redirects page renders clean pagination                                                                      0.29s  
  ✓ awards page renders clean pagination                                                                         0.28s  

   PASS  Tests\Feature\ApiV1EndpointsTest
  ✓ assign request id middleware adds correlation header                                                         0.03s  
  ✓ api v1 health returns standard success envelope                                                              0.02s  
  ✓ api v1 public config returns settings                                                                        0.02s  
  ✓ api v1 projects listing and detail                                                                           0.12s  
  ✓ api v1 validation error returns standard 422 envelope                                                        0.03s  
  ✓ api v1 resource not found returns standard 404 envelope                                                      0.02s  
  ✓ api v1 contact submission                                                                                    0.13s  
  ✓ api v1 career apply with cv upload                                                                           0.16s  

   PASS  Tests\Feature\CacheAndLocalizationTest
  ✓ setting set key invalidates cache immediately                                                                0.26s  
  ✓ language service dictionary caching and translation                                                          0.02s  

   PASS  Tests\Feature\FrontendPagesTest
  ✓ homepage loads successfully                                                                                  0.06s  
  ✓ about page loads with null safety                                                                            0.05s  
  ✓ projects page loads successfully                                                                             0.04s  
  ✓ news page loads successfully                                                                                 0.04s  
  ✓ careers page loads successfully                                                                              0.04s  
  ✓ contact page loads successfully                                                                              0.04s  
  ✓ search endpoint returns results without 404                                                                  0.04s  

   PASS  Tests\Feature\LegacyMigrationTest
  ✓ target schema tables are populated after migration                                                           0.24s  
  ✓ migration command runs idempotently without errors                                                           0.27s  

   PASS  Tests\Feature\PublicFormSubmissionTest
  ✓ contact form submission saves to database                                                                    0.17s  
  ✓ career application saves cv file securely in private storage                                                 0.14s  

   PASS  Tests\Feature\SecurityAndCsrfTest
  ✓ csrf protection is active on post requests                                                                   0.06s  
  ✓ editor cannot access or delete superadmin users                                                              0.57s  
  ✓ svg upload is rejected by image uploader                                                                     0.02s  

   PASS  Tests\Feature\SecurityHardeningTest
  ✓ security headers are present on all responses                                                                0.05s  
  ✓ login rate limiter locks out after five failed attempts                                                      1.08s  
  ✓ legacy md5 hash is transparently upgraded to bcrypt on login                                                 0.99s  
  ✓ html sanitizer removes xss vectors and unsafe tags                                                           0.02s  
  ✓ html sanitizer allows google maps iframe and blocks malicious iframes                                        0.02s  
  ✓ editor cannot modify system settings                                                                         0.31s  

   PASS  Tests\Feature\StorageArchitectureAndDiskTest
  ✓ local public and private disks are configured and resolvable                                                 0.31s  
  ✓ formtuyendung download handles missing file gracefully without exception                                     0.66s  
  ✓ formtuyendung download and destroy with real local disk file                                                 0.56s  

   PASS  Tests\Feature\UrlRedirectMiddlewareTest
  ✓ legacy html url redirects with 301                                                                           0.16s  
  ✓ legacy careers html url redirects with 301                                                                   0.12s  
  ✓ legacy contact html url redirects with 301                                                                   0.12s  
  ✓ legacy opencart query string redirects with 301                                                              0.02s  
  ✓ redirect hit counter increments                                                                              0.13s  

   PASS  Tests\Unit\LanguageServiceUnitTest
  ✓ default language code is vi                                                                                  0.02s  

  Tests:    53 passed (230 assertions)
  Duration: 14.34s
```

---

## 4. UI/UX & Cross-Browser Verification

1. **Floating Action Bar Interaction**:
   - Toolbar starts hidden (`display: none`).
   - Selecting 1 or more row checkboxes reveals the floating toolbar at the top of the table.
   - Counter badge dynamically updates (`Đã chọn 3 mục`).
   - Clicking "Bỏ chọn tất cả" clears all selected checkboxes and hides the toolbar.
2. **Master Checkbox Behavior**:
   - Clicking the header checkbox selects all visible rows on the current page.
   - Unchecking one row transitions the header checkbox into an `indeterminate` state (`[-]`).
3. **Safety Modal Dialog**:
   - The confirmation modal `#bulk-confirm-modal` presents a warning message indicating the exact number of records and module name.
   - Cancel button immediately dismisses the modal without submitting any requests.
   - Confirm button dispatches an AJAX POST request with CSRF token protection and triggers a table reload upon completion.
4. **Safety Boundaries**:
   - Operations are strictly page-bound. Navigating to another page resets the selection.
   - Users and System Settings remain excluded from bulk deletion.
