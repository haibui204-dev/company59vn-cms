# Legacy to Target Database Mapping Matrix

## 1. Executive Migration Strategy

The legacy database (OpenCart 2.x/3.x hybrid schema) is treated strictly as **read-only source input**. Source records will be transformed, validated, normalized, and loaded into the MySQL 8.x target schema using idempotent ETL pipelines.

---

## 2. Table-by-Table Disposition Matrix

| Legacy Table | Disposition | Target Table(s) | Transformation Summary |
|---|---|---|---|
| `oc_congtrinhxaydung` | **SPLIT** | `projects`, `media` | Extracted core metrics (`investor`, `location`, `scale`), created unique slug, mapped image path to `media`. |
| `oc_congtrinhxaydung_description` | **TRANSFORM** | `project_translations` | Converted integer `language_id` (1=vi, 2=en) to ISO locale string (`vi`, `en`). |
| `oc_congtrinhxaydung_image` | **TRANSFORM** | `media`, `project_media` | Created media records for gallery files, mapped many-to-many relationship with order. |
| `oc_duandautu` | **SPLIT** | `investments`, `media` | Extracted capital, area, status; mapped image to `media`. |
| `oc_duandautu_description` | **TRANSFORM** | `investment_translations` | Converted integer language to ISO locale. |
| `oc_duandautu_image` | **TRANSFORM** | `media`, `investment_media` | Normalized investment gallery records. |
| `oc_category` | **SPLIT** | `project_categories`, `news_categories` | Split polymorphic OpenCart `category` table based on `module_type` column (`congtrinhxaydung` vs `news`). |
| `oc_category_description` | **SPLIT** | `project_category_translations`, `news_category_translations` | Mapped category localized names and SEO fields into respective target category translation tables. |
| `oc_news` | **SPLIT** | `news_articles`, `media` | Extracted `is_hot`, `published_at`, `view_count`; mapped image to `media`. |
| `oc_news_description` | **TRANSFORM** | `news_article_translations` | Normalized title, intro, description, SEO metadata into locale-based rows. |
| `oc_recruitment` | **TRANSFORM** | `job_positions` | Normalized salary, deadline, quantity, and work location. |
| `oc_recruitment_description` | **TRANSFORM** | `job_position_translations` | Normalized localized requirements, benefits, and job specs. |
| `oc_recruitment_form` | **MERGE** | `media` | Migrated downloadable application PDF templates into `media`. |
| `oc_formtuyendung` | **TRANSFORM** | `job_applications`, `media` | Migrated candidate CV files to private media disk (`disk='local'`), normalized applicant records. |
| `oc_contact` | **TRANSFORM** | `contact_enquiries` | Cleaned and validated contact form submissions, normalized status codes. |
| `oc_gioithieu` & `oc_gioithieu_description` | **TRANSFORM** | `company_profiles`, `company_profile_translations` | Normalized corporate about-us sections into coded profiles. |
| `oc_history_timeline` & `_description` | **TRANSFORM** | `history_milestones`, `history_milestone_translations` | Converted integer years into structured timeline entity with translations. |
| `oc_leadership` & `_description` | **TRANSFORM** | `leadership_members`, `leadership_member_translations` | Extracted military rank and executive bios into normalized leadership structure. |
| `oc_equipment` & `_description` | **TRANSFORM** | `equipments`, `equipment_translations` | Normalized fleet & machinery assets with quantity and operational status. |
| `oc_capacity_report` & `_description` | **TRANSFORM** | `capacity_reports`, `capacity_report_translations`, `media` | Normalized downloadable audit and financial capacity reports. |
| `oc_congtythanhvien` & `_description` | **TRANSFORM** | `subsidiaries`, `subsidiary_translations` | Normalized member units, branches, contact data, and key projects. |
| `oc_hero_slide` & `_description` | **TRANSFORM** | `hero_slides`, `hero_slide_translations`, `media` | Normalized homepage visual banner carousels. |
| `oc_video` & `_description` | **TRANSFORM** | `video_showcases`, `video_showcase_translations` | Normalized YouTube and local drone video embeds. |
| `oc_copyright` & `_description` | **MERGE** | `company_profiles`, `settings` | Merged legal corporate footer copy into structured corporate profile. |
| `oc_setting` | **TRANSFORM** | `settings`, `contact_locations` | Migrated global key-value configuration; extracted headquarters address into `contact_locations`. |
| `oc_user` | **TRANSFORM** | `users`, `roles`, `user_roles` | Upgraded role strings to enterprise RBAC relational tables. |
| `oc_url_alias_description` | **TRANSFORM** | `redirects`, entity `slug` fields | Extracted canonical slugs for entities and generated 301 legacy rewrite map. |
| `oc_lang` & `oc_lang_description` | **TRANSFORM** | `ui_translations` | Migrated interface translation dictionary. |
| `oc_language` | **ARCHIVE** | `locales` | Static ISO locale reference (`vi` = ID 1, `en` = ID 2). |
| `oc_module` | **IGNORE** | *None* | Abandoned OpenCart layout module config; not used in modern SSR. |

---

## 3. Detailed Column-Level Field Mapping Matrix

