# CMS Reusable Bulk-Action Architecture Specification

## 1. Executive Summary & Design Goals
The CMS Reusable Bulk-Action Architecture provides a standardized, secure, and transactional bulk selection and deletion mechanism across all relevant cPanel/admin modules. 

Prior to this implementation, administrators were forced to delete records one-by-one via individual row delete buttons (e.g., recruitment applications, contacts, SEO redirects). This architecture introduces:
- Standardized UI controls (floating action bar with counter, select-all checkboxes, confirmation modal).
- Transactional backend execution via `App\Services\BulkActionService`.
- File cleanup hook for private storage (CV files) and public uploads (media assets).
- Idempotent and scoped "Select All on Current Page" semantics (preventing accidental full-database wipes).
- Security controls (sanitization, CSRF verification, RBAC authorization, and structured audit logging).

---

## 2. Component Diagram & Flow

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrator
    participant UI as Blade View (Table & Checkboxes)
    participant JS as window.AdminBulkActions
    participant Modal as #bulk-confirm-modal
    participant Controller as Admin Controller (e.g. FormtuyendungController)
    participant Service as BulkActionService
    participant Storage as Local / Public Storage Vault
    participant DB as MySQL Database

    Admin->>UI: Check Master / Row Checkboxes
    UI->>JS: Change event fired
    JS->>UI: Update counter badge & toggle Toolbar visibility
    Admin->>UI: Clicks "Xóa [N] mục đã chọn"
    UI->>Modal: Open confirmation dialog with entity count
    Admin->>Modal: Clicks "Xác nhận xóa"
    Modal->>Controller: POST /{module}/bulk-delete (IDs JSON, CSRF Token)
    Controller->>Service: executeBulkDelete(Model, IDs, PrimaryKey, Callback)
    Service->>DB: Begin Transaction
    Service->>Storage: Call $fileCleanupCallback (unlink CVs / images)
    Service->>DB: Model::whereIn(PK, IDs)->delete()
    Service->>DB: Commit Transaction & Log Structured Audit Event
    Service-->>Controller: Return Envelope ['success' => true, 'deleted' => N]
    Controller-->>JS: JSON 200 OK
    JS->>UI: Trigger window.location.reload()
```

---

## 3. Core Architecture Components

### A. Backend Service (`App\Services\BulkActionService`)
Located at `app/Services/BulkActionService.php`.
- **Sanitization**: Filters ID inputs into positive integers (`array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0))`).
- **Transaction Safety**: Wraps deletions in `DB::transaction()` to ensure atomicity.
- **Resource Hook**: Invokes `$fileCleanupCallback($record)` for each record before deletion (e.g., unlinking CVs, gallery attachments, or cascading relation records).
- **Audit Logging**: Emits structured log entries containing admin user ID, IP address, module name, and count of deleted records.

### B. Reusable Blade Component (`resources/views/admin/components/bulk-toolbar.blade.php`)
Rendered dynamically on each list view:
```blade
@include('admin.components.bulk-toolbar', [
    'module'     => 'formtuyendung',
    'url'        => route('admin.formtuyendung.bulk-delete'),
    'entityName' => 'hồ sơ ứng tuyển'
])
```

### C. Client-Side Engine (`window.AdminBulkActions` in `admin.blade.php`)
- Manages state across rows and master checkboxes.
- Sets indeterminate state when a subset of rows is selected.
- Submits AJAX POST request with `X-CSRF-TOKEN` and JSON payload.
- Automatically handles keyboard navigation (Escape to close modal, Enter to confirm).

---

## 4. Module Integration Matrix

| Module | Route Endpoint | Model / Table | Primary Key | File / Cascade Cleanup |
|---|---|---|---|---|
| **Recruitment Applications** | `/cpanellogin/formtuyendung/bulk-delete` | `Formtuyendung` (`formtuyendung`) | `formtuyendung_id` | Unlinks CV from `storage/app/private/cv/` |
| **Contact Messages** | `/cpanellogin/contact/bulk-delete` | `Contact` (`contact`) | `contact_id` | Database records deleted |
| **Construction Projects** | `/cpanellogin/projects/bulk-delete` | `Congtrinhxaydung` (`congtrinhxaydung`) | `congtrinhxaydung_id` | Cascades descriptions, images, SEO aliases |
| **News Articles** | `/cpanellogin/news/bulk-delete` | `News` (`news`) | `news_id` | Cascades descriptions, SEO aliases |
| **Media Assets** | `/cpanellogin/media/bulk-delete` | `Media` (`media`) | `id` | Physical unlinking from `public/uploads/` |
| **Awards & Honors** | `/cpanellogin/awards/bulk-delete` | `Award` (`awards`) | `id` | Cascades `award_translations` |
| **SEO 301 Redirects** | `/cpanellogin/redirects/bulk-delete` | `Redirect` (`redirects`) | `id` | Redirect rules deleted |
| **Investments** | `/cpanellogin/investments/bulk-delete` | `Duandautu` (`duandautu`) | `duandautu_id` | Cascades descriptions, images, SEO aliases |
| **Member Companies** | `/cpanellogin/subsidiaries/bulk-delete` | `Congtythanhvien` (`congtythanhvien`) | `congtythanhvien_id` | Cascades descriptions |
| **Hero Slider** | `/cpanellogin/hero-slides/bulk-delete` | `HeroSlide` (`hero_slides`) | `hero_slide_id` | Cascades slide descriptions |
| **Capacity Reports** | `/cpanellogin/capacity-reports/bulk-delete` | `CapacityReport` (`capacity_reports`) | `report_id` | Cascades report descriptions |
| **Equipment** | `/cpanellogin/equipment/bulk-delete` | `Equipment` (`equipment`) | `equipment_id` | Cascades equipment descriptions |
| **Drone / Videos** | `/cpanellogin/videos/bulk-delete` | `Video` (`videos`) | `video_id` | Cascades video descriptions |
| **Categories** | `/cpanellogin/categories/bulk-delete` | `Category` (`category`) | `category_id` | Cascades category descriptions |
| **Job Postings** | `/cpanellogin/recruitment/bulk-delete` | `Recruitment` (`recruitment`) | `recruitment_id` | Cascades recruitment descriptions |
| **Leadership** | `/cpanellogin/leadership/bulk-delete` | `Leadership` (`leadership`) | `leadership_id` | Cascades leadership descriptions |
| **History Timeline** | `/cpanellogin/history/bulk-delete` | `HistoryTimeline` (`history_timeline`) | `timeline_id` | Cascades timeline descriptions |
| **SEO URL Aliases** | `/cpanellogin/url-alias/bulk-delete` | `UrlAliasDescription` (`url_alias_description`) | `url_alias_id` | Route aliases deleted |

---

## 5. Security & Risk Governance

1. **Intentionally Excluded Modules**:
   - `users`: Administrator accounts are excluded from bulk operations to prevent accidental total lockout or privilege escalation.
   - `settings`: System-wide configuration variables are managed via dedicated key-value interfaces.
   - `homepage-sections`: Section layout toggles are atomic switches.
2. **Current-Page Boundary**:
   - Master checkbox selection only ever binds to visible DOM elements on the active page (`data-module`). Clicking "Select All" never targets records on subsequent or preceding pages.
3. **Transaction Rollback**:
   - Any unhandled exception during deletion triggers `DB::rollBack()`, ensuring no partial deletion or corrupted relationships.
