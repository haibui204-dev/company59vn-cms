# Company 59 — Hermes Operating Guide

**Purpose:** Persistent operating manual for Hermes agents working on Company 59 (Public site, Admin CMS, Laravel APIs, Database, Media/Storage, and Legacy Migration).

---

## 0. Hermes Functional-First Operating Model

This repository is operated through **Hermes Agent** using the Company59 functional-first
team defined in `C:/Users/roman/Documents/Company59-AI-OS` (`WORKFLOW.md`, `ROUTING.md`,
`CURRENT-OPERATING-MODE.md`) and the task contract at
`planning/C59-HERMES-FUNCTIONAL-FIRST/TASK-CONTRACT.md`.

- **CEO / owner interface:** Hermes `default` profile. Creates the short task contract
  (objective, workspace, deliverable, completion criteria, handoff) and reconciles results.
- **Planning & acceptance:** `c59-lead`.
- **Implementation:** `c59-worker-a` (and `c59-worker-b` when assigned).
- **Review:** `c59-review` via native Kanban (`c59-functional` board).
- **Task board:** native Hermes Kanban (`c59-functional`). Cards flow
  `todo -> ready -> running -> review -> done`; concrete findings return via
  `kanban_request_changes`, not blocker loops.
- **Workspaces:** task-owned development directories; preserve unrelated owner work.
- **Model policy:** each role uses its configured profile default; do not change models,
  providers, permissions, or gates as a side effect of a task.
- **Handoff format:** `status: complete | needs_work | blocked` with `result`,
  `verification`, `remaining`, `next`.
- **Verification:** run `C:\xampp\php\php.exe artisan test --compact` (0 regressions)
  and browser QA before requesting review. Current baseline: **542 tests /
  4,107 assertions** on PHP 8.2/SQLite; MySQL, CI and browser QA are still
  **NOT RUN**. Current card status: [`docs/CURRENT-STATUS.md`](docs/CURRENT-STATUS.md).

### Source-of-Truth Hierarchy (Hermes)
1. Explicit user requirement for the current task
2. This Operating Guide & `Gemini.md`
3. `C:/Users/roman/Documents/Company59-AI-OS` (`CURRENT-STATE.md`, `NEXT-ACTION.md`,
   `WORKFLOW.md`, `ROUTING.md`, `CURRENT-OPERATING-MODE.md`)
4. `planning/C59-HERMES-FUNCTIONAL-FIRST/` (task contract, role contracts, master plan)
5. Active repository code and automated test suites
6. Architecture & migration specifications

---

## 1. Core Operating Principles

This repository is in **continuous refinement mode**, not greenfield rebuild mode.

### Non-Negotiable Rules
1. **Never rewrite the application to fix a local defect.** Fix at the root cause.
2. **Never patch a page when the cause is shared.** Fix once in the shared trait, service, or layout.
3. **Preserve legacy schema integrity:** Do NOT alter or consolidate `oc_congtrinhxaydung` and `oc_duandautu`. Use `HasDualLanguageDescriptions` for composite-key safe updates.
4. **Never weaken security or validation:** Keep CSRF, RBAC, HTML sanitization, and FormRequests strict.
5. **Never hide errors:** No silent exception swallowing or cosmetic CSS cover-ups.
6. **Never modify source legacy SQL/database files.**
7. **Every fix must have verification:** Run PHP 8.2 CLI (`C:\xampp\php\php.exe artisan test --compact`) with 0 regressions.
8. **Strict 500-Line File Limit:** No source file in the repository (PHP, JS, CSS, Blade) may exceed 500 lines. Monolithic files must be decomposed into single-responsibility partials (Blade), modules (CSS/JS), or domain traits (PHP).

