# B16-REPORT.md — admin content workflows (draft/publish, featured/hot, authenticated preview)

**Card:** B-16 only (`PLAN-REVISED.md` §0.8, §5 B-16).
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh).
**Status:** **complete (code/tests, isolated copy)** — browser QA, MySQL, production
deploy and real `.env.production` are **NOT RUN**.
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b16-apply-backup-20261027`
**Post-apply suite:** **570 tests / 4,410 assertions** after B-15 + B-16; B-16-focused 14/90.
**Isolated workspace:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b16-20261027-203318`
**App root:** `...\c59-b16-20261027-203318\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**.
**Out of scope / not started:** B-15, B-17, B-18, B-11 follow-ups. No Composer
package, migration, production access, DB, mail send or deployment.

---

## 1. Result

| Item | Value |
|---|---|
| Base (current `D:\Web 59` tree) | **542 passed / 4,107 assertions**, exit 0 (133.67 s) |
| Final full suite | **556 passed / 4,203 assertions**, exit 0 (135.09 s) |
| Delta | **+14 tests / +96 assertions**, 0 failures, 0 errors |
| Focused B-16 | **14 passed / 90 assertions** |
| Focused regressions | B-05 **36 / 822**, B-08 **22 / 189**, B-09 **17 / 85**, B-10 **25 / 176**, B-12 **93 / 548**, B-13 **22 / 284**, B-14 **17 / 439** — all PASS |
| Source files changed | **25** (4 added, 21 modified, 0 deleted) |
| PHP lint | **422 files, 0 failures** |
| Blade compile / config cache | **PASS / PASS** |
| Route inventory | **235 routes / 220 named / 0 duplicate names**; 2 new preview routes |
| Composer | unchanged (`composer.json`, `composer.lock` hashes identical to base) |
| Real `.env.production` | **absent from the copy**; owner file metadata unchanged |
| Browser QA / MySQL / production | **NOT RUN** (reasons in §7) |

`556 = 542 + 14`; no existing test was removed, renamed or skipped.

---

## 2. Scope implemented

### 2.1 Draft/publish and featured/hot fields

**Construction projects** (`admin.projects`, `congtrinhxaydung`):

- `ProjectStoreRequest` / `ProjectUpdateRequest` now validate `status`
  (`1 = published`, `0 = draft`) and `noibat` (`1 = featured`).
- Create/edit forms render a hidden `0` plus a checkbox `1` for both flags, so
  unchecking a box submits `0` instead of omitting the field. Previously the
  FormRequest dropped the keys, so the edit checkboxes never persisted.
- `ProjectService::createProject` now defaults to **draft** when `status` is
  absent; admin create forms explicitly post `status=1` (the "Xuất bản ngay"
  checkbox stays checked, preserving the existing editor workflow).
- `ProjectService::updateProject` preserves `status`/`noibat` when the key is
  absent and never nulls them; explicit `0` unpublishes/un-features.

**News** (`admin.news`, `news`):

- `NewsStoreRequest` / `NewsUpdateRequest` now validate `status` and `tinhot`
  (`1 = hot`).
- Create/edit forms use the same hidden-`0` + checkbox-`1` pattern.
- `NewsService::createNews` defaults to **draft** when `status` is absent;
  admin create forms explicitly post `status=1`.
- `NewsService::updateNews` preserves both flags on partial updates.

**Investment projects** (`admin.investments`, `duandautu`):

- `InvestmentStoreRequest` / `InvestmentUpdateRequest` validate `status`.
- The edit form now submits hidden `0` + checkbox `1`.
- `DuandautuController::update` preserves `status` when absent (previously it
  forced `0` on every partial update); store defaults to draft.

**Documented default:** `docs/architecture/admin-content-workflows.md`.
Programmatic/API creates default to draft; the admin create form intentionally
publishes on create because its "Xuất bản ngay" control is checked by default.
This is the documented exception allowed by the card.

### 2.2 Authenticated draft preview

- New `App\Http\Controllers\Admin\ContentPreviewController` with `news()` and
  `project()` actions.
- Routes inside the protected CMS group:
  - `GET /cpanellogin/preview/news/{id}` → `admin.previews.news`
  - `GET /cpanellogin/preview/projects/{id}` → `admin.previews.projects`
- Ability matrix: `admin.previews.* => content.view` (superadmin/admin/editor
  can preview; no publish/write right is added). The route chain is the full
  B-10/B-05 chain: `admin.auth → mfa → password.change → admin.ability →
  admin.destructive → public.cache.flush`.
- Preview loads by primary key, so drafts are visible to authenticated editors
  without changing status. Public controllers still require `status = 1`
  (`SlugService::findBySlug`, legacy numeric/alias/redirect lookups, API
  services, sitemap and homepage sections all filter on it).
- Preview reuses the real frontend detail view and shows a top banner:
  "Chế độ xem trước: bản nháp…".
- `SeoPresenter::forPreview()` emits:
  - `robots = noindex, nofollow`;
  - no `<link rel="alternate" hreflang>` alternates;
  - a **self-referential preview canonical** (never a canonical to an
    unpublished 404 URL);
  - `X-Robots-Tag: noindex, nofollow, noarchive`;
  - `Cache-Control: no-store, private, max-age=0, must-revalidate` and
    `Pragma: no-cache`.
- Preview does not increment the B-09 view counter, does not touch the public
  cache, and is not in the sitemap.

### 2.3 Admin UX

- New `resources/views/admin/components/publish-state.blade.php`: accessible
  badge (`role="status"`, icon + text) showing **Đã xuất bản** / **Bản nháp**,
  plus an optional **Xem trước** button.
- News/project edit headers show the badge + preview button.
- News/project list tables gained a **Trạng thái** column with the same badge.
- List preview buttons now open the public slug for published rows and the
  authenticated preview for drafts (previously they used the legacy numeric
  URL, which 404s for drafts).
- SEO preview for B-13 meta fields remains in both edit forms and was verified
  (`data-seo-preview`); no B-13 field was duplicated or replaced.
- Investment edit shows the publish badge and uses the same explicit
  publish/draft control.

---

## 3. Files changed

Machine-readable SHA-256 manifest:
`docs/evidence/b16/changed-source-manifest.txt` (**25 paths: 21 modified, 4 added**).

**Added (4):**

- `company59-cms/app/Http/Controllers/Admin/ContentPreviewController.php`
- `company59-cms/resources/views/admin/components/publish-state.blade.php`
- `company59-cms/tests/Feature/AdminContentWorkflowTest.php`
- `docs/architecture/admin-content-workflows.md`

**Modified (21):**

- FormRequests: `NewsStoreRequest`, `NewsUpdateRequest`,
  `ProjectStoreRequest`, `ProjectUpdateRequest`, `InvestmentStoreRequest`,
  `InvestmentUpdateRequest`.
- Services: `NewsService`, `ProjectService`, `SeoPresenter`.
- Controller: `Admin\DuandautuController`.
- Config: `config/admin_permissions.php` (preview ability rule).
- Routes: `routes/admin.php` (2 preview routes + import).
- Admin views: news `form/edit/index`, projects `form/edit/index`,
  investments `form/edit`.
- Frontend layout: `resources/views/frontend/layouts/main.blade.php`
  (preview-only banner; no markup on public pages).

No migration, `composer.*`, `.env*`, model, policy or asset file was changed.

---

## 4. Commands and results (PASS / FAIL / NOT RUN are literal)

| # | Command | Result | Evidence |
|---|---|---|---|
| 1 | `robocopy "D:\Web 59" "<workspace>" /E /XD .git storage\logs /XF .env.production` | **PASS** — exit 1 (≤7); `.env.production` absent | this report |
| 2 | Baseline `C:\xampp\php\php.exe artisan test --compact` | **PASS** — **542 / 4,107**, exit 0 (133.67 s) | `docs/evidence/b16/baseline-tests.txt` |
| 3 | Final `php artisan test --compact` | **PASS** — **556 / 4,203**, exit 0 (135.09 s) | `docs/evidence/b16/final-tests.txt` |
| 4 | Focused B-16 `AdminContentWorkflowTest` | **PASS** — **14 / 90** | `docs/evidence/b16/focused-b16.txt` |
| 5 | B-05 (`AuthorizationMatrix`, `AdminRouteInventory`, `AdminNavigationVisibility`, `AdminUserLifecycle`) | **PASS** — **36 / 822** | `docs/evidence/b16/focused-b05.txt` |
| 6 | B-08 (`SlugLookupAndCanonicalRedirect`, `NewsAndSlugResolution`) | **PASS** — **22 / 189** | `docs/evidence/b16/focused-b08.txt` |
| 7 | B-09 (`PublicQueryBoundsAndCaching`, `CacheAndLocalization`) | **PASS** — **17 / 85** | `docs/evidence/b16/focused-b09.txt` |
| 8 | B-10 (MFA, session hardening, password reset) | **PASS** — **25 / 176** | `docs/evidence/b16/focused-b10.txt` |
| 9 | B-12 (assets, media/PDF, upload/AV, webroot, CSP, error pages, storage) | **PASS** — **93 / 548** | `docs/evidence/b16/focused-b12.txt` |
| 10 | B-13 `SeoRemediationTest` | **PASS** — **22 / 284** | `docs/evidence/b16/focused-b13.txt` |
| 11 | B-14 (`B14UxAccessibility`, `B14WorkflowAndPrivacy`) | **PASS** — **17 / 439** | `docs/evidence/b16/focused-b14.txt` |
| 12 | `php -l` over `app`, `config`, `routes`, `database`, `tests` | **PASS** — **422 files, 0 failures** | `docs/evidence/b16/php-lint.txt` |
| 13 | `php artisan view:clear && view:cache` → `view:clear` | **PASS** — all Blade templates compiled | `docs/evidence/b16/blade-compile.txt` |
| 14 | `php artisan config:cache` → `config:clear` | **PASS** | `docs/evidence/b16/config-cache.txt` |
| 15 | `php artisan route:list --json` | **PASS** — **235 routes / 220 named / 0 duplicates**; preview routes carry the full admin chain | `docs/evidence/b16/route-inventory.json`, `preview-routes.txt` |
| 16 | Secret/PII scan of changed source + generated artifacts | **PASS** — see §6 | `docs/evidence/b16/secret-scan.txt` |
| 17 | Composer/owner integrity | **PASS** — `composer.json`/`composer.lock` hashes identical; owner `.env.production` 2,890 B / 2026-10-22 09:24:20; absent from copy | `docs/evidence/b16/owner-integrity.txt` |
| 18 | Browser QA (desktop/320 px preview banner, status badges, no-JS) | **NOT RUN** — no connected desktop browser; covered by rendered-response assertions | — |
| 19 | MySQL 8 suite | **NOT RUN** — SQLite only; no MySQL listener | — |
| 20 | Production DB migration/deploy | **NOT RUN** — none needed (no migration); owner-managed | — |
| 21 | Real `.env.production`, mail, production access | **NOT RUN** — forbidden by the card | — |

### 4.1 Preview route inventory

```
GET|HEAD cpanellogin/preview/news/{id}      admin.previews.news
GET|HEAD cpanellogin/preview/projects/{id}  admin.previews.projects
middleware: web, AdminAuth, RequireMfa, ForcePasswordChange, AdminAbility,
            AdminDestructive, FlushPublicCacheOnWrite