### 3.1 `projects` (from `oc_congtrinhxaydung` + `oc_congtrinhxaydung_description`)

| Target Table | Target Column | Source Table | Source Column | Transform / Casting Rule |
|---|---|---|---|---|
| `projects` | `id` | `oc_congtrinhxaydung` | `congtrinhxaydung_id` | Direct mapping (Preserve ID for referential integrity) |
| `projects` | `category_id` | `oc_congtrinhxaydung` | `category_id` | FK check against `project_categories(id)`. Fallback to default (1) if orphaned. |
| `projects` | `slug` | `oc_url_alias_description` | `keyword` | Look up `query = 'congtrinhxaydung_id={id}'`. If missing, slugify `name`. |
| `projects` | `featured_image_id` | `oc_congtrinhxaydung` | `image` | Find or create `media` record where `file_path = image`. |
| `projects` | `investor` | `oc_congtrinhxaydung` | `investor` | `TRIM(investor)` |
| `projects` | `location` | `oc_congtrinhxaydung` | `location` | `TRIM(location)` |
| `projects` | `scale` | `oc_congtrinhxaydung` | `scale` | `TRIM(scale)` |
| `projects` | `execution_time` | `oc_congtrinhxaydung` | `execution_time` | `TRIM(execution_time)` |
| `projects` | `role` | `oc_congtrinhxaydung` | `role` | `TRIM(role)` |
| `projects` | `is_featured` | `oc_congtrinhxaydung` | `noibat` | `CAST(noibat AS UNSIGNED) = 1` |
| `projects` | `is_active` | `oc_congtrinhxaydung` | `status` | `CAST(status AS UNSIGNED) = 1` |
| `projects` | `view_count` | `oc_congtrinhxaydung` | `viewed` | `COALESCE(viewed, 0)` |
| `projects` | `sort_order` | `oc_congtrinhxaydung` | `sort_order` | `COALESCE(sort_order, 0)` |
| `project_translations` | `project_id` | `oc_congtrinhxaydung_description`| `congtrinhxaydung_id` | FK to `projects(id)` |
| `project_translations` | `locale` | `oc_congtrinhxaydung_description`| `language_id` | `CASE language_id WHEN 1 THEN 'vi' WHEN 2 THEN 'en' END` |
| `project_translations` | `title` | `oc_congtrinhxaydung_description`| `name` | `TRIM(name)` |
| `project_translations` | `summary` | `oc_congtrinhxaydung_description`| `intro` | Cleaned HTML / Plain text |
| `project_translations` | `content` | `oc_congtrinhxaydung_description`| `description` | `HtmlSanitizerService::clean(description)` |

---

### 3.2 `news_articles` (from `oc_news` + `oc_news_description`)

| Target Table | Target Column | Source Table | Source Column | Transform / Casting Rule |
|---|---|---|---|---|
| `news_articles` | `id` | `oc_news` | `news_id` | Direct mapping (Preserve ID) |
| `news_articles` | `category_id` | `oc_news` | `category_id` | FK to `news_categories(id)` |
| `news_articles` | `slug` | `oc_url_alias_description` | `keyword` | Look up `query = 'news_id={id}'` |
| `news_articles` | `featured_image_id` | `oc_news` | `image` | Find or create `media` record |
| `news_articles` | `is_hot` | `oc_news` | `tinhot` | `CAST(tinhot AS UNSIGNED) = 1` |
| `news_articles` | `is_active` | `oc_news` | `status` | `CAST(status AS UNSIGNED) = 1` |
| `news_articles` | `view_count` | `oc_news` | `viewed` | `COALESCE(viewed, 0)` |
| `news_article_translations` | `news_article_id` | `oc_news_description` | `news_id` | FK to `news_articles(id)` |
| `news_article_translations` | `locale` | `oc_news_description` | `language_id` | `1 -> 'vi'`, `2 -> 'en'` |
| `news_article_translations` | `title` | `oc_news_description` | `name` | `TRIM(name)` |
| `news_article_translations` | `summary` | `oc_news_description` | `intro` | Cleaned HTML |
| `news_article_translations` | `content` | `oc_news_description` | `description` | `HtmlSanitizerService::clean(description)` |

---

### 3.3 `users` & RBAC (from `oc_user`)

| Target Table | Target Column | Source Table | Source Column | Transform / Casting Rule |
|---|---|---|---|---|
| `users` | `id` | `oc_user` | `user_id` | Direct mapping |
| `users` | `username` | `oc_user` | `username` | `LOWER(TRIM(username))` |
| `users` | `email` | `oc_user` | `email` | `LOWER(TRIM(email))`. Default `admin_{id}@company59.vn` if null. |
| `users` | `password` | `oc_user` | `password` | If Bcrypt format (`$2y$...`) keep as-is; if MD5, keep for transparent rehash. |
| `users` | `fullname` | `oc_user` | `fullname` | `TRIM(fullname)` |
| `users` | `is_active` | `oc_user` | `status` | `CAST(status AS UNSIGNED) = 1` |
| `user_roles` | `(user_id, role_id)` | `oc_user` | `role` | Map string `'superadmin'` -> `role_id = 1`, `'admin'` -> `role_id = 2`, `'editor'` -> `role_id = 3` |
