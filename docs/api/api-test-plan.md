# Kế Hoạch & Kịch Bản Kiểm Thử Tự Động API (API Test Plan & Test Suites)
**Dự án:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Mục tiêu:** Thiết lập khung kiểm thử tự động (Automated Testing Framework) sử dụng PHPUnit / Laravel HTTP Tests để kiểm tra toàn bộ endpoint công khai, API quản trị CMS, quy tắc bảo mật và tính toàn vẹn dữ liệu.

---

## 1. Cấu Trúc Khung Kiểm Thử Đề Xuất (Test Suite Architecture)

```
company59-cms/
└── tests/
    ├── TestCase.php
    ├── CreatesApplication.php
    ├── Unit/
    │   ├── LanguageServiceTest.php
    │   ├── SettingCacheTest.php
    │   └── ModelRelationTest.php
    └── Feature/
        ├── Auth/
        │   ├── AdminLoginTest.php
        │   ├── RoleAuthorizationTest.php
        │   └── CsrfProtectionTest.php
        ├── PublicApi/
        │   ├── HomepageApiTest.php
        │   ├── ProjectApiTest.php
        │   ├── NewsApiTest.php
        │   ├── CareerApplicationTest.php
        │   ├── ContactSubmissionTest.php
        │   └── SitewideSearchTest.php
        └── AdminCms/
            ├── CompositeKeyUpdateTest.php
            ├── MediaUploadTest.php
            ├── SettingUpdateTest.php
            └── MenuCascadeDeleteTest.php
```

---

## 2. Chi Tiết Các Bộ Kịch Bản Kiểm Thử (Test Suites Breakdown)

### Bộ Kiểm Thử 1: Bảo Mật Xác Thực & Phân Quyền (Security & Access Control)

#### TC-AUTH-01: Kiểm Tra Bảo Vệ Token CSRF Trên Mọi Route POST/PUT/DELETE
- **Target Route:** `POST /cpanellogin/settings`, `POST /tuyen-dung/nop-ho-so`, `POST /lien-he`
- **Mục tiêu:** Xác minh hệ thống từ chối yêu cầu khi thiếu hoặc sai token CSRF.
- **Input / Request:**
  - Method: `POST`
  - Headers: Không gửi `X-CSRF-TOKEN` hoặc gửi token rỗng.
- **Kỳ vọng:**
  - HTTP Status: `419 CSRF Token Mismatch` hoặc `403 Forbidden`.
  - Không có bất kỳ thay đổi nào được ghi vào cơ sở dữ liệu.

#### TC-AUTH-02: Kiểm Tra Phân Quyền Quản Trị Viên (RBAC Enforcement)
- **Target Route:** `POST /cpanellogin/users`, `DELETE /cpanellogin/users/{id}`
- **Mục tiêu:** Đảm bảo tài khoản có vai trò `editor` hoặc `admin` không thể tạo hoặc xóa tài khoản `superadmin`.
- **Kịch bản:**
  1. Đăng nhập với tài khoản `role = editor`.
  2. Gửi request `DELETE /cpanellogin/users/1` (ID của Superadmin).
- **Kỳ vọng:**
  - HTTP Status: `403 Forbidden`.
  - Dữ liệu tài khoản Superadmin được bảo toàn nguyên vẹn.

#### TC-AUTH-03: Kiểm Tra Giới Hạn Tần Suất (Rate Limiting) Biểu Mẫu Công Khai
- **Target Route:** `POST /tuyen-dung/nop-ho-so`, `POST /lien-he`, `POST /cpanellogin/login`
- **Mục tiêu:** Xác minh hệ thống chặn yêu cầu khi gửi quá 5 lần trong 1 phút từ cùng một IP.
- **Kịch bản:**
  - Gửi liên tiếp 6 request trong vòng 10 giây từ cùng một IP client.
- **Kỳ vọng:**
  - Request 1 đến 5: `200 OK` hoặc `201 Created` / `422 Unprocessable Content`.
  - Request thứ 6: `429 Too Many Requests`.

---

### Bộ Kiểm Thử 2: Nộp Hồ Sơ Ứng Tuyển & Tải Tệp An Toàn (Career Applications)

#### TC-CAREER-01: Gửi Hồ Sơ Hợp Lệ & Lưu Đường Dẫn Tệp CV Đúng Quy Cách
- **Target Route:** `POST /tuyen-dung/nop-ho-so` (hoặc `/api/v1/public/careers/apply`)
- **Mục tiêu:** Xác minh tệp CV và trường ghi chú được lưu đúng vào cơ sở dữ liệu (sửa lỗi `file_cv` vs `cv_file`).
- **Input:**
  - `recruitment_id`: `1` (Hợp lệ)
  - `fullname`: `"Nguyễn Văn A"`
  - `email`: `"nguyenvana@gmail.com"`
  - `phone`: `"0988123456"`
  - `cover_letter`: `"Thư ứng tuyển vị trí Chỉ huy trưởng công trường..."`
  - `cv_file`: `UploadedFile::fake()->create('cv_nguyenvana.pdf', 500, 'application/pdf')`
- **Kỳ vọng:**
  - HTTP Status: `201 Created` (hoặc redirect `302` kèm thông báo thành công).
  - Bản ghi mới trong bảng `oc_formtuyendung`:
    - `cv_file` **KHÔNG ĐƯỢC NULL** (chứa đường dẫn hợp lệ).
    - `note` **KHÔNG ĐƯỢC NULL** (chứa nội dung `cover_letter`).
  - Tệp vật lý được lưu trữ an toàn trong `storage/app/private/cv/`.

