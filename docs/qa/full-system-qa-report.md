# Full System QA & Regression Report

**Date**: 2026-08-21  
**Scope**: Full Public Frontend & Admin CMS Verification, News/Project Slug Resolution, Category Filtering, Bilingual Validation, Defensive Error Handling, Storage Architecture, Command Palette, Ergonomics, and Test Database Isolation.  
**Test Results**: **135 automated feature & unit tests passed (769 assertions)**.  
**Server Status**: Running on `http://192.168.100.91:8000/` and `http://127.0.0.1:8000/`.

---

## 1. Public Frontend Verification Matrix

| Route | Purpose | HTTP Status | Key Checks & Evidence | Result |
| :--- | :--- | :--- | :--- | :--- |
| `/` | Homepage | `200 OK` | Hero slider (4 slides), video drone showcase (2 videos), quick stats, featured projects (19 projects), news feed (15 articles), military awards, member subsidiaries, partner brands, dynamic footer. | **PASS** |
| `/gioi-thieu` | Company Overview (Giới thiệu) | `200 OK` | Corporate introduction, core values, leadership structure, history timeline, null safety guarded. | **PASS** |
| `/lich-su-truyen-thong` | History & Milestones | `200 OK` | Interactive military milestones timeline with dual language descriptions. | **PASS** |
| `/ban-lanh-dao` | Leadership Board | `200 OK` | Key executive leadership cards, military ranks, bios. | **PASS** |
| `/bao-cao-nang-luc` | Capacity Profile | `200 OK` | PDF download cards and technical capacity overview. | **PASS** |
| `/nang-luc-thiet-bi` | Equipment & Machinery | `200 OK` | Construction equipment grid, specifications, operational status badges. | **PASS** |
| `/cong-trinh` | All Construction Projects | `200 OK` | 19 projects loaded with pagination, category tags, search, and responsive cards. | **PASS** |
| `/cong-trinh?cat=dan-dung` | Dân dụng Category Filter | `200 OK` | 7 projects displayed with active category tab styling. | **PASS** |
| `/cong-trinh?cat=ha-tang` | Hạ tầng Category Filter | `200 OK` | 4 projects displayed with active category tab styling. | **PASS** |
| `/cong-trinh?cat=quoc-phong` | Quốc phòng Category Filter | `200 OK` | 4 projects displayed with active category tab styling. | **PASS** |
| `/cong-trinh?cat=cong-nghiep`| Công nghiệp Category Filter| `200 OK` | 4 projects displayed with active category tab styling. | **PASS** |
| `/cong-trinh/{slug_or_id}` | Project Detail | `200 OK` | Dual resolution by integer ID, legacy alias, or full localized name slug. | **PASS** |
| `/du-an-dau-tu` | Investment Projects | `200 OK` | Real estate & industrial investment projects with capital and progress status. | **PASS** |
| `/du-an-dau-tu/{slug_or_id}`| Investment Detail | `200 OK` | Detail page loaded cleanly by slug and ID. | **PASS** |
| `/cong-ty-thanh-vien` | Member Companies | `200 OK` | 6 member subsidiaries cataloged with contact details, regional filters, and project lists. | **PASS** |
| `/cong-ty-thanh-vien/{id}` | Subsidiary Detail | `200 OK` | Company profile with key projects and location info. | **PASS** |
| `/tin-tuc` | News & Events | `200 OK` | Featured article hero, recent news grid, category tags, responsive thumbnail cards. | **PASS** |
| `/tin-tuc/{slug_or_id}` | News Article Detail | `200 OK` | Dual resolution by numeric ID, 301 SEO redirects, and Vietnamese/English title slugs. | **PASS** |
| `/tuyen-dung` | Careers & Opportunities | `200 OK` | Active job openings, salary ranges, deadlines, modal application with secure CV upload. | **PASS** |
| `/lien-he` | Contact & Inquiries | `200 OK` | Google Maps iframe, inquiry form with CSRF protection, rate limiting, and DB persistence. | **PASS** |
| `/tim-kiem` | Sitewide Search | `200 OK` | Bilingual multi-model search across projects, news, and recruitment. | **PASS** |
| `/sitemap.xml` | Dynamic XML Sitemap | `200 OK` | Valid XML response with auto-generated URLs for all public pages. | **PASS** |

