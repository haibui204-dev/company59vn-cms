# Ma Trận Phân Loại & Mã Lỗi API (Comprehensive API Error Matrix)
**Dự án:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Mục tiêu:** Định nghĩa toàn bộ danh mục mã lỗi chuẩn hóa (Error Codes), ánh xạ mã trạng thái HTTP, bằng chứng mã nguồn, nguyên nhân gốc rễ và giải pháp khắc phục triệt để.

---

## 1. Bảng Tổng Hợp Mã Lỗi Chuẩn Hóa (Standard Error Codes Catalog)

| Mã Lỗi Hệ Thống | HTTP Code | Danh Mục | Thông Điệp Mặc Định |
| :--- | :--- | :--- | :--- |
| **`UNAUTHENTICATED`** | 401 | Auth | "Vui lòng đăng nhập để thực hiện thao tác này." |
| **`PERMISSION_DENIED`** | 403 | Auth | "Bạn không có quyền hạn truy cập tài nguyên này." |
| **`CSRF_TOKEN_INVALID`** | 419 | Security | "Phiên làm việc đã hết hạn hoặc mã bảo mật không hợp lệ." |
| **`RESOURCE_NOT_FOUND`** | 404 | Routing | "Không tìm thấy tài nguyên yêu cầu." |
| **`VALIDATION_FAILED`** | 422 | Validation | "Dữ liệu gửi lên không vượt qua kiểm tra tính hợp lệ." |
| **`RATE_LIMIT_EXCEEDED`** | 429 | Security | "Bạn đã thực hiện quá nhiều yêu cầu. Vui lòng thử lại sau ít phút." |
| **`FILE_TYPE_PROHIBITED`** | 422 | Upload | "Định dạng tệp không được phép tải lên hệ thống." |
| **`FILE_SIZE_EXCEEDED`** | 422 | Upload | "Dung lượng tệp vượt quá giới hạn tối đa cho phép." |
| **`DATABASE_WRITE_FAILED`** | 500 | Database | "Lỗi xử lý cơ sở dữ liệu khi lưu bản ghi." |
| **`CACHE_SYNC_ERROR`** | 500 | Cache | "Không thể đồng bộ hóa bộ nhớ đệm hệ thống." |

---

## 2. Chi Tiết Từng Lỗi Kỹ Thuật Tuyến Đường (Endpoint Forensic Inventory)

### ERR-01: Lỗi Mất Dữ Liệu Hồ Sơ Ứng Tuyển Khi Gửi Online (`/tuyen-dung/nop-ho-so`)
- **Severity:** Critical
- **Area:** Backend / API
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `POST /tuyen-dung/nop-ho-so` (hoặc `/api/v1/public/careers/apply`)
- **Standard Error Code:** `DATABASE_WRITE_FAILED` / `FIELD_MAPPING_ERROR`
- **HTTP Status Code:** `201` (Trả về thành công nhưng ghi sai dữ liệu)
- **Evidence:**
  - `app/Http/Controllers/CareerController.php` (dòng 39-47):
    ```php
    Formtuyendung::create([
        'recruitment_id' => $request->input('recruitment_id'),
        'fullname' => $request->input('fullname'),
        'email' => $request->input('email'),
        'phone' => $request->input('phone'),
        'cover_letter' => $request->input('cover_letter'),
        'file_cv' => $cvPath,
        'status' => 0,
    ]);
    ```
  - `app/Models/Formtuyendung.php` (dòng 14):
    ```php
    protected $fillable = ['recruitment_id', 'fullname', 'phone', 'email', 'position', 'cv_file', 'note', 'status'];
    ```
  - Migration `2026_08_07_000020_create_oc_recruitment_tables.php` (dòng 59-60).
