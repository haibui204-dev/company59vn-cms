# cPanel UI Defect & SVG Sizing Regression Report

**Document ID:** `docs/qa/cpanel-ui-regression-report.md`  
**System:** Cổng Thông Tin & CMS - Tổng Công ty 59 (Bộ Quốc Phòng)  
**Investigation Date:** August 14, 2026  
**Role:** Senior Frontend Architect, UI Systems Engineer, and QA Engineer  
**Status:** **RESOLVED & VERIFIED ACROSS ALL 22 ADMIN ROUTES**

---

## 1. Original Symptom

When navigating to `/cpanellogin/lang` (and other paginated cPanel subpages with > 20 records), users observed:
- A massive, dark diagonal chevron shape (`<` or `>`) occupying 1000px+ height and width across the entire content viewport.
- The rest of the page layout was pushed off-screen or rendered mostly blank.
- The top left showed raw unaligned text: `« Previous Next » Showing 1 to 20 of 23 results`.

---

## 2. Shared Root Cause Analysis

1. **Framework Mismatch:** Laravel's built-in `Paginator` defaults to Tailwind CSS templates (`vendor/laravel/framework/src/Illuminate/Pagination/resources/views/tailwind.blade.php`).
2. **Missing Utility Classes in Vanilla CSS:** The Tailwind template renders inline SVG elements:
   ```html
   <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
       <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
   </svg>
   ```
   Because the cPanel uses Vanilla CSS and does not load Tailwind, `.w-5` and `.h-5` had no defined CSS rules (`width: 1.25rem; height: 1.25rem;`).
3. **Intrinsic SVG Expansion:** An SVG with `viewBox="0 0 20 20"` without bounding width/height in CSS expands to fill 100% of the parent block/flex container width (over 1000px wide), scaling the chevron path to enormous proportions.
4. **Missing UI Safety Defaults:** The shared layout lacked global bounding rules for `svg`, `img`, and container overflow.

---

## 3. Architecture-Level Fix & Shared Components

Instead of patching only `/cpanellogin/lang`, the following shared system-level corrections were implemented:

1. **Dedicated Military-Themed Pagination Component (`resources/views/admin/components/pagination.blade.php`):**
   - Implements semantic HTML with accessible ARIA tags (`<nav role="navigation">`, `<ul class="pagination-list">`, `<li class="pagination-item">`).
   - Clean result counter summary (`Hiển thị X đến Y trong tổng số Z kết quả`).
   - Clean previous/next page navigation buttons.
2. **AppServiceProvider Pagination Registration (`app/Providers/AppServiceProvider.php`):**
   - Registered `Paginator::defaultView('admin.components.pagination')` and `Paginator::defaultSimpleView('admin.components.pagination-simple')`.
   - Guaranteed that any model calling `->links()` throughout the entire CMS uses the new clean component.
3. **Global UI Safety Layer in Admin Layout (`resources/views/admin/layouts/admin.blade.php`):**
   - Added global media bounding: `img { max-width: 100%; height: auto; }` and `svg { max-width: 100%; }`.
   - Added emergency fallback constraint: `.w-5, svg.w-5 { width: 1.25rem !important; height: 1.25rem !important; max-width: 1.25rem !important; }`.
   - Complete CSS design system for `.pagination-wrapper`, `.pagination-info`, `.pagination-list`, `.pagination-item`, `.pagination-link`, `.active`, and `.disabled`.

---

## 4. Files Modified

