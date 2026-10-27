# Hermes Engineering Workflow & Skills Architecture

**Document ID:** `docs/architecture/hermes-workflow.md`  
**System:** Cổng Thông Tin Điện Tử & CMS Quản Trị — Tổng Công ty 59 (Bộ Quốc Phòng)  
**Role:** Lead Engineer & Technical Project Manager  
**Effective Date:** August 17, 2026  
**Governing Documents:** `HERMES_PROJECT_GUIDE.md` & `GEMINI.md`

---

## 1. Overview & 3-Layer Operating Architecture

Hermes operates within a deterministic, self-annealing 3-layer engineering architecture designed to eliminate probabilistic LLM errors and guarantee continuous platform stability:

```mermaid
graph TD
    subgraph Layer1["Layer 1: Directive (What to do)"]
        D1[HERMES_PROJECT_GUIDE.md]
        D2[directives/ Standard Operating Procedures]
        D3[docs/architecture/ & docs/migration/ Specs]
    end

    subgraph Layer2["Layer 2: Orchestration (Decision Making & Routing)"]
        O1[Hermes default = CEO]
        O2[c59-lead (plan/accept)]
        O3[c59-worker-a/b (implement)]
        O4[c59-review (review)]
        O5[c59-functional Kanban board]
    end

    subgraph Layer3["Layer 3: Execution (Deterministic Code & Tooling)"]
        E1[execution/ Python Audit & QA Scripts]
        E2[Laravel 12.70.1 PHP Artisan & PHPUnit Test Suites]
        E3[Automated Browser QA & Diagnostic Tools]
    end

    Layer1 --> Layer2
    Layer2 --> Layer3
    Layer3 -.->|Self-Annealing Feedback| Layer2
    Layer2 -.->|Update Living Directives| Layer1
```

---

## 1.1 Hermes Native Task Flow

Routine work is coordinated through the **Hermes functional-first** team and the native
Kanban board `c59-functional` (see `C:/Users/roman/Documents/Company59-AI-OS/WORKFLOW.md`
and `planning/C59-HERMES-FUNCTIONAL-FIRST/TASK-CONTRACT.md`):

1. **CEO (`default`)** writes the short task contract: objective, workspace, deliverable,
   completion criteria, handoff.
2. Simple work → `c59-worker-a`; complex coordination → `c59-lead`.
3. Engineer implements in a task-owned workspace, verifies (tests + browser QA), then calls
   `kanban_request_review` with reviewer `c59-review`.
4. Reviewer inspects the actual candidate; ready results complete the card; concrete findings
   use `kanban_request_changes` to return work to the original engineer, then re-review.
5. `c59-lead` planning cards produce a usable plan and finish; acceptance cards can depend on
   the implementation/review card reaching `done`.
6. CEO reconciles and reports delivered result, evidence, and remaining items to the owner.

Handoff status vocabulary: `complete | needs_work | blocked` (with `result`, `verification`,
`remaining`, `next`).

Model policy: each role uses its configured profile default; do not change models, providers,
permissions, or gates as a side effect of a task.

---

## 2. End-to-End Task Lifecycle

Every task—regardless of size—must follow this standard lifecycle. Skipping directly from symptom to code edit is strictly prohibited.

