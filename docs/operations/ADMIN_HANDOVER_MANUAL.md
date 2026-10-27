# SỔ TAY HƯỚNG DẪN QUẢN TRỊ NỘI DUNG & VẬN HÀNH HỆ THỐNG CMS
**Đơn vị:** Công ty TNHH MTV 59 — Bộ Quốc Phòng  
**Hệ thống:** Website & Cổng Thông tin Doanh nghiệp Quân đội (Company 59 CMS)  
**Địa chỉ quản trị:** `https://company59.vn/cpanellogin`  
**Phiên bản:** 2026.1 (B-18: ghi chú trạng thái)

> **Lưu ý:** đây là sổ tay vận hành nội dung, không phải xác nhận production.
> Trạng thái card, các quyết định owner còn mở và bằng chứng mới nhất nằm tại
> [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md). Không dùng tài khoản mặc định
> trong tài liệu này cho production; mật khẩu phải lấy từ secret manager và
> được đổi trước khi bàn giao.  

---

## 1. TỔNG QUAN HỆ THỐNG QUẢN TRỊ CMS

Hệ thống CMS Công ty 59 được thiết kế chuyên biệt, bảo mật theo tiêu chuẩn Quân đội, hỗ trợ song ngữ Tiếng Việt & Tiếng Anh, giao diện tương thích hoàn toàn trên Máy tính, Máy tính bảng và Điện thoại di động.

### Tài khoản Đăng nhập Quản trị:
* **Đường dẫn cPanel:** `https://company59.vn/cpanellogin` (Hoặc đường dẫn LAN nội bộ `http://192.168.100.91:8000/cpanellogin`)
* **Tài khoản:** `admin` (hoặc `bqp_admin`)
* **Bảo mật:** Hệ thống tích hợp tính năng tự động chặn (Rate Limiting) sau 5 lần nhập sai mật khẩu để chống tấn công rò quét mật khẩu (Brute-force).

---

## 2. QUẢN LÝ CÁC PHÂN HỆ NỘI DUNG CHÍNH

### 2.1. Phân hệ "Công Trình Xây Dựng" (`/cpanellogin/projects`)
Dùng để quản lý danh mục hồ sơ các công trình tiêu biểu, sở chỉ huy, hạ tầng kỹ thuật và nhà máy công nghiệp.
* **Thêm mới công trình:**
  1. Nhấp nút **Thêm Công Trình**.
  2. Chọn **Danh mục công trình** phù hợp (Dân dụng, Hạ tầng, Quốc phòng, Công nghiệp).
  3. Nhập **Tên công trình** và **Tóm tắt** bằng cả Tiếng Việt và Tiếng Anh (nếu có).
  4. Điền các thông số kỹ thuật: **Chủ đầu tư**, **Địa điểm**, **Quy mô diện tích**, **Thời gian thi công**, **Vai trò nhà thầu** (Tổng thầu EPC, Nhà thầu chính...).
  5. Tải lên **Ảnh đại diện** (Khuyến nghị tỷ lệ 16:9, độ phân giải tối thiểu 1200x800px, dung lượng < 2MB).
  6. Tải lên **Thư viện ảnh chi tiết** (Gallery).
  7. Tích chọn **Nổi bật** nếu muốn công trình xuất hiện trên Trang chủ.
  8. Nhấp **Lưu Công Trình**.
* **Thao tác nhanh:** Hỗ trợ tính năng Xóa nhiều công trình (Bulk Delete) bằng cách tích chọn nhiều dòng và nhấp nút *Xóa các mục đã chọn*.

---

### 2.2. Phân hệ "Tin Tức & Hoạt Động" (`/cpanellogin/news`)
Dùng để đăng tải tin tức hoạt động công ty, sự kiện đoàn thể, thông cáo báo chí, thi đua khen thưởng.
* **Quy trình xuất bản bài viết:**
  1. Vào **Tin tức** -> **Thêm tin mới**.
  2. Chọn **Danh mục tin tức** (`Tin tức Công ty`, `Hoạt động Đoàn thể`...).
  3. Nhập **Tiêu đề bài viết** và **Đoạn trích tóm tắt (Sapo)**.
  4. Soạn thảo **Nội dung chi tiết** bằng trình soạn thảo trực quan (hỗ trợ chèn ảnh, video YouTube, định dạng bảng biểu, văn bản).
  5. Chọn **Ảnh đại diện tin tức**.
  6. Bật/Tắt trạng thái **Hiển thị / Tạm ẩn**.
  7. Nhấp **Lưu Tin Tức**.