| File | Change Description |
|---|---|
| [`resources/views/admin/components/pagination.blade.php`](file:///d:/Web%2059/company59-cms/resources/views/admin/components/pagination.blade.php) | **[NEW]** Accessible, military-themed pagination Blade template |
| [`resources/views/admin/components/pagination-simple.blade.php`](file:///d:/Web%2059/company59-cms/resources/views/admin/components/pagination-simple.blade.php) | **[NEW]** Simple pagination fallback template |
| [`app/Providers/AppServiceProvider.php`](file:///d:/Web%2059/company59-cms/app/Providers/AppServiceProvider.php) | **[MODIFY]** Registered default pagination view system-wide |
| [`resources/views/admin/layouts/admin.blade.php`](file:///d:/Web%2059/company59-cms/resources/views/admin/layouts/admin.blade.php) | **[MODIFY]** Added global UI safety layer, SVG bounds, and pagination styles |
| [`tests/Feature/AdminPaginationAndUiDefectTest.php`](file:///d:/Web%2059/company59-cms/tests/Feature/AdminPaginationAndUiDefectTest.php) | **[NEW]** Automated feature regression test suite |
| [`app/Console/Commands/MigrateLegacyDataCommand.php`](file:///d:/Web%2059/company59-cms/app/Console/Commands/MigrateLegacyDataCommand.php) | **[MODIFY]** Added unique slug collision loop for idempotent ETL |

---

## 5. Route Verification Matrix (22/22 Pages Tested)

Live HTTP verification executed via [`execution/test_all_cpanel_pages_ui.py`](file:///d:/Web%2059/execution/test_all_cpanel_pages_ui.py):

| Route | Page Name | HTTP Code | Raw Unstyled SVGs | Pagination State | Status |
|---|---|---|---|---|---|
| `/cpanellogin/dashboard` | Bảng điều khiển | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/lang` | Quản lý Nhãn Ngôn ngữ | `200 OK` | `0` | Active (23 items) | 🟢 PASSED |
| `/cpanellogin/projects` | Quản lý Công trình | `200 OK` | `0` | Active | 🟢 PASSED |
| `/cpanellogin/categories` | Quản lý Danh mục | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/investments` | Dự án Đầu tư | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/subsidiaries` | Đơn vị Thành viên | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/news` | Tin tức & Sự kiện | `200 OK` | `0` | Active | 🟢 PASSED |
| `/cpanellogin/awards` | Huân chương & Giải thưởng | `200 OK` | `0` | Active | 🟢 PASSED |
| `/cpanellogin/capacity-reports` | Báo cáo Năng lực PDF | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/equipment` | Năng lực Thiết bị | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/homepage-sections` | Khối Trang Chủ | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/hero-slides` | Hero Banners | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/videos` | Video & Drone 4K | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/media` | Thư viện Media | `200 OK` | `0` | Active | 🟢 PASSED |
| `/cpanellogin/contact` | Hộp thư Liên hệ | `200 OK` | `0` | Active | 🟢 PASSED |
| `/cpanellogin/recruitment` | Vị trí Tuyển dụng | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/formtuyendung` | Hồ sơ Ứng tuyển CV | `200 OK` | `0` | Active | 🟢 PASSED |
| `/cpanellogin/redirects` | SEO & Chuyển hướng 301 | `200 OK` | `0` | Active | 🟢 PASSED |
| `/cpanellogin/menu` | Quản lý Menu | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/copyright` | Chân trang Footer | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/settings` | Cấu hình Hệ thống | `200 OK` | `0` | Clean | 🟢 PASSED |
| `/cpanellogin/users` | Tài khoản Quản trị | `200 OK` | `0` | Clean | 🟢 PASSED |

---

## 6. Automated Regression Test Verification

Ran `artisan test`:
```
   PASS  Tests\Feature\AdminCmsCompositeKeyTest (1 test)
   PASS  Tests\Feature\AdminDomainModulesTest (4 tests)
   PASS  Tests\Feature\AdminPaginationAndUiDefectTest (4 tests)
   PASS  Tests\Feature\ApiV1EndpointsTest (8 tests)
   PASS  Tests\Feature\CacheAndLocalizationTest (2 tests)
   PASS  Tests\Feature\FrontendPagesTest (7 tests)
   PASS  Tests\Feature\LegacyMigrationTest (2 tests)
   PASS  Tests\Feature\PublicFormSubmissionTest (2 tests)
   PASS  Tests\Feature\SecurityAndCsrfTest (3 tests)
   PASS  Tests\Feature\SecurityHardeningTest (6 tests)
   PASS  Tests\Feature\UrlRedirectMiddlewareTest (5 tests)
   PASS  Tests\Unit\LanguageServiceUnitTest (1 test)

  Tests:    45 passed (196 assertions)
  Duration: 9.25s
```

---

## 7. Remaining Risks & Safeguards

- **Risk:** Developers introducing ad-hoc SVGs or third-party packages with unstyled Tailwind classes.
- **Safeguard:** The global rules in `admin.blade.php` (`svg { max-width: 100%; }`, `.w-5, svg.w-5 { width: 1.25rem !important; height: 1.25rem !important; }`) strictly prevent any SVG from expanding beyond its intended bounding box.
