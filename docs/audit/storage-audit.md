# Storage Subsystem Forensic Audit

**Document ID:** `docs/audit/storage-audit.md`  
**System:** Cổng Thông Tin & CMS - Tổng Công ty 59 (Bộ Quốc Phòng)  
**Investigation Date:** August 14, 2026  
**Auditor:** Senior Laravel Architect & Backend Reliability Engineer  

---

## 1. Executive Summary & Root Cause Confirmation

### Error Encountered:
`InvalidArgumentException: Disk [local] does not have a configured driver.`

### Confirmed Root Cause:
The configuration file [`config/filesystems.php`](file:///d:/Web%2059/company59-cms/config/filesystems.php) was entirely missing from the repository. When Laravel booted, `config('filesystems.disks')` evaluated to `null`. Any invocation of `Storage::disk('local')` or `Storage::disk('public')` failed to retrieve disk driver definitions from `FilesystemManager`, throwing an `InvalidArgumentException`.

---

## 2. Storage Implementation Audit Across All Modules

| Module / Class | Purpose | Disk Invoked | Physical Path | Method Used | Auth Required | Consistency Rating | Risk Level |
|---|---|---|---|---|---|---|---|
| [`CareerService.php`](file:///d:/Web%2059/company59-cms/app/Services/CareerService.php) | Storing candidate CVs | `local` | `storage/app/private/cv/` | `$file->storeAs('private/cv', ..., 'local')` | No (Public apply) | Consistent | Medium (Now fixed) |
| [`FormtuyendungController.php`](file:///d:/Web%2059/company59-cms/app/Http/Controllers/Admin/FormtuyendungController.php) | Admin CV download & deletion | `local` | `storage/app/private/cv/` | `Storage::disk('local')->download()`, `->delete()` | **Yes (Admin)** | Consistent | Low |
| [`MediaController.php`](file:///d:/Web%2059/company59-cms/app/Http/Controllers/Admin/MediaController.php) | Centralized media library | `public` / Direct | `public/uploads/YYYY/MM/` | `$file->move()`, `@unlink()` | **Yes (Admin)** | Consistent | Low |
| [`ImageUploadController.php`](file:///d:/Web%2059/company59-cms/app/Http/Controllers/Admin/ImageUploadController.php) | CKEditor / Admin module image uploader | Direct | `public/uploads/images/{module}/` | `$file->move()` | **Yes (Admin)** | Consistent | Low |
| [`MigrateLegacyDataCommand.php`](file:///d:/Web%2059/company59-cms/app/Console/Commands/MigrateLegacyDataCommand.php) | Legacy ETL media indexing | Direct | `public/uploads/...` | `DB::table('media')` metadata indexing | CLI only | Consistent | Low |

---

## 3. Configuration Breakdown

1. **Config File Presence:** Prior to fix, `config/filesystems.php` was absent. Fixed by creating standard Laravel `config/filesystems.php`.
2. **Environment Variables:**
   - `FILESYSTEM_DISK=public` in `.env`
   - `APP_URL=http://192.168.100.91:8000`
3. **Storage Directories Verified:**
   - `storage/app/`
   - `storage/app/public/`
   - `storage/app/private/cv/`
   - `public/uploads/`
