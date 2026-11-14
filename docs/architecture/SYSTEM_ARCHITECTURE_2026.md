# TÀI LIỆU KIẾN TRÚC HỆ THỐNG & ĐẶC TẢ KỸ THUẬT (SYSTEM ARCHITECTURE 2026)
**Dự án:** Cổng Thông tin & Hệ thống Quản trị Doanh nghiệp Công ty TNHH MTV 59 — Bộ Quốc Phòng  
**Kiến trúc:** Layered MVC / Service-Repository Pattern  
**Framework:** Laravel **12.70.1** / PHP **8.2** (đã xác minh 8.2.12; mục tiêu PHP **8.3**, OD-08)  
**Frontend:** Vanilla CSS Modern Architecture + Blade Templating  
**Database:** MySQL 8.0+ / MariaDB 10.6+ (utf8mb4_unicode_ci) / SQLite cho test  
**Cập nhật:** 2026-10-27 (B-18) — tài liệu mô tả trạng thái đã triển khai, không phải xác nhận production.

> **TRẠNG THÁI HIỆN TẠI — CHƯA ĐƯỢC XÁC NHẬN SẴN SÀNG CHO PRODUCTION.**
> Code/config B-01..B-14 và B-17 đã áp dụng; CSP vẫn **report-only**; MFA,
> CAPTCHA, retention, AV và các kiểm soát `OPS_*` mặc định **tắt**; browser QA,
> MySQL suite, CI, WAF/SIEM và migration production **CHƯA CHẠY**. Xem
> [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md) để biết trạng thái từng card và
> các quyết định owner còn mở (OD-08..OD-22).

---

## 1. MÔ HÌNH KIẾN TRÚC TỔNG THỂ (SYSTEM ARCHITECTURE)

```mermaid
graph TD
    Client[Web Browser / Mobile Client] -->|HTTPS Requests| CloudFlare[CDN / DNS / WAF]
    CloudFlare -->|Port 443 / SSL| ViettelIDC[Viettel IDC Hosting / cPanel]
    
    subgraph "Viettel IDC Infrastructure"
        Apache[LiteSpeed / Apache Web Server]
        Htaccess[Root & Public .htaccess Security Guard]
        Apache --> Htaccess
        
        subgraph "Application Core (Laravel 12.70.1)"
            Router[Routing Engine (web.php / admin.php / api.php)]
            Htaccess --> Router
            
            subgraph "Middleware Pipeline"
                SecHeaders[SecurityHeaders Middleware]
                RateLimit[RateLimiting Middleware]
                AuthMid[Auth / AdminSession Middleware]
                Sanitizer[HtmlSanitizer Middleware]
            end
            Router --> SecHeaders --> RateLimit --> AuthMid --> Sanitizer
            
            subgraph "Controller Layer"
                FrontCtrl[Frontend Controllers]
                AdminCtrl[Admin Domain Controllers]
                ApiCtrl[REST API Controllers]
            end
            Sanitizer --> FrontCtrl
            Sanitizer --> AdminCtrl
            Sanitizer --> ApiCtrl
            
            subgraph "Service & Repository Layer"
                ProjServ[ProjectService]
                NewsServ[NewsService]
                MediaServ[MediaService]
                LangServ[LanguageService]
            end
            FrontCtrl --> ProjServ & NewsServ & LangServ
            AdminCtrl --> ProjServ & NewsServ & MediaServ & LangServ
            
            subgraph "Eloquent ORM & Data Layer"
                Models[Eloquent Models: Congtrinhxaydung, News, Category, etc.]
                ProjServ & NewsServ & MediaServ --> Models
            end
        end
        
        subgraph "Persistence Tier"
            MySQL[(MySQL 8.0+ Production DB)]
            StorageDisk[Encrypted File Storage / Public Media]
            Models --> MySQL
            MediaServ --> StorageDisk
        end
    end
```

---

