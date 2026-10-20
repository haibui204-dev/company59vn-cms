# Quy Chuẩn Giao Diện Lập Trình Ứng Dụng (Standardized API v1 Contract)
**Dự án:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Mục tiêu:** Chuẩn hóa toàn bộ hệ thống endpoint theo kiến trúc RESTful `/api/v1`, thiết lập phong cách phản hồi đồng nhất (Unified Envelope), tài liệu hóa tham số, phân trang, lọc, sắp xếp, đa ngôn ngữ, mã trạng thái HTTP và xử lý lỗi.

---

## 1. Cấu Trúc Khung Phản Hồi Chuẩn (Standard Response Envelopes)

Mọi endpoint thuộc namespace `/api/v1/*` đều bắt buộc tuân thủ cấu trúc JSON Envelope có thể dự đoán trước (Predictable Structure):

### 1.1. Khung Phản Hồi Thành Công (Success Envelope)
```json
{
  "success": true,
  "data": {},
  "meta": {
    "timestamp": "2026-08-14T13:45:00+07:00",
    "locale": "vi",
    "version": "v1.0"
  },
  "error": null
}
```

Đối với các endpoint danh sách có phân trang (Paginated List), trường `meta` sẽ chứa đối tượng `pagination`:
```json
{
  "success": true,
  "data": [],
  "meta": {
    "timestamp": "2026-08-14T13:45:00+07:00",
    "locale": "vi",
    "version": "v1.0",
    "pagination": {
      "current_page": 1,
      "per_page": 10,
      "total_items": 45,
      "total_pages": 5,
      "has_next": true,
      "has_prev": false
    }
  },
  "error": null
}
```

### 1.2. Khung Phản Hồi Lỗi (Error Envelope)
```json
{
  "success": false,
  "data": null,
  "meta": {
    "timestamp": "2026-08-14T13:45:00+07:00",
    "locale": "vi",
    "version": "v1.0"
  },
  "error": {
    "code": "VALIDATION_FAILED",
    "message": "Dữ liệu gửi lên không hợp lệ.",
    "details": {
      "email": ["Địa chỉ email không đúng định dạng."],
      "cv_file": ["Tệp đính kèm phải có định dạng pdf, doc hoặc docx."]
    }
  }
}
```

---

## 2. Tiêu Chuẩn Tham Số Toàn Cầu (Global Parameter Standards)

Mọi API đọc dữ liệu công khai hỗ trợ các Query Parameters sau:
- **`lang` / `locale`:** `vi` (mặc định, ID: 1) hoặc `en` (ID: 2).
- **`page`:** Số trang hiện tại (integer, mặc định: 1).
- **`limit` / `per_page`:** Số phần tử trên mỗi trang (integer, mặc định: 10, tối đa: 50).
- **`sort_by`:** Cột sắp xếp (`sort_order`, `created_at`, `viewed`, `deadline`).
- **`order`:** Hướng sắp xếp (`asc`, `desc`, mặc định: `asc` cho `sort_order`, `desc` cho `created_at`).

---

## 3. Bản Đặc Tả Chi Tiết API Public (`/api/v1/public/*`)

### 3.1. Trang Chủ & Dữ Liệu Tổng Quan (Homepage & Core Metrics)

#### `GET /api/v1/public/home`
- **Mục đích:** Cung cấp toàn bộ dữ liệu hiển thị trang chủ (Hero slides, 4 chỉ số thống kê, Video showcase, dự án trọng điểm, tin mới nhất, chứng chỉ ISO/ESG, danh sách công ty con).
- **Authentication:** Không (Public).
- **Query Parameters:** `lang` (`vi`|`en`).
- **HTTP Status Code:** `200 OK`.
- **Response Shape (`data`):**
  ```json
  {
    "slides": [
      {
        "id": 1,
        "background_image": "uploads/images/hero/hero_1.webp",
        "title": "CÔNG TRÌNH QUỐC PHÒNG & DÂN DỤNG",
        "description": "An toàn - Tiến độ - Chất lượng vững chắc",
        "badges": [
          {"icon": "fa-solid fa-shield-halved", "text": "Bộ Quốc Phòng"},
          {"icon": "fa-solid fa-medal", "text": "ISO 9001:2015"}
        ],
        "cta_primary": {"text": "Xem Dự Án", "link": "/cong-trinh-xay-dung.html"},
        "cta_secondary": {"text": "Hồ Sơ Năng Lực", "link": "/bao-cao-nang-luc.html"}
      }
    ],
    "counters": [
      {"key": "stat_1", "value": "450,000 m²", "title": "Tổng diện tích sàn đã thi công"},
      {"key": "stat_2", "value": "100%", "title": "Đúng & vượt tiến độ hợp đồng"},
      {"key": "stat_3", "value": "0 Sự Cố", "title": "An toàn lao động HSE tuyệt đối"},
      {"key": "stat_4", "value": "99.8%", "title": "Tuân thủ ngân sách phê duyệt"}
    ],
    "featured_projects": [],
    "featured_news": [],
    "videos": [],
    "subsidiaries": [],
    "capacity_reports": []
  }
  ```

