# TÀI LIỆU KIẾN TRÚC HỆ THỐNG & ĐẶC TẢ KỸ THUẬT (SYSTEM ARCHITECTURE 2026)
**Dự án:** Cổng Thông tin & Hệ thống Quản trị Doanh nghiệp Công ty TNHH MTV 59 — Bộ Quốc Phòng  
**Kiến trúc:** Layered MVC / Service-Repository Pattern  
**Framework:** Laravel 10.x LTS / PHP 8.2+  
**Frontend:** Vanilla CSS Modern Architecture + Blade Templating  
**Database:** MySQL 8.0+ / MariaDB 10.6+ (utf8mb4_unicode_ci) / SQLite Development  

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
        
        subgraph "Application Core (Laravel 10)"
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
│   │   ├── Middleware/             # Security headers, CSRF, URL alias & language resolvers
│   │   └── Requests/               # Validated Form Requests (ProjectRequest, NewsRequest, ContactRequest...)
│   ├── Models/                     # 25+ Eloquent domain models with localized relationships
│   ├── Traits/                     # HasDualLanguageDescriptions, HandlesBulkActions
│   └── Services/                   # Transactional domain logic (HtmlSanitizer, MediaService, BulkActionService, DataExchangeService...)
├── config/                         # Application, database, session, mail, security configs
├── database/
│   ├── migrations/                 # Automated database migrations
│   ├── seeders/                    # Deterministic production seeders
│   └── company59_production_clean.sql # Ready-to-import MySQL dump for Viettel IDC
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
└── tests/                          # 156 automated PHPUnit test suites (876 assertions)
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

1. **HTTP Security Headers & CSP:**
   - Middleware `SecurityHeaders` đính kèm: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `X-XSS-Protection: 1; mode=block`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, và `Content-Security-Policy`.
2. **Chống XSS & Rò rỉ Dữ liệu:**
   - Tất cả nội dung HTML biên tập qua CMS đều được xử lý qua `HtmlSanitizerService` lọc bỏ các tag nguy hiểm (`<script>`, `<object>`, `javascript:`, `onerror=`, `onclick=`).
3. **Chống Tấn công CSRF:**
   - Toàn bộ các biểu mẫu POST / PUT / DELETE đều bắt buộc có mã token `@csrf`.
4. **Chống Tấn công DoS & Brute-force:**
   - Áp dụng Rate Limiting tối đa 5 lần đăng nhập/phút tại `/cpanellogin/login` (khóa tự động), 10 lần gửi form/phút tại `/lien-he` và `/tuyen-dung/nop-ho-so`.
5. **Kho Lưu Trữ Hồ Sơ Ứng Tuyển Riêng Tư (Private CV Vault):**
   - File CV ứng tuyển lưu trữ cách ly ngoài thư mục public (`storage/app/private/cv`) với tên file UUID ngẫu nhiên.
6. **Nâng Cấp Mật Khẩu Tự Động (Transparent Hash Upgrade):**
   - Tự động nâng cấp mã băm MD5/SHA1 cũ sang chuẩn bảo mật cao **Bcrypt** ngay khi người dùng đăng nhập thành công.
