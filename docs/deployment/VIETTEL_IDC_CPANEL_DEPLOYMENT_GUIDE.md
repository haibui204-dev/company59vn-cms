# HƯỚNG DẪN TRIỂN KHAI HỆ THỐNG LÊN HOSTING VIETTEL IDC (CPANEL)
**Hệ thống:** Website & CMS Quản trị Doanh nghiệp Công ty TNHH MTV 59 — Bộ Quốc Phòng  
**Phiên bản:** Production Release 2026.1  
**Môi trường triển khai:** Viettel IDC Web Hosting (cPanel / Cloud Server / VPS)  
**Thời gian lập:** 20/08/2026  

---

## 1. TỔNG QUAN HẠ TẦNG VIETTEL IDC & YÊU CẦU HỆ THỐNG

Dịch vụ Web Hosting của Viettel IDC hỗ trợ chuẩn môi trường Linux cPanel với máy chủ đặt tại Data Center đạt chuẩn Quốc tế Tier III (Hà Nội & TP. Hồ Chí Minh), đảm bảo an ninh bảo mật và tốc độ truy cập cao cho các đơn vị Quân đội.

### Yêu cầu cấu hình Hosting:
* **Hệ điều hành:** CloudLinux OS / CentOS 7+
* **Web Server:** Apache 2.4+ / LiteSpeed Web Server (Hỗ trợ `.htaccess` và `mod_rewrite`)
* **Phiên bản PHP:** **PHP 8.2** hoặc **PHP 8.3**
* **Cơ sở dữ liệu:** MySQL 8.0+ hoặc MariaDB 10.6+ (Bảng mã `utf8mb4_unicode_ci`)
* **PHP Extensions bắt buộc:**
  * `pdo_mysql`, `mysqli`
  * `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`
  * `gd` (xử lý hình ảnh), `fileinfo` (kiểm tra MIME file upload an toàn), `zip`
* **PHP Directives khuyến nghị:**
  * `memory_limit = 256M` (hoặc 512M)
  * `upload_max_filesize = 50M`
  * `post_max_size = 60M`
  * `max_execution_time = 120`

---

## 2. CHUẨN BỊ GÓI DỮ LIỆU & FILE CÀI ĐẶT

Trong thư mục dự án đã tạo sẵn 2 file cốt lõi cho triển khai:
1. **Gói mã nguồn Production:** `company59_viettel_idc_deploy.zip` (~222 MB) — Đã bao gồm mã nguồn tối ưu, vendor dependencies, tài nguyên ảnh media 4K và cấu hình `.htaccess`.
2. **Cơ sở dữ liệu chuẩn:** `company59-cms/database/fixtures/company59_production_clean.sql` — Chứa toàn bộ cấu trúc 88 bảng chuẩn hóa, dữ liệu danh mục, 19 công trình, 8 thiết bị cơ giới, bài viết và tài liệu báo cáo.
3. **Cấu hình môi trường:** `company59-cms/.env.production`.

---

## 3. CÁC BƯỚC TRIỂN KHAI CHI TIẾT (STEP-BY-STEP)

### BƯỚC 1: Đăng nhập cPanel Viettel IDC & Cấu hình PHP
1. Đăng nhập vào trang quản trị cPanel do Viettel IDC cung cấp (thường là `https://<ip_server>:2083` hoặc `https://cpanel.<domain>:2083`).
2. Tìm mục **Software** -> Chọn **Select PHP Version** (hoặc **MultiPHP Manager**):
   * Đặt phiên bản PHP chính cho domain là **PHP 8.2**.
   * Bật các extension: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `zip`, `curl`, `openssl`.
   * Chuyển qua tab **Options**, điều chỉnh `memory_limit = 256M`, `upload_max_filesize = 50M`.

---

### BƯỚC 2: Tạo Database MySQL trên cPanel
1. Tại cPanel, chọn **MySQL® Database Wizard** (hoặc **MySQL® Databases**):
   * **Tên Database:** `cpaneluser_company59` (Ví dụ: `company59_db`).
   * **Tạo Database User:** `cpaneluser_dbuser` (Mật khẩu: Đặt mật khẩu mạnh ngẫu nhiên gồm 16+ ký tự gồm hoa, thường, số, ký tự đặc biệt).
   * **Gán quyền:** Tích chọn **ALL PRIVILEGES** để user có đầy đủ quyền thao tác database.
2. Lưu lại 3 thông tin quan trọng:
   * **DB Name:** (ví dụ: `u123456_company59`)
   * **DB User:** (ví dụ: `u123456_dbuser`)
   * **DB Password:** `...`

---

### BƯỚC 3: Import Dữ liệu qua phpMyAdmin
1. Tại cPanel, chọn **phpMyAdmin** trong mục **Databases**.
2. Chọn tên database vừa tạo ở cột bên trái.
3. Nhấp vào tab **Import** (Nhập):
   * Chọn file: Chọn file `company59_production_clean.sql` từ máy tính.
   * Định dạng: `SQL`.
   * Bảng mã: `utf-8`.
   * Nhấp nút **Import** (hoặc **Go**) ở cuối trang.
4. Chờ hệ thống báo xanh: *"Import has been successfully finished. 88 queries executed."*

