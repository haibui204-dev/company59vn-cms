# Incident Forensic Report: Missing Global Navigation & Menu Regression

- **Incident ID**: `INC-20260814-NAV-01`
- **Severity**: Critical (Global Navigation Invisibility)
- **Status**: **RESOLVED & VERIFIED**
- **Author**: Senior Full-Stack Architect & Migration Lead

---

## 1. Incident Overview & Symptoms

Following content migration from `company59.vn`, the public website rendered the main header without horizontal navigation links or mobile drawer menu items:
- Header container, logo, search trigger, and hamburger icon appeared properly.
- Horizontal menu links (`GIỚI THIỆU`, `ĐƠN VỊ THÀNH VIÊN`, `CÔNG TRÌNH XÂY DỰNG`, `DỰ ÁN ĐẦU TƯ`, `TIN TỨC`, `TUYỂN DỤNG`, `LIÊN HỆ`) were completely missing.
- Mobile drawer navigation contained no links.

---

## 2. End-to-End Pipeline Forensic Trace

We audited the entire navigation rendering lifecycle:

```
[1. Database Layer]
   `oc_menu` & `oc_menu_description` had 0 active rows in the SQLite database after migration environment provisioning.
         ↓
[2. Eloquent Model (`App\Models\Menu`)]
   `Menu::where('parent_id', 0)->where('status', 1)->get()` returned an empty collection `[]`.
         ↓
[3. Navigation API (`/api/v1/navigation`)]
   Returned an empty items list `[]`.
         ↓
[4. Frontend Blade Template (`header.blade.php` & `sidemenu-drawer.blade.php`)]
   `@foreach($menus as $m)` evaluated 0 times, leaving `<ul class="nav-list">` empty between logo and controls.
         ↓
[5. Browser DOM]
   Header navigation area was completely blank.
```

---

## 3. Root Cause Analysis

1. **Migration Domain Boundary Gap**:
   - The original Company59 migration plan appropriately treated `oc_menu` as an application-level protected table rather than a raw-scraped table.
   - However, when the SQLite database was initialized for production without executing `MenuSeeder`, the table was left unpopulated.
2. **Missing Public Navigation API**:
   - The application lacked a dedicated `/api/v1/navigation` endpoint with caching and locale awareness.
3. **No Automated Navigation Integrity Tests**:
   - Navigation presence was not asserted in the automated CI test suite, allowing the empty menu state to escape detection until manual browser verification.

---

## 4. Remediation Actions

1. **Data Restoration**:
   - Executed `MenuSeeder` to populate 14 menu nodes across 7 root items and 7 sub-items with complete Vietnamese and English descriptions.
2. **Dedicated Localized Navigation API**:
   - Created `App\Http\Controllers\Api\v1\NavigationApiController` supporting `GET /api/v1/navigation?lang=vi|en` with high-performance caching (`Cache::remember`).
   - Integrated automatic cache invalidation on CMS menu additions and deletions in `App\Http\Controllers\Admin\MenuController`.
3. **Automated Regression Protection**:
   - Created `Tests\Feature\NavigationIntegrityTest` (7 tests, 97 assertions) covering root items, dropdown hierarchies, bilingual descriptions, active state filtering, drawer rendering, and API contracts.
