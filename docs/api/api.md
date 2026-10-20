# Company 59 RESTful API Specification (v1)

## Base URL
```
/api/v1
```

## Global Headers
| Header | Description |
|---|---|
| `Accept` | `application/json` |
| `Content-Type` | `application/json` (or `multipart/form-data` for file uploads) |
| `X-Request-ID` | Correlation UUID (automatically generated if omitted) |

---

## 1. System & Configuration Endpoints

### 1.1 Health Check
- **Endpoint:** `GET /api/v1/health`
- **Auth:** Public
- **Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "status": "healthy",
    "service": "Company 59 CMS API",
    "env": "production"
  },
  "meta": {
    "timestamp": "2026-08-14T07:00:00+00:00",
    "version": "v1.0"
  },
  "error": null
}
```

### 1.2 Public Configuration
- **Endpoint:** `GET /api/v1/config`
- **Auth:** Public
- **Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "hotline": "(024) 3845 5959",
    "fax": "(024) 3845 5960",
    "email": "info@company59.vn",
    "address": "Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội",
    "facebook": "https://facebook.com/company59vn",
    "youtube": "https://youtube.com/@company59vn",
    "linkedin": "https://linkedin.com/company/company59"
  },
  "meta": { "timestamp": "...", "version": "v1.0" },
  "error": null
}
```

---

## 2. Construction Projects

### 2.1 List Projects
- **Endpoint:** `GET /api/v1/projects`
- **Auth:** Public
- **Query Parameters:**
  - `category` (string, optional): Filter by category slug (e.g. `dan-dung`, `cong-nghiep`).
  - `per_page` (int, default: 9): Number of items per page.
  - `page` (int, default: 1): Page number.
- **Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "category_id": 2,
      "category_name": "Công trình Dân dụng",
      "name": "Trụ sở Làm việc Tổng cục Hậu cần",
      "slug": "cong-trinh-1",
      "image": "https://company59.vn/uploads/projects/project1.jpg",
      "intro": "Dự án thi công xây dựng công trình sở chỉ huy hiện đại...",
      "location": "Hà Nội",
      "scale": "25,000 m²",
      "featured": true,
      "viewed": 1420
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 9,
    "total": 42
  },
  "error": null
}
```

### 2.2 Project Detail
- **Endpoint:** `GET /api/v1/projects/{id}`
- **Auth:** Public
- **Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "project": {
      "id": 1,
      "name": "Trụ sở Làm việc Tổng cục Hậu cần",
      "gallery": [
        { "id": 10, "image": "https://company59.vn/uploads/projects/g1.jpg", "caption": "Mặt tiền" }
      ],
      "seo": {
        "meta_title": "Trụ sở Làm việc Tổng cục Hậu cần | Công ty 59",
        "meta_description": "Chi tiết dự án thi công..."
      }
    },
    "related_projects": [ ... ]
  }
}
```

---

## 3. News & Articles

### 3.1 List News
- **Endpoint:** `GET /api/v1/news`
- **Auth:** Public
- **Query Parameters:** `category`, `per_page`, `page`

### 3.2 News Detail
- **Endpoint:** `GET /api/v1/news/{id}`
- **Auth:** Public

---

## 4. Careers & Inquiries

### 4.1 List Active Job Postings
- **Endpoint:** `GET /api/v1/careers`
- **Auth:** Public

### 4.2 Submit Candidate Application
- **Endpoint:** `POST /api/v1/careers/apply`
- **Content-Type:** `multipart/form-data`
- **Rate Limit:** 10 requests per minute per IP
- **Payload:**
  - `recruitment_id` (int, required)
  - `fullname` (string, required)
  - `email` (string, required, valid email)
  - `phone` (string, required)
  - `cover_letter` (string, optional)
  - `cv_file` (file: pdf, doc, docx, max 10MB, required)
- **Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "application_id": 15,
    "status": "RECEIVED"
  },
  "meta": {
    "message": "Hồ sơ ứng tuyển của bạn đã được tiếp nhận an toàn và chuyển tới Ban Nhân sự."
  },
  "error": null
}
```

### 4.3 Submit Contact Message
- **Endpoint:** `POST /api/v1/contact`
- **Content-Type:** `application/json`
- **Rate Limit:** 10 requests per minute per IP
- **Payload:**
  - `fullname` (string, required)
  - `email` (string, required)
  - `phone` (string, optional)
  - `subject` (string, optional)
  - `message` (string, required, min: 5)
- **Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "id": 28,
    "fullname": "Nguyễn Văn A",
    "email": "nguyenvana@gmail.com",
    "status": 0
  },
  "meta": {
    "message": "Cảm ơn bạn đã gửi liên hệ!"
  },
  "error": null
}
```

---

## 5. Standard Error Codes
| Code | HTTP Status | Meaning |
|---|---|---|
| `VALIDATION_FAILED` | 422 | Request parameters failed validation rules. Details in `error.details`. |
| `UNAUTHENTICATED` | 401 | Missing or invalid session/token. |
| `PERMISSION_DENIED` | 403 | User role lacks permission for the action. |
| `RESOURCE_NOT_FOUND` | 404 | Target entity does not exist or is inactive. |
| `RATE_LIMIT_EXCEEDED` | 429 | IP exceeded 10 requests/min throttle threshold. |
| `INTERNAL_SERVER_ERROR` | 500 | Uncaught server exception (stack trace omitted in production). |
