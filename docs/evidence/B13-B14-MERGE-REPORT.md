# B13-B14-MERGE-REPORT.md — SEO (B-13) + UX (B-14) merged onto B-11

**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete in the isolated copy** — code and tests merged; browser QA, MySQL, external providers and production remain **NOT RUN**.
**Workspace:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b13-b14-merge-20261027-194522`
**App root in workspace:** `...\c59-b13-b14-merge-20261027-194522\company59-cms`
**Base:** `D:\Web 59` (B-11 and all prior cards applied) — **not edited**.
**Sources:** `...\opencode\c59-b13-20261027-185637` and `...\opencode\c59-b14-20261027-185645`.
**Out of scope / not started:** B-15, B-16, B-17, B-18. No dependency, production schema, provider or deployment change.

---

## 1. Result

| Item | Value |
|---|---|
| Baseline (B-11 tree, per B13/B14 reports) | **503 passed / 3,364 assertions** |
| Merged full suite | **542 passed / 4,095 assertions**, exit 0 (111.75 s) |
| Delta | **+39 tests / +731 assertions** (B-13 +22/+286, B-14 +17/+445) |
| Focused B-13 SEO | **22 / 284** |
| Focused B-14 UX | **17 / 439** |
| Unique source files changed | **129** (96 modified, 33 added, 0 deleted) |
| PHP lint | **420 files, 0 failures** |
| Blade compile / config cache | **PASS / PASS** |
| Route inventory | **233 routes / 218 named / 0 duplicate names** |
| Composer hashes | **unchanged** (`composer.json`, `composer.lock`) |
| Real `.env.production` | **absent from the copy; owner file metadata unchanged** |
| Browser QA / MySQL / external services | **NOT RUN** (reasons in §6) |

The merged suite is exactly `503 + 22 + 17 = 542`; no B-13/B-14 test was skipped, renamed or removed.

---

## 2. Merge order and overlap resolution

Order: **B-13 first, B-14 second**, then manual three-way reconciliation of the 13 files both cards touched. Non-overlap files were copied from their source tree after confirming their hash matched the B-11 base apart from that card's change. No B-11-era file was replaced by an older copy.

| Overlap file | Resolution |
|---|---|
| `app/Http/Controllers/CareerController.php` | B-13 `SeoPresenter` injection/`$seo` **plus** B-14 `PublicFormGuard::looksAutomated()`. |
| `app/Http/Controllers/ContactFrontendController.php` | Same pattern: B-13 `$seo` **plus** B-14 automated-form guard. |
| `app/Http/Kernel.php` | B-13 global `LocalizeRoutes` **plus** B-14 `public.challenge` route alias. |
| `app/Support/helpers.php` | B-13 `locale_prefix()`/`locale_url()` **plus** B-14 `language_switch_url()`, reworked to emit real `/en` URLs (see §3). |
| `routes/web.php` | B-13 `/{locale}/...` public routes **plus** B-14 `public.challenge` on both POSTs and a localized privacy route. |
| `resources/views/frontend/layouts/main.blade.php` | B-13 head/metadata/JSON-LD **plus** B-14 skip link, preloader failsafe, `<main>` target, accessible back-to-top/modal. |
| `resources/views/frontend/partials/topbar.blade.php` | B-13 path-preserving locale hrefs **plus** B-14 `role="group"`, labels, `hreflang`, `aria-current`. |
| `resources/views/frontend/partials/header.blade.php` | B-13 `locale_url()` navigation **plus** B-14 ARIA search/menu controls and labelled input. |
| `resources/views/frontend/partials/sidemenu-drawer.blade.php` | B-13 `locale_url()` links **plus** B-14 dialog/`aria-modal`/labels and localized language switch. |
| `resources/views/frontend/contact.blade.php` | B-13 H1/metadata **plus** B-14 labels, old-input, error alert, consent and challenge partials. |
| `resources/views/frontend/careers.blade.php` | B-13 H1/metadata **plus** B-14 accessible application modal, PDF-only CV field, consent and challenge partials. |
| `resources/views/admin/layouts/admin.blade.php` | B-14 skip link/`#admin-main`/head `csp-actions.js` **plus** B-13 `noindex` and `admin-seo-preview.js`; the duplicate bottom `csp-actions.js` stays removed. |
| `resources/views/admin/login.blade.php` | B-14 auth.css/accessible rewrite **plus** B-13 `noindex, nofollow`. |

`public/storage/.gitkeep` and `.htaccess` are a junction in the owner checkout; `robocopy` materialized the target as a real directory. Their bytes are identical to `storage/app/public/.htaccess` (same SHA-256), so there is **no source change** there.

