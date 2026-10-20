# CMS Bulk-Action & List Table Architecture Audit

**Document ID:** `docs/audit/cms-bulk-actions.md`  
**System:** Cổng Thông Tin & CMS - Tổng Công ty 59 (Bộ Quốc Phòng)  
**Date:** August 14, 2026  
**Auditor:** Senior Full-Stack Engineer & CMS Architecture Engineer  

---

## 1. Executive Summary & Problem Analysis

Currently, CMS administrative list/table interfaces display rows with single, isolated delete actions per record (e.g. `/cpanellogin/formtuyendung`, `/cpanellogin/contact`, `/cpanellogin/news`, `/cpanellogin/projects`). Managing large volumes of candidate applications, enquiries, or legacy records requires tedious repetitive individual deletions.

To modernize administrative workflows while guaranteeing data safety, a system-wide reusable bulk-selection and bulk-action architecture is established.

---

## 2. Comprehensive Inventory of CMS List/Table Modules

| Module / Entity | Admin Route | List View | Model / Table | Existing Delete | Pagination | File Cleanup Required | Bulk Action Status | Risk Classification |
|---|---|---|---|---|---|---|---|---|
| **Recruitment Applications** | `/cpanellogin/formtuyendung` | `formtuyendung/index.blade.php` | `Formtuyendung` (`oc_formtuyendung`) | Single Row | Yes (15/p) | **Yes (Private CVs)** | **APPROVED (Reference)** | SAFE |
| **Contact Enquiries** | `/cpanellogin/contact` | `contact/index.blade.php` | `Contact` (`oc_lienhe`) | Single Row | Yes (20/p) | No | **APPROVED** | SAFE |
| **Construction Projects** | `/cpanellogin/projects` | `projects/index.blade.php` | `Congtrinhxaydung` | Single Row | Yes (15/p) | **Yes (Galleries / Images)** | **APPROVED** | SAFE |
| **News & Articles** | `/cpanellogin/news` | `news/index.blade.php` | `News` (`oc_news`) | Single Row | Yes (15/p) | **Yes (Thumbnails)** | **APPROVED** | SAFE |
| **Media Library** | `/cpanellogin/media` | `media/index.blade.php` | `Media` (`media`) | Single Row | Yes (24/p) | **Yes (Physical Files)** | **APPROVED** | SAFE |
| **Military Awards** | `/cpanellogin/awards` | `awards/index.blade.php` | `Award` (`awards`) | Single Row | Yes (15/p) | **Yes (Medal Images)** | **APPROVED** | SAFE |
| **SEO 301 Redirects** | `/cpanellogin/redirects` | `redirects/index.blade.php` | `Redirect` (`redirects`) | Single Row | Yes (20/p) | No | **APPROVED** | SAFE |
| **Investment Projects** | `/cpanellogin/investments` | `investments/index.blade.php` | `Duandautu` | Single Row | Yes (15/p) | **Yes (Images)** | **APPROVED** | SAFE |
| **Subsidiary Units** | `/cpanellogin/subsidiaries` | `subsidiaries/index.blade.php` | `Congtythanhvien` | Single Row | Yes (15/p) | **Yes (Logos)** | **APPROVED** | SAFE |
| **Hero Banners** | `/cpanellogin/hero-slides` | `hero-slides/index.blade.php` | `Banner` (`oc_banner`) | Single Row | Yes | **Yes (Slide Images)** | **APPROVED** | SAFE |
| **Capacity PDF Reports** | `/cpanellogin/capacity-reports` | `capacity-reports/index.blade.php` | `CapacityReport` | Single Row | Yes | **Yes (PDFs)** | **APPROVED** | SAFE |
| **Equipment Units** | `/cpanellogin/equipment` | `equipment/index.blade.php` | `Equipment` (`oc_thietbi`) | Single Row | Yes | **Yes (Images)** | **APPROVED** | SAFE |
| **Videos & Drone 4K** | `/cpanellogin/videos` | `videos/index.blade.php` | `Video` (`oc_video`) | Single Row | Yes | No (Embeds) | **APPROVED** | SAFE |
| **Project Categories** | `/cpanellogin/categories` | `categories/index.blade.php` | `Category` | Single Row | Yes | No | **APPROVED** | CAUTION |
| **Recruitment Postings** | `/cpanellogin/recruitment` | `recruitment/index.blade.php` | `Recruitment` | Single Row | Yes | No | **APPROVED** | CAUTION |
| **Leadership Profiles** | `/cpanellogin/leadership` | `leadership/index.blade.php` | `Leadership` | Single Row | Yes | **Yes (Portraits)** | **APPROVED** | CAUTION |
| **Company History** | `/cpanellogin/history` | `history/index.blade.php` | `History` | Single Row | Yes | **Yes (Milestones)** | **APPROVED** | CAUTION |
| **System Users** | `/cpanellogin/users` | `users/index.blade.php` | `User` | Single Row | No | No | **INTENTIONALLY EXCLUDED** | HIGH RISK |
| **System Settings** | `/cpanellogin/settings` | `settings/index.blade.php` | `Setting` | Form | N/A | No | **INTENTIONALLY EXCLUDED** | HIGH RISK |
| **Homepage Sections** | `/cpanellogin/homepage-sections` | `homepage-sections/index.blade.php` | Toggle Grid | N/A | N/A | No | **INTENTIONALLY EXCLUDED** | FIXED STRUCT |

---

## 3. Risk Classification & Safeguards

### Approved for Bulk Actions:
- Content entities, inbound messages, and file collections where mass cleanup is common operational practice.

### Intentionally Excluded:
1. **User Accounts (`/cpanellogin/users`):** Bulk deletion carries catastrophic risk of deleting superadmins or locking administrative access. Must remain single-account operations with self-deletion prevention guards.
2. **System Settings (`/cpanellogin/settings`):** Key-value configuration dictionary.
3. **Controlled Homepage Sections (`/cpanellogin/homepage-sections`):** Fixed 8-section layout toggles.
