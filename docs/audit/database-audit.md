# Comprehensive Database Architecture & Data Integrity Audit Report

**Project:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Database Engines:** SQLite 3 (Development/LAN Test) & MySQL 5.7+ / MariaDB 10.x (Target Production)  
**Audit Date:** August 18, 2026  
**Auditor:** Lead Database Architect & Data Migration Specialist  
**Schema Definition:** 32 Migration Files, 18 Seeders, 39 Eloquent Models  

---

## 1. Database Schema Topology & Dual-Layer Architecture

The database architecture is designed with a **Dual-Layer Coexistence Model**:
1. **Primary Operational Schema (`oc_*` tables):** Maintains direct compatibility with the existing OpenCart data structure (e.g. `oc_congtrinhxaydung`, `oc_congtrinhxaydung_description`, `oc_news`, `oc_news_description`, `oc_user`, `oc_category`, `oc_url_alias_description`).
2. **Target Modernized Schema (`target_*` tables):** Standardized, normalized schema with explicit foreign keys, cascade rules, and locale codes (`news_articles`, `news_article_translations`, `projects`, `project_translations`, `media`, `redirects`, `awards`).

```mermaid
erDiagram
    CATEGORY ||--o{ CATEGORY_DESCRIPTION : "has translations"
    PROJECT ||--o{ PROJECT_DESCRIPTION : "has translations"
    PROJECT ||--o{ PROJECT_IMAGE : "has gallery images"
    PROJECT }o--|| CATEGORY : "belongs to"
    NEWS ||--o{ NEWS_DESCRIPTION : "has translations"
    NEWS }o--|| CATEGORY : "belongs to"
    INVESTMENT ||--o{ INVESTMENT_DESCRIPTION : "has translations"
    INVESTMENT ||--o{ INVESTMENT_IMAGE : "has gallery images"
    LEADERSHIP ||--o{ LEADERSHIP_DESCRIPTION : "has translations"
    SUBSIDIARY ||--o{ SUBSIDIARY_DESCRIPTION : "has translations"
    EQUIPMENT ||--o{ EQUIPMENT_DESCRIPTION : "has translations"
    HISTORY ||--o{ HISTORY_DESCRIPTION : "has translations"
    RECRUITMENT ||--o{ RECRUITMENT_DESCRIPTION : "has translations"
    AWARD ||--o{ AWARD_TRANSLATION : "has translations"
```

---

## 2. Table Inventory & Relationship Matrix

| Table Name | Primary Key | Description / Translation Table | Composite Key Handling | Foreign Key Status |
| :--- | :--- | :--- | :--- | :--- |
| `oc_congtrinhxaydung` | `congtrinhxaydung_id` | `oc_congtrinhxaydung_description` (`id`, `language_id`) | Explicit `where()->update()` / `create()` | Indexed by `category_id`, `status` |
| `oc_congtrinhxaydung_image`| `congtrinhxaydung_image_id`| N/A | Direct PK | Cascaded via `ProjectService` & `BulkActionService` |
| `oc_news` | `news_id` | `oc_news_description` (`news_id`, `language_id`) | Explicit `where()->update()` / `create()` | Indexed by `category_id`, `status`, `tinhot` |
| `oc_duandautu` | `duandautu_id` | `oc_duandautu_description` (`duandautu_id`, `language_id`) | Explicit `where()->update()` / `create()` | Indexed by `status`, `sort_order` |
| `oc_category` | `category_id` | `oc_category_description` (`category_id`, `language_id`) | Explicit `where()->update()` / `create()` | Indexed by `module_type`, `status` |
| `oc_leadership` | `leadership_id` | `oc_leadership_description` (`leadership_id`, `language_id`)| Explicit `where()->update()` / `create()` | Indexed by `status`, `sort_order` |
| `oc_congtythanhvien` | `congtythanhvien_id` | `oc_congtythanhvien_description` (`id`, `language_id`) | Explicit `where()->update()` / `create()` | Indexed by `region`, `status` |
| `oc_equipment` | `equipment_id` | `oc_equipment_description` (`equipment_id`, `language_id`) | Explicit `where()->update()` / `create()` | Indexed by `category`, `status` |
| `oc_history_timeline` | `id` | `oc_history_timeline_description` (`timeline_id`, `language_id`)| Explicit `where()->update()` / `create()` | Indexed by `year`, `status` |
| `oc_recruitment` | `recruitment_id` | `oc_recruitment_description` (`recruitment_id`, `language_id`)| Explicit `where()->update()` / `create()` | Indexed by `status`, `deadline` |
| `oc_awards` / `awards` | `id` | `award_translations` (`award_id`, `locale`) | Unique index `(award_id, locale)` | Foreign Key `ON DELETE CASCADE` |
| `oc_url_alias_description`| `url_alias_id`| N/A | Unique `link_than_thien` | Indexed for fast SEO slug resolution |
| `redirects` | `id` | N/A | Unique `source_path` | Indexed for instant 301 middleware matching |

---

## 3. Discovered Database Findings & Technical Analysis

### DB-01: Composite Key Update Pattern in Legacy Description Tables
- **Severity:** Medium (Secured)
- **Area:** Database / ORM Integrity
- **Evidence:** Legacy OpenCart tables (such as `oc_news_description` and `oc_congtrinhxaydung_description`) do not have an auto-incrementing single `id` column; their logical key is `(news_id, language_id)`.
- **Root Cause:** OpenCart 1.5 schema convention.
- **Audited Solution:** All controllers and services (`NewsService`, `ProjectService`, `CategoryController`, `HistoryController`, etc.) avoid calling `$model->updateOrCreate()` or `$model->save()` without primary key bindings. Instead, they use explicit composite query updates:
  ```php
  if (NewsDescription::where('news_id', $id)->where('language_id', 1)->exists()) {
      NewsDescription::where('news_id', $id)->where('language_id', 1)->update($viData);
  } else {
      NewsDescription::create(array_merge(['news_id' => $id, 'language_id' => 1], $viData));
  }
  ```
- **Verification:** Tested in `Tests\Feature\AdminCmsCompositeKeyTest` (passes).

### DB-02: SQLite vs MySQL Dialect Differences (Type Affinity & Schema Constraints)
- **Severity:** Low
- **Area:** Database Portability
- **Evidence:** In SQLite, `INTEGER PRIMARY KEY AUTOINCREMENT` handles auto-incrementing, whereas MySQL uses `BIGINT UNSIGNED AUTO_INCREMENT`. SQLite also treats table prefixes in raw SQL without strict namespace isolation.
- **Root Cause:** Local development environment uses SQLite file while production cPanel uses MySQL.
- **Audit Verification:** All migrations in `database/migrations/` use Laravel's Schema Blueprint (`$table->id()`, `$table->string()`, `$table->timestamps()`) which abstracts underlying SQL dialect differences across both SQLite and MySQL.
- **Recommendation:** Run a staging smoke test against MySQL before final production deployment.
- **Risk of Changing:** Low.
- **Dependencies:** `config/database.php`, `.env`.

### DB-03: Orphaned Data Prevention on Deletion
- **Severity:** Low (Secured)
- **Area:** Data Integrity
- **Evidence:** When a project, news article, or recruitment posting is deleted, all related descriptions, gallery records, and uploaded files are deleted in a single atomic database transaction via `BulkActionService` and controller `destroy()` methods.
- **Verification:** Tested in `Tests\Feature\AdminBulkActionsTest` (5 passed).
