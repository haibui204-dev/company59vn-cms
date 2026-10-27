# B-13 SEO architecture — locale, canonical and index policy

**Status:** implemented in the B-13 isolated copy (review pending).
**Owner decisions still open:** whether `/en` becomes the permanent public English
tree (OD-24 candidate), and whether category/filter pages should be indexable
(a product decision; the current policy follows the audit and marks them
`noindex,follow`).

## 1. Locale URLs

| Locale | Public URL | Indexable | Session dependency |
|---|---|---|---|
| Vietnamese | `/`, `/tin-tuc`, `/cong-trinh/{slug}` | yes | no |
| English | `/en`, `/en/tin-tuc`, `/en/cong-trinh/{slug}` | yes when an English description exists | no |

`LocalizeRoutes` rewrites a Vietnamese public request to an internal `/vi/...`
path before route matching. The internal prefix never appears in HTML, a
canonical, a pagination link or a `Location` header. English requests use
`/en/...` directly. `SetLanguage` resolves the locale from the path first; the
legacy `?lang=` switch still works but is no longer the only crawlable signal.

Why the internal prefix: Laravel optional route parameters must be the last
segment, so a `/{locale?}/tin-tuc` route would make `/tin-tuc` unmatchable. A
required locale segment plus a pre-routing rewrite keeps one route name and
clean Vietnamese URLs.

**Deferred migration:** a later card can remove the rewrite and serve `/vi/...`
explicit redirects or a host-based split. Nothing in the presenter, sitemap or
hreflang depends on the internal prefix; only `LocalizeRoutes` and `SetLanguage`
would change.

## 2. Canonical policy

- One canonical element per response, absolute, built only by
  `App\Services\SeoPresenter`.
- Detail pages use the preferred B-08 slug (`/tin-tuc/{slug}`) and ignore every
  query parameter (tracking, `lang`, `utm_*`, `fbclid`).
- Listing pages keep `page` (self-canonical pagination, page 1 omitted) and a
  valid `cat` filter; all other parameters are dropped.
- `/tim-kiem` canonical is the clean `/tim-kiem` endpoint, never `?q=`.
- `/en` pages are self-canonical (`/en/...`), not canonicalised back to
  Vietnamese.
- `?lang=en` canonicalises to `/en/...`; `?lang=vi` to the Vietnamese URL.

## 3. Robots policy

`index,follow` for home, static pages, listing base pages and detail pages with
content. `noindex,follow` for:

- `/tim-kiem` and `/en/tim-kiem`;
- category filters (`?cat=...`);
- an English detail page whose entity has no English description;
- 404/403/419/500/503 error views;
- admin (`/cpanellogin`, all admin pages), API docs and OpenAPI raw file
  (admin/API docs also carry a `noindex` meta tag).

`public/robots.txt` disallows the same non-content areas and advertises the
HTTPS sitemap (`https://company59.vn/sitemap.xml`).

## 4. hreflang

Every indexable page emits `vi`, `en` and `x-default` (vi). Listing alternates
preserve `page` and `cat`, so an English page never points at an unrelated
base URL. An entity without an English description emits only `vi` and
`x-default`; the sitemap applies the same rule. There is no `?lang=` hreflang.

## 5. Sitemap

`SitemapController` builds one canonical URL set from B-08 slugs:

- Vietnamese and English `<loc>` entries only for real pages;
- `<xhtml:link>` alternates only when the English page exists;
- numeric IDs are never emitted;
- `lastmod` from `updated_at`;
- cached by B-09 (`public_cache.sitemap.ttl`, default 900 s) and invalidated by
  content/admin writes;
- absolute base URL from `SEO_SITEMAP_BASE_URL` or `APP_URL`; in production
  the code forces `https` (`secure_url`).

## 6. Legacy URLs and 301s

- `/index.php?route=news/article&news_id={id}` → one 301 to the slug.
- `/index.php/tin-tuc/{id}` → one 301 to the slug.
- `/index.php` and `?route=common/home` → 301 `/`.
- Numeric and `<slug>-<id>` / `<id>-<slug>` duplicates → 301 to the B-08
  canonical slug (B-08 behaviour preserved).
- Inside `/en`, legacy 301s stay inside `/en`.
- Redirect-table targets are normalised to one hop (B-08).

## 7. Metadata fields (owner-editable)

The existing description tables already have `meta_title`, `meta_description`,
`meta_title_og`, `meta_description_og`; the parent tables have `image_og`.
B-13 exposes them in the project/news admin forms and accepts them in
`ProjectStore/UpdateRequest` and `NewsStore/UpdateRequest`.

- Empty/absent fields fall back to the entity name and intro/description.
  `meta_title_og`/`meta_description_og` override `og:title`/`og:description`
  when present; otherwise they mirror the normal title/description.
- An update that does **not** send a meta key preserves the stored value (the
  old service nulled it).
- The layout renders the presenter, not a view-level `@yield('title')`, so a
  forgotten form field cannot silently reintroduce the 67–79 character titles.

Limits: rendered title ≤ 60 characters, description ≤ 160 characters. The
stored values may be longer; the presenter truncates with an ellipsis, and the
admin preview warns before save.

## 8. H1 and structured data

- One `<h1>` per page. Homepage hero slide 1 is the only H1; later slides are
  H2. News detail uses one article H1; the banner heading is H2.
- JSON-LD graph: `GovernmentOrganization` (NAP from `config_*` settings),
  `WebSite`, page node (`WebPage`/`CollectionPage`/`ItemPage`/`SearchResultsPage`),
  `BreadcrumbList`, `Article` on news detail, `JobPosting` on careers.
- The 1200×630 social card is a committed JPEG at
  `public/images/og/company59-og-1200x630.jpg`; entity images are used only
  when local and exactly 1200×630. `og:type` is `article` for news, otherwise
  `website`.
- Obsolete `meta keywords` is removed.

## 9. Files that own the policy

| Concern | File |
|---|---|
| Metadata/canonical/robots/OG/JSON-LD | `app/Services/SeoPresenter.php`, `app/Support/SeoMeta.php` |
| Locale routing | `app/Http/Middleware/LocalizeRoutes.php`, `app/Http/Middleware/SetLanguage.php`, `routes/web.php` |
| Sitemap | `app/Http/Controllers/SitemapController.php`, `resources/views/frontend/sitemap.blade.php` |
| Legacy 301s | `app/Http/Middleware/UrlRedirectMiddleware.php` |
| Forms/services | project/news requests, admin forms, `ProjectService`, `NewsService` |
| Head | `resources/views/frontend/layouts/main.blade.php` |
| Robots | `public/robots.txt` |