> **Lưu ý bảo mật:** File dump chuẩn đã được làm sạch, không còn tài khoản, liên hệ, hồ sơ ứng tuyển
> hay nhật ký kiểm toán. Sau khi import, đặt `BOOTSTRAP_ADMIN_PASSWORD` trong `.env.production` rồi chạy:
> `php artisan db:seed --class=UserSeeder --force` để tạo tài khoản quản trị đầu tiên.

---

### BƯỚC 4: Upload và Giải Nén Mã Nguồn
Có 2 phương pháp triển khai cấu trúc thư mục trên cPanel:

#### Phương pháp Chuẩn An Ninh (Bảo vệ Mã nguồn tốt nhất):
1. Vào **File Manager** (Trình quản lý tệp) trên cPanel:
2. Tại thư mục gốc người dùng (`/home/username/`), tạo thư mục mới tên `company59_source/`.
3. Upload file `company59_viettel_idc_deploy.zip` vào `company59_source/` và chọn **Extract** (Giải nén).
4. Di chuyển toàn bộ các tệp con trong thư mục `company59_source/public/*` sang thư mục `public_html/` của hosting.
5. Sửa đường dẫn tại file `public_html/index.php`:
   ```php
   // Đường dẫn nạp vendor và bootstrap
   require __DIR__.'/../company59_source/vendor/autoload.php';
   $app = require_once __DIR__.'/../company59_source/bootstrap/app.php';
   ```

#### Phương pháp Nhanh (Root Rewrite qua .htaccess):
1. Upload trực tiếp `company59_viettel_idc_deploy.zip` vào thư mục `public_html/`.
2. Chọn **Extract** (Giải nén) ngay tại `public_html/`.
3. Hệ thống đã có sẵn file `.htaccess` ở root tự động điều hướng request vào `/public/` một cách an toàn.

---

### BƯỚC 5: Cấu hình File Môi trường `.env`
1. Đổi tên file `.env.production` thành `.env` (Nếu ở File Manager không thấy file `.env`, nhấp vào **Settings** ở góc trên bên phải File Manager và tích chọn **Show Hidden Files (dotfiles)**).
2. Mở file `.env` để chỉnh sửa các thông số thực tế:
   ```env
   APP_NAME="Công ty TNHH MTV 59 - Bộ Quốc Phòng"
   APP_ENV=production
   # Tao key MOI tren server: php artisan key:generate --force (khong sao chep key mau).
   APP_KEY=<tao-moi-tren-server>
   APP_DEBUG=false
   APP_URL=https://company59.vn

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=u123456_company59
   DB_USERNAME=u123456_dbuser
   DB_PASSWORD=MatKhauDatabaseVuaTao
   DB_PREFIX=oc_

   SESSION_SECURE_COOKIE=true
   ```
3. Lưu file `.env`.

---

### BƯỚC 6: Cài đặt Chứng chỉ SSL (HTTPS)
1. Tại cPanel, tìm mục **Security** -> Chọn **SSL/TLS Status** (hoặc **Let's Encrypt SSL**).
2. Tích chọn domain `company59.vn` và `www.company59.vn`.
3. Nhấp nút **Run AutoSSL** để cấp phát chứng chỉ SSL miễn phí tự động gia hạn của Viettel IDC.
4. Kiểm tra truy cập `https://company59.vn` xuất hiện ổ khóa xanh bảo mật.

---

### BƯỚC 7: Cài đặt Cron Job Tự Động (Tùy chọn)
1. Tại cPanel, chọn **Cron Jobs** trong mục **Advanced**.
2. Thêm cron job chạy định kỳ mỗi phút để xử lý hàng đợi và tác vụ nền:
   ```bash
   * * * * * cd /home/username/public_html && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
   ```

---

## 4. KIỂM THỬ VÀ BÀN GIAO HỆ THỐNG SAU TRIỂN KHAI

| Hạng mục kiểm tra | Địa chỉ kiểm tra | Kết quả đạt yêu cầu |
|---|---|---|
| **Trang chủ & Giao diện** | `https://company59.vn/` | Tải trang < 1.5s, video drone hoạt động, số liệu nhảy counter mượt mà, đầy đủ 4 danh mục công trình |
| **Trang Giới thiệu** | `https://company59.vn/gioi-thieu` | Banner quân đội sắc nét, không lỗi ảnh, đầy đủ thông tin chuẩn ISO 9001/45001 |
| **Trang Công trình** | `https://company59.vn/cong-trinh` | Lọc theo tab danh mục hoạt động, 19 công trình hiển thị chuẩn xác |
| **Trang Năng lực Thiết bị** | `https://company59.vn/nang-luc-thiet-bi` | 8 dòng máy móc hạng nặng hiển thị đầy đủ thông số |
| **Đăng nhập CMS Quản trị** | `https://company59.vn/cpanellogin` | Đăng nhập thành công, bảo mật CSRF & Rate Limiting |
| **Chức năng Gửi Liên hệ** | `https://company59.vn/lien-he` | Gửi form thành công, lưu vào cơ sở dữ liệu cPanel |

---

## 5. ĐẦU MỐI HỖ TRỢ KỸ THUẬT VIETTEL IDC
* **Tổng đài Chăm sóc Khách hàng Doanh nghiệp Viettel IDC:** 1800 8088 (Miễn phí)
* **Hỗ trợ Kỹ thuật 24/7:** support@viettelidc.com.vn
* **Cổng Ticket Khách hàng:** `https://support.viettelidc.com.vn`