## 2. CẤU TRÚC THƯ MỤC DỰ ÁN (PROJECT DIRECTORY STRUCTURE)

```
company59-cms/
├── app/
│   ├── Console/Commands/
│   │   ├── Traits/                 # Modular batch processing traits (ProductionMigrationCore, ProductionMigrationMedia, LegacyEtlContent, LegacyEtlCorporate)
│   │   └── ...                     # Thin orchestrator commands (< 200 lines)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/              # CMS Administration controllers (Projects, News, Equipment, Users, Media...)
│   │   │   ├── Api/                # Versioned REST APIs (v1)
│   │   │   └── ...                 # Public frontend controllers (Home, About, Projects, News, Contact...)
│   │   ├── Middleware/             # Security headers, CSP nonce, CSRF, locale, URL alias & language resolvers, RBAC, health
│   │   └── Requests/               # Validated Form Requests (ProjectRequest, NewsRequest, ContactRequest...)
│   ├── Models/                     # 25+ Eloquent domain models with localized relationships
│   ├── Traits/                     # HasDualLanguageDescriptions, HandlesBulkActions
│   └── Services/                   # Transactional domain logic (HtmlSanitizer, MediaService, BulkActionService, SeoPresenter, Backup...)
├── config/                         # Application, database, session, mail, security, SEO, cache, backup, operations configs
├── database/
│   ├── migrations/                 # Automated database migrations
│   ├── seeders/                    # Deterministic production seeders
│   └── fixtures/
│       └── company59_production_clean.sql # Legacy sanitized dump — owner-gated; do not import without OD-14 approval
├── docs/                           # Handover, deployment, and architecture documentation
├── public/
│   ├── css/
│   │   ├── modules/                # 11 focused CSS modules (base, header, drawer, hero, visual-showcase, projects-metrics, trust-news-careers, contact-footer, components, cards, inner-pages, responsive)
│   │   ├── style.css               # Clean 26-line master module importer
│   │   └── admin.css               # CMS administration layout and components
│   ├── js/
│   │   ├── media-picker.js         # Modular AdminMediaPicker modal controller
│   │   ├── admin-command-palette.js# Modular AdminCommandPalette (Ctrl + K)
│   │   ├── image-uploader.js       # File dropzone & image uploader handler
│   │   ├── admin.js                # Global CMS management logic
│   │   └── main.js                 # Frontend interactions, count-up animations, drone showcase switcher
│   ├── images/                     # Logos, icons, and 4K hero assets
│   └── index.php                   # Production front controller
├── resources/
│   └── views/
│       ├── admin/                  # CMS blade templates (DataTables, Forms, Bulk actions)
│       │   └── homepage-sections/partials/ # 9 declarative admin homepage section forms
│       └── frontend/               # Public military corporate pages
│           └── home/partials/      # 9 modular frontend section components
├── routes/
│   ├── web.php                     # Public routes & alias redirects
│   ├── admin.php                   # CMS protected routes
│   └── api.php                     # Rate-limited REST API endpoints
└── tests/                          # 79 file PHP test; 542 tests / 4,107 assertions (SQLite, B-07 baseline)
```

---

## 3. NGUYÊN TẮC MODULAR HÓA & GIỚI HẠN DƯỚI 500 DÒNG (500-LINE MODULARITY STANDARD)

Nhằm đảm bảo tính mở rộng, khả năng bảo trì cao và dễ kiểm thử, hệ thống áp dụng quy tắc giới hạn độ dài mã nguồn nghiêm ngặt:
- **Ngưỡng giới hạn:** Không bất kỳ tệp nguồn nào (PHP, JS, CSS, Blade) được vượt quá **500 dòng code**.
- **Quy tắc phân tách:**
  1. **Blade Templates:** Bóc tách các giao diện lớn thành các `partials/*.blade.php` có tính đóng gói theo component (ví dụ: `resources/views/frontend/home/partials/` và `admin/homepage-sections/partials/`).
  2. **CSS Stylesheets:** Phân chia thành các module chức năng chuyên biệt trong `public/css/modules/` và nạp qua master `style.css`.
  3. **JavaScript:** Đóng gói từng tính năng lớn thành module/lớp độc lập (như `media-picker.js`, `admin-command-palette.js`, `image-uploader.js`).
  4. **PHP Console & Commands:** Phân bổ các luồng xử lý ETL/Batch lớn sang các Traits chuyên biệt trong `app/Console/Commands/Traits/`.