---

### 2.3. Phân hệ "Năng Lực Cơ Giới & Thiết Bị" (`/cpanellogin/equipment`)
Dùng để công khai minh bạch năng lực xe máy cơ giới thi công đặc chủng phục vụ công tác đấu thầu.
* **Nội dung quản lý:**
  * Tên chủng loại thiết bị (Máy đào Komatsu, Cần trục tháp Potain, Trạm trộn bê tông Schwing Stetter...).
  * Chủng loại nhóm máy (Xe máy thi công đất, Thiết bị nâng hạ, Máy khoan cọc nhồi...).
  * Số lượng hiện có, Xuất xứ (CHLB Đức, Nhật Bản, Thụy Điển...).
  * Tình trạng kỹ thuật và chứng chỉ kiểm định an toàn (100% đạt chuẩn).
  * Ảnh chụp thực tế thiết bị tại công trường.

---

### 2.4. Phân hệ "Hồ Sơ Ứng Tuyển & CV Vault" (`/cpanellogin/formtuyendung`)
Dùng để quản lý toàn bộ hồ sơ ứng viên nộp trực tuyến từ website:
* **Xem hồ sơ thông minh (Candidate Dossier Modal):** Click trực tiếp vào tên ứng viên hoặc nút xem để mở popup xem toàn bộ Thư giới thiệu, thông tin liên hệ và tải file CV trực tiếp.
* **Tải CV hàng loạt (Bulk Zip Export):** Tích chọn các hồ sơ cần tải và bấm nút *Tải CV (ZIP)* để hệ thống đóng gói tệp nén tải về máy tính.
* **Lọc tức thì:** Gõ phím `F` hoặc nhập vào ô tìm kiếm để lọc nhanh ứng viên theo tên, email, vị trí tuyển dụng.

---

### 2.5. Phân hệ "Hộp Thư Liên Hệ" (`/cpanellogin/contact`)
* Tiếp nhận trực tiếp các yêu cầu tư vấn xây lắp, thông tin dự thầu và liên hệ của đối tác.
* **Đọc thư chi tiết (Message Modal):** Mở xem toàn bộ nội dung thư kèm thông tin người gửi, địa chỉ IP và nút gửi email phản hồi trực tiếp (1-Click Reply).

---

### 2.6. Phân hệ "Báo Cáo Năng Lực & Tài Liệu PDF" (`/cpanellogin/capacity-reports`)
Dùng để quản lý hồ sơ năng lực 2026, báo cáo tài chính kiểm toán và tài liệu chứng nhận ISO tải về cho đối tác.
* Hỗ trợ tải tệp PDF lên đến 50MB, tự động đo dung lượng file và hiển thị số phiên bản (Version).

---

### 2.7. Phân hệ "Quản Lý Banner Trang Con" (`/cpanellogin/banners`)
Dùng để tùy biến linh hoạt ảnh nền banner và tiêu đề/phụ đề song ngữ cho 12 trang con trên website.
* **12 trang con hỗ trợ:**
  * Giới thiệu tổng quan, Ban lãnh đạo, Lịch sử truyền thống, Báo cáo năng lực, Năng lực thiết bị.
  * Đơn vị thành viên, Công trình xây dựng, Dự án đầu tư, Tin tức & hoạt động, Tuyển dụng, Liên hệ, Tìm kiếm.
* **Quy trình thay đổi Banner:**
  1. Vào menu **Tương tác & Tiếp thị** -> **Banner Trang Con** (`/cpanellogin/banners`).
  2. Tại trang con cần thay đổi, nhập đường dẫn ảnh nền (hoặc nhấp tải lên ảnh mới từ máy tính).
  3. *(Tùy chọn)* Mở rộng mục *Tùy chỉnh Tiêu đề & Phụ đề* để nhập tiêu đề/phụ đề tùy biến (VI / EN).
  4. Nhấp **Lưu Banner**.
  5. Có thể nhấp nút **Khôi phục** để đưa banner về ảnh mặc định của hệ thống bất kỳ lúc nào.