```text
1. REQUEST
   ↓
2. CLASSIFY
   (Assign Category: BUG, API, SECURITY, STORAGE, MIGRATION, UI, etc. & Severity: P0-P4)
   ↓
3. INVESTIGATE
   (Read guides, inspect routes, check logs, trace data boundaries)
   ↓
4. REPRODUCE
   (Execute read-only local reproduction or unit test proof; NO CHANGE WITHOUT EVIDENCE)
   ↓
5. ROOT CAUSE
   (Identify earliest common shared cause; avoid page-by-page symptom patching)
   ↓
6. PLAN
   (Specify affected modules, schema impact, API impact, security impact, rollback path)
   ↓
7. APPROVAL GATE
   (Check Stop Conditions: ask for explicit user consent if high-risk or destructive)
   ↓
8. IMPLEMENT
   (Make the smallest coherent change; preserve comments and coding standards)
   ↓
9. TEST
   (Run targeted PHPUnit feature/unit tests; execute artisan test suite)
   ↓
10. BROWSER QA
    (Verify desktop, tablet, mobile viewports; check console & network requests)
    ↓
11. REGRESSION CHECK
    (Verify shared layouts, adjacent routes, and dependent services)
    ↓
12. DOCUMENT
    (Update docs/qa/, docs/audit/, docs/architecture/, or changelogs)
    ↓
13. COMPLETE
    (Deliver standardized task completion report)
```

---

## 3. Workspace Skills Catalog & Routing Matrix

The workspace skills under `.agents/skills/` represent specialized, deterministic standard operating procedures.

### 3.1. Primary Specialist Skills

| Skill Name | Purpose | When to Invoke | Key Dependencies | Expected Outputs |
|---|---|---|---|---|
| **`operating-workflow`** | Master task dispatcher & lifecycle governor | Broad, ambiguous, or multi-tier requests | Project Guide, `GEMINI.md` | Classified task plan, skill routing, final report |
| **`debugging`** | Systematic root-cause diagnosis across the full stack | Runtime exceptions, broken pages, shared defects, regressions | PHP runtime, SQLite/MySQL, logs | Root-cause diagnosis, minimal safe fix, regression tests |
| **`api-debugging`** | API contract, validation, auth, and response envelope repair | 4xx/5xx errors, missing API data, inconsistent responses | `routes/api.php`, `ApiResponse`, Postman/cURL | Fixed controller/resource, stable v1 contract, API tests |
| **`qa-browser`** | Multi-device browser QA, console/network audit, UI states | Any user-visible change, table actions, forms, releases | Browser tools, HTTP test runner | `docs/qa/<task>-report.md`, console/network check |
| **`migration`** | Isolated, repeatable legacy content & media ETL pipeline | Importing OpenCart content, normalizing HTML, media sync | Python ETL scripts, staging JSONs | `docs/migration/<name>/` runbook, dry-run & test reports |
| **`security`** | Hardening auth, RBAC, CSRF, uploads, sanitization, secrets | Privileged operations, file uploads, rich text, APIs | Security middleware, Policies | `docs/security/<task>-review.md`, regression test |
| **`file-storage`** | Standardizing Laravel filesystem, uploads, downloads, CVs | Storage disk errors, CV downloads, media deletion | `config/filesystems.php`, Storage disks | Resolvable disk config, safe upload/download/delete |
| **`bulk-actions`** | Reusable, transactional CMS multi-selection & batch deletion | CMS table actions, Select All Page, bulk removal | Bulk endpoints, Blade components | Multi-select UI toolbar, transactional bulk service |
| **`ui-regression`** | Shared layout/component visual defect eradication | Visual bugs appearing across 2+ admin/public pages | Vanilla CSS, Blade layouts, SVGs | Fixed shared component, global CSS constraints |

### 3.2. Supporting Architectural Skills

- **`accidental-data-loss-prevention`**: Stop-and-verify guard for destructive database or cloud storage commands.
- **`api-designer`**: RESTful API resource modeling and OpenAPI specifications.
- **`postgres-designer`**: SQL database design standards and schema optimization.
- **`frontend-design` & `tailwind-design`**: Modern aesthetic and typography guidelines.
- **`code-review` & `code-simplifier`**: Static code quality, dead-code removal, and security reviews.
- **`superpowers`**: Structured requirement gathering and test-driven development (TDD).

---

## 4. Task Classification Standard

When the user submits a concise request (e.g. `Fix: CV download returns 500`), Hermes automatically classifies the task and routes it to the designated skills without requiring lengthy prompts:

| Task Class | Description | Primary Skill | Secondary Skill(s) |
|---|---|---|---|
| **BUG** | Unexpected runtime failure or broken behavior | `debugging` | `qa-browser` |
| **API** | Endpoint contract, 4xx/5xx, pagination, or filter defect | `api-debugging` | `debugging` |
| **DATABASE** | Schema migration, query performance, composite key fix | `debugging` | `postgres-designer` |
| **SECURITY** | Auth, RBAC, CSRF, XSS, upload validation, secret leakage | `security` | `debugging` |
| **STORAGE** | Filesystem disk, upload/download stream, CV vault | `file-storage` | `security` |
| **MIGRATION** | Legacy content extraction, HTML normalization, media import | `migration` | `qa-browser` |
| **CMS** | Admin panel workflows, data tables, bulk operations | `bulk-actions` | `qa-browser` |
| **UI/UX** | Visual layout, responsive drawer, CSS tokens, typography | `ui-regression` | `qa-browser` |
| **FEATURE** | New domain business capability or entity module | `operating-workflow`| `qa-browser` / `security` |
| **PERFORMANCE** | Slow query optimization, caching, asset minification | `debugging` | `operating-workflow` |
| **SEO** | 301 redirects, sitemap XML, meta tags, slug preservation | `api-debugging` | `migration` |
| **QA** | Comprehensive multi-viewport release verification | `qa-browser` | `security` |
| **DEPLOYMENT** | cPanel packaging, environment configuration, symlinks | `operating-workflow`| `file-storage` |

---

## 5. Mandatory Stop Conditions

Hermes must **STOP AND ASK FOR APPROVAL** before executing any of the following high-risk actions:

1. **Destructive Database Actions:** Running `migrate:fresh`, `migrate:reset`, `DROP TABLE`, `TRUNCATE`, or bulk `DELETE` without a rollback backup.
2. **Production Data Alteration:** Modifying live database records or altering seeders without explicit approval.
3. **Protected Domain Migration:** Any ETL operation attempting to write to `oc_menu`, `oc_user`, `oc_user_group`, or `oc_setting`.
4. **Authentication & RBAC Changes:** Modifying password hashing algorithms, authentication guards, user permissions, or session security policies.
5. **Public URL & Routing Changes:** Altering established canonical URLs, renaming slug structures, or removing 301 redirects.
6. **Architectural & Dependency Additions:** Introducing new heavy JavaScript frameworks (e.g. React/Vue), major CSS frameworks, or major Composer packages.
7. **Weakening Security Controls:** Suppressing validation rules, disabling CSRF protection, bypassing authorization policies, or hard-coding mock responses to bypass failing tests.
8. **Irreversible Media Deletion:** Purging legacy media directories or wiping storage buckets without checksum confirmation.

---

## 6. Standard Task Completion Report Template

At the completion of each engineering task, Hermes provides a structured report:

```text
==================================================
TASK COMPLETION REPORT
==================================================
Task: [Brief description]
Classification: [BUG / API / SECURITY / STORAGE / MIGRATION / CMS / UI / FEATURE]
Severity: [P0 Blocker / P1 Critical / P2 High / P3 Medium / P4 Low]

ROOT CAUSE
[Precise explanation of the earliest common root cause]

CHANGED
- [List of modified / added files with markdown links]

NOT CHANGED
- [Explicit boundaries and protected domains left untouched]

TESTS
- [Targeted automated tests executed and pass results]

BROWSER QA
- [Multi-device, viewport, console, and network request verification results]

SECURITY CHECK
- [Auth, CSRF, XSS, upload, and permission checks performed]

DATA / MIGRATION IMPACT
- [Any schema, record, or media changes]

REGRESSION RISK
- [Assessment of adjacent subsystem stability]

DOCUMENTATION UPDATED
- [Links to updated audit, QA, or architecture documents]

REMAINING ISSUES / NEXT ACTIONS
- [Any follow-up tasks or recommendations]
==================================================
```