---

## 4. THIẾT KẾ CƠ SỞ DỮ LIỆU CHÍNH (KEY DATABASE TABLES)

| Tên Bảng (Table) | Mục đích | Bảng Chi Tiết Bản Địa Hóa / Mở Rộng |
|---|---|---|
| `oc_category` | Danh mục đa mô-đun (Công trình, Tin tức) | `oc_category_description` |
| `oc_congtrinhxaydung` | Hồ sơ dự án & công trình xây lắp | `oc_congtrinhxaydung_description`, `oc_congtrinhxaydung_image` (Gallery GLightbox) |
| `oc_news` | Bài viết tin tức & truyền thông sự kiện | `oc_news_description`, `oc_news_image` (Event Photo Gallery) |
| `oc_equipment` | Năng lực dàn xe máy thiết bị cơ giới | `oc_equipment_description` |
| `oc_duandautu` | Dự án bất động sản & đầu tư hạ tầng | `oc_duandautu_description`, `oc_duandautu_image` (Investment Photo Gallery) |
| `oc_congtythanhvien` | Hệ thống chi nhánh & đơn vị thành viên | `oc_congtythanhvien_description` |
| `oc_leadership` | Ban lãnh đạo & chỉ huy (`leadership_group`: `board` vs `department_heads`) | `oc_leadership_description` |
| `oc_history_timeline`| Lịch sử truyền thống 1977 - 2026 | `oc_history_timeline_description` |
| `oc_capacity_report` | Hồ sơ năng lực PDF & Báo cáo tài chính | `oc_capacity_report_description` |
| `oc_setting` | Cấu hình website & subpage banners | N/A |
| `oc_media` | Kho lưu trữ Media & tài nguyên ảnh tập trung | N/A |
| `oc_contact` | Hòm thư liên hệ & đăng ký dự án | N/A |
| `oc_user` | Quản trị viên hệ thống & phân quyền | N/A |

---

## 5. TÍNH NĂNG MỚI ĐÃ TÍCH HỢP (NEW SYSTEM CAPABILITIES)

1. **Bộ Chọn Media Trực Quan (Interactive Media Library Controller)**:
   - Tích hợp component `admin.components.image-uploader` và `public/js/media-picker.js`.
   - Cho phép chọn ảnh đơn/đa ảnh trực tiếp từ modal Thư Viện Media (`/cpanellogin/media/api`), tự động nén WebP và loại bỏ việc sao chép URL thủ công.
2. **Hệ Thống Quản Lý Banner Trang Con Linh Hoạt (Dynamic Subpage Banners)**:
   - Quản trị tại `/cpanellogin/banners` qua `BannerHelper` với cơ chế fallback thông minh cho cả 12 trang con (Tiêu đề, Tiêu đề phụ, Ảnh nền).
3. **Thư Viện Ảnh Sự Kiện Tin Tức (Structured News Photo Gallery)**:
   - Hỗ trợ bài viết nhiều hình ảnh sự kiện qua bảng `oc_news_image`, model `NewsImage`, tích hợp `GLightbox` hiển thị album ảnh trực quan.
4. **Đồng Bộ Thư Viện Ảnh Dự Án Đầu Tư & Công Trình (Unified Projects & Investments Galleries)**:
   - Đồng bộ bố cục Admin (Side-by-side thumbnail + Full-width multi-image uploader) và hiển thị frontend chi tiết dự án đầu tư qua `oc_duandautu_image`.
