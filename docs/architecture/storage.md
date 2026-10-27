# Storage Architecture Specification & Domain Map

**Document ID:** `docs/architecture/storage.md`  
**System:** Cổng Thông Tin & CMS - Tổng Công ty 59 (Bộ Quốc Phòng)  
**Classification:** Internal Architectural Standard  
**Status:** **ACTIVE / STANDARDIZED** — private CV vault, public media and
execution-deny rules implemented (B-06/B-12). Production vhost and live AV
scanning are **NOT RUN**; see [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

---

## 1. Storage Architecture Overview

The system establishes a three-tier storage model that clearly separates **Public Media Assets**, **Private Sensitive Documents/CVs**, and **Temporary Files**, preventing security cross-contamination and eliminating unconfigured disk exceptions.

```
[Client / Browser]
       │
       ├─► Static / Public Media ──────► /uploads/... or /storage/... ──► Web Server (Direct / Nginx)
       │                                     ▲
       │                                     │ (Upload / Crop)
       │                                [MediaController]
       │
       └─► Private Vault (CVs / PDFs) ──► Authorized Controller ───────► Storage::disk('local') / ('private')
                                                │                              │
                                          Admin / Role Guard            /storage/app/private/cv/...
```

---

## 2. Storage Tier Classification

| Storage Tier | Laravel Disk | Physical Root | Web Accessibility | Access Control | Typical Content |
|---|---|---|---|---|---|
| **Public Media** | `public` | `storage/app/public` (or `public/uploads`) | Direct via URL (`/storage/...` or `/uploads/...`) | Public / Anonymous | Project galleries, news thumbnails, award medals, company logos |
| **Private Vault** | `local` / `private` | `storage/app/private` | **Blocked** (Outside `public_path`) | RBAC (`admin`, `superadmin`) via Controller stream | Recruitment CVs (`.pdf`, `.docx`), internal reports |
| **Temporary Files** | `local` | `storage/app/temp` | **Blocked** | Automatic purge cron | Zip archives, ETL batches, chunked uploads |

---

## 3. Storage Domain Matrix

| Domain | Entity / Model | Storage Location | Disk Used | Database Column | Download / Serve Method | Auth Required |
|---|---|---|---|---|---|---|
| **Recruitment (CVs)** | `Formtuyendung` | `private/cv/cv_{uuid}.pdf` | `local` (`storage/app`) | `cv_file` | `Storage::disk('local')->download()` | **Yes (Admin only)** |
| **Media Library** | `Media` | `uploads/YYYY/MM/{uuid}.ext` | `public` (`public/uploads`) | `file_path` | `asset($media->file_path)` | No |
| **Construction Projects** | `ProjectMedia` | `uploads/projects/...` | `public` | `file_path` | `asset($path)` | No |
| **News & Press** | `News` | `uploads/news/...` | `public` | `image` | `asset($path)` | No |
| **Military Awards** | `Award` | `uploads/awards/...` | `public` | `image` | `asset($path)` | No |
| **Capacity PDFs** | `CapacityReport` | `uploads/reports/...` | `public` | `file_path` | `asset($path)` | No |

---

## 4. Configuration Standards (`config/filesystems.php`)

```php
return [
    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app'),
            'throw'  => false,
        ],

        'public' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => env('APP_URL') . '/storage',
            'visibility' => 'public',
            'throw'      => false,
        ],

        'private' => [
            'driver'     => 'local',
            'root'       => storage_path('app/private'),
            'visibility' => 'private',
            'throw'      => false,
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
```