---

## 3. Behavior that had to be reconciled

1. **Language switch (B-14 `?lang=` vs B-13 `/en` trees).** B-13 wins: `language_switch_url()` now builds `/tin-tuc` or `/en/tin-tuc` from the public path and preserves every other query parameter. It keeps a `lang=vi|en` flag on the link so the B-14 test expectation and the legacy session fallback still work, but the canonical/hreflang never depend on it. Topbar and drawer share the helper, so both show the real locale URL and `aria-current`.
2. **Privacy route (B-14 new page).** B-14 added `/chinh-sach-bao-mat` outside the locale tree while B-13 makes every public page locale-aware. Merged as `/{locale}/chinh-sach-bao-mat`, named `privacy`: `/chinh-sach-bao-mat` and `/en/chinh-sach-bao-mat` both return 200; `route('privacy')` still emits the clean Vietnamese URL through the existing empty `locale` default.
3. **Privacy metadata.** The B-13 layout fallback would have titled an unknown route “Page not found”. Added `SeoPresenter::forPrivacy()` (title/description/canonical/breadcrumb) and a `forRequest()` branch. Because OD-13 is pending and the text is a draft, the page is `noindex, follow` while `privacy.policy.status` is not `approved`; it becomes indexable automatically when approved.
4. **Challenge middleware on localized POSTs.** B-14’s `public.challenge` was applied to the B-13 `/{locale}/tuyen-dung/nop-ho-so` and `/{locale}/lien-he` routes, not to the old unprefixed paths.
5. **Admin head scripts.** B-14 moved `csp-actions.js` to the head and removed the bottom duplicate; B-13’s `admin-seo-preview.js` and `noindex` are kept. No inline script was introduced, so B-04b CSP nonce behaviour is unchanged.
6. **CV upload.** B-14 narrows the applicant file input to PDF only (`accept=".pdf,application/pdf"`), matching B-12’s server-side PDF scan; B-12’s storage/AV rules are untouched.
7. **SEO and UX on the same pages.** B-13 single-H1/metadata/JSON-LD output is preserved on home, news, projects, investments, subsidiaries, about, careers, contact and search; B-14 consent, challenge, preloader and accessibility markup is added around it without a second H1.

---

## 4. Files changed

**96 modified / 33 added / 0 deleted** relative to the B-11 base. The machine-readable manifest with hashes is `merge-tools/merge-diff.txt`.

- **B-13 only:** 43 modified + 9 added (SEO presenter/meta, `LocalizeRoutes`, `config/seo.php`, OG image, admin SEO fields/preview, SEO test, SEO policy doc, plus the page/controller/route/view edits).
- **B-14 only:** 40 modified + 24 added (challenge seam, notifications, privacy/retention, workflow, auth CSS, accessibility, admin UX, tests, migration, privacy page/partials).
- **Both:** the 13 files in §2 (counted once).
- **Junction materialization:** `public/storage/.gitkeep`, `public/storage/.htaccess` (identical bytes; not a source change).

No B-08 slug/301 files, B-09 cache files, B-10 auth/MFA controllers, B-11 data-integrity files, B-12 asset/upload files or B-05 authorization matrix were replaced with older content.

---

## 5. Commands and results (PASS / FAIL / NOT RUN are literal)