---

## 2. Admin CMS Verification Matrix

| Route | Module | HTTP Status | Key Checks & Validation | Result |
| :--- | :--- | :--- | :--- | :--- |
| `/cpanellogin/login` | Authentication | `200 OK` | Rate-limited login (5 max attempts), CSRF protection, legacy hash transparent upgrade. | **PASS** |
| `/cpanellogin/dashboard` | CMS Dashboard | `200 OK` | Statistical summary counters, recent activity logs, quick navigation shortcuts. | **PASS** |
| `/cpanellogin/categories` | Category Management | `200 OK` | Listing with module filtering, item counts (`items_count`), dual language inputs, slug generation. | **PASS** |
| `/cpanellogin/projects` | Construction Projects | `200 OK` | Project table, live in-table search, KPI cards, public preview links, category badges, gallery uploaders. | **PASS** |
| `/cpanellogin/investments` | Investment Projects | `200 OK` | Total capital, location, status selection, required English name validation. | **PASS** |
| `/cpanellogin/news` | News & Articles | `200 OK` | Category dropdown selection, image uploader, live filter, public preview links. | **PASS** |
| `/cpanellogin/history` | History Timeline | `200 OK` | Timeline milestone management, required English title warning banner, zero 500 errors. | **PASS** |
| `/cpanellogin/recruitment` | Careers & Jobs | `200 OK` | Vacancy listings, quantity, deadlines, required English title validation. | **PASS** |
| `/cpanellogin/formtuyendung` | CV Vault | `200 OK` | Candidate dossier modal, direct CV download, bulk zip download, instant live filter. | **PASS** |
| `/cpanellogin/contact` | Contact Inquiries | `200 OK` | Message reader modal, direct mailto reply button, live filter, KPI cards. | **PASS** |
| `/cpanellogin/leadership` | Leadership Board | `200 OK` | Executive profiles, military ranks, required English name/role validation. | **PASS** |
| `/cpanellogin/awards` | Awards & Orders | `200 OK` | Military orders, year awarded, required English title validation. | **PASS** |
| `/cpanellogin/subsidiaries` | Member Companies | `200 OK` | Subsidiary profiles, logo uploaders, regional classifications. | **PASS** |
| `/cpanellogin/equipment` | Equipment & Machinery | `200 OK` | Machinery table, CSV bulk import modal, live search, status badges. | **PASS** |
| `/cpanellogin/hero-slides` | Hero Slider | `200 OK` | Banner slider management, sort order, bilingual CTA links. | **PASS** |
| `/cpanellogin/videos` | Video Media | `200 OK` | YouTube embed / MP4 video management, poster images. | **PASS** |
| `/cpanellogin/capacity-reports`| Capacity Reports | `200 OK` | PDF document uploads, file size, versioning. | **PASS** |
| `/cpanellogin/menu` | Navigation Menu | `200 OK` | Menu item hierarchy, sort order, external/internal links. | **PASS** |
| `/cpanellogin/redirects` | 301 Redirect Rules | `200 OK` | Legacy URL redirection, hit counters, duplicate prevention. | **PASS** |
| `/cpanellogin/audit-logs` | Audit Trail | `200 OK` | Comprehensive administrative action logs with IP, user agent, and timestamp. | **PASS** |
| `/api/docs` | Swagger API UI | `200 OK` | OpenAPI 3.0 interactive documentation. | **PASS** |

---

## 3. Test Automation Summary

- **Total Test Suites**: 26
- **Total Test Cases**: 135
- **Total Assertions**: 769
- **Test Pass Rate**: 100% (0 failures, 0 errors)
- **Database Isolation**: Protected by dedicated SQLite testing database (`database/testing.sqlite`).
