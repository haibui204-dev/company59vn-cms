# Data Cleansing & Validation Rules for Migration

## 1. Core Principles of Data Cleansing

1. **Non-Destructive Execution:** The legacy database is 100% read-only. No records in the source database are modified or deleted.
2. **Quality Over Quantity:** Corrupted, test, or placeholder rows are filtered into an exclusion quarantine log rather than polluting the production schema.
3. **Idempotency:** Migration scripts must be capable of running multiple times without generating duplicate entries or corrupting relational keys.

---

## 2. Specific Entity Cleansing Rules

### 2.1 Projects & Investments
- **Filter Out Test / Placeholder Records:**
  - Exclude rows where `name` matches `(?i)^(test|abc|demo|sample|asdf|123456)` or where `name` length is less than 3 characters.
  - Exclude rows where `status = 0` AND `created_at < DATE_SUB(NOW(), INTERVAL 2 YEAR)` (abandoned drafts).
- **Orphaned Category Handling:**
  - If `category_id` does not exist in `project_categories`, re-assign to the default fallback category (`ID = 1`, "Dân dụng & Quốc phòng") and log a warning.
- **Image URL Normalization:**
  - Strip legacy domain prefixes (e.g., `http://company59.vn/pictures/` or `../uploads/`) and standardize relative storage paths to `uploads/projects/{filename}`.
  - If image file is physically missing from disk, set `featured_image_id = NULL` and flag in migration report.

### 2.2 News & Articles
- **Empty Description Purging:**
  - Exclude articles that have no title in either Vietnamese (`language_id = 1`) or English (`language_id = 2`).
- **HTML Cleanup & Entity Decoding:**
  - Strip broken OpenCart editor comments (`<!-- [if gte mso...] -->`, `&nbsp;&nbsp;&nbsp;` spam).
  - Convert double HTML entities (`&amp;eacute;` -> `é`).
  - Strip all inline script tags, `<font>` tags, and hardcoded `style="width: ...px"` on images to ensure mobile responsiveness.

### 2.3 Job Postings & Applications
- **Dead Recruitment Cleanup:**
  - Preserve historical job postings with `status = 0` for analytics and applicant tracking reference.
- **Candidate CV File Quarantine:**
  - Verify every CV path in `formtuyendung.cv_file`.
  - Move physical CV files from public folders to `storage/app/private/cv/{uuid}.pdf`.
  - Strip executable extensions (`.exe`, `.php`, `.sh`) from uploaded files.
  - If applicant has invalid email syntax, flag as `quarantined_invalid_email`.

### 2.4 Contact Messages
- **Spam & Flooding Filter:**
  - Exclude messages containing known spam keywords (crypto, casino, SEO spam bots) or Russian/Cyrillic-only submissions where email domain is disposable.
  - Exclude duplicate submissions sent from the same IP within 60 seconds of each other.

### 2.5 User Accounts & Security
- **Legacy Admin Account Audit:**
  - Exclude test users (`test`, `<redacted>`, `demo`).
  - Ensure all active administrative users have a valid email format.
  - If password is an MD5 hash, flag for transparent rehash on first login.

---

## 3. Data Integrity & Validation Constraints

```
┌─────────────────────────────────────────────────────────────┐
│                    Validation Pipeline                      │
├─────────────────────────────────────────────────────────────┤
│ 1. Schema Validation (types, nullability, string lengths)   │
│ 2. Relational Validation (foreign keys, parent existences)  │
│ 3. Uniqueness Validation (slugs, emails, usernames)         │
│ 4. Asset Validation (physical file existence on disk)       │
│ 5. XSS Sanitization (clean HTML & safe iframes)             │
└─────────────────────────────────────────────────────────────┘
```

---

## 4. Slug Collision Resolution Algorithm

When migrating titles to SEO slugs:
```php
function generateUniqueSlug(string $title, string $table, ?int $ignoreId = null): string 
{
    $slug = Str::slug($title);
    $originalSlug = $slug;
    $count = 1;

    while (DB::table($table)->where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
        $slug = "{$originalSlug}-{$count}";
        $count++;
    }

    return $slug;
}
```
