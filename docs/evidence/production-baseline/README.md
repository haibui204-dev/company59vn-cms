# Current production baseline (pre-cutover) — 2026-10-28

**This is the live legacy site, not the release candidate.** It is recorded so the
owner can see what the candidate must replace and which edge/provider settings
remain after cutover.

| Item | Observed |
|---|---|
| HTTPS | TLS 1.3, GlobalSign wildcard `*.company59.vn`, certificate valid |
| HTTP → HTTPS | **No redirect** — `http://company59.vn/` returns 200 |
| Server | Cloudrity edge; origin advertises **PHP/5.6.40** |
| HSTS | **absent** |
| CSP / X-Frame-Options / X-Content-Type-Options / Referrer-Policy / Permissions-Policy | **absent** |
| Session cookie | `PHPSESSID` without `Secure`/`HttpOnly`/`SameSite` visible in the response |
| `robots.txt` | HTML “page not found” (200, soft 404) |
| `/.well-known/security.txt` | HTML “page not found” (200, soft 404) |
| `sitemap.xml` | HTML “page not found” (200, soft 404) |

Raw headers and bodies: [`https-headers.raw`](https-headers.raw),
[`http-headers.raw`](http-headers.raw), `robots.body`, `security-txt.body`,
`sitemap.body`.

## Release implication

The candidate fixes these in application code/templates, but the following remain
**owner/provider gates** after cutover:

1. Force HTTP→HTTPS at the edge and add HSTS.
2. Add edge security headers (or verify the candidate's headers survive Cloudrity).
3. Replace the PHP 5.6 origin with the PHP 8.3 runtime.
4. Publish `robots.txt`, `sitemap.xml` and `security.txt` instead of soft-404 HTML.
5. Validate the production certificate/redirect chain and CSP enforcement.

No request was made to an admin area, no credentials were used, and no production
data was read.