### Source-of-Truth Hierarchy
1. Explicit user requirement for current task
2. This Operating Guide & [Gemini.md](file:///d:/Web%2059/Gemini.md)
3. Active repository code and **79 PHP test files / 542 tests / 4,107 assertions**
   (see [`docs/CURRENT-STATUS.md`](docs/CURRENT-STATUS.md))
4. Architecture & migration specifications

---

## 2. Superpowers & Ponytail Integrated Skill Routing

Hermes executes tasks using the specialized skills in `.agents/skills/`:

```text
TASK INTAKE (`using-superpowers`)
  ↓
BRAINSTORM / SPEC (`brainstorming` → `writing-plans`)
  ↓
IMPLEMENTATION (`test-driven-development` + `ponytail` minimalist mode)
  ↓
DEBUGGING / AUDIT (`systematic-debugging` / `ponytail-audit`)
  ↓
VERIFICATION & QA (`verification-before-completion` → `artisan test`)
  ↓
REVIEW & CLOSE (`requesting-code-review` → `finishing-a-development-branch`)
```

### Skill Routing Matrix

| Task Type | Primary Skill | Secondary Skill | When to Activate |
| :--- | :--- | :--- | :--- |
| **Any Task Intake** | `using-superpowers` | — | Check and invoke relevant skills before any response/edit |
| **New Feature / UI Mod** | `brainstorming` | `writing-plans` | Explore user intent, tradeoffs, and design before implementation |
| **Multi-step Architecture** | `writing-plans` | `executing-plans` | Complex, multi-file refactoring or feature additions |
| **Bug / Test Failure** | `systematic-debugging` | `test-driven-development` | Reproduce, trace root cause, write failing test before fixing |
| **Coding & Refactoring** | `test-driven-development` | `ponytail` | Write test first; apply minimal code that solves the problem |
| **Code Simplification** | `ponytail` | `ponytail-review` | Channel "Lazy Senior Dev" (YAGNI, stdlib, 1 line before 50) |
| **Code Review Feedback** | `receiving-code-review` | `systematic-debugging` | Technically verify review feedback against active code |
| **Pre-completion Gate** | `verification-before-completion` | `requesting-code-review` | Run full test suite (`artisan test`); evidence before assertions |
| **Codebase Bloat Audit** | `ponytail-audit` | `ponytail-debt` | Scan whole repository for dead code, unused packages, bloat |
| **Parallel Tasks** | `dispatching-parallel-agents` | `subagent-driven-development` | 2+ independent tasks without shared state |

### The Ponytail "Ladder of Laziness"
Before writing any new code, stop at the first rung that holds:
1. **YAGNI:** Does this need to exist? If speculative, skip it.
2. **Reuse Existing Code:** Reuse traits (`HasDualLanguageDescriptions`, `HandlesBulkActions`) and services (`DataExchangeService`, `BulkActionService`).
3. **Standard Library:** Use native PHP 8.2 / Laravel helpers before writing custom utils.
4. **Platform Native:** Native HTML5/CSS/SQL before JS or external libraries (e.g. `<input type="date">`).
5. **Installed Packages:** Use existing packages. Never add a dependency for what a few lines can do.
6. **One-Liner:** Prefer 1 clean line over 50 lines of boilerplate.
7. **Minimal Code:** The smallest, safest, cleanest working diff.

---

## 3. Mandatory Bug Diagnostic Sequence

When an error or bug is reported, follow this sequence:
1. **Capture & Reproduce:** Record URL, user role, payload, HTTP status, and stack trace. Reproduce locally.
2. **Trace Boundary:** Trace `Route → Middleware → Controller → Service → Model → Database/Storage`.
3. **Find Earliest Shared Cause:** If multiple pages fail, fix the shared trait/service, not individual pages.
4. **TDD Fix:** Write a reproducing test in `tests/Feature/`, implement the minimal root-cause fix, and verify it passes.

---

## 4. Domain Technical Standards

### Backend & API
- **PHP CLI Path:** Always execute `C:\xampp\php\php.exe artisan [command]`.
- **Public API:** Base route `/api/v1`, strict request validation via FormRequests, standard JSON envelopes, locale parameter (`lang=vi|en`).
- **Sanitization:** All rich-text inputs sanitized server-side; strip unsafe scripts/iframes while allowing trusted media embeds.
- **Console Commands & ETL:** Heavy console commands must decompose batch steps into focused domain traits (e.g. `ProductionMigrationCoreBatchesTrait`, `ProductionMigrationMediaBatchesTrait`, `LegacyEtlContentBatchesTrait`, `LegacyEtlCorporateBatchesTrait`).

### Database & Eloquent
- **Preserved Schema:** `oc_congtrinhxaydung` and `oc_duandautu` must remain distinct entities.
- **Multilingual Composite Keys:** Tables with `(entity_id, language_id)` must use `HasDualLanguageDescriptions` trait to prevent `WHERE id IS NULL` SQL exceptions.
- **Prefix Handling:** SQLite test environment uses table prefixing; use raw table names in tests (`equipment_description`, `url_alias_description`).
- **Test Database Isolation:** `phpunit.xml` explicitly binds `DB_DATABASE` to `database/testing.sqlite` to guarantee that automated tests NEVER alter or wipe the active live database `database/database.sqlite`.

### Storage & Media
- **Public Media:** Stored in `public/uploads/` or public disk for public project/news images.
- **Private Storage:** Sensitive candidate CVs and attachments stored in `storage/app/private/cv/`.
- **Media Picker Modal:** Native media library browser with search, folder filtering, and instant 1-click URL selection via `public/js/media-picker.js`.
- **CV Zip Export:** Streamed securely via `ZipArchive` (verified enabled in `php.ini`).
- **Data Exchange:** CSV streaming exports must prepend UTF-8 BOM (`\xEF\xBB\xBF`) for Microsoft Excel compatibility.

### CMS & Frontend Architecture
- **Modular CSS Architecture:** Master [`public/css/style.css`](file:///d:/Web%2059/company59-cms/public/css/style.css) imports 11 focused modules under [`public/css/modules/`](file:///d:/Web%2059/company59-cms/public/css/modules/) (`base.css`, `header.css`, `drawer.css`, `hero.css`, `visual-showcase.css`, `projects-metrics.css`, `trust-news-careers.css`, `contact-footer.css`, `components.css`, `cards.css`, `inner-pages.css`, `responsive.css`).
- **Modular Blade Views:** Large views are split into declarative section partials:
  - Admin Homepage: [`resources/views/admin/homepage-sections/partials/*`](file:///d:/Web%2059/company59-cms/resources/views/admin/homepage-sections/partials/)
  - Frontend Homepage: [`resources/views/frontend/home/partials/*`](file:///d:/Web%2059/company59-cms/resources/views/frontend/home/partials/)
- **Modular JavaScript:**
  - `public/js/media-picker.js` (`AdminMediaPicker`)
  - `public/js/admin-command-palette.js` (`AdminCommandPalette`)
  - `public/js/image-uploader.js` (Upload handlers & preview)
- **Command Palette (`Ctrl + K`):** Global search endpoint `/cpanellogin/api/quick-search` indexing routes, projects, investments, news, equipment, candidates, and contacts.
- **Bulk Actions:** Declarative status toggle, deletion, category transfer, and CSV export across list views.
- **Live In-Table Filters (`F` key):** Instant, client-side zero-latency table filtering for candidates, contacts, projects, news, and equipment.

---

## 5. QA Verification Gates

A task is complete **only** when all applicable gates pass:
- **Gate A (Code Quality & Modularity):** PSR-12 standard, no orphan imports, no dead abstractions, and **zero files exceeding 500 lines**.
- **Gate B (Automated Tests):** Run `C:\xampp\php\php.exe artisan test --compact` — all **542 tests (4,107 assertions)** must pass with 0 failures; the suite also runs in CI on PHP 8.3 (CI **NOT RUN** yet).
- **Gate C (Security & Validation):** Strict FormRequest validation, CSRF active, RBAC enforced, private files protected.
- **Gate D (Browser QA):** Layout intact across desktop/mobile, no console errors, no broken assets.
- **Gate E (Architecture & Docs Synchronization):** Whenever new features, database tables, or services are added, synchronize `docs/architecture/SYSTEM_ARCHITECTURE_2026.md`, `docs/architecture/backend.md`, and test metrics in guide/Gemini.md before completion.

---

## 6. Stop Conditions (Ask User Approval)
Stop and request explicit user confirmation when:
- Proposed actions risk destructive data loss or irreversible database schema changes.
- Public URL structures or canonical SEO slugs would change.
- Authentication/RBAC permissions would alter access for existing roles.
- Ambiguity exists between legacy data semantics and new requirements.
