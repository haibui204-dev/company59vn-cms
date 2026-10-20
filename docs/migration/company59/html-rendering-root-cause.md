# Root Cause Forensic Analysis: HTML Rendering & Legacy Markup Defect

- **Investigation Date**: 2026-08-14
- **Investigated By**: Senior Data Migration Architect & Security Engineer
- **Status**: ROOT CAUSE CONFIRMED

---

## 1. Executive Summary & Defect Symptoms

Public CMS pages (e.g. Member Subsidiaries, Projects, About, News, Careers) exhibited two major defects:
1. **Visible Literal HTML Tags**: Visitors saw raw HTML tags (e.g., `<div class="content-member"> <div class="member-box"> ...`) rendered directly on screen as plain text.
2. **Corrupted Legacy Inline Styles & Media References**: Stored content contained legacy layout containers (`scrollB`, `member-pic`, `block-content`), broken inline styles (`line-height: 20.7999992370605px;`), and external image links referencing `https://company59.vn/...`.

---

## 2. End-to-End Content Pipeline Trace

We traced a representative record (`oc_congtythanhvien_description` for Xí nghiệp 159) through the entire lifecycle:

```
[1. Source Website]
   Raw OpenCart HTML with template-specific nested wrappers (<div class="content-member">...)
         ↓
[2. Staging / Extraction]
   Extracted full container innerHTML without unwrapping layout wrappers
         ↓
[3. Database Storage]
   Saved raw HTML containing legacy wrappers and external company59.vn image URLs
         ↓
[4. Frontend Blade Views]
   Views wrapped output in `{!! nl2br(e($subDesc->description)) !!}`
         ↓
[5. Browser Output]
   `e(...)` escaped `<` into `&lt;` and `>` into `&gt;`, causing the browser to render literal tags as text!
```

---

## 3. Detailed Root Causes

### Cause 1: Double-Escaping in Frontend Views (`e(...)` inside `{!! !!}`)
- In `resources/views/frontend/subsidiaries/chi-tiet.blade.php`, `projects/chi-tiet.blade.php`, `news/chi-tiet.blade.php`, `careers.blade.php`, and `about/gioi-thieu.blade.php`, rich-text content was printed using `{!! nl2br(e($description)) !!}`.
- Because `e(...)` runs `htmlspecialchars()`, all HTML tags were converted to HTML entities (`&lt;div&gt;...`), which the browser then displays as visible text rather than parsed DOM elements.

### Cause 2: Legacy Layout Wrapper Pollution
- Scraped HTML from OpenCart included theme layout containers:
  - `.content-member`, `.member-box`, `.block-content`, `.scrollB`, `.member-pic`
- These layout wrappers duplicated the page layout inside the editorial body.

### Cause 3: Presentation Inline Styles & Arbitrary Pixel Values
- Stored content contained inline styles such as:
  - `style="font-size:13px; line-height:20.7999992370605px; font-family: arial, helvetica, sans-serif;"`
- These corrupted modern typography and broke responsive styling.

### Cause 4: External Media URL Dependencies
- Stored HTML retained direct image references pointing to `https://company59.vn/pictures/...` instead of resolving to the new local media library `/uploads/migration_company59/...`.

---

## 4. Comprehensive Remediation Strategy

1. **Normalization Service (`Company59LegacyHtmlNormalizer.php`)**:
   - Decode double-encoded entities safely.
   - Strip all presentation-only inline styles and typography corruptions.
   - Unwrap legacy layout containers (`content-member`, `member-box`, `scrollB`, `member-pic`, `block-content`).
   - Rewrite legacy URLs to new canonical routes.
   - Rewrite all `company59.vn` image URLs to local media library paths (`/uploads/migration_company59/...`).
   - Clean empty tags, repeated `<br>` tags, and redundant whitespace.
   - Sanitize HTML server-side with safe semantic tags only.
2. **Reprocessing Command (`company59:normalize`)**:
   - Support `--dry-run`, `--all`, `--module`, and `--rollback`.
   - Re-normalize all database records across `congtythanhvien_description`, `gioithieu_description`, `congtrinhxaydung_description`, `duandautu_description`, `news_description`, `recruitment_description`, `history_timeline_description`.
3. **Frontend Rendering Fix**:
   - Replace `{!! nl2br(e($content)) !!}` with `{!! \App\Services\HtmlSanitizerService::clean($content) !!}` on rich-text editorial fields.
   - Ensure plain-text fields continue using escaped `{{ ... }}`.