---

### 2.8. Hệ Thống Phím Tắt Tiện Ích CMS
* **`Ctrl + K` (hoặc `/`)**: Mở thanh Command Palette tìm nhanh bất kỳ dữ liệu nào (Công trình, Bài viết, Thiết bị, Ứng viên).
* **`Ctrl + S`**: Lưu nhanh biểu mẫu (Form Quick-Save) khi đang tạo mới hoặc chỉnh sửa.
* **`F`**: Nhảy nhanh con trỏ vào ô Lọc bảng dữ liệu hiện tại.
* **`?`**: Mở Bảng hướng dẫn phím tắt.
* **`ESC`**: Đóng mọi cửa sổ popup / modal ngay lập tức.

---

### 2.9. Phân Hệ "Nhật Ký Hệ Thống & Quản Lý Dung Lượng" (`/cpanellogin/audit-logs`)
Dùng để giám sát an toàn thông tin và chủ động kiểm soát dung lượng database trên hosting:
* **Theo dõi lưu lượng & Dung lượng**: Xem tổng số bản ghi và ước tính dung lượng CSDL trực tiếp trên 3 thẻ KPI đầu trang.
* **Xuất CSV Lưu Trữ (Excel)**: Tải toàn bộ dữ liệu nhật ký về máy tính với bảng mã UTF-8 BOM trước khi thực hiện dọn dẹp.
* **Dọn dẹp linh hoạt (Prune Logs)**: Nhấp nút *Dọn Dẹp / Xóa Nhật Ký* để xóa các bản ghi cũ hơn 30 ngày, 60 ngày, 90 ngày hoặc xóa sạch toàn bộ.
* **Tự động hóa CLI / Cron Job**: Quản trị viên máy chủ có thể cấu hình cron định kỳ tự động dọn dẹp qua lệnh:
  ```bash
  php artisan audit:prune --days=90 --force
  ```

---

## 3. NGUYÊN TẮC TỐI ƯU HÌNH ẢNH & CHUẨN HÓA NỘI DUNG (SEO)

Để đảm bảo website luôn tải nhanh, sắc nét và đạt điểm cao trên Google:
1. **Định dạng ảnh khuyến nghị:** `.jpg` hoặc `.webp` cho ảnh chụp công trình, ảnh tin tức; `.png` cho logo và con dấu trong suốt.
2. **Kích thước chuẩn:**
   * Banner chính: `1920 x 800 px`
   * Ảnh công trình & Tin tức: `1200 x 800 px`
   * Ảnh đại diện lãnh đạo / Avatar: `600 x 600 px`
3. **Tiêu đề bài viết & Mô tả SEO:**
   * Tiêu đề bài viết ngắn gọn dưới 70 ký tự, chứa từ khóa chính liên quan đến Công ty 59 và công trình.
   * Đoạn tóm tắt (Meta Description) từ 120 - 155 ký tự, tóm tắt cô đọng giá trị của công trình hoặc hoạt động.

---

## 4. QUY TRÌNH SAO LƯU DỮ LIỆU & BẢO TRÌ ĐỊNH KỲ

* **Sao lưu Cơ sở dữ liệu định kỳ (Database Backup):**
  * Hàng tuần/tháng, Quản trị viên truy cập **cPanel Viettel IDC** -> **Backup Wizard** (hoặc **phpMyAdmin** -> **Export**) để tải về bản sao lưu database dạng `.sql`.
* **Sao lưu Tệp Media Upload:**
  * Tải thư mục `storage/app/public` hoặc `public/uploads` về máy tính lưu trữ an toàn.
* **Đổi Mật khẩu Quản trị:**
  * Định kỳ 90 ngày nên vào mục **Tài khoản cá nhân** trong CMS để cập nhật mật khẩu mới có độ bảo mật cao.
