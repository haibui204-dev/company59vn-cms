# Migration Scope Boundaries & Domain Isolation Policy

## 1. Domain Boundary Architecture

To prevent unintentional corruption or regressions during ETL migrations, migration commands must strictly respect domain boundaries:

```mermaid
graph TD
    subgraph ALLOWED_MIGRATION_SCOPE["Allowed Migration Scope (Content ETL)"]
        M1[Projects & Project Categories]
        M2[News & Press Releases]
        M3[Company Profile & History]
        M4[Subsidiary Member Units]
        M5[Leadership & Military Awards]
        M6[Job Vacancies]
        M7[Media & Staged Images]
        M8[SEO 301 Redirect Rules]
    end

    subgraph PROTECTED_APPLICATION_DOMAINS["Protected Application Domains (DO NOT TOUCH)"]
        P1[Global Navigation & Menus (oc_menu, oc_menu_description)]
        P2[User Accounts & Password Hashes (oc_user)]
        P3[Roles & Permissions (oc_user_group)]
        P4[Core Application Configuration (oc_setting)]
        P5[API Routing & Tokens]
        P6[Frontend Theme Assets & CSS]
    end
```

---

## 2. Mandatory Validation Rules

1. **Table Whitelisting**: Any migration command attempting to write to `oc_menu`, `oc_user`, or `oc_user_group` must be halted immediately unless explicit `--include-protected-domains` flag is supplied.
2. **Seed Independence**: Application seeders (e.g. `MenuSeeder`, `UserSeeder`) must run independently of ETL content pipelines.
3. **Automated Verification Gate**: Every migration execution must run `NavigationIntegrityTest` and `SecurityHardeningTest` before declaring completion.
