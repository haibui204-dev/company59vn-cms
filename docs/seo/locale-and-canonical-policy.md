# Locale and canonical URL policy (B-08 / B-13)

**Status:** implemented in code and exercised by the local SQLite suite.
External validation (Search Console, Bing, Rich Results, a staging crawl) is
**NOT RUN**. No production URL change is authorized by this document.

**Implementation**

- `app/Http/Middleware/LocalizeRoutes.php` — internal rewrite to the `{locale}` route tree.
- `app/Http/Middleware/SetLanguage.php` — path locale, legacy `?lang=`, session fallback.
- `app/Services/SeoPresenter.php` — title, description, canonical, robots, hreflang, OG, JSON-LD.
- `app/Support/SeoMeta.php` — immutable metadata object.
- `app/Http/Controllers/SitemapController.php` — canonical sitemap.
- `app/Services/SlugService.php` and `config/slugs.php` — canonical detail paths and the `public-detail` throttle.
- `public/robots.txt` — crawl directives.

---

## 1. Locale trees

| Locale | Public URL | Notes |
|---|---|---|
| Vietnamese (default) | `/`, `/tin-tuc`, `/cong-trinh/{slug}`, … | No visible `/vi` prefix |
| English | `/en`, `/en/tin-tuc`, `/en/cong-trinh/{slug}`, … | Real, crawlable URLs; no session required |

`LocalizeRoutes` rewrites a Vietnamese path to `/vi/...` only for internal route
matching. The visible URL, canonical, hreflang, Open Graph URL, sitemap and
internal links never expose `/vi`.

Legacy `?lang=vi|en` still selects the language and updates the session for
backwards compatibility, but it is **not** a crawlable locale signal. The page
returns 200 with a canonical that points at the path tree (`/tin-tuc` or
`/en/tin-tuc`); tracking parameters are never copied into the canonical.

## 2. Canonical rules

1. One absolute canonical per page, generated only by `SeoPresenter::absolute()`
   or `canonicalWithQuery()`; templates must not hand-build a canonical.
2. The canonical is the current locale path **without** tracking parameters.
   Query parameters are retained only when they are a real content state:
   category filters (`?cat=`) and pagination (`?page=`).
3. The Vietnamese home canonical is `https://<host>/` (trailing slash), matching
   the sitemap `<loc>` form. The English home canonical is `/en`.
4. Entity detail pages use the stored **slug** (`SlugService::canonicalPath()`),
   not a numeric ID, alias or title-derived URL.
5. Numeric, `{id}-{slug}`, `{slug}-{id}`, `url_alias` and legacy redirect targets
   return a **single-hop 301** to the canonical slug. Unknown slugs return 404
   without a full-table scan.
6. `?lang=` does not create a second canonical; the canonical reflects the path
   tree, not the query.
7. A canonical must never point to a different locale unless hreflang and the
   visible language switch also agree.

## 3. hreflang rules

`SeoPresenter::alternates()` builds `vi`, `en` and `x-default` from the canonical
path and preserves the same content query (`?cat=`, `?page=`).

- `x-default` is the Vietnamese URL.
- An entity with no English description suppresses the `en` alternate and is
  `noindex, follow` on the English path. The sitemap applies the same rule.
- Static/listing pages always advertise both trees.
- Do not add a `hreflang` for a page that returns 404, redirects, or has no real
  translation.

## 4. Robots policy

| Surface | Robots | Reason |
|---|---|---|
| Home, static pages, listings, published entity pages | `index, follow` (news adds `max-image-preview:large`) | Canonical content |
| Listing with a category filter (`?cat=`) | `noindex, follow` | Filter duplicates; links still crawlable |
| Search results (`/tim-kiem`, `/en/tim-kiem`) | `noindex, follow` | Query pages are not content |
| Privacy notice while `PRIVACY_POLICY_STATUS` is not `approved` | `noindex, follow` | Draft legal text |
| Privacy notice after approval | `index, follow` | No code change required |
| Admin/login/API docs | `noindex, nofollow` | Private |
| 404 / unknown route | `noindex, nofollow` | Error page |
| English entity without an English description | `noindex, follow` | Empty translation |

`robots.txt` disallows `/cpanellogin/`, `/admin/`, `/api/`, `/tim-kiem` and
`/en/tim-kiem`, and advertises `https://company59.vn/sitemap.xml`.

## 5. Slugs and redirects (B-08)

- One stable slug per entity, stored on the entity table with a unique index; it
  is not regenerated on rename.
- Collisions are resolved deterministically (`-2`, `-3`, …) at backfill/create
  time; a live URL is never rewritten by a re-run.
- `cms:backfill-slugs --dry-run` is the review command; the migration is
  **proposed** under OD-13 and has not run against a production database.
- Detail routes are throttled by `throttle:public-detail` (default
  **120 req/min/IP**, `PUBLIC_DETAIL_RATE_LIMIT`). This is an application floor,
  not the edge WAF (B-17/OD-21).
- Redirect targets are normalised to the current canonical path; if the
  normalised target equals the request path, the middleware falls through rather
  than looping.

## 6. Sitemap and structured data

- `/sitemap.xml` contains canonical **slug** URLs only; no numeric IDs, no
  `?lang=`, no filtered/listing duplicates.
- The sitemap is cached for 900 s and sends `Cache-Control: public, max-age=900`;
  content/admin writes invalidate it.
- `<xhtml:link rel="alternate">` entries are emitted only where the English page
  exists.
- JSON-LD covers `GovernmentOrganization`, `WebSite`/`SearchAction`,
  `WebPage`/`ItemPage`, `BreadcrumbList`, and `Article` for news.
- One 1200×630 Open Graph image is committed at
  `public/images/og/company59-og-1200x630.jpg`; entity images are used only when
  local and exactly that size.
- Titles are capped at 60 characters and descriptions at 160 by the presenter.

## 7. Verification and current gaps

Verified locally (B-13/B-14 merge evidence):

- 13 public URLs returned 200 with one H1, one canonical, correct `lang` and
  robots markers.
- `?lang=en` returned 200 with the `/en/...` canonical; category filters kept
  `?cat=` and were `noindex, follow`.
- The local sitemap contained **582** `<loc>` entries, 0 numeric IDs and 0
  `?lang=` URLs; `robots.txt` advertised the HTTPS sitemap.

**NOT RUN:** production crawl, Search Console/Bing submission, Rich Results
validation, hreflang validator, canonical crawl diff, indexed-page monitoring and
a real 301 check against the production host. The local sitemap is HTTP because
the testing `APP_URL` is HTTP; production must use the HTTPS `APP_URL` (or
`SEO_SITEMAP_BASE_URL`).

## 8. Change control

Any change to a slug, canonical host, locale prefix, robots rule or redirect
policy needs:

1. a written change note with before/after URLs;
2. a one-hop redirect map for every affected historical URL;
3. a staging crawl (status + canonical + hreflang + robots);
4. owner approval where URLs or indexability change;
5. a rollback plan that restores the previous slug/redirect rows.
