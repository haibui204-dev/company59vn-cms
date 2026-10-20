# Storage Database Data Integrity & Path Audit

**Document ID:** `docs/audit/storage-data-integrity.md`  
**System:** Cổng Thông Tin & CMS - Tổng Công ty 59 (Bộ Quốc Phòng)  
**Investigation Date:** August 14, 2026  
**Auditor:** Database & Storage Reliability Engineer  

---

## 1. Physical vs. Database Record Analysis

A complete audit of database file path columns across legacy and target schema was executed:

| Table | Column | Total Records | Relative Path Format | Disk Root | Physical File Status | Recommendation |
|---|---|---|---|---|---|---|
| `oc_formtuyendung` | `cv_file` | 40 | `private/cv/cv_{uuid}.pdf` | `storage/app` | Mock / Test Submissions | Handled gracefully via `exists()` check before `download()` |
| `oc_media` | `file_path` | 24 | `uploads/YYYY/MM/{uuid}.jpg` | `public` | Active media files | Maintained in `public/uploads` |
| `oc_congtrinhxaydung` | `image` | 0 | `data/cong-trinh/...` | `public` | Normalized to `projects` | Preserved in legacy database |
| `oc_news` | `image` | 0 | `data/news/...` | `public` | Normalized to `news_articles` | Preserved in legacy database |
| `oc_awards` | `image` | 0 | `uploads/awards/...` | `public` | Normalized | Preserved |

---

## 2. Normalization & Defensive Safeguards

1. **Missing File Defensive Handling:**
   - In [`FormtuyendungController.php`](file:///d:/Web%2059/company59-cms/app/Http/Controllers/Admin/FormtuyendungController.php), if a candidate submission references a CV file that was deleted or purged from disk, the controller checks `Storage::disk('local')->exists($path)` and redirects back with a friendly flash warning (`Không tìm thấy tệp CV trên hệ thống máy chủ.`) instead of crashing with HTTP 500.
2. **Safe File Upload Pipeline:**
   - Server-side MIME validation (`application/pdf`, `image/jpeg`, `image/png`, `image/webp`).
   - Filename randomization with UUIDs (`cv_{uuid}.pdf` or `{uuid}.webp`) preventing path traversal and overwrite collisions.