| # | Command | Result | Evidence |
|---|---|---|---|
| 1 | `robocopy "D:\Web 59" "<workspace>" /E /XD .git storage\logs /XF .env.production` | **PASS** — exit 1 (≤7); `.env.production` absent | this report |
| 2 | `php -l` over `app`, `config`, `routes`, `database`, `tests` | **PASS** — 420 files, 0 failures | `merge-tools/php-lint.txt` |
| 3 | `php artisan view:clear && view:cache` | **PASS** — all Blade templates compiled | `merge-tools/blade-compile.txt` |
| 4 | `php artisan config:cache && config:clear` | **PASS** | `merge-tools/config-cache.txt` |
| 5 | Full suite `php artisan test --compact` | **PASS** — **542 / 4,095**, exit 0 (111.75 s) | `merge-tools/full-suite-1.txt` |
| 6 | Focused B-13 `SeoRemediationTest` | **PASS** — 22 / 284 | `merge-tools/focused-b13.txt` |
| 7 | Focused B-14 `B14UxAccessibilityTest` + `B14WorkflowAndPrivacyTest` | **PASS** — 17 / 439 | `merge-tools/focused-b14.txt` |
| 8 | B-08 `SlugLookupAndCanonicalRedirectTest` | **PASS** — 13 / 152 | run log |
| 9 | B-09 `PublicQueryBoundsAndCachingTest` | **PASS** — 15 / 81 | run log |
| 10 | B-10 auth/MFA/reset (4 test classes) | **PASS** — 25 / 176 | `merge-tools/focused-b08-b11.txt` |
| 11 | B-11 `DataIntegrityAndMySqlSearchTest` | **PASS** — 13 / 96 | run log |
| 12 | B-12 assets/PDF/upload/error/CSP | **PASS** — 80 / 465 | `merge-tools/focused-b12-csp.txt` |
| 13 | B-05 authorization/navigation/inventory/lifecycle | **PASS** — 36 / 816 | `merge-tools/focused-b05.txt` |
| 14 | `php artisan route:list --json` | **PASS** — 233 routes / 218 named / 0 duplicate | `merge-tools/route-list.json` |
| 15 | `php artisan schedule:list` | **PASS** — no purge entry while retention disabled | `merge-tools/schedule-list.txt` |
| 16 | `node --check` on changed JS (6 files) | **PASS** | `merge-tools/node-check.txt` |
| 17 | HTTP smoke — 13 URLs | **PASS** — all 200 (table below) | `merge-tools/http-smoke.txt` |
| 18 | Canonical/H1/locale/noindex markers | **PASS** | `merge-tools/http-markers.txt` |
| 19 | B-08 301 spot checks | **PASS** — `/tin-tuc/1`, legacy `/index.php?...`, `/en/tin-tuc/1`, `/about` | `merge-tools/http-301-clean.txt` |
| 20 | Sitemap/robots spot checks | **PASS** — 582 locs, 0 numeric, 0 `?lang=`, robots HTTPS sitemap | `merge-tools/sitemap.xml`, `robots.txt` |
| 21 | Secret/PII scan of 156 changed/artifact files | **PASS** — 0 hits; production env absent | `merge-tools/secret-scan.txt` |
| 22 | Composer + owner integrity | **PASS** — hashes identical; `.env.production` 2,890 B / 2026-10-22 09:24:20 unchanged | command output |
| 23 | **Browser QA** | **NOT RUN** — no attached desktop browser; 320 px/focus-trap/preloader visuals are static/HTTP assertions only | — |
| 24 | **MySQL 8 suite** | **NOT RUN** — SQLite only; no MySQL listener | — |
| 25 | **Rich Results / Search Console / Bing** | **NOT RUN** — external services | — |
| 26 | **Real CAPTCHA / mail / queue worker / retention purge** | **NOT RUN** — OD-13/22 and provider credentials are owner decisions; defaults disabled | — |
| 27 | **Production migration/deploy** | **NOT RUN** — owner-managed; B-14 columns are additive but need a verified backup | — |

### 5.1 HTTP smoke (local `artisan serve`, testing env)

| URL | Status | H1 | Canonical | `lang` | Robots |
|---|---|---|---|---|---|
| `/` | 200 | 1 | 1 | vi | index, follow |
| `/lien-he` | 200 | 1 | 1 | vi | index, follow |
| `/tin-tuc` | 200 | 1 | 1 | vi | index, follow |
| `/tin-tuc/<slug>` | 200 | 1 | 1 | vi | index, follow |
| `/cong-trinh/<slug>` | 200 | 1 | 1 | vi | index, follow |
| `/tuyen-dung` | 200 | 1 | 1 | vi | index, follow |
| `/tim-kiem?q=BQP` | 200 | 1 | 1 | vi | noindex, follow |
| `/chinh-sach-bao-mat` | 200 | 1 | 1 | vi | noindex, follow (draft) |
| `/en/tin-tuc` | 200 | 1 | 1 | en | index, follow |
| `/en/lien-he` | 200 | 1 | 1 | en | index, follow |
| `/cpanellogin/login` | 200 | 1 | 0 | vi | noindex, nofollow |
| `/sitemap.xml` | 200 | — | — | — | — |
| `/robots.txt` | 200 | — | — | — | — |

Marker checks: `?lang=en` returns 200 with canonical `/en/tin-tuc`; category filters keep `?cat=` and are `noindex, follow`; `meta keywords` count is 0 on every checked page; `/en/chinh-sach-bao-mat` is 200 with the English canonical. The local sitemap is HTTP because `APP_ENV=testing`/local `APP_URL`; B-13’s suite assertion for production `secure_url` passes, and `robots.txt` advertises `https://company59.vn/sitemap.xml`.

---

## 6. Preservation of earlier cards