---

### 3.2. Dự Án Xây Dựng (Construction Projects)

#### `GET /api/v1/public/projects`
- **Mục đích:** Danh sách công trình xây dựng có lọc danh mục và phân trang.
- **Authentication:** Không.
- **Query Parameters:**
  - `category_slug` (string, optional): Lọc theo slug (`dan-dung`, `ha-tang`, `quoc-phong`, `cong-nghiep`).
  - `category_id` (integer, optional): Lọc theo ID danh mục.
  - `page` (integer, default: 1).
  - `limit` (integer, default: 9).
- **HTTP Status Code:** `200 OK`.
- **Response Shape (`data`):**
  ```json
  [
    {
      "id": 1,
      "name": "Sở Chỉ Huy Quân Đội Vùng 1",
      "slug": "so-chi-huy-quan-doi-vung-1",
      "category": {"id": 1, "name": "Dân dụng & Sở chỉ huy", "slug": "dan-dung"},
      "image": "uploads/images/projects/2026/08/hq_building.webp",
      "scale": "22,000 m²",
      "location": "Hà Nội",
      "investor": "Bộ Quốc Phòng",
      "execution_time": "24 Tháng",
      "role": "Tổng thầu thi công xây lắp",
      "intro": "Công trình chỉ huy quân sự cấp chiến lược..."
    }
  ]
  ```

#### `GET /api/v1/public/projects/{id_or_slug}`
- **Mục đích:** Chi tiết công trình, bộ sưu tập ảnh và các dự án liên quan.
- **Authentication:** Không.
- **Error Codes:** `404 Not Found` (`PROJECT_NOT_FOUND`).
- **Response Shape (`data`):**
  ```json
  {
    "id": 1,
    "name": "Sở Chỉ Huy Quân Đội Vùng 1",
    "meta_title": "Sở Chỉ Huy Quân Đội Vùng 1 | CÔNG TY 59",
    "meta_description": "Chi tiết dự án thi công xây dựng...",
    "image": "uploads/images/projects/2026/08/hq_building.webp",
    "scale": "22,000 m²",
    "location": "Hà Nội",
    "investor": "Bộ Quốc Phòng",
    "execution_time": "24 Tháng",
    "role": "Tổng thầu thi công xây lắp",
    "description_html": "<p>Nội dung chi tiết dự án...</p>",
    "gallery": [
      {"id": 101, "image": "uploads/images/gallery/p1_1.webp", "caption": "Mặt bằng tổng thể"}
    ],
    "related_projects": []
  }
  ```

---

### 3.3. Dự Án Đầu Tư (Investment Projects)

#### `GET /api/v1/public/investments`
- **Mục đích:** Danh sách các dự án đầu tư phát triển quỹ đất, KCN, hạ tầng.
- **Authentication:** Không.
- **HTTP Status Code:** `200 OK`.

#### `GET /api/v1/public/investments/{id}`
- **Mục đích:** Chi tiết dự án đầu tư kèm thông số tài chính.
- **Response Shape (`data`):**
  ```json
  {
    "id": 2,
    "name": "Khu Đô Thị & Nhà Ở Chuyên Gia Quân Đội",
    "total_capital": "1,200 Tỷ VNĐ",
    "location": "Bắc Ninh",
    "land_area": "15.5 Hécta",
    "project_status": "Đang triển khai",
    "image": "uploads/images/investments/inv_1.webp",
    "description_html": "<p>Chi tiết quy hoạch...</p>"
  }
  ```

---

### 3.4. Tin Tức & Truyền Thông (News & Articles)

#### `GET /api/v1/public/news`
- **Query Parameters:** `category_slug`, `tinhot` (`1`|`0`), `page`, `limit`.
- **HTTP Status Code:** `200 OK`.

