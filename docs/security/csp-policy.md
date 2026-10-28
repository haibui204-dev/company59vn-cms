# Content Security Policy (B-04b, corrected by B-04c)

State: **report-only**. The enforcing header is a one-line config flip. **Local
browser QA on 2026-10-28 passed** (see below); staging with the real production
origin is still required before enforcement. The `deploy:verify`
strict gate now treats report-only as a **WARN** and cannot pass until the
policy is enforced (B-04c). Current overall status:
[`../CURRENT-STATUS.md`](../CURRENT-STATUS.md) — CSP enforcement is **local QA
PASS, staging pending**.

- Policy builder: `company59-cms/app/Http/Middleware/SecurityHeaders.php`
- Nonce: `company59-cms/app/Support/CspNonce.php` +
  `company59-cms/app/Http/Middleware/CspNonce.php` (registered directly before
  `SecurityHeaders` in `app/Http/Kernel.php`)
- Config: `company59-cms/config/security.php`
- JS action dispatcher: `company59-cms/public/js/csp-actions.js`

## Header selection

| `CSP_REPORT_ONLY` | Header sent |
|---|---|
| `true` (default) | `Content-Security-Policy-Report-Only` |
| `false` | `Content-Security-Policy` |

`CSP_REPORT_URI` optionally adds `report-uri` to the policy.

## Policy

```
default-src 'self';
script-src 'self' 'nonce-…' https://www.googletagmanager.com;
style-src 'self' 'unsafe-inline';
font-src 'self' data:;
img-src 'self' data: https: blob:;
connect-src 'self' https://www.google-analytics.com https://www.googletagmanager.com https://region1.google-analytics.com;
frame-src 'self' https://www.google.com https://maps.google.com https://www.youtube.com https://www.youtube-nocookie.com;
frame-ancestors 'self';
base-uri 'self';
form-action 'self';
```

`script-src` has **no** `'unsafe-inline'` and **no** `'unsafe-eval'`.

B-15 removed the Google Fonts origins: the frontend/admin layouts now load
WOFF2 files from `public/fonts/`, so `style-src` and `font-src` need local
assets only. `style-src` still has `'unsafe-inline'` for the documented inline
`style=""` residual.

- On `/api/docs` only, `SecurityHeaders` appends `https://unpkg.com` for the
  Swagger UI bundle. Every other response (including `/`) uses the narrower
  list above; the origin is no longer in `security.csp.script_src_extra`
  (B-04c).
- `frame-src` matches the validated Google Maps hosts used by the contact page
  and the YouTube embeds.

## Strict deployment gate

`php artisan deploy:verify --full --strict`:

| CSP state | Status |
|---|---|
| Enforcing header with a nonce and no script `'unsafe-inline'` | **PASS** |
| Report-only header with a nonce and no script `'unsafe-inline'` | **WARN** → exit **1** under `--strict` |
| Script `'unsafe-inline'` or missing nonce | **FAIL** (even without `--strict`) |
| Header missing/uninspectable | **FAIL** |

`CSP_REPORT_ONLY=true` is the default, so the strict gate intentionally fails
until browser QA is clean and the policy is enforced (B-04c).

## Inline scripts

Two inline `<script>` blocks remain, both carrying `nonce="{{ csp_nonce() }}"`:

1. The gtag bootstrap in `resources/views/frontend/layouts/main.blade.php`
   (deliberately inline: it must initialise `dataLayer` before the async
   `gtag.js` loader runs).
2. The JSON-LD structured-data block in the same layout. Browsers treat
   `application/ld+json` as an inert data block, but it is nonced anyway so the
   policy cannot drift if that behaviour ever changes.

Everything else was externalised to `public/js/*.js`.

## Inline event handlers

There are none. Blade declares intent with data attributes and
`public/js/csp-actions.js` dispatches them:

