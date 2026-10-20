# Company 59 Content Migration Operator Runbook

## 1. Overview & Architecture
This runbook provides step-by-step instructions for operators executing the migration of content and media from `https://company59.vn/` into the new Company 59 CMS.

```mermaid
flowchart LR
    A[01_discover_inventory.py] --> B[02_download_media.py]
    B --> C[03_normalize_content.py]
    C --> D[04_dry_run_analysis.py]
    D --> E{User Approval Gate}
    E -->|Approved| F[05_import_to_cms.php]
    E -->|Rejected| G[Revise Staging / Re-run]
    F --> H[Browser QA & Verification]
```

---

## 2. Pipeline Execution Steps

### Step 1: Discover Source Website Inventory
Discovers all pages, categories, languages, media references, and legacy query string routes.
```bash
python scripts/migration/company59/01_discover_inventory.py
```
- **Output**: `storage/migration/company59/raw/inventory.json`
- **Report**: `docs/migration/company59/source-inventory.md`

### Step 2: Download & Audit Media Assets
Downloads all images and files, calculates SHA-256 checksums, and detects duplicates or broken links.
```bash
python scripts/migration/company59/02_download_media.py
```
- **Output**: `storage/migration/company59/raw-media/`
- **Report**: `docs/migration/company59/media-report.md`

### Step 3: Semantic Content Normalization
Transforms raw HTML into normalized, domain-specific JSON models.
```bash
python scripts/migration/company59/03_normalize_content.py
```
- **Output**: `storage/migration/company59/normalized/*.json`
- **Report**: `docs/migration/company59/content-mapping.md`

### Step 4: Run Dry-Run Pre-Import Validation
Validates entity schemas, foreign keys, unique slug constraints, and redirect rules.
```bash
python scripts/migration/company59/04_dry_run_analysis.py
```
- **Output**: `docs/migration/company59/dry-run-report.md`

---

## 3. Production Import (Requires Explicit Approval)

Once the dry-run report is approved:
```bash
C:\xampp\php\php.exe artisan migration:company59-import
```

---

## 4. Verification & Post-Import QA
Verify that imported records and 301 redirects are working:
```bash
C:\xampp\php\php.exe artisan test
```
Navigate to:
- `http://127.0.0.1:8000/cong-trinh`
- `http://127.0.0.1:8000/du-an-dau-tu`
- `http://127.0.0.1:8000/tin-tuc`
- `http://127.0.0.1:8000/ban-lanh-dao`
- `http://127.0.0.1:8000/cpanellogin`

---

## 5. Emergency Rollback Procedure
If any unexpected issues occur, execute the rollback script documented in [`docs/migration/company59/rollback-plan.md`](file:///d:/Web%2059/docs/migration/company59/rollback-plan.md).