- **Root Cause:** Tên tham số truyền vào phương thức `create` (`file_cv`, `cover_letter`) không trùng khớp với danh sách `$fillable` (`cv_file`, `note`) của Model và tên cột trong cơ sở dữ liệu. Eloquent âm thầm loại bỏ các trường không nằm trong `$fillable` khi thực hiện câu lệnh chèn (Silent Drop).
- **Impact:** Hồ sơ ứng tuyển được lưu vào database với `cv_file = NULL` và `note = NULL`. Quản trị viên trong CMS không thể xem hoặc tải tệp CV của ứng viên.
- **Recommended Fix:** Sửa tên trường khi gọi `Formtuyendung::create()`:
  ```php
  Formtuyendung::create([
      'recruitment_id' => $request->input('recruitment_id'),
      'fullname' => $request->input('fullname'),
      'email' => $request->input('email'),
      'phone' => $request->input('phone'),
      'note' => $request->input('cover_letter'),
      'cv_file' => $cvPath,
      'status' => 0,
  ]);
  ```
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** `CareerController.php`, `Formtuyendung.php`.

---

### ERR-02: Lỗi SQL Crash 500 Khi Cập Nhật Bản Ghi Đa Ngôn Ngữ Trên MySQL (`cpanellogin/*`)
- **Severity:** Critical
- **Area:** Backend / CMS
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `PUT /cpanellogin/projects/{id}`, `PUT /cpanellogin/news/{id}`, `PUT /cpanellogin/investments/{id}`...
- **Standard Error Code:** `DATABASE_SCHEMA_ERROR`
- **HTTP Status Code:** `500 Internal Server Error`
- **Evidence:**
  - Thực nghiệm Query Log:
    ```sql
    update "oc_congtrinhxaydung_description" set "name" = ?, "updated_at" = ? where "id" is null
    ```
  - 16 Model `*Description` thiếu khai báo khóa chính đơn lẻ.
- **Root Cause:** Framework Eloquent mặc định coi mọi bảng đều có một cột tự tăng tên là `id`. Các bảng `oc_*_description` sử dụng cặp khóa chính `(entity_id, language_id)`. Khi gọi `updateOrCreate()` hoặc `$model->save()`, Eloquent phát sinh câu lệnh SQL `WHERE id IS NULL`.
- **Impact:**
  - Trên **SQLite (Local)**: Cập nhật nhầm toàn bộ các dòng trong bảng.
  - Trên **MySQL (cPanel Production)**: Ném ngoại lệ `Column not found: 1054 Unknown column 'id' in 'where clause'`, gây crash 500 toàn bộ chức năng sửa bài viết/công trình trong CMS.
- **Recommended Fix:** Sử dụng câu lệnh cập nhật tường minh không qua instance `save()`:
  ```php
  $exists = CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 1)->exists();
  if ($exists) {
      CongtrinhxaydungDescription::where('congtrinhxaydung_id', $id)->where('language_id', 1)->update([...]);
  } else {
      CongtrinhxaydungDescription::create(array_merge(['congtrinhxaydung_id' => $id, 'language_id' => 1], [...]));
  }
  ```
- **Risk of Changing It:** Trung bình. Cần rà soát 18 Admin Controllers.
- **Dependencies:** 18 Controller trong `app/Http/Controllers/Admin/`.

---

### ERR-03: Bỏ Quên Middleware Xác Thực CSRF Cho Toàn Bộ Ứng Dụng (`/*`)
- **Severity:** Critical
- **Area:** Security / API
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** Toàn bộ request `POST`, `PUT`, `DELETE` trên mọi route.
- **Standard Error Code:** `CSRF_TOKEN_INVALID` (Hiện đang không được kiểm tra)
- **HTTP Status Code:** `200 OK` (Bị bypass hoàn toàn)
- **Evidence:** `app/Http/Kernel.php` (dòng 17-25) thiếu class `VerifyCsrfToken::class` trong nhóm `web`.
- **Root Cause:** Khi tùy biến danh sách middleware `web`, lập trình viên đã xóa bỏ class xác thực CSRF mặc định.
- **Impact:** Toàn bộ hệ thống mở toang trước các cuộc tấn công Cross-Site Request Forgery.
- **Recommended Fix:** Đăng ký lại `\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class` vào nhóm `web` trong `app/Http/Kernel.php`.
- **Risk of Changing It:** Cần đảm bảo các form và AJAX gửi kèm token hợp lệ.
- **Dependencies:** `app/Http/Kernel.php`, `public/js/image-uploader.js`.