5. **Phân Tầng Ban Lãnh Đạo Hai Cấp (Two-Tier Leadership Division)**:
   - Phân cấp `oc_leadership.leadership_group` thành:
     - ⭐ **Ban Lãnh đạo & Ban Giám đốc (Board of Directors)**
     - 🏢 **Chỉ huy các Phòng ban chức năng (Department Heads)**
   - Hiển thị giao diện trang trọng, huy hiệu quân hàm đặc trưng và thông số kinh nghiệm tại `/ban-lanh-dao`.
6. **Lược Bỏ Hiển Thị Lượt Xem Công Khai (Public View Count Removal)**:
   - Loại bỏ các chỉ số đếm lượt xem trên giao diện người dùng công khai, giữ trang web trang nhã và đồng nhất.

---

## 6. CHÍNH SÁCH BẢO MẬT & PHÒNG THỦ (SECURITY & HARDENING)

1. **HTTP Security Headers & CSP (B-04b/B-04c):**
   - `CspNonce` tạo nonce cho mỗi response; `SecurityHeaders` đính kèm
     `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
     `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`,
     HSTS (chỉ khi HTTPS) và CSP.
   - CSP mặc định là **`Content-Security-Policy-Report-Only`**
     (`CSP_REPORT_ONLY=true`). `script-src` dùng nonce và **không** có
     `'unsafe-inline'`/`'unsafe-eval'`; `style-src` vẫn cần
     `'unsafe-inline'` cho các thuộc tính `style=""` hiện có.
   - **Chưa bật enforcement.** Việc chuyển sang header enforcing phải sau browser
     QA sạch và được ghi trong [`../security/csp-policy.md`](../security/csp-policy.md).
2. **Chống XSS & Rò rỉ Dữ liệu:**
   - Nội dung HTML biên tập qua CMS được xử lý bởi `HtmlSanitizerService`
     (HTMLPurifier + DOM allowlist fallback), loại bỏ `<script>`, `<object>`,
     `javascript:` và thuộc tính `on*`.
   - Các sink DOM trong JS đã được chuyển sang `textContent`/`createElement`
     (B-04a); không còn inline event handler (B-04b).
3. **Chống Tấn công CSRF:**
   - Toàn bộ biểu mẫu POST/PUT/DELETE bắt buộc `@csrf`; API dùng cơ chế token
     hiện có.
4. **Chống Tấn công DoS & Brute-force:**
   - `throttle:admin-login` (5 lần/phút + lockout), public form
     `throttle:10,1`, API `60/phút`, media upload `throttle:media-upload`, và
     `throttle:public-detail` (mặc định 120/phút/IP cho trang chi tiết).
   - Edge WAF/rate limit là lớp bổ sung, **chưa cấu hình** (B-17/OD-21).
5. **Kho Lưu Trữ Hồ Sơ Ứng Tuyển Riêng Tư (Private CV Vault):**
   - CV lưu ngoài web root (`storage/app/private/cv`) với tên UUID; chỉ admin có
     quyền tải qua controller đã kiểm tra `PathContainment`; CV không được public.
6. **Xác thực & Phiên (B-10):**
   - Bcrypt rounds 12; `session_version` thu hồi phiên; `AuthenticateSession`;
     đổi mật khẩu bắt buộc; MFA **tắt mặc định** (`MFA_ENABLED=false`) và chờ
     OD-12. Không bật MFA trước khi `APP_KEY` hợp lệ và `SESSION_ENCRYPT=true`.
7. **RBAC (B-05):**
   - Ma trận quyền `AdminPermissions` (superadmin/admin/editor) + middleware
     `admin.auth → mfa → password.change → admin.ability → admin.destructive`.
   - Quyền nhạy cảm (PII, audit, settings, users, export, delete) bị chặn theo
     role; ma trận đang chờ owner xác nhận (OD-10).
8. **Upload/PDF (B-12):**
   - `.htaccess` chặn thực thi script trong `uploads/images/pictures/storage`;
     PDF trả `attachment` + `nosniff` + CSP `default-src 'none'; sandbox`.
   - AV hook (`UPLOAD_AV_ENABLED=false`) là **placeholder**, chưa cài ClamAV.
9. **Nâng Cấp Mật Khẩu Tự Động (Transparent Hash Upgrade):**
   - Hash MD5/SHA1 cũ được nâng lên Bcrypt khi đăng nhập thành công; migration
     sunset legacy hash yêu cầu cờ thời hạn rõ ràng.

---

## 7. CANONICAL URL, SEO & BỘ NHỚ ĐỆM (B-08/B-09/B-13)

1. **Slug canonical:** mỗi project/news/investment/subsidiary có một `slug` duy
   nhất trên bảng entity; URL canonical là `/prefix/{slug}`. ID số, alias cũ và
   legacy query trả **301 một bước**; slug không đổi khi đổi tên.
2. **Locale:** tiếng Việt ở gốc, tiếng Anh tại `/en`; `/vi` chỉ là rewrite nội bộ.
   `?lang=` chỉ còn là chuyển ngữ legacy, canonical luôn trỏ về cây đường dẫn.
   Chi tiết: [`../seo/locale-and-canonical-policy.md`](../seo/locale-and-canonical-policy.md).
3. **Sitemap:** chỉ slug, cache 900 giây, hreflang chỉ khi có bản dịch thật;
   `robots.txt` trỏ `https://company59.vn/sitemap.xml`.
