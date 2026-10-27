# B05-REPORT.md — P0-5 authorization matrix, PII access and API destructive guard

**Card:** B-05 only (`PLAN-REVISED.md` §0.8, §5 B-05, §7.3, §9 OD-10; audit `OPENCODE-CMS-AUDIT.md` P0-5)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (code/tests)** — the matrix, API guard, PII/audit/settings/SEO guards,
quick-search filtering, Blade visibility and route inventory are implemented and green.
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b05-apply-backup-20261027`
**OD-10 is PENDING owner confirmation** — the matrix below is the audit-recommended default,
not an approval. Browser QA and the MySQL suite are **NOT RUN** (reasons in §8).
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b05-20261027-145737`
**App root in copy:** `...\c59-b05-20261027-145737\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**. No source/config/content file changed. One local dev
SQLite file (`company59-cms/database/database.sqlite`) has a changed mtime from a read-only open;
its 90 table content hashes are identical to the 14:57 copy snapshot (no logical change). See
`docs/evidence/b05/owner-checkout-check.txt`. The copy was made with
`robocopy /E /XD .git storage\logs /XF .env.production` (exit 1 = success).
**Baseline:** `360 passed / 1,759 assertions`
**Final suite:** `379 passed / 2,466 assertions`, exit 0 (78–112 s across runs)
**Out of scope / not started:** B-07..B-18.
**Real `.env.production`:** absent from the copy (`Test-Path` false), never read, copied or modified.
No production access, DB, mail send or deployment.

---

## 1. Result

| Objective | Before | After |
|---|---|---|
| API admin DELETE for `editor` | allowed (only `admin.auth` on the API group) | **403** — `admin.destructive` + `admin.ability` on the group and an explicit controller guard |
| Candidate/contact index for `editor` | 200 with names, emails, phones | **403**, check runs before the query; dashboard no longer loads contact rows for editors |
| Audit read/export/prune for `editor`/`admin` | `index` open to every editor; export open to admin | **403** for editor and admin; superadmin only by default |
| Settings for `editor` | GET/POST already blocked by the policy, but the nav link was still shown | **403** on GET and POST (route matrix + policy); link and tracking fields hidden |
| Redirects/URL aliases for `editor` | index/store open; single destroy blocked only by the DELETE method middleware | **403** on index and writes; admin+ only |
| Quick search for `editor` | candidate/contact PII returned | PII groups **absent**; navigation/content results still returned (no blanket 403) |
| Forbidden nav/actions | visible to every role | hidden by role in sidebar, dashboard cards/quick links, bulk toolbar, per-row delete, exports, audit prune and tracking fields |
| Admin route inventory | no per-route rule | **171** route/method rows; **162** matrix-protected; **9** self-service; **0** unmapped; **0** unnamed protected |
| Tests | 360 / 1,759 | **379 / 2,466** (+19 tests, +707 assertions) |

The route inventory is in `docs/evidence/b05/route-inventory.txt`; the matrix snapshot is in
`docs/evidence/b05/matrix.txt`.

---

## 2. Proposed default matrix (OD-10 — pending, not approved)

Implemented in `company59-cms/config/admin_permissions.php`. A role change is a **config change**,
not a code change. Unknown/missing roles receive no admin capability (fail closed).

| Ability | superadmin | admin | editor |
|---|---|---|---|
| `admin.access` | allow | allow | allow |
| `content.view` | allow | allow | allow |
| `content.create` | allow | allow | allow |
| `content.update` | allow | allow | allow |
| `content.delete` (single + bulk + batch) | allow | allow | **deny** |
| `content.import` | allow | allow | **deny** |
| `pii.view` (candidate/contact PII) | allow | allow | **deny** |
| `pii.export` (CV download/ZIP) | allow | allow | **deny** |
| `settings.view` | allow | allow | **deny** |
| `settings.update` (approved settings) | allow | allow | **deny** |
| `tracking.update` (GA id / map embed) | allow | **deny** | **deny** |
| `seo.view` (redirects/aliases) | allow | allow | **deny** |
| `seo.manage` (redirect/alias writes) | allow | allow | **deny** |
| `users.manage` | allow | **deny** | **deny** |
| `audit.view` | allow | **deny\*** | **deny** |
| `audit.export` | allow | **deny\*** | **deny** |
| `audit.prune` | allow | **deny** | **deny** |
| `exports.run` (CSV) | allow | allow | **deny** |
| `api.docs.view` | allow | **deny** | **deny** |

**Interpretation notes (for OD-10):**

- `destructive` for `admin` means **content** delete/bulk delete/bulk status/batch jobs. It matches the
  previous `AdminDestructive` behaviour and the audit's contrast with “editor: no delete/bulk”.
  System-level destruction (user deletion, audit prune, tracking replacement) remains superadmin-only.
- `audit.*` is **superadmin-only by default**. If the owner later allows admin read-only audit access,
  add `audit.view` (and then optionally `audit.export`) to the `admin` role in the config. Do **not**
  add `audit.prune` for admin.
- `tracking.update` is split from `settings.update` so an admin can change approved settings but not
  the GA id / map embed sink.
- `redirects`/`url-alias` are treated as an SEO/settings surface: admin+ read and write, editor denied.
  If the owner disagrees, grant `seo.view`/`seo.manage` to editor in the config; no code/test change.
- The editor keeps `admin.access`, content view/create/edit and normal navigation.

Raw matrix: `docs/evidence/b05/matrix.txt`.

---

## 3. Implementation

### 3.1 Single source of truth

New `company59-cms/app/Support/AdminPermissions.php`:

- `for(User)` → role abilities (`*` expands to the declared vocabulary).
- `allows(User, ability)` / `authorize(ability)` (403).
- `abilityForRoute(name)` → ordered `Str::is()` route-pattern lookup.
- `abilities()` and `selfServiceRouteAllowlist()`.

New `company59-cms/config/admin_permissions.php` holds the ability vocabulary, role grants,
ordered route map and the OD-10 status note.

### 3.2 Fail-closed route middleware

New `company59-cms/app/Http/Middleware/AdminAbility.php` (alias `admin.ability` in
`app/Http/Kernel.php`). It resolves the current route name before the controller runs and:

1. aborts 401 if unauthenticated (defence; `admin.auth` normally redirects first),
2. aborts **403** if the route has no matrix rule (fail closed),
3. aborts **403** if the role lacks the ability.

Applied to the whole protected group in `routes/admin.php`:
`['admin.auth', 'admin.ability', 'admin.destructive']`.

### 3.3 API destructive guard

`routes/api.php`:

- API admin group now uses `['web', 'admin.auth', 'admin.ability', 'admin.destructive']`.
- API admin routes are **named** (`api.admin.projects.store|update|destroy`,
  `api.admin.news.*`, `api.admin.settings.update`) so the inventory can prove a rule.
- `ProjectApiController::destroy` and `NewsApiController::destroy` call
  `AdminPermissions::authorize('content.delete')` before the service call (defence in depth).
- `SettingApiController::update` also calls `authorize('settings.update')`.
- `AdminDestructive` is now matrix-backed (`content.delete`) rather than a hardcoded role list.

The inventory confirms both DELETE routes carry `admin.destructive` **and** `admin.ability`.

### 3.4 PII access

- `FormtuyendungController::index` calls `authorizePiiAccess()` **before** the query.
- `ContactAdminController::index` calls `authorizePiiAccess()` **before** the query.
- Delete/bulk delete of candidate/contact rows additionally require `pii.view` **and**
  `content.delete`; CV download/ZIP require `pii.export`.
- `DashboardController` no longer loads `recentContacts` for a role without `pii.view`, and
  does not count candidate/contact rows for that role. This closes a real dashboard PII leak
  found during the matrix pass (see §8.1).
- `DataExchangeController` requires `pii.export` for candidate/contact CSV modules.

### 3.5 Audit read/export/prune

`AuditLogController` now uses the trait and checks at the top of each method:

| Method | Ability | Default |
|---|---|---|
| `index` | `audit.view` | superadmin |
| `export` | `audit.export` | superadmin |
| `prune` | `audit.prune` | superadmin |

The check is before any `AuditLog` query. `admin`/`editor` receive 403; superadmin sees/export/prunes.
To relax admin read-only later: one config edit (`audit.view` in the admin role).

### 3.6 Quick search — filter, do not 403

`SearchAdminController::quickSearch()`:

- Resolves `pii.view` once.
- The candidate and contact **queries are not executed** for a role without `pii.view`.
- Non-PII groups (navigation, projects, investments, news, equipment) are unchanged.
- Navigation entries now carry an `ability` and are filtered before matching, so an editor never
  receives links to users, audit, settings, PII, redirects/aliases or API docs.
- Admin keeps settings/SEO/PII nav; superadmin also gets users/audit.

The focused tests prove an editor gets the project result but no candidate/contact name, email
or phone in the palette, while admin gets both PII groups.

### 3.7 Redirects and URL aliases

`RedirectController` and `UrlAliasController`:

- `index` → `seo.view`; `store` → `seo.manage`; `destroy`/`bulkDelete` → `content.delete`.
- Index/store checks are also called in the controller before the query/validation.
- Editor is denied; admin and superadmin are allowed.

### 3.8 Blade visibility

- `resources/views/admin/partials/sidebar.blade.php`: users, audit, settings, API docs, PII
  (`formtuyendung`, `contact`) and SEO redirects wrapped in `admin_can(...)`.
- `resources/views/admin/dashboard.blade.php`: contact/CV metric cards, “recent contacts” table
  and the settings quick-action hidden by ability.
- `resources/views/admin/components/bulk-toolbar.blade.php`: destructive buttons hidden and their
  `data-url`/`data-status-url`/`data-category-url` values blanked for roles without
  `content.delete`; CV ZIP hidden without `pii.export`.
- 20 index views: per-row delete forms wrapped in `admin_can('content.delete')`.
- CSV export links (news/projects/equipment/contact/formtuyendung) hidden without `exports.run`;
  equipment CSV import button/modal hidden without `content.import`; banner reset hidden without
  `content.delete`.
- Audit prune button hidden without `audit.prune`; GA id and map-embed fields hidden without
  `tracking.update`.

The Blade helper `admin_can()` is in `app/Support/helpers.php` (same load path as `csp_nonce()`).

### 3.9 Policies

- `SettingPolicy` uses `settings.view` / `settings.update`.
- `UserPolicy` uses `users.manage` (still superadmin-only in the default matrix, self-delete and
  last-user protections retained).
- `SettingUpdateRequest::authorize()` and `SettingService` use the matrix
  (`settings.update` / `tracking.update`).

---

## 4. Files changed (56: 5 added, 51 modified)

Full SHA-256 manifest: `docs/evidence/b05/change-manifest.sha256`.

### Added (5)

1. `company59-cms/config/admin_permissions.php`
2. `company59-cms/app/Support/AdminPermissions.php`
3. `company59-cms/app/Http/Middleware/AdminAbility.php`
4. `company59-cms/tests/Feature/AdminRouteInventoryTest.php`
5. `company59-cms/tests/Feature/AdminNavigationVisibilityTest.php`

### Modified — server (24)

`app/Http/Kernel.php`, `app/Http/Middleware/AdminDestructive.php`,
`app/Traits/AuthorizesDestructiveActions.php`, `app/Support/helpers.php`,
`app/Http/Controllers/Admin/{AuditLogController,BatchOperationController,ContactAdminController,
DashboardController,DataExchangeController,FormtuyendungController,RedirectController,
SearchAdminController,SubpageBannerController,UrlAliasController}.php`,
`app/Http/Controllers/Api/v1/{NewsApiController,ProjectApiController,SettingApiController}.php`,
`app/Http/Requests/Admin/SettingUpdateRequest.php`, `app/Policies/{SettingPolicy,UserPolicy}.php`,
`app/Services/SettingService.php`, `routes/{admin,api,web}.php`.

### Modified — Blade (25)

`admin/audit_logs/index`, `admin/awards/index`, `admin/capacity-reports/index`,
`admin/categories/index`, `admin/components/bulk-toolbar`, `admin/contact/index`,
`admin/dashboard`, `admin/equipment/index`, `admin/formtuyendung/index`, `admin/hero-slides/index`,
`admin/history/index`, `admin/investments/index`, `admin/leadership/index`, `admin/media/index`,
`admin/menu/index`, `admin/news/index`, `admin/partials/sidebar`, `admin/projects/index`,
`admin/recruitment/index`, `admin/redirects/index`, `admin/settings/index`,
`admin/subsidiaries/index`, `admin/url-alias/index`, `admin/users/index`, `admin/videos/index`
(all under `company59-cms/resources/views/`).

### Modified — tests (2)

- `tests/Feature/AuthorizationMatrixTest.php` — 7 → 17 tests (API delete, PII, audit, settings,
  tracking, redirects/aliases, quick search, editor workspace).
- `tests/Feature/MediaPickerTest.php` — fixture now sets `role = superadmin`; the old fixture
  created a role-less account, which the matrix correctly denies. Functional intent is unchanged.

---

## 5. Commands and raw results

Evidence files are under `docs/evidence/b05/`. PASS/FAIL/NOT RUN are literal.

| # | Command | Result |
|---|---|---|
| 1 | `robocopy "D:\Web 59" "<copy>" /E /XD ".git" "storage\logs" /XF ".env.production"` | **PASS** — exit 1 (≤ 7) |
| 2 | Baseline `artisan test --compact` in the copy, before changes | **PASS** — 360 / 1,759, exit 0 |
| 3 | Final `artisan test --compact` | **PASS** — **379 / 2,466**, exit 0 (`full-suite.txt`) |
| 4 | Focused matrix suite (`AuthorizationMatrixTest`, `AdminRouteInventoryTest`, `AdminNavigationVisibilityTest`) | **PASS** — 26 tests / 727 assertions, exit 0 (`focused-tests.txt`) |
| 5 | `php -l` on 31 changed PHP files (Blade excluded) | **PASS** — 0 syntax errors (`php-lint.txt`) |
| 6 | `php artisan view:cache` | **PASS** — all Blade templates compiled (`blade-compile.txt`) |
| 7 | Route inventory generation from the running router | **PASS** — 171 rows / 162 protected / 9 self-service / 0 unmapped / 0 unnamed protected (`route-inventory.txt`) |
| 8 | Matrix snapshot from the running config | **PASS** (`matrix.txt`) |
| 9 | Secret/PII scan of generated artifacts | **PASS** — 0 secret markers, 0 email/phone markers, `.env.production` absent (`secret-pii-scan.txt`) |
| 10 | Owner checkout integrity check (`D:\Web 59`) | **PASS** — 0 non-SQLite files changed; local `database.sqlite` logical content identical (90/90 table hashes), mtime only (`owner-checkout-check.txt`) |
| 11 | File-hash comparison vs `D:\Web 59` | **PASS** — exactly 56 changed files (5 added / 51 modified) |
| 12 | **Browser QA** | **NOT RUN** — no connected desktop browser in this subagent. The server-rendered role/nav/destructive-action matrix is covered by `AdminNavigationVisibilityTest` (HTML assertions), but this is not a substitute for a real browser pass. |
| 13 | MySQL 8 suite | **NOT RUN** — out of B-05 scope; no MySQL listener used. |
| 14 | `git diff` / `git diff --check` | **NOT RUN** — the workspace is not a git repository and no `git` binary is available. |
| 15 | Real `.env.production`, production DB, mail, deploy | **NOT RUN** — owner-managed and out of scope. |
| 16 | CSP enforcement | **NOT RUN** — deliberately unchanged by B-05. |

### 5.1 Test delta

| File | Before → after |
|---|---|
| `AuthorizationMatrixTest` | 7 → 17 |
| `AdminRouteInventoryTest` | new → 4 |
| `AdminNavigationVisibilityTest` | new → 5 |
| `MediaPickerTest` | 3 → 3 (fixture role fixed) |
| **Total** | **360 → 379** (+19 tests, +707 assertions) |

### 5.2 Route inventory summary

```
total rows: 171
protected by admin.ability: 162
self-service (login/logout/password reset/change-password): 9
unmapped abilities: 0
unnamed protected routes: 0
```

Every protected admin/API-admin route resolves to an ability in the vocabulary; the 9 exceptions
are exactly the self-service allowlist in `AdminPermissions::selfServiceRouteAllowlist()`.
**Unprotected admin route: none.** The 7 `/api/v1/admin/*` routes all carry `admin.ability`; both
DELETE routes also carry `admin.destructive`.

---

## 6. Test coverage added (focused)

`AuthorizationMatrixTest` (17):

- editor single delete / bulk delete / bulk status / CSV export / CV download / batch job → 403;
- editor cannot update settings or write tracking keys; unknown setting keys rejected;
- superadmin single delete succeeds;
- editor API DELETE project + news → **403**, rows survive; admin API DELETE → **200**, rows gone;
- editor PII indexes → **403**, response does not contain the synthetic candidate/contact
  name/email; admin → **200** and sees the fixture;
- audit index/export/prune: editor + admin → **403**, superadmin → **200/redirect**; fresh log
  survives a 180-day prune;
- users/settings/tracking: editor 403, admin settings yes / users no / tracking no, superadmin all;
- redirect/url-alias index + store: editor 403, admin writes;
- quick search: editor keeps project result but receives no candidate/contact PII or PII nav URLs;
  admin receives both PII groups;
- quick-search navigation hidden per role (users, audit, settings, PII, SEO);
- editor dashboard/projects/news-create still **200**.

`AdminRouteInventoryTest` (4):

- every `admin.ability` route has a name, a known ability and a vocabulary match;
- only self-service routes skip the matrix;
- all 7 API admin routes are named/protected, DELETE also has `admin.destructive`;
- role grants match the approved default and unknown/empty roles fail closed.

`AdminNavigationVisibilityTest` (5):

- editor sidebar/dashboard has no users/audit/settings/redirects/PII/API-docs links;
- admin sees settings/redirects/PII, not users/audit/API docs;
- superadmin sees every section;
- editor dashboard does not render the synthetic recent-contact name/email/phone; admin does;
- editor news index has no bulk-delete button/URL, no export link and no `_method=DELETE` form;
  admin has all of them.

---

## 7. OD-10 — decisions still required from the owner

The code implements the audit-recommended default; **none of the following is approved by this card**:

1. **Admin destructive scope.** Confirm whether `admin` may delete/bulk-delete content (current
   default: yes) or whether content deletion should also be superadmin-only.
2. **Audit for admin.** Confirm superadmin-only read/export/prune (current default) or allow admin
   read-only (`audit.view`), and whether export follows.
3. **Tracking.** Confirm superadmin-only GA/map edits (current default).
4. **Redirects/aliases.** Confirm admin+ writes and editor denial (current default), or allow editors.
5. **Admin settings.** Confirm which settings are “approved” for admin. The code allows the existing
   whitelist except tracking/embed keys; the owner may want a narrower list.
6. **PII policy/retention.** B-05 enforces access, not retention. Legal/retention remains B-11/B-14
   and OD-13.
7. **Role names.** The DB enum is `superadmin|admin|editor`; no new role is introduced.

If any answer differs, change `config/admin_permissions.php` only (role grants and/or route map);
the inventory test will fail if a route is left unmapped.

---

## 8. Residuals and new findings

### 8.1 Fixed during B-05 (not a new card)

- **Dashboard PII leak.** `DashboardController` loaded the five newest contact rows and rendered
  names/emails/phones to every authenticated role. The matrix pass found and fixed it: the query is
  now skipped without `pii.view`, the contact/candidate metric cards and “recent contacts” table are
  hidden, and the aggregate counts are zeroed.
- **Role-less account.** A `user` row with no role (possible in the local SQLite schema; MySQL's
  enum normally defaults to editor but legacy/invalid rows are not guaranteed) previously passed
  `admin.auth` and could reach admin pages (only `admin.destructive` checked roles, and only on
  DELETE). Such an account now gets 403 on every matrix route. The test fixture in
  `MediaPickerTest` was updated to declare its role.
- **Audit export for admin.** `AuditLogController::export()` previously allowed `admin`; the
  default is now superadmin-only, consistent with read/prune.

### 8.2 Open residuals

1. **Browser QA is NOT RUN.** The role-aware nav/action HTML is asserted server-side, but a real
   browser pass (desktop + 320 px) is still required before G5-B.
2. **OD-10 is pending.** The matrix is a proposed default.
3. **MySQL suite is NOT RUN.** SQLite only.
4. **No independent `c59-review`** at this SHA.
5. **CSRF in tests.** Laravel's `VerifyCsrfToken` skips during the `testing` environment, so the
   focused tests prove the **role** guard while sending the CSRF header. Production CSRF is
   unchanged and admin API routes remain in the protected (non-exempt) set.
6. **`admin.destructive` is still applied to every admin route** (legacy group). It only acts on
   DELETE; `admin.ability` is the primary method-aware gate. It is harmless but could be narrowed
   to DELETE routes in a later cleanup.
7. **No schema/data migration**, so no PII/backup risk is introduced by this card.
8. **Review hint:** the copied `.env` may carry an absolute `DB_DATABASE` inherited from the owner
   checkout. Run any further copy-only artisan command with
   `DB_DATABASE=<copy>\company59-cms\database\testing.sqlite` to avoid opening the owner's local
   dev DB (see `owner-checkout-check.txt`).

---

## 9. Rollback

No schema or data change is involved.

1. Revert the 56 files listed in `docs/evidence/b05/change-manifest.sha256` (5 added files and
   `docs/evidence/b05/`/`B05-REPORT.md` if the evidence is not retained).
2. Fastest behaviour rollback without a code revert: edit `config/admin_permissions.php`:
   - grant an ability to `editor`/`admin` (for example `content.delete`, `pii.view`, `audit.view`,
     `seo.manage`), or
   - add/remove a route pattern in `route_abilities`.
   The inventory test will catch an unmapped route; the matrix test will catch a role-grant change.
3. Emergency full rollback: remove `admin.ability` from the two route groups and the API group and
   restore `AdminDestructive` to the hardcoded `['superadmin','admin']` check; the controllers still
   have the defence-in-depth checks, so a follow-up is needed to revert those too.
4. Run `php artisan view:clear` and `php artisan config:clear` after reverting.
5. No production system, database, mail or deployment was touched.

---

## 10. Secret / PII hygiene

- The copy was made with `robocopy … /XF ".env.production"`; the real production env file is
  **not** in the copy (`Test-Path` false) and was never read, copied or modified.
- No `.env*` value, credential or real PII was printed or stored in evidence.
- The generated-artifact scan looked for secret markers and email/phone patterns only; it found
  **0** secret markers and **0** email/phone markers. Only counts are reported.
- All fixtures are synthetic (`B05…`, `Zqxb05…`, `example.test` addresses and placeholder phone
  numbers), created and deleted inside the tests.
- `D:\Web 59` source/config/content was not written to. The local dev `database/database.sqlite`
  mtime changed when an artisan command opened it read-only; all 90 table content hashes match the
  pre-run snapshot, so there is no logical data change (`owner-checkout-check.txt`). No production
  access, DB connection, mail send or deployment.

---

## 11. Post-apply verification (parent session, 2026-10-27)

- **Applied:** 56 B-05 files copied into `D:\Web 59` after isolated verification.
- **Backup:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b05-apply-backup-20261027`
- **Full suite after apply:** **379 passed / 2,466 assertions**; after the B-12 merge the same tree is **414 / 2,703**.
- **OD-10:** still pending owner confirmation; the matrix is the audit-recommended default.
- **Browser QA / MySQL:** still **NOT RUN**.

## 12. Next card

**B-07 — supported framework/runtime** is the normal next card on the critical path
(`B0 → B-02 → B-04/B-05/B-06 → B-07`). It remains gated by **OD-08** (target major, PHP 8.3/8.4,
hosting/maintenance window) and **OD-19** (current internet exposure). If B is already public, B-07
moves to the first wave. Do not start B-08..B-18 from this card; B-05 does not authorize them.

---

**Verification statement:** every PASS above corresponds to a command executed in the isolated
copy and stored under `docs/evidence/b05/`. Browser QA, MySQL, git, production config/DB and CSP
enforcement are explicitly **NOT RUN** with reasons; none is reported as passing by inference.
`D:\Web 59` and the real `.env.production` were not written to or read during this run.