---

### ERR-04: Lỗi 404 Endpoint Tìm Kiếm Header Popover (`/search.html`)
- **Severity:** High
- **Area:** Frontend / API
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `GET /search.html?q=...`
- **Standard Error Code:** `RESOURCE_NOT_FOUND`
- **HTTP Status Code:** `404 Not Found`
- **Evidence:**
  - `header.blade.php` (dòng 69) gọi `<form action="{{ url('search.html') }}" ...>`
  - `routes/web.php` (dòng 53) đăng ký `Route::get('/tim-kiem', [SearchController::class, 'index'])->name('search');`
  - Bảng `oc_url_alias_description` hiện có 0 bản ghi.
- **Root Cause:** Action của form header trỏ cứng vào file tĩnh `search.html` thay vì gọi route chuẩn `/tim-kiem` của Laravel.
- **Impact:** Người dùng tìm kiếm trên máy tính để bàn nhận trang lỗi 404.
- **Recommended Fix:** Sửa action thành `action="{{ route('search') }}"`.
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** `header.blade.php`, `routes/web.php`.

---

### ERR-05: Form Liên Hệ Tại Chân Trang Chủ Bị Chặn Client & Không Có Input Name
- **Severity:** High
- **Area:** Frontend / API
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `GET /contact.html` (Bị intercept phía client)
- **Standard Error Code:** `CLIENT_SIDE_INTERCEPT`
- **HTTP Status Code:** `None` (Request không được gửi đi)
- **Evidence:** `resources/views/frontend/home.blade.php` (dòng 523-535) có `onsubmit="event.preventDefault(); alert(...)"` và thiếu thuộc tính `name`.
- **Root Cause:** Form giao diện còn là bản mẫu giả lập (mockup) chưa được nối với API backend.
- **Impact:** Mọi dữ liệu liên hệ từ khách hàng tại trang chủ bị tiêu hủy cục bộ tại trình duyệt.
- **Recommended Fix:** Chuyển đổi form thành `POST` chuẩn nối tới `route('contact.submit')` với đầy đủ input name và `@csrf`.
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** `resources/views/frontend/home.blade.php`.

---

### ERR-06: Bỏ Qua Phân Quyền Vai Trò (Broken RBAC) Trong CMS (`/cpanellogin/users/{id}`)
- **Severity:** High
- **Area:** Security / CMS
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `POST /cpanellogin/users`, `DELETE /cpanellogin/users/{id}`
- **Standard Error Code:** `PERMISSION_DENIED` (Hiện đang không kiểm tra)
- **HTTP Status Code:** `200 OK` (Bị bypass phân quyền)
- **Evidence:** `app/Http/Controllers/Admin/UserController.php` không kiểm tra `$user->role`.
- **Root Cause:** Hệ thống lưu cột `role` nhưng không cài đặt logic Authorization (Policy/Gate).
- **Impact:** Người dùng quyền `editor` có thể tạo hoặc xóa tài khoản `superadmin`.
- **Recommended Fix:** Thêm kiểm tra quyền `abort_if(auth()->user()->role !== 'superadmin', 403);`.
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** `UserController.php`, `routes/admin.php`.

---