```

---

## 5. Test coverage added (`tests/Feature/AdminContentWorkflowTest.php`)

14 tests / 90 assertions:

1. Draft news 404, published news 200; draft absent from the public API and
   sitemap.
2. Draft project 404, published project 200; draft absent from the public API
   and sitemap.
3. Preview requires admin authentication (guest redirects to login; draft still
   404 publicly).
4. Admin preview of draft news: 200, noindex meta, `X-Robots-Tag`, no-store,
   one self-canonical, no hreflang alternates, no view-count increment.
5. Editor can preview a draft but gets 403 on delete (B-05 intact).
6. Admin preview of draft project: noindex + no-store.
7. News form round-trips `status` and `tinhot` (including `0` unpublish).
8. Project form round-trips `status` and `noibat` (including `0`).
9. News partial update preserves absent `status`/`tinhot`.
10. Project partial update preserves absent `status`/`noibat`.
11. News and project creates default to draft when `status` is absent.
12. Edit forms show the publish badge, preview link, B-13 SEO preview and
    explicit hidden status input.
13. Admin news list links drafts to preview and published rows to a clean public
    slug URL (no `?locale=` leak).
14. Investment partial update preserves status; explicit `0` unpublishes.

---

## 6. Secret / PII hygiene

- `.env.production` is absent from the isolated tree; it was excluded with
  `/XF` and was not read, printed or modified. Owner metadata is unchanged.
- `.env` was not edited; no dotenv value is printed or stored in any artifact.
- Scan script: `docs/evidence/b16/tools/secret-scan.ps1`.
- Scan result (exact, in `docs/evidence/b16/secret-scan.txt`): **0 secret
  pattern hits; 0 PII hits in generated artifacts**; test fixtures use only
  reserved `.test` domains.
- No credential, private key, CAPTCHA secret, mail password or token appears in
  any report or evidence artifact.
- Owner-checkout hygiene: one analysis command created a transient
  `changed-files.txt` at the `D:\Web 59` root because the shell defaulted to the
  owner directory; it was removed immediately. No tracked/untracked owner file
  remains changed and no owner source file was written. All B-16 work happened
  in the isolated copy.
- Test data is synthetic; no real contact/candidate/PII record was created,
  exported or deleted. No production access, DB, mail send or deployment.

---

## 7. Remaining UX / owner decisions

1. **Create-time publish default.** The admin "Xuất bản ngay" checkbox remains
   checked (pre-existing editor workflow); service/API creates default to
   draft. If the owner wants every new CMS record to start as a draft, uncheck
   the checkbox default in `admin/news/form.blade.php` and
   `admin/projects/form.blade.php` (one-line view change, no service change).
2. **Preview scope.** Preview exists for news and construction projects only.
   Investment projects have the same publish badge and preserved status but no
   preview route; add one only if the owner wants parity.
3. **Preview canonical.** The preview is self-canonical and noindex so a draft
   never points a canonical at a 404. If the owner prefers the future public
   canonical in preview, pass `$meta->canonical` to `forPreview()` instead.
4. **Draft visibility in admin lists.** The index shows a status badge but does
   not add a status filter; B-15 owns admin list performance/filter work. Do
   not duplicate it here.
5. **Browser QA.** Desktop and 320 px visual checks for the new badge/banner
   still need a real browser before G5-B.
6. **MySQL.** SQLite only on this host.

### Transient observation

One combined B-12 subset run hit a pre-existing `Storage::fake('local')`
interaction in `UploadScanningTest` (`assertExists` after upload). The test
passed when run alone and on the immediate rerun; the full suite and the final
B-12 evidence run are green. B-16 does not touch upload/storage code.

---

## 8. Preservation of earlier cards

- **B-05:** 36/822 focused pass; preview uses `content.view`; editor delete is
  still 403; route inventory finds an ability for every protected admin route.
- **B-08:** 22/189 pass; public draft lookups still filter `status = 1`; slug
  links in admin use a clean public URL with no `?locale=` query.
- **B-09:** 17/85 pass; no cache code changed; preview is `no-store` and does
  not increment view counters.
- **B-10:** 25/176 pass; preview sits behind the existing auth/MFA/password
  chain.
- **B-12:** 93/548 pass; assets, upload/AV, PDF and CSP unchanged; the preview
  banner uses no inline script or event handler.
- **B-13:** 22/284 pass; public canonical/robots/JSON-LD unchanged; preview is
  noindex with no hreflang alternates.
- **B-14:** 17/439 pass; new markup uses a labelled status badge, static text
  and a `role="status"` banner; no focus/preloader works were duplicated.

Default-disabled controls from earlier cards remain unchanged
(`CHALLENGE_ENABLED=false`, `PRIVACY_RETENTION_ENABLED=false`,
`MFA_ENABLED=false`).

---

## 9. Rollback

No production data, schema, dependency or deployment changed.

1. Restore the 21 modified source paths from `D:\Web 59` using the base hashes
   in `docs/evidence/b16/changed-source-manifest.txt`.
2. Delete the 4 added paths listed in the same manifest.
3. `php artisan view:clear` and `php artisan config:clear` (plus `cache:clear`
   if a cached config was used).
4. No migration rollback is needed: B-16 adds no column or index.
5. The test fixture `database/testing.sqlite` was modified only by test runs in
   the copy; it is not part of the source change set.

Fast feature rollback: revert the two preview routes and the preview ability
rule; the status/flags remain valid columns and the forms fall back to the old
behavior. Do not apply this copy to `D:\Web 59`; the parent session reviews and
applies.

---

## 10. Next card

**B-15** (performance/image delivery and admin list performance) is next. B-17
(operational readiness) and B-18 (docs/SIEM) remain out of scope for this card.
**B-07** remains the highest-risk framework/PHP upgrade.

---

## 11. Evidence index

`docs/evidence/b16/`:

- `baseline-tests.txt`, `final-tests.txt`
- `focused-b16.txt`, `focused-b05.txt`, `focused-b08.txt`, `focused-b09.txt`,
  `focused-b10.txt`, `focused-b12.txt`, `focused-b13.txt`, `focused-b14.txt`
- `blade-compile.txt`, `config-cache.txt`, `php-lint.txt`
- `route-inventory.json`, `preview-routes.txt`
- `changed-source-manifest.txt`
- `secret-scan.txt`, `tools/secret-scan.ps1`
- `owner-integrity.txt`

**Verification statement:** every PASS above corresponds to a command run in
`C:\Users\roman\AppData\Local\Temp\opencode\c59-b16-20261027-203318`; raw output
is in the evidence folder. Browser QA, MySQL, production deploy and the real
`.env.production` are explicitly **NOT RUN** with reasons and are not reported as
passing by inference. `D:\Web 59` was not edited.
