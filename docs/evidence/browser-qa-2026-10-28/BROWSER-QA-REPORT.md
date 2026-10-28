# Browser QA — 2026-10-28

**Scope:** release candidate `release-candidate-2026-10-28` (Laravel 12.70.1),
browser QA and CSP-enforcement rehearsal on a migrated copy of the owner database.
**Verdict:** **PASS for the tested public and admin pages.** This is local evidence,
not a production release authorization. CSP remains **report-only** in the template.

---

## 1. Environment

| Item | Value |
|---|---|
| Browser | In-app Chromium (OpenCode browser tools) |
| Viewport | ~785 CSS px (desktop window; 320 px not available) |
| App runtime | PHP 8.2.12, Laravel 12.70.1 |
| Server | `php artisan serve`, `127.0.0.1:8000` (report-only) and `:8001` (enforced) |
| Database | **copy** of `database/database.sqlite` → `database/qa.sqlite`, migrations applied |
| Owner database | **not migrated, not modified** |
| Mail / queue | log mailer, sync queue; no external delivery |
| QA database | deleted after the run |

The QA copy was migrated with all pending B-02/B-08/B-10/B-11/B-14 migrations:
**exit 0**, backfill produced **19/19 projects, 15/15 news, 7/7 investments,
6/6 subsidiaries** unique slugs; MFA columns and queue tables present.
`cms:data-integrity` reported only the known flags (66 orphan `user_roles`,
4,683 unused `contact_enquiries`, historical NULL messages/CVs).

---

## 2. Page results

Public pages (report-only and enforced, matching `APP_URL`):

| URL | Status | H1 | Canonical | Robots | Console errors | Broken images |
|---|---|---|---|---|---|---|
| `/` | 200 | 1 | `/` | index | 0 | 0 |
| `/tin-tuc` | 200 | 1 | `/tin-tuc` | index | 0 | 0 |
| `/tin-tuc/{slug}` | 200 | 1 | self | index | 0 | 0 |
| `/cong-trinh` | 200 | 1 | `/cong-trinh` | index | 0 | 0 |
| `/cong-trinh/{slug}` | 200 | 1 | self | index | 0 | 0 |
| `/du-an-dau-tu` | 200 | 1 | self | index | 0 | — |
| `/du-an-dau-tu/{slug}` | 200 | 1 | self | index | 0 | 0 |
| `/cong-ty-thanh-vien` | 200 | 1 | self | index | 0 | 0 |
| `/cong-ty-thanh-vien/{slug}` | 200 | 1 | self | index | 0 | 0 |
| `/tuyen-dung` | 200 | 1 | self | index | 0 | 0 |
| `/lien-he` | 200 | 1 | self | index | 0 | 0 |
| `/tim-kiem?q=an` | 200 | 1 | `/tim-kiem` | **noindex, follow** | 0 | 0 |
| `/chinh-sach-bao-mat` | 200 | 1 | self | **noindex, follow** | 0 | 0 |
| `/en`, `/en/tin-tuc` | 200 | 1 | self | index | 0 | 0 |
| `/khong-ton-tai` | 404 | 1 | — | noindex | expected 404 | 0 |
| `/cpanellogin/login` | 200 | 1 | — | noindex | 0 | 0 |

Admin pages (authenticated QA superadmin):

| URL | Result |
|---|---|
| `/cpanellogin` | 200, dashboard, 0 console errors |
| `/cpanellogin/contact` | 200, QA submission visible, status action present |
| `/cpanellogin/news/1/edit` | 200, preview link + status/featured fields present |
| `/cpanellogin/users` | 200, MFA reset / lifecycle actions present |
| `/cpanellogin/banners` | 200; one 404 for stale `images/hero/hero-custom-test.jpg` setting (data, not code) |
| `/cpanellogin/settings`, `/audit-logs` | 200, 0 console errors |
| `/cpanellogin/mfa/setup` | 404 — **expected**, MFA disabled by default |

Login, logout and session handling worked. Contact workflow was exercised end to
end on the QA copy: a public submission was stored with `subject`, `message`,
`consent_at=draft-2026-10`, status changed `0 → 1` with a note, and audit rows
`workflow_status`/`pii_view` recorded against the QA admin. No real mail was sent.

---

## 3. Defects found and fixed during QA

| # | Defect | Fix |
|---|---|---|
| 1 | `#modal-img src=""` and the admin media thumb caused a request for the page URL / broken image | Removed empty `src`; added a static regression test |
| 2 | Nine icon-only project zoom buttons had **no accessible name** | Added `aria-label="Xem nhanh dự án: …"` and `aria-hidden` on the icon; regression test |
| 3 | 42+ internal links contained a literal `?locale=` | Custom `LocaleAwareUrlGenerator` strips only the empty locale parameter; 4 tests |
| 4 | `/en/tin-tuc` images broken: B-15 emitted `<picture>` variants on `https://company59.vn` that exist only locally | Emit variant sources only when the absolute origin matches the serving host; foreign origin keeps the working `<img>` fallback; 2 tests |
| 5 | `/?route=product/product…` rendered the homepage with **200** (soft duplicate) | Unmapped legacy `route=` now 301s; static legacy routes map to `/lien-he`, `/tim-kiem`, `/tin-tuc`; 2 tests |
| 6 | Missing uploaded banner produced a 404 background on `/cong-trinh` | Runtime `storage/`/`uploads/` banner paths fall back to the default when the file is absent; 2 tests |
| 7 | Every generated URL leaked `?locale=` from `URL::defaults(['locale' => ''])` | Same central fix as #3; static paths remain untouched |