### ERR-07: Rủi Ro Stored XSS Qua Endpoint Upload Tệp SVG (`/cpanellogin/upload-image`)
- **Severity:** High
- **Area:** Security / API
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `POST /cpanellogin/upload-image`
- **Standard Error Code:** `FILE_TYPE_PROHIBITED`
- **HTTP Status Code:** `200 OK` (Cho phép tải SVG chứa script)
- **Evidence:** `ImageUploadController.php` (dòng 14) chứa `mimes:...,svg`.
- **Root Cause:** Chấp nhận tệp SVG mà không có bộ lọc khử khuẩn XML/JavaScript.
- **Impact:** Kẻ tấn công có thể tải lên tệp SVG chứa mã độc XSS thực thi trên domain website.
- **Recommended Fix:** Loại bỏ `svg` khỏi danh sách mime cho phép tải lên hình ảnh chung.
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** `ImageUploadController.php`.

---

### ERR-08: Lỗi Cache Invalidation Trong Cấu Hình Hệ Thống (`Setting`)
- **Severity:** Critical
- **Area:** Backend / Cache
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `POST /cpanellogin/settings`
- **Standard Error Code:** `CACHE_SYNC_ERROR`
- **HTTP Status Code:** `200 OK` (Nhưng dữ liệu hiển thị bị cũ)
- **Evidence:** `app/Models/Setting.php` (dòng 25-33) không gọi `Cache::forget("setting_{$key}")`.
- **Root Cause:** Không có bước xóa cache khi ghi đè bản ghi cài đặt.
- **Impact:** Mọi thay đổi cấu hình hotline, địa chỉ, logo trong CMS bị treo dữ liệu cũ trong 3600 giây.
- **Recommended Fix:** Bổ sung `Cache::forget("setting_{$key}")` trong `Setting::setKey()`.
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** `app/Models/Setting.php`, `SettingController.php`.

---

### ERR-09: Lỗi Sập Trang 500 Khi Truy Xuất Description Null Trên Frontend
- **Severity:** Critical
- **Area:** Frontend / Blade Templates
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `GET /about`, `GET /gioi-thieu.html?lang=en`, `GET /ban-lanh-dao.html?lang=en`
- **Standard Error Code:** `UNHANDLED_SERVER_EXCEPTION`
- **HTTP Status Code:** `500 Internal Server Error`
- **Evidence:** `gioi-thieu.blade.php` (dòng 3, 9) gọi `$about->description($langId)->name` mà không có toán tử null-safe.
- **Root Cause:** Thiếu dữ liệu ngôn ngữ tiếng Anh (`language_id = 2`) dẫn đến kết quả trả về là `null`.
- **Impact:** Website bị sập khi người dùng chuyển sang tiếng Anh trên các trang Giới thiệu.
- **Recommended Fix:** Sử dụng toán tử null-safe: `$about?->description($langId)?->name ?? '...'`.
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** Các view template trong `resources/views/frontend/about/`.

---

### ERR-10: Thiếu Cơ Chế Giới Hạn Tần Suất Trên Các Biểu Mẫu Công Khai
- **Severity:** High
- **Area:** Security / DoS
- **Verification Status:** **PROVEN**
- **HTTP Method & URL:** `POST /tuyen-dung/nop-ho-so`, `POST /lien-he`
- **Standard Error Code:** `RATE_LIMIT_EXCEEDED` (Hiện đang không kiểm tra)
- **HTTP Status Code:** `200 OK` (Bị spam flood liên tục)
- **Evidence:** `routes/web.php` không gắn middleware `throttle` cho 2 route POST này.
- **Root Cause:** Chỉ có route đăng nhập admin được khai báo rate limiter trong `RouteServiceProvider.php`.
- **Impact:** Nguy cơ tràn bộ nhớ và sập máy chủ do bot spam liên tục gửi request.
- **Recommended Fix:** Áp dụng `middleware('throttle:5,1')` (5 request/phút theo IP).
- **Risk of Changing It:** Rất thấp.
- **Dependencies:** `routes/web.php`, `RouteServiceProvider.php`.