#### TC-CAREER-02: Chặn Tải Lên Định Dạng Tệp Nguy Hiểm
- **Target Route:** `POST /tuyen-dung/nop-ho-so`
- **Input:** `cv_file`: `UploadedFile::fake()->create('malicious.php', 100, 'application/x-php')`
- **Kỳ vọng:**
  - HTTP Status: `422 Unprocessable Content`.
  - Lỗi trả về: `"Tệp đính kèm phải có định dạng pdf, doc hoặc docx."`.
  - Tệp độc hại không được lưu lên ổ đĩa.

---

### Bộ Kiểm Thử 3: Biểu Mẫu Liên Hệ (Contact Submissions)

#### TC-CONTACT-01: Gửi Biểu Mẫu Liên Hệ Từ Trang Chủ & Trang Liên Hệ
- **Target Route:** `POST /lien-he` (hoặc `/api/v1/public/contact`)
- **Input:**
  - `fullname`: `"Trần Văn B"`
  - `email`: `"tranvanb@company.com"`
  - `phone`: `"0909595959"`
  - `subject`: `"Tư vấn thi công nhà xưởng KCN"`
  - `message`: `"Chúng tôi cần tư vấn thi công 30,000m2 sàn tại Bắc Ninh..."`
- **Kỳ vọng:**
  - HTTP Status: `201 Created` (hoặc redirect `302`).
  - Bản ghi được tạo trong bảng `oc_contact` với đầy đủ IP client và `status = 0`.

---

### Bộ Kiểm Thử 4: Kiểm Thử Cập Nhật Dữ Liệu CMS & Khóa Phức Hợp (Composite Key CRUD)

#### TC-CMS-01: Cập Nhật Bản Ghi Mô Tả Đa Ngôn Ngữ Không Bị Lỗi `WHERE id IS NULL`
- **Target Route:** `PUT /cpanellogin/projects/{id}`, `PUT /cpanellogin/news/{id}`
- **Mục tiêu:** Xác minh câu lệnh SQL phát sinh không chứa `WHERE id IS NULL` và dữ liệu cả tiếng Việt lẫn tiếng Anh được cập nhật chính xác.
- **Input:**
  - `vi_name`: `"Dự Án Sở Chỉ Huy Cập Nhật 2026"`
  - `en_name`: `"Military HQ Project Updated 2026"`
  - `category_id`: `1`
- **Kỳ vọng:**
  - HTTP Status: `200 OK` hoặc `302 Redirect`.
  - Bảng `oc_congtrinhxaydung_description` có 2 dòng tương ứng (`language_id = 1` và `language_id = 2`) đều được cập nhật tên mới.
  - Không có ngoại lệ SQL trên MySQL.

#### TC-CMS-02: Cập Nhật Cấu Hình Hệ Thống Và Tự Động Xóa Cache
- **Target Route:** `POST /cpanellogin/settings`
- **Input:** `config_hotline`: `"0988 59 59 59"`
- **Kỳ vọng:**
  - `Setting::getByKey('config_hotline')` trả về ngay lập tức giá trị mới `"0988 59 59 59"` mà không cần chờ hết hạn 3600 giây cache.

---

### Bộ Kiểm Thử 5: Đọc Dữ Liệu Công Khai, Đa Ngôn Ngữ & Null-Safety

#### TC-PUBLIC-01: Chuyển Đổi Ngôn Ngữ Sang Tiếng Anh Khi Thiếu Bản Dịch Không Bị Sập Trang
- **Target Route:** `GET /about?lang=en`, `GET /gioi-thieu.html?lang=en`, `GET /ban-lanh-dao.html?lang=en`
- **Điều kiện:** Bản ghi trong DB chỉ có `language_id = 1` (tiếng Việt), chưa có `language_id = 2`.
- **Kỳ vọng:**
  - HTTP Status: `200 OK` (Tuyệt đối không bị 500 `Attempt to read property on null`).
  - Fallback an toàn hiển thị tiêu đề mặc định hoặc bản dịch tiếng Việt.

#### TC-PUBLIC-02: Lọc Tin Tức Nổi Bật & Dự Án Tương Tự Không Lộ Bài Viết Ẩn
- **Target Route:** `GET /tin-tuc.html`, `GET /cong-trinh-xay-dung.html`
- **Điều kiện:** Có bài viết với `status = 0` (ẩn/nháp) và `tinhot = 1`.
- **Kỳ vọng:** Bài viết ẩn không xuất hiện trong danh sách hiển thị ngoài trang chủ hoặc trang tin tức.

#### TC-PUBLIC-03: Tìm Kiếm Nhanh Header Popover Không Bị Lỗi 404
- **Target Route:** `GET /tim-kiem?q=BQP`
- **Kỳ vọng:**
  - HTTP Status: `200 OK`.
  - Trả về danh sách kết quả chứa từ khóa tìm kiếm.

---

## 3. Tiêu Chí Nghiệm Thu (Acceptance Criteria)

1. **100% Test Cases Thành Công (Pass Rate: 100%):** Toàn bộ các bài test trong Feature & Unit Test Suite chạy xanh hoàn toàn.
2. **Không Còn Lỗi 500 Unhandled:** Không còn bất kỳ trường hợp nào gây crash 500 trên cả môi trường SQLite (Local) và MySQL (Production Target).
3. **Hiệu Năng Truy Vấn:** Số lượng câu truy vấn SQL trên mỗi lượt tải trang chủ giảm xuống **dưới 10 queries** (nhờ eager loading và warm-up dictionary cache).
4. **An Toàn Bảo Mật:** Toàn bộ lỗ hổng bảo mật được xếp hạng Critical và High được vá triệt để trước khi triển khai lên hosting sản xuất.