#### `GET /api/v1/public/news/{id_or_slug}`
- **Error Codes:** `404 Not Found` (`NEWS_NOT_FOUND`).
- **Response Shape (`data`):**
  ```json
  {
    "id": 5,
    "title": "Lễ Khởi Công Dự Án Trọng Điểm Năm 2026",
    "category": {"id": 2, "name": "Hoạt động công ty", "slug": "hoat-dong"},
    "image": "uploads/images/news/event_1.webp",
    "published_at": "2026-08-10T08:30:00+07:00",
    "viewed": 142,
    "intro": "Sáng ngày 10/08/2026, Công ty 59 long trọng tổ chức...",
    "content_html": "<p>Nội dung bài viết đầy đủ...</p>",
    "related_news": []
  }
  ```

---

### 3.5. Tuyển Dụng & Nộp Hồ Sơ Trực Tuyến (Careers & Applications)

#### `GET /api/v1/public/careers`
- **Mục đích:** Danh sách vị trí tuyển dụng đang mở (`status = 1`, `deadline >= today`).
- **HTTP Status Code:** `200 OK`.
- **Response Shape (`data`):**
  ```json
  [
    {
      "id": 3,
      "title": "Kỹ Sư Chỉ Huy Trưởng Công Trường",
      "department": "Khối Thi Công Xây Lắp",
      "work_location": "Hà Nội / Miền Bắc",
      "quantity": 3,
      "salary_range": "25 - 35 Triệu VNĐ",
      "deadline": "2026-09-30",
      "requirements": "- Tốt nghiệp Đại học Xây dựng...\n- 5 năm kinh nghiệm...",
      "benefits": "- Lương thưởng theo tiến độ...\n- Đóng BHXH theo quy định BQP...",
      "description": "Chịu trách nhiệm điều hành toàn diện công trường..."
    }
  ]
  ```

#### `POST /api/v1/public/careers/apply`
- **Mục đích:** Tiếp nhận hồ sơ ứng tuyển kèm tệp CV upload trực tiếp từ ứng viên.
- **Authentication:** Không.
- **Rate Limit:** 5 requests / phút / IP.
- **Request Format:** `multipart/form-data`.
- **Request Fields:**
  - `recruitment_id` (integer, required): ID tin tuyển dụng hợp lệ (`exists:oc_recruitment,recruitment_id`).
  - `fullname` (string, required, max: 150): Họ và tên ứng viên.
  - `email` (string, required, email, max: 100): Email liên hệ.
  - `phone` (string, required, max: 20): Số điện thoại.
  - `note` (string, optional, max: 1000): Lời giới thiệu / thư ứng tuyển.
  - `cv_file` (file, required, mimes: `pdf,doc,docx`, max: `10240KB` = 10MB).
- **HTTP Status Code:** `201 Created` (Thành công), `422 Unprocessable Content` (Lỗi validation).
- **Response (Success):**
  ```json
  {
    "success": true,
    "data": {
      "application_id": 42,
      "message": "Hồ sơ ứng tuyển của bạn đã được tiếp nhận thành công. Ban Nhân sự sẽ liên hệ trong thời gian sớm nhất."
    },
    "meta": {},
    "error": null
  }
  ```

---

### 3.6. Liên Hệ Trực Tuyến (Contact Messages)

#### `POST /api/v1/public/contact`
- **Mục đích:** Gửi thông tin liên hệ và yêu cầu tư vấn từ khách hàng / đối tác.
- **Authentication:** Không.
- **Rate Limit:** 5 requests / phút / IP.
- **Request Format:** `application/json` hoặc `application/x-www-form-urlencoded`.
- **Request Fields:**
  - `fullname` (string, required, min: 2, max: 150).
  - `email` (string, required, email, max: 100).
  - `phone` (string, optional, max: 20).
  - `subject` (string, optional, max: 255).
  - `message` (string, required, min: 5, max: 3000).
- **HTTP Status Code:** `201 Created`, `422 Unprocessable Content`.
- **Response (Success):**
  ```json
  {
    "success": true,
    "data": {
      "contact_id": 89,
      "message": "Cảm ơn quý khách đã gửi thông tin. Chúng tôi sẽ phản hồi trong thời gian sớm nhất."
    },
    "meta": {},
    "error": null
  }
  ```

---

### 3.7. Tìm Kiếm Toàn Trang (Sitewide Search)