| Attribute | Behaviour |
|---|---|
| `data-csp-action="…"` | Click action resolved through the JS registry |
| `data-csp-target="id"` | Target element for `modal-open` / `modal-close` and `confirm-submit` |
| `data-confirm="…"` on a `<form>` | Delegated `submit` confirmation |
| `data-confirm="…"` + `data-csp-action="confirm-submit"` | Confirm, then submit the `data-csp-target` form |
| `data-auto-submit` on a `<select>` | Submit the enclosing form on change |
| `data-fallback-src="…"` on an `<img>` | Capture-phase `error` fallback, applied once |
| `data-live-filter` + `data-filter-*` | Live in-table filter (`public/js/admin-table-filter.js`) |

`CspStaticGuardTest` fails the build if an `on*=` attribute, a non-nonced inline
script, or a `data-csp-action` without a registered handler comes back.

## Documented residual: `style-src 'unsafe-inline'`

The Blade templates carry roughly 1,600 inline `style=""` attributes and a few
`<style>` blocks. Migrating them to classes is a separate card; until then
`CSP_STYLE_UNSAFE_INLINE` must stay `true` or the layout breaks. Setting it to
`false` is only safe after that migration and a browser QA pass.

## Local browser QA evidence (2026-10-28)

Rehearsal executed with `CSP_REPORT_ONLY=false` and `APP_URL` matching the
serving origin, against a migrated copy of the owner database:

- **0 CSP violations** on `/`, `/tin-tuc`, `/cong-trinh`, `/tuyen-dung`,
  `/lien-he`, `/tim-kiem`, `/en`, `/cpanellogin/login`, `/cpanellogin`,
  `/cpanellogin/contact`, `/cpanellogin/news/1/edit`, `/cpanellogin/users`,
  `/cpanellogin/banners`, `/cpanellogin/settings` and `/cpanellogin/audit-logs`.
- Enforced header present with a nonce-based `script-src` and no script
  `'unsafe-inline'`/`'unsafe-eval'`.
- A first run appeared to fail only because the enforced server ran on `:8001`
  while `APP_URL` forced assets to `:8000`; every asset was cross-origin. With
  matching `APP_URL` the policy is clean.

Full report: [`evidence/browser-qa-2026-10-28/BROWSER-QA-REPORT.md`](../evidence/browser-qa-2026-10-28/BROWSER-QA-REPORT.md).

**Not covered locally:** 320 px viewport, screenshots, screen readers, Firefox/
Safari, real GA4 traffic, CDN/WAF, and production third-party tags.

## Enforcing the policy

Do this on staging only, and only after browser QA is clean:

1. Visit every template family with the report-only header active and confirm
   the browser devtools console has **no** CSP violations:
   - `/`, `/lien-he`, `/tin-tuc`, `/tin-tuc/{slug}`, `/cong-trinh`,
     `/cong-trinh/{slug}`, `/du-an`, `/tuyen-dung`, `/tim-kiem?q=…`,
     `/gioi-thieu`, `/ban-lanh-dao`, `/nang-luc-thiet-bi`, `/don-vi-thanh-vien`
   - `/api/docs` (local/superadmin only)
   - every admin list/form page, the command palette (`Ctrl+K`), the media
     picker, every modal, the audit-log prune flow, bulk actions, and the award
     language tabs.
2. Confirm GA4 still fires (real-time view) under the nonce.
3. Set `CSP_REPORT_ONLY=false` in the staging env and restart the app.
4. Repeat step 1 plus the editor/superadmin XSS payload matrix.
5. Only then set it in production (owner-gated release, not part of B-04b).

## Rollback

Set `CSP_REPORT_ONLY=true` and restart, or revert
`app/Http/Middleware/SecurityHeaders.php`, `app/Http/Middleware/CspNonce.php`,
`app/Support/CspNonce.php`, `app/Providers/AppServiceProvider.php`,
`app/Http/Kernel.php`, `config/security.php` and run `php artisan config:clear`.
The view/JS changes are independent and can be reverted separately.