- **B-05:** 36/816 focused pass (`AuthorizationMatrixTest`, `AdminNavigationVisibilityTest`, `AdminRouteInventoryTest`, `AdminUserLifecycleTest`); editors still get 403 on workflow changes and see no PII navigation.
- **B-08:** 13/152 pass; numeric/legacy URLs 301 one hop to canonical slugs, including inside `/en`; sitemap remains slug-only.
- **B-09:** 15/81 pass; sitemap cache/`Cache-Control` and bounded public queries unchanged.
- **B-10:** 25/176 pass; MFA, session versioning, password reset and change-password flows untouched; `MFA_ENABLED=false` remains default.
- **B-11:** 13/96 pass; data-integrity indexes/commands untouched.
- **B-12:** 80/465 pass across asset versioning, media PDF, upload scanning/pipeline, execution deny, error pages and CSP; the CAPTCHA CSP origins are emitted only when a provider is fully configured.
- **B-13:** 22/284 pass; 18/18 SEO checks still hold after B-14 markup.
- **B-14:** 17/439 pass; consent/workflow/accessibility/language-switch assertions hold.

**Default-disabled:** `CHALLENGE_ENABLED=false`, `PRIVACY_RETENTION_ENABLED=false`, admin notification recipient empty, `MFA_ENABLED=false`. OD-12/13/22 remain pending.

---

## 7. Residuals and NOT RUN

1. **Browser QA NOT RUN** — desktop/320 px auth, no-JS preloader, drawer/modal focus trapping and touch target checks still need a real browser pass.
2. **MySQL NOT RUN** — the B-14 additive columns/indexes were exercised on SQLite only.
3. **External validation NOT RUN** — Rich Results/Search Console/Bing, a staging crawl diff and real provider/mail/queue delivery.
4. **Retention/legal NOT APPROVED** — privacy text is a draft; purge remains disabled and no production row was moved or deleted.
5. **Locale architecture** — `/en` is real; the internal `/vi` rewrite is an implementation detail. Future OD-24 may expose `/vi` explicitly.
6. **Privacy page indexing** — deliberately `noindex, follow` while draft; flipping `PRIVACY_POLICY_STATUS=approved` makes `forPrivacy()` indexable without a code change.
7. **SQLite test DB** — only the isolated copy’s `database/testing.sqlite` received the additive B-14 columns so the suite can run; no owner/production database was touched.

---

## 8. Rollback

The work is file-level and isolated; no production data, dependency or deployment changed.

1. Restore the 96 modified paths from `D:\Web 59\company59-cms`; delete the 33 added paths listed in `merge-tools/merge-diff.txt` (do not delete the pre-existing `public/storage` link).
2. `php artisan view:clear`, `config:clear`; `cache:clear` if a cached config was used.
3. B-14’s migration is additive (`consent_*`, `status_note`/`admin_note`, `status_changed_*`, `created_at` indexes). On a real database, roll it back only after a verified backup; `down()` drops only those columns/indexes.
4. In this copy, restore `database/testing.sqlite` from the base tree if the test DB should be reset; never roll back an owner DB without a backup.
5. Fast feature rollback: keep `CHALLENGE_ENABLED=false`, `PRIVACY_RETENTION_ENABLED=false`, `NOTIFICATIONS_ENABLED=false`, `MFA_ENABLED=false`; clear caches.

---

## 9. Secret / PII hygiene

- `.env.production` is **absent** from the isolated tree; it was excluded with `/XF` and its owner metadata is unchanged (2,890 bytes, 2026-10-22 09:24:20).
- No credential, private key, CAPTCHA secret, mail password or token was printed or stored. The scan covered 156 changed source/artifact files (dotenv files and binaries excluded): **0 hits**.
- Test fixtures are synthetic; no real contact/candidate data was created, exported or deleted. The only contact values in HTTP evidence are public website content already rendered by the site.
- No production access, DB connection, mail send, CAPTCHA call or deployment.

---

## 10. Next card

**B-07 (framework/PHP upgrade)** remains the highest-risk launch gate. **B-15** (per-entity social cards/SEO depth) and B-16/B-18 remain post-launch and were **not started**. Do not apply this copy to `D:\Web 59`; the parent session reviews and applies.

---

**Verification statement:** every PASS above corresponds to a command run in `C:\Users\roman\AppData\Local\Temp\opencode\c59-b13-b14-merge-20261027-194522`; raw output is under `merge-tools/`. Browser QA, MySQL, external services, provider credentials and production are explicitly **NOT RUN** with reasons and are not reported as passing by inference. `D:\Web 59` was not edited.
