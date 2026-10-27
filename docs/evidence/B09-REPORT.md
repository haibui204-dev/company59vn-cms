# B09-REPORT.md — Bounded public queries and caching

**Card:** B-09 only (`PLAN-REVISED.md` §0.8, §5 B-09; audit `OPENCODE-CMS-AUDIT.md` P1 availability #2–#5)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (code/tests, isolated copy)** — browser QA, MySQL and production remain **NOT RUN**.
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b09-apply-backup-20261027`
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b09-20261027-160331`
**App root in copy:** `...\c59-b09-20261027-160331\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**; no B-09 file exists there. Real `.env.production` is absent from the copy (`Test-Path` false), was never read and was not modified (original metadata unchanged: last write 2026-10-22 09:24:20, 2,890 bytes).
**Out of scope / not started:** B-08 and B-10..B-18. No schema change, no migration, no dependency change.

---

## 1. Result

| Objective | Before | After |
|---|---|---|
| Homepage project query | all active projects (`->get()`, 21 in the test dataset; audit measured 19 cards / 122 KB) | hard limit **9** (config clamp 6–12), 9 cards / **108,342 B** |
| Homepage category descriptions | N+1 from the card badges | eager-loaded: bounded 2 queries (project cards + filter tabs), never per project |
| Homepage repeat request | full project/category query set | project/category fragment served from cache: **0** project/category queries |
| API `per_page=1000000` | passed to `paginate()` | **50** (projects: 21 items, news: 50 items) |
| Malformed `per_page` / long `category` | ignored | **422** validation response |
| Sitemap | rebuilt from 4 content queries every request | cached; repeat request **0** content queries; `Cache-Control: public, max-age=900` |
| Redirect lookup | DB query on every web request; hit write on every hit | per-path cache; one `hit_count` write per visitor/window |
| Alias lookup | DB query on every unmatched path | per-path positive cache; invalidated on alias change |
| View counter | `increment('viewed')` on every detail request | one write per visitor/window; bots ignored; no model events, so no cache churn |
| Tests | 414 / 2,703 | **429 / 2,782** (+15 tests, +79 assertions) |

**Final suite:** `429 passed (2782 assertions)`, exit 0 (82.33 s).
**B-05/B-12 regression focus:** 56 tests / 900 assertions, exit 0.

---

## 2. Implementation

### 2.1 Homepage bound and fragment cache

`HomeController::index()` no longer loads every active project:

- `ProjectService::getFeaturedProjects($limit)` hard-limits the grid (`1–12` at the service, `6–12` at the controller, default **9**), eager-loads `descriptions` and `category.descriptions`, and keeps the previous ordering (`noibat`, then `sort_order`). If no project is flagged featured, it fills the grid with active projects instead of rendering an empty section.
- The project grid + filter categories are cached as one fragment under `PublicCache::CONTENT`, keyed by language and limit, TTL **600 s** (5–15 min window).
- The cache is versioned, not enumerated: a flush writes a new UUID version token, so old entries expire on their own TTL.
- The rest of the homepage (hero, news, subsidiaries, reports, awards) is unchanged and still queries on every request; B-09's cached fragment is the bounded project section. A repeat request therefore drops the project/category queries to **0**, while the other homepage sections remain **4** content queries. This is documented as residual risk.

### 2.2 API page size and query validation

`ProjectApiController::index()` and `NewsApiController::index()` now:

- validate `category` (`nullable|string|max:100`) and `per_page` (`nullable|string|max:20|regex:/^\d+$/`);
- clamp `per_page` with `QueryLimit::perPage()` → `max(1, min((int) value, 50))`;
- use the same clamp again inside `ProjectService::getPublicProjects()` / `NewsService::getPublicNews()` as defence in depth.

`per_page=1000000` is accepted and clamped to 50 (required behaviour); 20-digit values, non-digits and over-long categories return 422.

### 2.3 Sitemap, redirect and alias caching

- `SitemapController` caches the rendered XML for 900 s, sends `Cache-Control: public, max-age=900`, and is invalidated by content model events/admin writes.
- `UrlRedirectMiddleware` caches positive redirect lookups per path for 900 s. `hit_count` is written at most once per visitor/window (300 s) instead of on every request.
- `UrlAliasMiddleware` caches positive alias lookups per path for 900 s. Misses are **not** cached, so random 404 paths cannot grow the cache without bound; both `redirects.source_path` and `url_alias_description.link_than_thien` are indexed.
- Alias changes invalidate the alias bucket through model events; redirect rows (no Eloquent model) and both lookups are invalidated by the admin write middleware. Changes are visible on the next request.

### 2.4 Counter throttling

New `ViewCounterService`:

- identifies a visitor by IP + user agent + account;
- uses `Cache::add()` for a per-scope/per-id window (default **300 s**);
- ignores crawler user agents by default;
- increments with a query-builder `increment('viewed')` (no Eloquent events), so a view does not invalidate the homepage/sitemap cache or touch `updated_at`/sitemap `lastmod`;
- fronts web project/news/investment detail and API project/news detail (`ProjectService`, `NewsService`, `ProjectController`, `NewsFrontendController`, `InvestmentController`).

The redirect `hit_count` uses the same `shouldCount()` decision.

### 2.5 Invalidation seams

Three complementary seams:

1. **Eloquent model events** (`saved`/`deleted`) for `Congtrinhxaydung`, `News`, `Duandautu`, `Congtythanhvien`, `Category`, `Setting` → content bucket; `UrlAliasDescription` → alias bucket. Registered in `AppServiceProvider`.
2. **Admin write middleware** `FlushPublicCacheOnWrite` (`public.cache.flush`, aliased in `Kernel`) on both protected admin groups. Any successful non-GET admin/API-admin request flushes content + aliases + redirects. This covers query-builder mass updates/deletes and the redirects table (which has no Eloquent model).
3. **Explicit service/bulk flushes**: `ProjectService`/`NewsService` create/update/delete, `BulkActionService` bulk delete/status/category, and `CategoryController::destroy`.

`PublicCache` has a master switch (`PUBLIC_CACHE_ENABLED`) and per-fragment TTLs in `config/public_cache.php`.

---

## 3. Files changed (25: 19 modified, 6 added)

### Added (6)

1. `company59-cms/config/public_cache.php`
2. `company59-cms/app/Support/PublicCache.php`
3. `company59-cms/app/Support/QueryLimit.php`
4. `company59-cms/app/Services/ViewCounterService.php`
5. `company59-cms/app/Http/Middleware/FlushPublicCacheOnWrite.php`
6. `company59-cms/tests/Feature/PublicQueryBoundsAndCachingTest.php`

### Modified (19)

1. `company59-cms/app/Http/Controllers/HomeController.php`
2. `company59-cms/app/Http/Controllers/SitemapController.php`
3. `company59-cms/app/Http/Controllers/ProjectController.php`
4. `company59-cms/app/Http/Controllers/NewsFrontendController.php`
5. `company59-cms/app/Http/Controllers/InvestmentController.php`
6. `company59-cms/app/Http/Controllers/Api/v1/ProjectApiController.php`
7. `company59-cms/app/Http/Controllers/Api/v1/NewsApiController.php`
8. `company59-cms/app/Http/Controllers/Admin/CategoryController.php`
9. `company59-cms/app/Http/Middleware/UrlRedirectMiddleware.php`
10. `company59-cms/app/Http/Middleware/UrlAliasMiddleware.php`
11. `company59-cms/app/Http/Kernel.php`
12. `company59-cms/app/Providers/AppServiceProvider.php`
13. `company59-cms/app/Services/ProjectService.php`
14. `company59-cms/app/Services/NewsService.php`
15. `company59-cms/app/Services/BulkActionService.php`
16. `company59-cms/routes/admin.php` (adds `public.cache.flush` to the existing protected group; no route/ability change)
17. `company59-cms/routes/api.php` (adds the same middleware to the existing API-admin group)
18. `company59-cms/.env.example` (documented B-09 variables)
19. `company59-cms/.env.production.example` (same documented block)

Evidence: `company59-cms/docs/evidence/b09/` (suite outputs, measurements, lint, tree diff, secret scan, measurement tool).

The tree comparison of code/config/test/resource paths shows **19 changed + 6 added + 0 only-in-original** against `D:\Web 59` — exactly the B-09 set. No B-05 ability, role grant or route name was changed (the only edit to the B-05 route files is the additive `public.cache.flush` middleware); no B-12 asset/`.htaccess`/error-page file, dependency or migration was changed.

---

## 4. Commands and raw results

PASS/FAIL/NOT RUN are literal. Raw output is under `docs/evidence/b09/`.

| # | Command | Result |
|---|---|---|
| 1 | `robocopy "D:\Web 59" "<copy>" /E /XD ".git" "storage\logs" /XF ".env.production"` | **PASS** — exit 1 (≤ 7); `.env.production` absent |
| 2 | Baseline `artisan test --compact` in the copy, before changes | **PASS** — 414 / 2,703, exit 0, 122.03 s |
| 3 | Final `artisan test --compact` | **PASS** — **429 / 2,782**, exit 0, 82.33 s |
| 4 | Focused B-09 suite (`PublicQueryBoundsAndCachingTest`) | **PASS** — 15 tests / 79 assertions, exit 0 |
| 5 | B-05 + B-12 regression focus (authorization matrix, route inventory, nav visibility, assets, PDF delivery, error pages, upload scanning) | **PASS** — 56 tests / 900 assertions, exit 0 |
| 6 | Related suites (redirect, slug, API, frontend, homepage, cache, full QA) | **PASS** — 39 tests / 233 assertions, exit 0 |
| 7 | `php -l` over app/config/routes/tests/database + evidence tool | **PASS** — 364 files, 0 failures |
| 8 | `php artisan view:cache` | **PASS** — all Blade templates compiled |
| 9 | Public measurement tool (`docs/evidence/b09/tools/measure-public-queries.php`) | **PASS** — see §5 |
| 10 | Tree comparison vs `D:\Web 59` | **PASS** — 19 changed / 6 added / 0 only-in-original (509 files compared) |
| 11 | Secret/PII scan of generated artifacts | **PASS** — 0 secret markers, 0 email patterns, 0 phone patterns; `.env.production` absent |
| 12 | **Browser QA** | **NOT RUN** — no attached desktop browser. Server-rendered card count, size and load-more context are covered by tests, not visual QA. |
| 13 | **MySQL 8 suite** | **NOT RUN** — SQLite only; no MySQL listener used. |
| 14 | **Production DB / mail / deploy / `.env.production`** | **NOT RUN** — owner-managed and out of scope. |

---

## 5. Measured evidence (isolated copy, testing DB)

```text
homepage_status=200
homepage_bytes=108342
homepage_project_cards=9
homepage_first_request_content_queries=8
homepage_second_request_status=200
homepage_second_request_content_queries=4
homepage_second_request_project_fragment_queries=0
sitemap_status=200
sitemap_cache_control=max-age=900, public
sitemap_first_request_content_queries=4
sitemap_second_request_content_queries=0
projects_per_page_requested=1000000
projects_per_page_effective=50
projects_items_returned=21
news_per_page_effective=50
news_items_returned=50
```

Interpretation: the project/category fragment is cached (repeat = 0 queries); the remaining 4 content queries are the uncached hero/news/subsidiary/report sections. The audit's baseline was 122 KB / 19 cards; the bounded homepage is 108,342 B / 9 cards on the current test dataset.

---

## 6. Test coverage added

`tests/Feature/PublicQueryBoundsAndCachingTest.php` (15 tests):

- `per_page=1000000` → 50 for projects and news;
- service-level clamp (`1000000` → 50, `0` → 1);
- malformed `per_page` / over-long `category` → 422;
- homepage ≤ 9 cards and < 160,000 B;
- category/project descriptions eager-loaded (no N+1; bounded 2 + 1 queries);
- homepage project/category fragment reused on the second request (0 queries);
- homepage cache invalidated by a project change;
- sitemap cached (0 repeat content queries) and `max-age=900`;
- sitemap invalidated by a content change;
- alias lookup cached and invalidated by an alias update;
- redirect lookup cached, `hit_count` flood writes once;
- admin redirect delete invalidates the redirect cache (404 on next request);
- project view-counter flood writes once;
- API news detail view counter throttled and crawler ignored;
- `PublicCache` can be disabled and is versioned on flush.

All fixtures are synthetic (`B09 …`, `b09alias…`, `b09redirect…`, `example.test`) and are cleaned up in `finally` blocks.

---

## 7. Residual risk

1. **Only the project/category fragment is cached.** Hero slides, featured news, subsidiaries, reports and awards still query per request (4 content queries measured). They are small and unchanged by B-09; the audit's 122 KB/19-card problem is the project grid.
2. **Staleness window.** Content changed outside an admin request and outside Eloquent events (raw SQL, external importer) can be stale for up to the TTL: homepage 600 s, sitemap/redirect/alias 900 s. Admin writes and Eloquent changes are immediate.
3. **Counter semantics.** `viewed`/`hit_count` are approximate: at most one write per visitor + scope per 300 s; crawler user agents are ignored. This is the intended trade-off (audit #5), not an exact analytics counter.
4. **Cache store.** Production uses the configured cache store (`file` by default). A file-cache stampede on a cold fragment is possible under high concurrency; no lock/atomic rebuild was added. `CACHE_DRIVER=array` in tests is not representative of file I/O latency.
5. **No browser QA / MySQL / production vhost run.** The verification is server-side on SQLite in the isolated copy.
6. **Negative lookups are not cached** (deliberate, to bound cache keys). Repeated requests to the same 404 path still hit the indexed alias/redirect tables.
7. **B-08 remains open.** The O(N) detail-page slug fallback is untouched and still the highest remaining availability risk; B-09 does not claim to close it.

---

## 8. Rollback

1. Revert the 19 modified files and delete the 6 added files listed in §3 (or restore from `D:\Web 59`; the changed paths are exactly those in `docs/evidence/b09/tree-diff.txt`).
2. Keep/remove the documented `PUBLIC_CACHE_*` / `HOMEPAGE_*` / `*_CACHE_TTL` / `VIEW_COUNTER_*` variables; config defaults are safe. If removing the config file, delete `config/public_cache.php` and the code references together.
3. Run `php artisan config:clear` and `php artisan view:clear` (and `cache:clear` if the old keys should be dropped).
4. Fast behaviour rollback without a code revert:
   - `PUBLIC_CACHE_ENABLED=false` disables fragment/sitemap/alias/redirect caching;
   - `HOMEPAGE_PROJECTS_LIMIT=6` lowers the grid;
   - `VIEW_COUNTERS_ENABLED=false` restores no counter writes (the old per-request increment is not restored by this flag);
   - raise a TTL to reduce invalidation churn, never above the documented 5–15 min homepage window.
5. No schema, data, dependency or production change is involved.

---

## 9. Secret / PII hygiene

- Copy created with `/XF ".env.production"`; the file is absent from the copy and was never read, copied or modified. Original metadata is unchanged (2026-10-22 09:24:20, 2,890 bytes).
- No `.env` value, credential or real PII was printed, stored or committed.
- Generated-artifact scan: **12 artifacts**, 0 secret markers, 0 email-pattern matches, 0 phone-pattern matches, `.env.production` absent.
- All new fixtures are synthetic and removed by the tests.
- No production access, DB connection, mail send or deployment. Only the isolated copy on the local filesystem was used.

---

## 10. B-05 / B-12 preservation

- `AuthorizationMatrixTest`, `AdminRouteInventoryTest`, `AdminNavigationVisibilityTest` pass (part of the 56/900 regression focus).
- `admin.ability`/`admin.destructive` remain on every protected route; B-09 only **adds** `public.cache.flush` to the existing groups. No ability, role grant or route name changed.
- B-12 assets/`.htaccess`/error pages/PDF delivery/upload scanning tests pass; no B-12 file changed.
- `public.cache.flush` is a no-op on GET/HEAD and on non-2xx/3xx responses, so it cannot bypass authorization or hide a denial.

---

## 11. Next card

Per the execution plan, proceed with **B-10 (authentication hardening)** and/or **B-11 (data integrity and MySQL search)** as the parent authorizes; they are independent of this copy. Do not start B-08 from this card (it needs the indexed-slug migration, OD-13) or B-13..B-18. B-09's `PublicCache` seams are ready for B-13 to invalidate the sitemap when canonical slugs change; coordinate if B-13 modifies `SitemapController`.

---

**Verification statement:** every PASS above corresponds to a command executed in the isolated copy and stored under `docs/evidence/b09/`. Browser QA, MySQL, production DB/mail/deploy and the real `.env.production` are explicitly **NOT RUN** with reasons; none is reported as passing by inference. `D:\Web 59` was used read-only and was not written to.