---

## 4. Redirects / sitemap / robots

Verified with `curl` (not a following client):

| URL | Result |
|---|---|
| `/cong-trinh/1`, `/tin-tuc/1`, `/du-an-dau-tu/1`, `/cong-ty-thanh-vien/1` | **301** to slug |
| `/en/tin-tuc/1`, `/en/cong-trinh/1` | **301** preserving `/en` |
| `/index.php?route=common/home` | **301** `/` |
| `/index.php?route=news/news&news_id=1` | **301** to canonical news slug |
| `/index.php?route=product/product&product_id=1` | **301** `/` (was 200 duplicate) |
| `/cong-trinh/khong-ton-tai-xyz` | **404** |

Sitemap: **118 URLs**, 0 numeric IDs, 0 `?locale=`, 0 noindex paths, 0 duplicate
`<loc>`, 354 `hreflang` links, 59 English URLs, `<lastmod>` present. Local URLs
use `http://127.0.0.1` because `APP_ENV=local`; production emits HTTPS when
`APP_ENV=production` and `APP_URL=https://…` (enforced by `deploy:verify`).
`robots.txt` disallows `/cpanellogin/`, `/admin/`, `/api/`, `/tim-kiem`,
`/en/tim-kiem` and declares `https://company59.vn/sitemap.xml`.

---

## 5. CSP enforcement rehearsal

`CSP_REPORT_ONLY=false APP_URL=http://127.0.0.1:8001` with the QA database:

- Enforced header present (`Content-Security-Policy`, nonce-based `script-src`).
- **0 CSP violations** on: `/`, `/tin-tuc`, `/cong-trinh`, `/tuyen-dung`,
  `/lien-he`, `/tim-kiem`, `/en`, `/cpanellogin/login`, `/cpanellogin`,
  `/cpanellogin/contact`, `/cpanellogin/news/1/edit`, `/cpanellogin/users`,
  `/cpanellogin/banners`, `/cpanellogin/settings`, `/cpanellogin/audit-logs`.
- The only earlier "violations" were an invalid test setup: the enforced server
  ran on `:8001` while `APP_URL` forced assets to `:8000`, making every asset
  cross-origin. With matching `APP_URL`, the policy is clean.

**Decision:** keep `CSP_REPORT_ONLY=true` in `.env.production.example` until the
staging smoke with the real production origin, third-party tags and certificate
setup. The flip command is documented in `docs/security/csp-policy.md`.

---

## 5.1 Post-URL-safety browser recheck (2026-10-28)

After the independent review found editor-controlled `javascript:` URLs, the
sanitizers were applied and the same clean-seeded app was rechecked in Chromium:

| Check | Result |
|---|---|
| 10 pages (`/`, news/projects/investments/subsidiaries lists, careers, contact, search, `/en/tin-tuc`, admin login) | 200, **0 console errors** |
| `href`/`src` starting with `javascript:` | **0** |
| `?locale=` links | **0** |
| Broken images | **0** |
| One H1 / horizontal overflow | 1 / none |

Raw DOM results: [`browser-recheck-after-url-safety.json`](browser-recheck-after-url-safety.json);
CSP header: [`csp-headers.txt`](csp-headers.txt).

## 6. Not verified

1. **320 px** responsive pass — the in-app window could not be resized; CSS
   breakpoints were reviewed statically only.
2. Screenshots — the tab was not visible for `browser.screenshot`.
3. Keyboard focus-trap end-to-end and screen-reader output.
4. Firefox/Safari and real mobile devices.
5. Production origin, CDN/WAF, TLS/HSTS, real GA/YouTube consent state.
6. MySQL 8, GitHub Actions, DAST/load and independent review.
7. Admin pages at narrow widths show horizontal page overflow at 785 px; the
   public pages do not. Admin list responsiveness remains a follow-up.

---

## 7. Release impact

- Six code defects were fixed after the first freeze; the candidate was
  re-committed and re-tagged after the full suite.
- Full suite after fixes: **589 tests / 4,493 assertions** (release-freeze evidence).
- Browser QA is no longer "NOT RUN" for the tested pages. It is still not a
  substitute for staging QA with the production origin.
- No production deployment, migration, mail send or release authorization was
  performed.

---

## 8. Lighthouse and 320 px addendum (2026-10-28)

- **Lighthouse:** 14/14 page families at **100/100/100** (Accessibility, Best
  Practices, SEO). See `docs/evidence/lighthouse/`.
- **320 px:** headless Chrome CDP at 320×900 shows no horizontal overflow on
  `/`, `/lien-he`, `/tin-tuc`, `/cpanellogin/login`; screenshots and metrics in
  `docs/evidence/browser-qa-2026-10-28/320/`.
- Fixed: contrast tokens, footer 44 px targets, heading order, logo aspect ratio,
  descriptive news link text, responsive news grid, banner padding and the admin
  login meta description.
- Still **NOT RUN:** real iOS/Android devices, screen readers, Firefox/Safari,
  mobile Lighthouse scores, staging CSP with production tags, DAST/load.