4. **Public cache (B-09):** fragment project/category 600 giây; sitemap,
   redirect và alias 900 giây; view counter ghi tối đa một lần/visitor/300 giây.
   Các section homepage còn lại vẫn query mỗi request (residual).
5. **Page size:** `per_page` API bị clamp **50**; homepage giới hạn **9** card
   dự án.

---

## 8. SAO LƯU, HEALTH CHECK & VẬN HÀNH (B-06/B-17)

1. **Backup:** `app:backup --type=database|full` tạo archive mã hoá
   AES-256-CTR + HMAC, có manifest/checksum; lịch 01:30 hằng ngày và 02:30 Chủ
   nhật; retention 30 ngày local / 90 ngày offsite. Offsite, key custody và
   RPO/RTO chưa chốt (**OD-11**); MySQL dump/restore **CHƯA CHẠY**.
2. **Health:** `GET /health` (readiness: app key, DB, cache, queue, storage) và
   `GET /health/live` (liveness) đăng ký ngoài nhóm `web` để lỗi DB không thành
   500. `/health` trả 200/503, không lộ DSN/exception; `ops:check` in trạng thái
   runtime và các cờ `OPS_*` (không in webhook URL).
3. **Operations:** WAF/CDN, alert receiver, log shipping/SIEM, DB least privilege
   và TLS/HSTS preload là **OD-21**; code/config chỉ có placeholder tắt.
   Runbook: [`../deployment/production-runbook.md`](../deployment/production-runbook.md),
   [`../operations/incident-response.md`](../operations/incident-response.md),
   [`../operations/logging-retention-siem.md`](../operations/logging-retention-siem.md).

---

## 9. TRẠNG THÁI XÁC MINH (2026-10-27)

| Hạng mục | Trạng thái |
|---|---|
| PHPUnit SQLite | **PASS** — 542 tests / 4,107 assertions (Laravel 12.70.1) |
| PHP 8.3/8.4, MySQL 8 | **NOT RUN** |
| Browser QA / CSP console | **NOT RUN** |
| GitHub Actions | **NOT RUN** |
| Production migration/deploy | **NOT RUN** — chưa có authorization |
| WAF/CDN, alerts, SIEM, TLS probes | **NOT RUN** — OD-21 |

Xem [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md) để biết danh sách card, owner
decision và evidence mới nhất. Tài liệu này **không** thay thế release
authorization.
