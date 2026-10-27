# B08-REPORT.md — Indexed slug lookups, 301 preservation and collision handling

**Card:** B-08 only (`PLAN-REVISED.md` §0.8, §5 B-08, §9 OD-13; audit `OPENCODE-CMS-AUDIT.md` P1 availability #1)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (code/tests, isolated copy)** — migration/backfill verified up and down on the copy's testing database. MySQL, production data, browser QA and OD-13 approval remain **NOT RUN / PENDING**.
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b08-20261027-170354`
**App root in copy:** `...\c59-b08-20261027-170354\company59-cms`
**Owner checkout:** `D:\Web 59` — **not edited**; used read-only for the copy and the tree comparison.
**Real `.env.production`:** excluded from the copy (`robocopy /XF`), never read, copied or modified. Original metadata unchanged: 2,890 bytes, last write 2026-10-22 09:24:20.
**Out of scope / not started:** B-11..B-18 (including B-13). No dependency, production, mail, deployment or owner-database change.

> **OD-13 is PENDING.** The schema change below is **proposed, not approved**. It has only been applied to the isolated copy's `database/testing.sqlite` and temporary `database/b08-migration-*.sqlite` files (since removed). It has **not** been run against `D:\Web 59`, any owner database or any production database.

---

## 1. Result

| Objective | Before | After |
|---|---|---|
| Project detail lookup | numeric/ID/slug/alias checks, then `->get()` of **all active projects** and a PHP title loop | one indexed `slug` query; unknown slug 404s without loading the table |
| News detail lookup | same `->get()` full-table loop | one indexed `slug` query |
| Investment detail lookup | same `->get()` full-table loop | one indexed `slug` query |
| Subsidiary detail lookup | same `->get()` full-table loop | one indexed `slug` query |
| Numeric detail URL | 200 on the numeric URL, canonical pointed at itself | **301** to the canonical slug (single hop) |
| `url_alias` URL | 200 duplicate page | **301** to the canonical slug (root alias and prefixed alias) |
| Duplicate title slug | first match in arbitrary row order, no stored slug | deterministic unique slug; collisions get `-2`, `-3`, … at backfill/create time |
| Sitemap / internal links | numeric IDs | canonical slug URLs (one per entity) |
| Detail route abuse | no web throttle | `throttle:public-detail` (default **120 req/min/IP**, configurable) |
| Tests | **429 / 2,782** (baseline, reproduced in the copy) | **442 / 2,944**, exit 0 |
| New tests | — | **13 tests / 152 assertions** (`SlugLookupAndCanonicalRedirectTest`) |

**Final suite:** `442 passed (2944 assertions)`, exit 0 (75–85 s across runs).
**Baseline in the same copy:** `429 passed (2782 assertions)`, exit 0 (154.76 s).
**B-05/B-09/B-12 regression focus:** 90 tests / 1,085 assertions, exit 0.

---

## 2. Schema design (proposed)

### 2.1 Where the slug lives

A **new nullable `slug` column on each entity table**, not on the per-language description tables:

| Table | Column | Unique index |
|---|---|---|
| `congtrinhxaydung` | `slug` varchar(191) | `uk_congtrinhxaydung_slug` |
| `news` | `slug` varchar(191) | `uk_news_slug` |
| `duandautu` | `slug` varchar(191) | `uk_duandautu_slug` |
| `congtythanhvien` | `slug` varchar(191) | `uk_congtythanhvien_slug` |

Plus supporting index `redirects.target_path` → `idx_redirects_target_path` for the legacy redirect reverse lookup.

**Why the entity table rather than `*_description.slug`:** the public URL has no language segment (`?lang=en` switches language on the same path), so one entity must have **one canonical URL**. A per-description slug would create one URL per language and reintroduce duplicate content. The backfill takes the default-language (language_id = 1) title, then the lowest language, and stores a single value. The unique index is therefore *per entity table*, which satisfies “one canonical URL per entity”; the description tables are still the source of the title text.

The column is **nullable** so the migration can add it and the unique index before backfill; multiple `NULL`s are allowed by SQLite and MySQL. Active rows are backfilled in the same migration.

### 2.2 Backfill (idempotent, deterministic)

For each entity, in ascending primary-key order:

1. keep an existing slug (re-run safety: a live canonical URL is never rewritten);
2. otherwise derive `Str::slug(language-1 name)` (fallback `{prefix}-{id}` if the name is empty or purely numeric);
3. if the title slug is already claimed, try the entity's first URL-safe `url_alias_description.link_than_thien` (the legacy keyword is already public);
4. otherwise append `-2`, `-3`, … deterministically;
5. truncate to 191 characters.

Fixture result (copy's testing DB):

```text
project:     filled=21   collisions=0    alias=0     kept=21 on re-run
news:        filled=150  collisions=122  alias=119   (3 suffix)
investment:  filled=181  collisions=162  alias=158   (4 suffix)
subsidiary:  filled=6    collisions=0    alias=0
duplicate_slugs: 0 in all four tables
max slug length: 55 / 106 / 55 / 29
```

The collision-rich fixture is deliberate: 42 duplicate “Dự án Export Test” rows, repeated gallery titles and 371 legacy aliases exercise the alias/suffix branches.

### 2.3 Slug creation for new content

`AppServiceProvider` registers `saved` listeners on the four description models. When a description is created and its parent has no slug, the parent receives a deterministic unique slug. The slug is **not regenerated on rename**, so a live canonical URL stays stable. Query-builder updates (the existing admin services) do not fire events and therefore also cannot silently change the URL. `cms:backfill-slugs` is available for legacy imports:

```bash
php artisan cms:backfill-slugs --dry-run
php artisan cms:backfill-slugs --type=news
```

---

## 3. URL policy

For every one of the four detail types:

| Request form | Response |
|---|---|
| `/prefix/{canonical-slug}` | **200** — the only 200 for that entity |
| `/prefix/{numeric-id}` | **301** → canonical slug |
| `/prefix/{id}-{slug}` or `{slug}-{id}` | **301** → canonical slug |
| `/prefix/{url_alias}` | **301** → canonical slug |
| `/prefix/{old-redirect-target}` | **301** → canonical slug (reverse lookup on `redirects.target_path`) |
| root `/{url_alias}` | **301** → canonical slug |
| unknown slug | **404**, bounded queries, no full-table load |
| category slug | existing redirect to the filtered list (302) |

**One hop.** `UrlRedirectMiddleware` normalises a content redirect target to the entity's canonical path, so old rows such as `/tin-tuc/2 → /tin-tuc/old-slug` go directly to `/tin-tuc/current-slug`. If the normalised target equals the current path, the middleware falls through to the router instead of redirecting, which prevents loops. An alias whose keyword equals the canonical slug also falls through (self-alias test).

The legacy `?route=...&congtrinhxaydung_id=5` and `?route=...&news_id=2` 301s now resolve directly to the canonical slug instead of a numeric URL.

### 3.1 Canonical signals

- Detail pages are only rendered on the canonical path, so the existing `<link rel="canonical" href="{{ url()->current() }}">` is self-referential and unique.
- Public internal links (home hero/projects/news/subsidiaries, listing pages, search results) now use `detail_url()` → `route(..., slug)`.
- `sitemap.xml` now emits `<loc>…/{slug}</loc>` for all four types, not numeric IDs.
- Category pages, static pages and API routes are unchanged.
- `?lang=vi|en`, hreflang, meta titles and the remaining B-13 SEO defects are **not** in this card.

### 3.2 Rate limiting

`config/slugs.php` → `PUBLIC_DETAIL_RATE_LIMIT` (default **120/min/IP**), registered as the named `public-detail` limiter and applied to all four `show` routes. This is the application-level floor for slug scanning; the edge WAF/CDN rule remains **B-17**. A test sets the limit to 2 and proves the third request is **429**.

---

## 4. Files changed

### 4.1 Added (5 source/test files)

1. `company59-cms/app/Services/SlugService.php`
2. `company59-cms/app/Console/Commands/BackfillSlugs.php`
3. `company59-cms/config/slugs.php`
4. `company59-cms/database/migrations/2026_10_27_000002_add_slug_to_content_tables.php`
5. `company59-cms/tests/Feature/SlugLookupAndCanonicalRedirectTest.php`

### 4.2 Modified (28)

- **Controllers (5):** `ProjectController`, `NewsFrontendController`, `InvestmentController`, `SubsidiaryController`, `SitemapController`.
- **Middleware (2):** `UrlAliasMiddleware`, `UrlRedirectMiddleware`.
- **Providers (2):** `AppServiceProvider`, `RouteServiceProvider`.
- **Helpers (1):** `app/Support/helpers.php` (`detail_url()` added; B-12 asset/`admin_can()` helpers preserved).
- **Routes (1):** `routes/web.php` (`{id}` → `{slug}`, `throttle:public-detail`; route names unchanged).
- **Frontend views (10):** `home/partials/{featured-projects,hero,news,subsidiaries}`, `investments/du-an`, `news/danh-sach`, `projects/cong-trinh`, `search`, `sitemap`, `subsidiaries/danh-sach`.
- **Env templates (2):** `.env.example`, `.env.production.example` (documented `PUBLIC_DETAIL_RATE_LIMIT` only).
- **Tests updated (5):** `NewsAndSlugResolutionTest`, `PublicQueryBoundsAndCachingTest`, `UrlRedirectMiddlewareTest`, `NewsGalleryManagementTest`, `InvestmentGalleryManagementTest` — expectations changed only where the card intentionally changes 200 → 301 or numeric → slug. B-09 alias-cache and view-counter assertions are preserved.

Evidence: `company59-cms/docs/evidence/b08/` (suite outputs, migration up/down, EXPLAIN, live HTTP probe, lint, route list, tree diff, secret scan, tools).

**Copy artifact:** `public/storage` is a **junction** in `D:\Web 59` but a real directory in the copy (robocopy dereferenced it). It is not a B-08 change and must **not** be applied. The tree comparison otherwise shows exactly the 28 modified + 5 added files plus the evidence and the `B08-REPORT.md` itself; `.env.production` is the only intentionally missing file.

---

## 5. Commands and raw results

PASS/FAIL/NOT RUN are literal. Raw output is under `docs/evidence/b08/`.

| # | Command | Result |
|---|---|---|
| 1 | `robocopy "D:\Web 59" "<copy>" /E /XD ".git" "storage\logs" /XF ".env.production"` | **PASS** — exit 1 (≤ 7); `.env.production` absent |
| 2 | Baseline `artisan test --compact` in the copy | **PASS** — **429 / 2,782**, exit 0, 154.76 s |
| 3 | Final `artisan test --compact` | **PASS** — **442 / 2,944**, exit 0, 75–85 s across runs |
| 4 | New B-08 suite (`SlugLookupAndCanonicalRedirectTest`) | **PASS** — 13 tests / 152 assertions |
| 5 | B-05/B-09/B-12 regression focus | **PASS** — 90 tests / 1,085 assertions |
| 6 | Migration up on a fresh pre-B08 copy (temporary `b08-migration-final.sqlite`, since removed) | **PASS** — final runs ~1.2–3.8 s; 21/150/181/6 slugs, 0 duplicates |
| 7 | Migration down (`migrate:rollback --step=1`) | **PASS** — final runs ~0.7–1.6 s; columns/indexes absent, `rollback_failures=0` |
| 8 | `EXPLAIN QUERY PLAN` for the project slug | **PASS** — `SEARCH oc_congtrinhxaydung USING INDEX uk_congtrinhxaydung_slug (slug=?)`; same index test for all four tables |
| 9 | Live HTTP probe (`artisan serve`, isolated copy) | **PASS** — see §6 |
| 10 | `php -l` over app/config/routes/tests/database | **PASS** — 368 files, 0 failures |
| 11 | `php artisan view:cache` / `view:clear` | **PASS** — all Blade templates compiled |
| 12 | `php artisan route:list -v` | **PASS** — `{slug}` parameter, `throttle:public-detail`, route names unchanged |
| 13 | Tree comparison vs `D:\Web 59` (source paths) | **PASS** — exactly **28 changed / 5 added / 0 missing**; `.env.production` excluded by design; `public/storage` is a junction artifact and is not source |
| 14 | Secret/PII scan of generated artifacts + changed files + report | **PASS** — 42 files, 0 secret markers, 0 phone matches; 4 email matches are pre-existing synthetic test fixtures / `.env.example` placeholder; `.env.production` absent |
| 15 | **MySQL 8 suite / production-like DB** | **NOT RUN** — no MySQL listener; SQLite is the verification target |
| 16 | **Browser QA** | **NOT RUN** — no desktop browser is attached to this session (`browser.disconnected`). The live HTTP probe is not visual QA. |
| 17 | **Production data migration / `.env.production` / deploy** | **NOT RUN** — owner-managed and prohibited by the card; OD-13 pending |

### 5.1 Test delta

| File | Before → after |
|---|---|
| `SlugLookupAndCanonicalRedirectTest` | new → 13 tests / 152 assertions |
| `NewsAndSlugResolutionTest` | 8 → 8 (expectations: canonical slug, numeric 301) |
| `PublicQueryBoundsAndCachingTest` | 15 → 15 (alias 301, slug sitemap, canonical counter URL) |
| `UrlRedirectMiddlewareTest` | 5 → 5 (query-string 301 target is canonical) |
| `NewsGalleryManagementTest` / `InvestmentGalleryManagementTest` | numeric → canonical slug request |
| **Total suite** | **429 / 2,782 → 442 / 2,944** |

### 5.2 New test coverage

1. Schema: four slug columns + four unique indexes + `redirects.target_path` index.
2. Every active entity has a backfilled slug.
3. `EXPLAIN` uses the slug unique index for all four tables (SQLite; MySQL branch included).
4. Unknown slug → 404 with ≤ 15 queries and bounded memory on all four routes.
5. Numeric URL → 301 canonical and canonical meta for all four types.
6. Root and prefixed legacy alias → 301 canonical; self-alias does not loop.
7. Two entities with the same title get deterministic `base` / `base-2`; only one 200 each.
8. Slug generated on create, stable on rename.
9. Redirect target normalisation: numeric target and old-slug target both one-hop to canonical; direct old target 301s.
10. Sitemap contains canonical slugs and no numeric detail `<loc>`.
11. Detail route rate limit → 429 after the configured limit.
12. 500-row dataset does not change unknown-slug cost (≤ 15 queries, < 5 s).
13. Valid canonical detail pages stay within a bounded query set (≤ 60).

---

## 6. Live HTTP probe (isolated copy, 127.0.0.1:8123)

```text
/cong-trinh/cong-trinh-test-update-2026 -> 200
/cong-trinh/1                            -> 301 http://127.0.0.1:8123/cong-trinh/cong-trinh-test-update-2026
/cong-trinh-test-update-2026             -> 301 http://127.0.0.1:8123/cong-trinh/cong-trinh-test-update-2026
/cong-trinh/b08-unknown-probe            -> 404
/tin-tuc/1                               -> 301 http://127.0.0.1:8123/tin-tuc/cong-ty-59-to-chuc-kiem-tra-dieu-lenh-doi-ngu-va-quan-ly-bo-doi-nam-2026
/tin-tuc/cong-ty-59-...-2026             -> 200
canonical_meta_present=True
canonical_h1_count=1
sitemap_has_canonical_slug=True
sitemap_has_numeric_loc=False
```

The server was stopped after the probe (port 8123 no longer listens).

---

## 7. OD-13 — decisions needed before applying to a real database

1. **Approve the schema change:** four nullable `slug` varchar(191) columns + unique indexes, plus `redirects.target_path` index.
2. **Approve the canonical policy:** default-language title slug first; a legacy `url_alias` only when the title collides; numeric suffix thereafter; one canonical URL per entity independent of `?lang`.
3. **Approve the 301 policy:** numeric, `<id>-<slug>`, `url_alias`, root alias and old redirect-target URLs all 301 to the canonical slug. Category links keep the existing 302.
4. **Approve the sitemap/internal-link switch** to slugs. This overlaps **B-13**; coordinate the sitemap, hreflang and canonical work.
5. **Approve the rate limit** (default 120/min/IP). Edge WAF/CDN remains **B-17**.
6. **Approve the production rollout window** and MySQL plan: add columns/indexes first, then backfill; keep the pre-migration dump. The copy's SQLite run is not a MySQL lock test.
7. **Confirm the legacy alias choice.** In this fixture 119 news and 158 investment aliases were promoted to canonical because their titles collided; all other old aliases remain 301s. If the owner wants title-derived slugs even when collided (suffix only), change `ensureSlugForEntity`/`backfill` before production.

---

## 8. Migration risk and rollback

### 8.1 Risk

- **Schema change risk is Medium.** Four small tables plus one index; `slug` is nullable so the ADD COLUMN does not rewrite existing rows on MySQL 8. Building a unique index on a large `news` table can still take a brief metadata lock; run in a maintenance window and measure on a production snapshot.
- **Backfill risk is Low–Medium.** It runs per entity type in a transaction; the fixture (358 entities) completes in ~1–4 s. The unique index cannot fail on the new column because it starts `NULL`; the backfill resolves title collisions before writing. Re-running is idempotent and keeps existing slugs. An early pre-transaction run on this Windows/SQLite host took ~63 s because each row update was auto-committed; the final code wraps each entity type in one transaction (`migration-final.txt`).
- **Alias promotion is a data decision.** A promoted alias becomes the canonical URL; the old root alias still 301s to the prefixed canonical path. Review the collision report on a production snapshot before applying (OD-13 item 7).
- **301 caching is durable.** Browsers/CDNs cache 301s; once a canonical slug is released it should not be changed. Slugs are stable on rename by design.
- **Rollback drops slug data.** The `down()` removes the columns and indexes (verified). Reverting the code restores the old PHP loop, but any slug values written after the migration are lost. Keep a dump.
- **MySQL not tested.** Only SQLite was available. The MySQL branch of `EXPLAIN` checks `key = index`; the migration uses no SQLite-only SQL except the index-existence probe, which branches on driver.

### 8.2 Rollback procedure

1. Revert the 28 modified files and delete the 5 added source/test files (or restore from `D:\Web 59`; the intended set is in `docs/evidence/b08/tree-diff.txt`).
2. Run `php artisan migrate:rollback --step=1` **only** after a verified dump. This removes the slug columns and the `target_path` index.
3. Clear caches: `php artisan config:clear`, `view:clear`, `cache:clear`.
4. Do **not** copy `public/storage` from the isolated copy (junction artifact).
5. The `.env` change is optional; `config/slugs.php` has a safe default. If the code is reverted, remove the `PUBLIC_DETAIL_RATE_LIMIT` comment block or leave it inert.
6. If rollback happens after search engines cached the 301s, expect temporary 404s until the old URLs are re-crawled; the old code’s full-table fallback would resolve title slugs again.

### 8.3 Applying the fixture database

The copy's `database/testing.sqlite` was migrated so the suite could run. After the parent copies the source into `D:\Web 59`, run the migration against the **testing** database only:

```bash
$env:DB_CONNECTION="sqlite"
$env:DB_DATABASE="D:\Web 59\company59-cms\database\testing.sqlite"
php artisan migrate --force
```

Do **not** run it against `.env.production` or any owner/production database without OD-13 and a verified backup.

---

## 9. Residual risk / behaviour changes

1. **One canonical URL per entity.** An English title slug no longer resolves unless it is the canonical slug or a legacy alias. This is the intended duplicate-content fix; hreflang/URL strategy is B-13.
2. **Alias-promoted canonicals.** Where the title collided, the canonical URL is the legacy alias (e.g. a news title whose slug already existed). Old aliases without promotion still 301.
3. **301 permanence.** Numeric URLs now 301 instead of 200; internal links and the sitemap were updated to avoid relying on the redirect.
4. **Rate limit per IP.** Shared NAT/proxy egress can reach 120/min; the value is configurable (`PUBLIC_DETAIL_RATE_LIMIT`). A CDN/WAF rule is still B-17.
5. **No edge WAF.** Only the Laravel limiter was added; no server/CDN configuration was touched.
6. **Negative alias cache.** B-09 deliberately does not cache misses; canonical pages still issue one indexed alias-miss lookup. This is bounded and unchanged from B-09.
7. **Browser QA not run.** No desktop browser is attached; visual QA of the detail pages and redirect landing still needs a real browser pass.
8. **MySQL suite not run.** Index/EXPLAIN assertions ran on SQLite; the MySQL-specific plan and lock behaviour remain unverified.
9. **Sitemap overlap with B-13.** The sitemap now uses slugs; B-13 must not revert it to IDs when it adds hreflang/canonical work.
10. **`public/storage` copy artifact.** Never apply it; the original is a junction.
11. **Owner checkout untouched.** `D:\Web 59\company59-cms\.env.production` is unchanged (2,890 bytes, 2026-10-22 09:24:20); the owner `database.sqlite` (15:33) and `testing.sqlite` (16:38) mtimes both predate the 17:03 copy, so no artisan command opened or wrote an owner database. The copied `database/testing.sqlite` is the migrated test fixture used here.
12. **Config cache on deploy.** `config/slugs.php` is new; if the host caches config, run `php artisan config:clear` (or `config:cache`) during the same deployment so `PUBLIC_DETAIL_RATE_LIMIT` is picked up. The default is safe even without the variable.

---

## 10. B-05 / B-09 / B-12 preservation

- **B-05:** no admin route, ability, policy or Blade authorization guard was changed. `AuthorizationMatrixTest`, `AdminRouteInventoryTest` and `AdminNavigationVisibilityTest` pass (part of 90/1,085).
- **B-09:** `PublicCache` alias/redirect/sitemap caching and invalidation remain. Aliases now return 301 instead of a duplicate 200; the focused test still proves zero alias queries on a repeat request. View-counter throttling is unchanged; its test now requests the canonical slug. The sitemap cache still invalidates on content change and now contains slugs.
- **B-12:** no `.htaccess`, asset, PDF-delivery, error-page or AV file was changed. `helpers.php` only adds `detail_url()` after the existing B-12 helpers. `AssetVersionTest`, `MediaPdfDeliveryTest`, `WebRootExecutionDenyTest`, `UploadScanningTest` and `ErrorPageRenderTest` pass.

---

## 11. Next card

- **B-11** — data integrity and MySQL search (FKs/orphans, `subject` vs `title`, CSV atomicity, local data repair). It can reuse the slug backfill/command pattern and must run the MySQL suite that B-08 could not.
- **B-13** — SEO remediation. Coordinate: keep the slug sitemap, add hreflang only for real alternate URLs, and do not restore numeric canonical URLs.
- Do **not** start B-13/B-14 or any other card from this report; B-08 authorises only the five source/test files and 28 modifications listed above.

---

**Verification statement:** every PASS above corresponds to a command executed in the isolated copy; raw output is under `company59-cms/docs/evidence/b08/`. MySQL, production data, browser QA and OD-13 approval are explicitly **NOT RUN / PENDING** with reasons; none is reported as passing by inference. `D:\Web 59` and the real `.env.production` were not written to, read or modified.