#### `GET /api/v1/public/search`
- **Mục đích:** Tìm kiếm đa thực thể (Dự án, Tin tức, Đầu tư, Đơn vị thành viên).
- **Query Parameters:**
  - `q` (string, required, min: 2, max: 100): Từ khóa tìm kiếm.
  - `lang` (`vi`|`en`).
  - `type` (`all`|`projects`|`news`|`investments`, default: `all`).
- **HTTP Status Code:** `200 OK`.
- **Response Shape (`data`):**
  ```json
  {
    "query": "Sở chỉ huy",
    "total_results": 4,
    "results": {
      "projects": [
        {"id": 1, "name": "Sở Chỉ Huy Quân Đội Vùng 1", "type": "project", "url": "/cong-trinh/1"}
      ],
      "news": [],
      "investments": []
    }
  }
  ```

---

## 4. Bản Đặc Tả API Quản Trị CMS (`/api/v1/admin/*`)

### 4.1. Xác Thực & Phiên Quản Trị (Admin Authentication)

#### `POST /api/v1/admin/auth/login`
- **Rate Limit:** 5 lần / phút / IP.
- **Request Fields:** `username` (string, required), `password` (string, required), `remember` (boolean, optional).
- **Response:** Trả về phiên Session Cookie an toàn (`HttpOnly`, `SameSite=Lax`, `Secure`) và thông tin User Profile (`user_id`, `username`, `fullname`, `role`).

#### `POST /api/v1/admin/auth/logout`
- **Response:** Hủy phiên làm việc và invalidate CSRF token.

---

### 4.2. Quản Lý Tải Lên Đa Phương Tiện (Secure Media Vault)

#### `POST /api/v1/admin/media/upload-image`
- **Authentication:** Yêu cầu đăng nhập quản trị (`role` in `superadmin,admin,editor`).
- **Request Format:** `multipart/form-data`.
- **Request Fields:**
  - `image` (file, required, mimes: `jpeg,png,jpg,gif,webp`, max: 10MB) — **Chặn hoàn toàn SVG**.
  - `module` (string, optional, alpha_dash, default: `general`).
- **Response:**
  ```json
  {
    "success": true,
    "data": {
      "path": "uploads/images/projects/2026/08/abc123xyz.webp",
      "url": "https://company59.vn/uploads/images/projects/2026/08/abc123xyz.webp",
      "format": "webp",
      "size_kb": 142.5
    },
    "meta": {},
    "error": null
  }
  ```

#### `GET /api/v1/admin/applications/download-cv/{id}`
- **Authentication:** Yêu cầu đăng nhập (`role` in `superadmin,admin`).
- **Chức năng:** Stream an toàn tệp CV được lưu trong `storage/app/private/cv/`, ghi nhật ký Audit Log (`Admin User X tải CV của Ứng viên Y`).

---

## 5. Bảng Tổng Hợp Mã Trạng Thái HTTP (HTTP Status Codes Standard)

| HTTP Code | Ý Nghĩa Kỹ Thuật | Trường Hợp Sử Dụng Cụ Thể |
| :--- | :--- | :--- |
| **`200 OK`** | Thành công | GET dữ liệu, PUT/PATCH cập nhật bản ghi thành công. |
| **`201 Created`** | Tạo mới thành công | POST nộp đơn ứng tuyển, gửi liên hệ, tạo dự án mới. |
| **`204 No Content`**| Xóa thành công | DELETE bản ghi không cần trả về payload thân body. |
| **`400 Bad Request`**| Yêu cầu không hợp lệ | Header sai định dạng, thiếu tham số bắt buộc. |
| **`401 Unauthorized`**| Chưa xác thực | Chưa đăng nhập vào CMS hoặc phiên làm việc đã hết hạn. |
| **`403 Forbidden`** | Không đủ quyền | User quyền `editor` cố tình truy cập module User của `superadmin`. |
| **`404 Not Found`** | Không tìm thấy | ID dự án, tin tức hoặc đường dẫn SEO không tồn tại. |
| **`419 CSRF Token Mismatch`** | Token hết hạn | Form submit thiếu hoặc sai mã token CSRF. |
| **`422 Unprocessable Content`** | Lỗi Validation | Dữ liệu gửi lên sai quy cách (Email sai, thiếu trường required). |
| **`429 Too Many Requests`** | Vượt giới hạn tần suất | Gửi quá 5 request login/apply trong vòng 1 phút. |
| **`500 Internal Server Error`** | Lỗi nội bộ máy chủ | Lỗi ngoại lệ chưa được bắt (Unhandled Exception). |
