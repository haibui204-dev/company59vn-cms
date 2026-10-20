# c59-review — Outstanding Items Review (no code changed)

**Date:** 2026-10-20
**Reviewer role:** Hermes `c59-review` (native Kanban reviewer)
**Inputs:** `docs/audit/system-audit-2026-10-20.md`, `docs/audit/security-expert-review-2026-10-20.md`, `docs/audit/full-remediation-review-2026-10-20.md`, live tree `D:\Web 59\company59-cms` (read-only inspection; probe via grep/read only, no dynamic execution except prior reports' claims cross-checked statically).
**Scope:** the 11 outstanding items assigned + any other open items found.
**Method note:** every "Current state" cites a live `file:line`. Where the prior remediation log (§7 third batch) claims an item is done, this review re-verified it and marks it CLOSED — only genuinely open work gets a solution proposal.

---

## 0. Triage summary — what is actually still open

| # | Assigned item | Verdict |
|---|---|---|
| 1 | HTMLPurifier migration + 15-payload regression suite (SEC-A12, M1 sink) | **OPEN** — regex sanitizer unchanged; M1 sink contained by superadmin-gate, not by purification |
| 2 | RBAC role matrix sign-off + per-module authorization (SEC-A4) | **OPEN (decision + implementation)** — only prune gate done |
| 3 | Self-host AOS/GLightbox/FontAwesome + SRI (IMP-A3) | **OPEN** — all CDN, no `integrity` attributes |
| 4 | CAPTCHA/honeypot + storage quotas on public forms | **OPEN** — throttle-only |
| 5 | Upload pipeline hardening (finfo → allowlist → getimagesize → re-encode → server MIME; PDF disposition/nosniff) | **OPEN** — client MIME recorded, no re-encode, inline PDF from webroot |
| 6 | Bulk-ZIP scheduled cleanup + caps | **MOSTLY DONE, residual open** — cap/unique-names/on-demand cleanup landed; scheduled cleanup + single-download log missing |
| 7 | Password complexity (min:12) + reset flow | **OPEN** — still `min:6`, no reset flow |
| 8 | Deploy-verify gate (APP_DEBUG, APP_ENV, no `*_test` users) | **OPEN / WEAK** — `deploy:verify` exists but checks none of the three |
| 9 | CSV import caps / chunked commits / generic errors | **OPEN** — single transaction, unbounded rows, `$e->getMessage()` exposed |
| 10 | CV upload ingress (PDF-only vs doc/docx HR handling) | **OPEN — needs owner decision** — still `mimes:pdf,doc,docx` |
| 11 | Other open items found while reading code | 7 nits listed in §12 (all cheap) |

**Already CLOSED (verified, no action):** prune-gate superadmin-only (`AuditLogController.php:69-72`); legacy-hash default-off via config (`config/auth.php:30`, `AuthController.php:68`); `/api/docs` + `/api/openapi.yaml` gated (`routes/web.php:60-88`); career API `application_id` (`CareerApiController.php:43` returns `formtuyendung_id`; `CareerController.php:33` has `??` fallback); `ContactService` mapping fix (`ContactService.php:20-22` writes `message`/`ip_address`); `SettingService` dangerous-key gate + map-iframe server-side sanitize (`SettingService.php:18-32`); `strip_tags` titles wrapped in sanitizer (`hero.blade.php:26`, `footer.blade.php:36`); CSV formula-injection guard (`DataExchangeService.php:215-222`, applied in candidates + contacts streams); health `env` leak removed (`routes/api.php:21-26`).

---

## 1. HTMLPurifier migration + 15-payload regression suite (SEC-A12, M1)

**Current state (evidence).**
- `app/Services/HtmlSanitizerService.php:10-31` — still the 4-regex cleaner (`script…/iframe` with closing tag required at `:17`, self-closing iframe at `:19`, `on*=` at `:22`, quoted `javascript:` only at `:25`, `data:text/html` in `src` only at `:28`). No Purifier dependency (`composer.json:7-13` has no `mews/purifier` / `ezyang/htmlpurifier`; `vendor/` grep for purif returns nothing).
- Sinks still routed through it: gioi-thieu `:51`, careers `:62-74`, chi-tiet ×4, news chi-tiet `:44`, projects chi-tiet `:57`, plus `strip_tags`-then-`clean` at `hero.blade.php:26`, `footer.blade.php:36`.
- Raw sink contained but not purified: `{!! $trackingCode !!}` at `frontend/layouts/main.blade.php:105` — currently mitigated by the `SettingService.php:26` superadmin-only gate for `config_google_analytics`, intentionally raw at render.
- Map iframe sink properly constrained: `HtmlSanitizerService::sanitizeIframe()` (`:36-57`, Google-hosts allowlist, rebuilt tag) + server-side on save (`SettingService.php:31`) + render-time (`ContactFrontendController.php:28`). Keep as-is.
- Existing test coverage is thin: `tests/Feature/SecurityHardeningTest.php:91-125` asserts basic clean + iframe allow/deny, not the 15 bypass payloads.

**Risk & severity: High (as chained with admin-account compromise).** Standalone likelihood is Low–Med (requires an admin session to author hostile HTML), impact High (stored XSS → session hijack → full takeover, CSP `unsafe-inline` cannot save it — `SecurityHeaders.php:36`). Rating follows the expert review: High-as-chained.

**Proposed solution (concrete, minimal, ≤500-line friendly).**
1. `composer require mews/purifier` (thin Laravel wrapper around `ezyang/htmlpurifier`; avoids hand-rolling config). Add `config/purifier.php` with one tight profile, e.g. `company59_content`: `HTML.Allowed = p,br,strong,em,ul,ol,li,a[href|title],img[src|alt|title],blockquote,h2,h3,table,thead,tbody,tr,th,td` (adjust once against editor-authored content inventory), `AutoFormat.RemoveEmpty`, `HTML.SafeIframe` off, `URI.AllowedSchemes = http,https,mailto`.
2. Change exactly one choke point: `HtmlSanitizerService::clean()` body → `return trim(Purifier::clean($html, 'company59_content'))`. Keep the method signature and all call sites unchanged (12+ callers incl. ETL traits stay untouched). Keep `sanitizeIframe()` as-is (separate concern, already correct).
3. Keep `{!! $trackingCode !!}` raw + superadmin-only by design; add a code comment stating it is intentional and CSP-exempt (prevents a future "fix" that breaks GTM).
4. Add `tests/Feature/HtmlSanitizerRegressionTest.php` with the expert-report §4.3 15-payload dataset (nested `scr<script>ipt>`, unquoted `href=javascript:`, entity-encoded `&#106;avascript:`, `<meta http-equiv>`, `<base href>`, `<iframe srcdoc>`, `<svg><animate onbegin>`, `<form action>`, `<details ontoggle>`, `style="background:url(…)"`, `<math><mi href="javascript:">`, etc.): assert output contains no `on\w+=`, no `javascript:`, no `<script|iframe|meta|base|link|object|embed|form|math`, and assert a benign `<p><a href="https://…">` + `<img src>` survive.

**Effort: M** (composer add + ~40-line config + ~5-line service change + ~80-line test). **Dependencies:** none; owner confirms the HTML allowlist (one look at 2–3 representative articles).

**Test/verification plan.**
- New dataset test green; existing `SecurityHardeningTest` still green (update its expectations only if Purifier output differs cosmetically, e.g. attribute order).
- Manual: save an article containing the 15 payloads → view source of public page → no payload survives.
- Full suite `artisan test --compact` green.

**Recommendation: implement now (P1).** The superadmin-gate on the tracking sink buys time, but the sanitizer is the wrong-model primitive (blocklist-by-removal) and every future content-template edit risks reopening it.

---

## 2. RBAC role matrix sign-off + per-module authorization (SEC-A4)

**Current state (evidence).**
- Policies: only `app/Policies/UserPolicy.php` (superadmin-only user admin) and `app/Policies/SettingPolicy.php` (superadmin/admin settings; note dead `$user->user_group_id ?? 0` refs at `:17,25` — column does not exist, harmless). `AuthServiceProvider.php:16-19` maps only those two.
- Everything else is `admin.auth`-only (`app/Http/Middleware/AdminAuth.php:12-18` = `Auth::check()`; `routes/admin.php:42` wraps all ~30 module groups). `authorize()` appears only in `UserController.php:15,40`, `SettingController.php:18,26`, `UserStoreRequest.php:12`.
- Concretely today any `editor` can: bulk-delete every module (`HandlesBulkActions` trait + ~15 controllers), export all candidate/contact PII (`DataExchangeController.php:18-27`, no authz), import equipment CSV (`:32-49`), modify banners/redirects/homepage sections, download CVs. **Prune is fixed**: `AuditLogController.php:69-72` aborts non-superadmin. **Export is not logged** (`DataExchangeService::exportCsv` has no `AuditLogService::log`; audit export at `AuditLogController.php:112-169` likewise unlogged). Single-CV download unlogged (`FormtuyendungController.php:19-44` has no log call; bulk ZIP logs at `:163`).

**Risk & severity: High effective** (Medium per-module + High forensics/PII concentration). Likelihood Medium (any editor session or stolen editor cookie), impact High (bulk destruction, PII exfiltration, log tampering was possible until the prune gate).

**Proposed solution (concrete, minimal, consistent with repo patterns).**
1. Owner signs the matrix below (minimum viable — mirrors what the code already half-enforces):
   | Capability | superadmin | admin | editor |
   |---|---|---|---|
   | Users/roles | ✅ | ❌ | ❌ |
   | Settings incl. GA/map iframe | ✅ | ✅-except-dangerous-keys (already gated) | ❌ (already blocked) |
   | Content create/edit | ✅ | ✅ | ✅ |
   | Content delete / bulk-delete / bulk-status / category-transfer | ✅ | ✅ | ❌ (403) |
   | Equipment import | ✅ | ✅ | ❌ |
   | Export CSV (candidates/contacts/audit) | ✅ logged | ✅ logged | ❌ (or ✅-logged with masked PII — decide, default ❌) |
   | View audit logs | ✅ | ✅ | ✅ read-only |
   | Prune/truncate audit logs | ✅ (done) | ❌ (done) | ❌ (done) |
   | Download CVs | ✅ logged | ✅ logged | ❌ |
2. Implement with the existing pattern, not a new framework: add `ContentPolicy` with `deleteAny/bulkAction/export/import` abilities (role allowlist, ~30 lines, one file), register in `AuthServiceProvider`, and add one `$this->authorize('bulkAction', …)` / `$request->user()->can(…)` line at the top of each `destroy/bulkDelete/bulkStatus/bulkCategory/export/import/downloadCv` method (~15 one-liners, copying `SettingController.php:18`). Plus: `AuditLogService::log()` one-liners on every export and on `downloadCv`.
3. Keep numeric-ID permissiveness (no ownership concept — admins act on the whole corpus; IDOR not a finding here).

**Effort: S for the decision + M for implementation** (1 small policy + ~15 one-line gates + log lines; each controller stays far under 500 lines). **Dependencies:** owner sign-off on the matrix first (blocks the one-liners, not the logging).

**Test/verification plan.**
- New `AuthorizationMatrixTest`: for each role × each destructive/export endpoint, assert 200/302 vs 403 per the signed table. Include: editor POST `audit-logs/prune` → 403; editor export → 403 (or 200-with-masked-PII if that option chosen); editor bulk-delete news → 403; superadmin prune → 302 (test env only, never prod logs).
- Assert exports and single-CV downloads create audit rows.

**Recommendation: needs decision NOW (P0 decision), implement in early P1.** The prune gate (the forensically irreversible one) is already done, so the matrix decision is the P0; the per-module one-liners ride right behind it. Until signed, document "all authenticated admins are trusted except log destruction/exports" as interim posture — but do not leave it implicit.

---

## 3. Self-host AOS / GLightbox / FontAwesome + SRI (IMP-A3)

**Current state (evidence).**
- `frontend/layouts/main.blade.php:50-57,154-156`: Google Fonts (`fonts.googleapis.com` + `gstatic` preconnects), FontAwesome 6.4.0 via cdnjs `:54`, AOS 2.3.1 via unpkg (`:56` CSS, `:156` JS), GLightbox via jsdelivr (`:57` CSS, `:154` JS — note CSS and JS come from *different* CDNs: `cdn.jsdelivr.net` vs `cdn.jsdelivr.net/gh/mcstudios`). Zero `integrity=` attributes. CSP (`SecurityHeaders.php:36-37`) allowlists `cdnjs, jsdelivr, unpkg, googletagmanager` to accommodate them.

**Risk & severity: Low–Med.** No compromise evidence; risk is availability + supply-chain integrity (compromised CDN or first-use MITM where HSTS is absent on HTTP dev = silent JS with full page context). GTM is remote-code-exec by design but out of scope for this item.

**Proposed solution (concrete, minimal).**
1. Vendor three static files into `public/vendor/` (or `public/css|js/` per existing layout): `aos.css`, `aos.js`, `glightbox.min.css`, `glightbox.min.js`, `fontawesome all.min.css` (+ `webfonts/` dir). Pin the exact versions already in use (FA 6.4.0, AOS 2.3.1, current GLightbox) — no upgrade bundled with the move.
2. Replace the 4 CDN tags with local `asset()` tags; drop `unpkg` and `jsdelivr` (and `cdnjs` if FA was its only user) from `script-src`/`style-src` in `SecurityHeaders.php:36-37`. Keep Google Fonts remote (self-hosting fonts is lower ROI; `preconnect` already present).
3. If any CDN must remain (e.g. GTM by decision), add `integrity=` (SRI) + `crossorigin="anonymous"` from the vendor's published hash — but the default is zero CDN JS/CSS except Fonts + GTM.

**Effort: S** (~1 h: download 5 files, 4 tag swaps, 2 CSP lines). **Dependencies:** none. Keep each layout file under the limit (layout is a view, unaffected by the 500-line rule in practice).

**Test/verification plan.**
- Homepage + news pages load with zero CSP violations (browser console), AOS animations + GLightbox + FA icons render identically (screenshot compare before/after); `curl` the pages and confirm no `unpkg|jsdelivr|cdnjs` URLs remain in HTML (except Fonts).

**Recommendation: implement now (P2, cheap and unblocks CSP tightening).** Pairs naturally with item 1 (less `unsafe-inline` pressure) and lets CSP drop two origins.

---

## 4. CAPTCHA / honeypot + storage quotas on public forms

**Current state (evidence).**
- Public ingress: web `POST /tuyen-dung/nop-ho-so` (`routes/web.php:43-45`, `throttle:10,1`), web `POST /lien-he` (`:49-51`, `throttle:10,1`); API `POST /v1/careers/apply` + `POST /v1/contact` (`routes/api.php:43-46`, `throttle:10,1`). No CAPTCHA/Turnstile/honeypot field anywhere (repo-wide grep for captcha/honeypot/turnstile/recaptcha returns only legacy-migration HTML noise). CVs are 10 MB each (`CareerApplyRequest.php:22` `max:10240`) → 10/min/IP = ~100 MB/min/IP sustained, distributed = unbounded disk-fill of the private disk (`CareerService.php:39` `storeAs('private/cv', …)`). Contact messages persist unbounded (`ContactService.php:15-23`).

**Risk & severity: Medium.** Likelihood High (automated spam/PII-probing is cheap), impact Low–Med (spam rows, HR triage noise, disk-fill; no code exec).

**Proposed solution (concrete, minimal).**
1. Honeypot first (zero vendor, zero UX cost): add a hidden `website_url` (or `company_website`) text field to both public forms (web + API validators: `nullable|max:0` → reject-nonempty with a generic success response to avoid oracle); log + drop silently.
2. Time-trap: hidden `form_loaded_at` timestamp; reject submissions < 3 s (bot-fast) — one-line check in `CareerController@apply` / `ContactFrontendController@submit` (or in the FormRequests).
3. Quotas (no new infra): per-IP daily cap (e.g. 20 contact + 5 career/day via `RateLimiter::tooManyAttempts("contact:IP:date")` or cache counter) + global CV storage quota (e.g. 5 GB on `storage/app/private/cv` with `Log::warning` + admin banner at 80 %; reject with generic "try again later" at 100 %). Reuse the existing `throttle:10,1` as burst layer.
4. Cloudflare Turnstile only if honeypot+quotas prove insufficient (needs owner keys/DNS — explicitly deferred).

**Effort: S** (2 hidden fields + ~20 lines quota helper + validators). **Dependencies:** owner sets the daily/storage numbers (propose 20/5/day, 5 GB total as defaults).

**Test/verification plan.**
- Feature test: honeypot-filled → treated as success but no row created; sub-3 s → rejected; 11th request in a minute → 429; quota-exceeded → generic message + no 500.
- Manual: submit both forms as a human (empty honeypot) → 201/redirect, rows persisted.

**Recommendation: implement now (P2, fast).** Spam reaches HR inboxes/staff workstations directly, so this is the cheapest PII-adjacent win.

---

## 5. Upload pipeline hardening

**Current state (evidence).**
- Three paths, three standards: `MediaController::upload` (`:74-144`: `mimes:jpeg,jpg,png,gif,webp,pdf` `:77`, ext from **client original name** `:84`, MIME recorded from **`getClientMimeType()` client-supplied** `:87,115`, server check only via `getimagesize` for `image/*` `:102-108` and **not enforced** — upload succeeds even when `getimagesize` fails); `ImageUploadController::upload` (`:12-81`: `image|mimes:…` `:15` + server `getMimeType()` `:35` then overwritten by `getimagesize` `:56` — best of the three but ext still client-derived `:32-42`); `SubpageBannerController` (`:58` `image|mimes`, `getClientOriginalExtension` `:84`, guard only `..` + case-insensitive `javascript:` `:77` — misses `data:`, `//evil`, absolute URLs, drive letters, backslashes).
- No `finfo` allowlist, no image **re-encode** (polyglot GIF/HTML persists), PDFs served **inline from public webroot** bypassing Laravel `nosniff` (middleware sets it, but `public/uploads/*` is served by the web server, not Laravel; no server-level header / `.htaccess` rule found — `public/.htaccess` is the default front-controller only).
- What's already safe (do not re-fix): UUID/random renames (`MediaController:89`, `ImageUpload:39-41`, `CareerService:38`) neutralize double-extension webshells; `mimes` blocks `php`; SVG removed from sync (`MediaController:152`).

**Risk & severity: Low–Med.** Likelihood Low (requires admin upload or malicious media file; `mimes` + rename already defeat classic webshell), impact Medium (stored payload served from site origin, PDF-JS/HTML-polyglot class).

**Proposed solution (concrete, minimal — one shared helper, not three rewrites).**
1. New `app/Services/UploadValidator.php` (~60 lines): `finfo_file()` MIME → strict allowlist (`image/jpeg,image/png,image/gif,image/webp,application/pdf` for media; `image/*` only for the image/banner paths) → for `image/*`, `getimagesize()` **must succeed** (reject otherwise) → return server-detected ext+MIME; callers use the returned values for filename + DB `mime_type` (never `getClientMimeType()` / `getClientOriginalExtension()`).
2. Re-encode images on save (Intervention Image is not installed — prefer **GD built-in** `imagecreatefrom*()/imagejpeg()/imagepng()/imagewebp()` re-save at quality ~85 to kill embedded payloads without a new dependency; PDFs are passed through, not re-encoded).
3. Serve `*.pdf` under `public/uploads` as `attachment`: add an `.htaccess`/vhost snippet (`Header set X-Content-Type-Options nosniff`; `<FilesMatch "\.pdf$"> Header set Content-Disposition attachment </FilesMatch>`) — host-level, zero PHP.
4. Tighten `SubpageBannerController:77` to an allowlist: relative `storage/uploads/…` with `realpath()` containment **or** `url` + image-extension validation; also reject `data:`, `//`, leading `/`, drive letters (unify with the helper's guard).
5. Remove dead `'svg' =>` match arm (`MediaController.php:182`).

**Effort: M** (1 helper + 3 call-site swaps + server header snippet + tests). **Dependencies:** owner confirms GD available on cPanel (else use `ext-gd` check + fail-closed message); server-header change needs host access.

**Test/verification plan.**
- Upload tests: `x.php` with JPEG magic + `shell.php.jpg` double extension → stored with safe server-detected ext, never executable; image with trailing HTML payload → re-encoded clean; `doc`/fake-PDF → rejected per allowlist; PDF URL responds `Content-Disposition: attachment` + `nosniff`.
- Regression: all existing media/banner tests green.

**Recommendation: implement now (P2 — first half now, server headers with deploy).** The helper + enforcement is code-only and cheap; the `.htaccess`/vhost half rides the next deploy window.

---

## 6. Bulk-ZIP scheduled cleanup + caps

**Current state (evidence).**
- **Done and verified:** 100-item cap (`FormtuyendungController.php:103-105`), unique temp names (`:116` `date + bin2hex(random_bytes(4))`), on-demand stale cleanup > 1 h (`:121-126`), `deleteFileAfterSend(true)` (`:168`), audit log (`:163-166`), no zip-slip (entry names built from slug+ID `:145-147`, no extraction anywhere).
- **Residual open:** cleanup runs only when someone triggers an export (idle garbage never collected — `storage/app/temp` currently holds 3 orphan `CV_Goi_Ung_Vien_*.zip` files from 17:09–17:22 today, proving the gap); single-CV `downloadCv` (`:19-44`) has no audit log; guarded legacy `public/` fallback (`:35-41`) is correct but unevidenced-migration orphans remain an owner decision (prior C6).

**Risk & severity: Low.** Likelihood Low (needs repeated exports), impact Low–Med (disk accumulation, sync-timeout on huge selections is capped at 100 now).

**Proposed solution (concrete, minimal).**
1. Add `storage/app/temp` sweeping to the existing scheduler: `app/Console/Kernel.php` (or the project's schedule registration) → daily `Storage::files('temp')` delete `CV_Goi_Ung_Vien_*.zip` older than 24 h (pattern + age scoped — never blind-delete; mirrors the on-demand 1 h logic with a longer 24 h scheduled horizon).
2. One-line `AuditLogService::log('cv_download', …)` in `downloadCv` (parity with bulk path; PII-access trail).
3. Owner decision on legacy `public/` CV orphans: evidence the disk migration (list orphan files) **or** keep the guarded fallback as the steady state — either way close C6 in writing.

**Effort: S** (~15 lines + 1 log line). **Dependencies:** C6 owner decision for the orphan half only.

**Test/verification plan.**
- Seed a stale (> 24 h) + fresh temp ZIP → run scheduler → stale gone, fresh kept, in-progress export unaffected.
- Download single CV as admin → audit row exists.

**Recommendation: implement now (P2, trivial).** The cap/collision core is done; this closes the tail.

---

## 7. Password complexity (min:12) + reset flow

**Current state (evidence).**
- `app/Http/Requests/Admin/UserStoreRequest.php:19` — `'password' => 'required|string|min:6'`, no complexity, no breach/history check. No update-request counterpart with stronger rules found; no forgot/reset routes in `routes/admin.php` (auth surface is login/logout only `:35-39`); `config/auth.php:32-38` defines the `passwords.users` broker (`password_reset_tokens`, expire 60) but nothing consumes it. Recovery today is presumably direct-DB — undocumented.

**Risk & severity: Low–Med.** Likelihood Medium (weak admin passwords + no rotation), impact Medium (account takeover; blast radius bounded by RBAC work in item 2).

**Proposed solution (concrete, minimal).**
1. Raise to `'password' => 'required|string|min:12|regex:/[a-z]/|regex:/[A-Z]/|regex:/[0-9]/|regex:/[^A-Za-z0-9]/'` (or `Password::min(12)->mixedCase()->numbers()->symbols()` — same framework, no new package) on store **and** update paths; apply to superadmin/admin roles; grandfather existing hashes (enforce on next change, plus a one-time forced rotation for `admin`/`editor` if the earlier rotation did not stick).
2. Wire the standard Laravel reset flow (broker already configured): `ForgotPasswordController` + `ResetPasswordController` (framework-provided), two Blade views reusing the admin login layout, throttled routes; tokens in the existing `password_reset_tokens` table. No custom crypto.
3. Document remember-me/session posture (`AuthController.php:48,82` remember; `config/session.php` lifetime 120, `same_site=lax`): idle-timeout + no concurrent-session control = accepted for this team size.

**Effort: S–M** (rule change ~5 lines; reset flow is scaffolding + 2 views, half a day). **Dependencies:** owner approves `min:12` + complexity (may affect shared-role ergonomics) and the reset-email sender (MAIL_* already configured).

**Test/verification plan.**
- `weak`/`<redacted>` rejected; 12-char complex accepted; existing short passwords still log in (grandfathered) but fail on change; full reset round-trip (request → token → reset → login with new, old rejected).

**Recommendation: rule change now (P2); reset flow next sprint (P2).** The rule is a 5-line win; the flow is real work but removes the undocumented direct-DB recovery path.

---

## 8. Deploy-verify gate (APP_DEBUG, APP_ENV, no `*_test` users)

**Current state (evidence).**
- `app/Console/Commands/VerifyProductionReadinessCommand.php:12-174` (`deploy:verify`) checks: APP_KEY, APP_URL presence, DB connection, 12 required tables, writable dirs, private CV isolation, openapi.yaml presence, SecurityHeaders registration. It checks **none** of the three required gates: no `APP_DEBUG===false` assertion, no `APP_ENV===production` assertion, no `*_test`/`bulk_*`/known-password user scan. Test `ProductionReadinessCommandTest.php:14` only asserts exit 0. `.env.production` is correct (`APP_DEBUG=false`, `APP_ENV=production`) but nothing enforces its use; prior `APP_URL` fix lived in gitignored `.env` only.

**Risk & severity: Medium (process risk).** A debug-on / test-user-present deploy re-opens SEC-A2/A3 silently.

**Proposed solution (concrete, minimal — extend the existing command, don't build a second one).**
Append three FAIL-closed checks to `handle()` (each ~10 lines, well under the file's scale):
1. `config('app.debug') === false` else FAIL ("APP_DEBUG must be false").
2. `config('app.env') === 'production'` else FAIL (allow `--allow-env=staging` flag for flexibility).
3. `DB users where username LIKE '%test%' OR LIKE 'bulk_%' AND status=1` → zero rows else FAIL listing the accounts; plus `grep`-equivalent scan that no seeded `<redacted>/<redacted>/<redacted>` fixture can run when `APP_ENV=production` (gate seeders to `local/testing` — `UserSeeder` currently unconditional per prior reports).
Wire into the deploy path (handover runbook + CI step: `php artisan deploy:verify` must exit 0).

**Effort: S** (~30 lines + seeder gate). **Dependencies:** none.

**Test/verification plan.**
- Extend `ProductionReadinessCommandTest`: debug-true → non-zero; env-local → non-zero; seeded `*_test` active user → non-zero with the username in output; clean prod-like config → 0.

**Recommendation: implement now (P1, process gate for everything else).** This is the lock that makes items 2/3/5 stick across deploys.

---

## 9. CSV import caps / chunked commits / generic errors

**Current state (evidence).**
- `DataExchangeService.php:227-322` `importEquipmentCsv()`: whole file in **one DB transaction** (`DB::beginTransaction` `:251`, single `DB::commit` `:300`), **no row cap**, no chunking, no per-field length truncation (`viName` unbounded into `name` — DB error mid-file rolls everything back), and the failure message exposes internals (`:319` `'Lỗi khi nhập dữ liệu: ' . $e->getMessage()`). Validation at the controller is only `mimes:csv,txt|max:10240` (`DataExchangeController.php:35`). Exports already stream in `chunk(100)` — imports do not.

**Risk & severity: Medium.** Likelihood Low–Med (needs a large/malformed CSV from an admin session), impact Medium (long lock + memory under `QUEUE_CONNECTION=sync`, full rollback on row N, info disclosure via exception text).

**Proposed solution (concrete, minimal).**
1. Cap rows at 2,000 (reject larger with "split the file" message — matches the 10 MB upload ceiling's ~50–100k-row worst case, cut to a safe synchronous budget).
2. Commit in chunks of 200 inside the existing loop (`DB::commit` + `DB::beginTransaction` every 200 rows, or `DB::transaction(fn, attempts)` per chunk); `truncate`/`Str::limit` each field to its column size before insert; count `imported/skipped` as today.
3. Generic failure message ("Nhập thất bại ở dòng N, đã ghi nhận chi tiết") + `Log::error` with the real exception (never `$e->getMessage()` to the admin UI).
4. Keep the existing `bulk_import` audit log (`:303-306`), adding `file_rows` + `chunks`.

**Effort: S** (~25 lines in one method; file stays < 500 lines). **Dependencies:** owner confirms the 2,000-row cap (propose default; adjustable via config).

**Test/verification plan.**
- 5,000-row fixture → rejected with cap message, zero rows committed; 500-row fixture with 3 bad rows → 497 committed via chunks, `skipped=3`; malformed cell causing DB error → generic message, real error in logs only.

**Recommendation: implement now (P1).** Small, contained, and it protects the equipment-catalog write path that editors can currently reach (compounds item 2).

---

## 10. CV upload ingress (PDF-only vs doc/docx HR handling)

**Current state (evidence).**
- `CareerApplyRequest.php:22` — `'cv_file' => 'required|file|mimes:pdf,doc,docx|max:10240'`; storage is the private disk (`CareerService.php:39` `storeAs('private/cv', 'cv_'.uuid().ext, 'local')`), UUID-renamed (double-extension safe). So the *server* is fine; the *recipient* (HR workstation opening `doc/docx` with macros) is the exposure. No AV scan, no staff-handling note found in-repo.

**Risk & severity: Medium.** Likelihood Medium (malicious macro-CV is a known commodity attack), impact Medium (HR endpoint compromise; server itself not at risk).

**Proposed solution — two options, owner picks one (no code until decided):**
- **Option A (recommended): PDF-only.** Change rule to `mimes:pdf` + message (`CareerApplyRequest.php:22,36`); add a one-line UI hint ("Vui lòng nộp CV định dạng PDF"); existing `doc/docx` rows keep downloading fine (read path is ext-agnostic). ~5 lines.
- **Option B: keep doc/docx + controls.** Keep the rule; add (a) server-side OLE/macro sniff (reject `doc` with VBA storage signature — small `finfo`/ole check, no AV vendor needed for v1), (b) a written HR handling advisory (open in sandbox / Protected View, never enable macros), (c) log file type per submission for triage. ~30 lines + doc page.

**Effort: S (A) / S–M (B).** **Dependencies:** owner decision — this is a hiring-funnel UX call (PDF-only may cost applicants), not a pure security call.

**Test/verification plan.**
- (A): `doc` upload → validation error naming PDF; `pdf` → 201 + private-disk row. (B): macro-bearing fixture → rejected; clean `docx` → accepted; advisory published.

**Recommendation: needs decision (P1).** Recommend A unless recruitment objects in writing; either way close the decision before item 5's pipeline work (which will encode the chosen allowlist).

---

## 11. Any other open items found while reading code

| # | Item | Current state | Proposal | Effort / Rec. |
|---|---|---|---|---|
| 11a | `TrustProxies` missing → HSTS never emits behind TLS-terminating proxy | No `TrustProxies` middleware in `app/Http/Middleware/` (grep empty); `SecurityHeaders.php:49` gates HSTS on `$request->isSecure()` which is false behind cPanel/proxy | Add Laravel `TrustProxies` (`proxies: '*'` or the terminator IP; `headers: X-Forwarded-Proto`) **or** gate HSTS on `config('app.url')` scheme instead of `isSecure()`. Correct the audit language ("HSTS direct-TLS only") meanwhile | S / now (P1, with deploy) |
| 11b | Export audit trail gap | `DataExchangeService::exportCsv` + `AuditLogController::export` have no `AuditLogService::log` (vs bulk-delete/bulk-ZIP/import which do) | One log line per export (who/module/rows) — closes with item 2 implementation | S / now (P1) |
| 11c | `VideoController::update` null-overwrite + userinfo | `update` has no `video_type` rule and unconditionally overwrites `youtube_script` with `validatedYoutubeUrl(...)` (null on missing/garbage); `validatedYoutubeUrl` (`VideoController.php:184-205`) accepts `user:pass@host` and has no length cap | `sometimes` rule + only-overwrite-when-key-present; strip userinfo (rebuild from components); `max:500` | S / now (P2) |
| 11d | `SubpageBannerController` guard over-claimed | `:77` rejects only `..` + `javascript:` — `data:`, `//evil`, absolute URLs, drive letters pass and are stored | Same allowlist approach as item 5 (relative `storage/uploads/…` + `realpath()` containment, or URL+image-ext validation) | S / now (P2, fold into item 5) |
| 11e | `CareerService.php:52` stale `form_id` in log context | `CareerApiController.php:43` fixed (returns `formtuyendung_id`); the *log line* at `CareerService.php:52` still reads `$application->form_id` (always null in logs) | One-word fix → `formtuyendung_id` | S (1 line) / now (P2) |
| 11f | Dead code: `svg` match arm + `user_group_id` refs | `MediaController.php:182` orphan `'svg' =>` arm (unreachable since `:152` allowlist); `SettingPolicy.php:17,25` `user_group_id ?? 0` (no such column) | Remove both (2-line cleanup) | S / backlog (P2) |
| 11g | Temp-dir orphans prove on-demand cleanup insufficient | `storage/app/temp` holds 3 same-day orphan ZIPs; no scheduled sweep, no quota alerting | Covered by item 6's scheduled sweep | — / with item 6 |

---

## 12. Prioritized roadmap (P0/P1/P2) with owners

**Ownership convention:** `superadmin` = system owner / deployer (credentials, gates, deploys, destructive actions); `editor` = content team (articles, media, banners within the signed matrix). Items marked *superadmin* must not be delegated to editors.

### P0 — before production (or explicit written acceptance)
| Item | Owner | Status |
|---|---|---|
| RBAC matrix **decision** (§2 step 1) + keep prune-gate | superadmin (decide + sign) | DECISION OPEN — implementation follows in P1 |
| Deploy-verify gate (§8) — without it, P0/P1 fixes don't survive the next deploy | superadmin | OPEN |
| Confirm test-account/credential hygiene landed and stays landed (prior C3: disable→delete, rotate, scrub doc, gate seeders) + `deploy:verify` scan as the lock | superadmin | claimed done — VERIFY via §8 gate |

### P1 — next sprint (stored-XSS + PII + write-path integrity)
| Item | Owner |
|---|---|
| HTMLPurifier migration + 15-payload suite (§1) | superadmin (approve allowlist) + implementer |
| Per-module authorization one-liners + export/download logging (§2 steps 2–3, §11b) | superadmin (matrix) / editors bound by it |
| CSV import caps/chunks/generic errors (§9) | superadmin (cap number) |
| CV ingress decision (§10) | superadmin |
| `TrustProxies`/HSTS correction (§11a) | superadmin (deploy-time) |
| Password `min:12` rule (§7 first half) | superadmin |

### P2 — hardening backlog
| Item | Owner |
|---|---|
| Self-host CDN assets + SRI (§3) | superadmin (deploy) |
| CAPTCHA/honeypot + quotas (§4) | superadmin (quota numbers) |
| Upload pipeline helper + re-encode + server headers (§5, §11d) | superadmin (host access for headers) |
| Bulk-ZIP scheduled sweep + single-download log (§6) | superadmin |
| Password reset flow (§7 second half) | superadmin |
| VideoController update nits (§11c), `form_id` log nit (§11e), dead-code removal (§11f) | implementer |

---

## 13. Needs-owner-decision list (do not implement without sign-off)

1. **RBAC matrix** (§2 table) — trusted-admins scope, editor delete/export/download rights, masked-vs-denied PII exports.
2. **CV ingress: PDF-only (A) vs doc/docx+controls (B)** (§10) — hiring-funnel impact.
3. **CSV import row cap** (proposed 2,000) and **public-form quotas** (proposed 20 contact + 5 career/IP/day, 5 GB CV total) (§4, §9).
4. **Purifier HTML allowlist** (§1) — confirm against 2–3 representative articles.
5. **Password `min:12` + complexity + forced rotation** (§7) — shared-role ergonomics.
6. **Legacy `public/` CV orphans**: evidence migration or keep guarded fallback as steady state (§6/C6 carryover).
7. **Destructive-action prohibitions stand**: no row deletion of test users without sign-off (disable first), no log truncation as "cleanup", no dropping the legacy-hash branch outright, no re-exempting admin/session routes from CSRF, no running suites/seeders against the live DB, no committing real `.env.production` secrets, no blind `temp/` auto-delete (age+pattern scoped only) — per expert-review §6.

---

## 14. Suggested Kanban breakdown (`todo / ready / running / review / done`)

Move each card left→right; `review` = green suite + item's verification proof attached; nothing merges to a release branch without the §8 gate green.

| Card | Content | Owner | Priority | Current column → next |
|---|---|---|---|---|
| K1 | Purifier migration + 15-payload suite (§1) | superadmin (+impl) | P1 | `todo` → `ready` once allowlist confirmed |
| K2a | RBAC matrix sign-off (§2 decision) | superadmin | P0 | `todo` → `ready` (decision meeting) |
| K2b | Per-module `authorize()` one-liners + export/download logging (§2, §11b) | impl | P1 | `todo` (blocked by K2a) |
| K3 | Self-host AOS/GLightbox/FA + SRI + CSP trim (§3) | superadmin | P2 | `todo` → `ready` |
| K4 | Honeypot + time-trap + quotas (§4) | superadmin | P2 | `todo` → `ready` once numbers set |
| K5 | Upload helper (finfo→allowlist→getimagesize-enforce→re-encode→server MIME) + banner allowlist (§5, §11d) | impl | P2 | `todo` → `ready` |
| K5b | Server headers for `public/uploads` (nosniff + PDF attachment) (§5) | superadmin | P2 | `todo` (deploy window) |
| K6 | Scheduled temp sweep + `cv_download` log + C6 orphan decision (§6) | superadmin | P2 | `todo` → `ready` |
| K7a | Password `min:12` + complexity (§7) | superadmin | P1 | `todo` → `ready` |
| K7b | Password reset flow (§7) | superadmin | P2 | `todo` (after K7a) |
| K8 | Deploy-verify: APP_DEBUG/APP_ENV/test-user gates + seeder gating (§8) | superadmin | P1 | `todo` → `ready` (do early — unlocks release) |
| K9 | CSV import caps/chunks/generic errors (§9) | superadmin | P1 | `todo` → `ready` once cap set |
| K10 | CV ingress decision + implementation (§10) | superadmin | P1 | `todo` → `ready` (decision meeting with K2a) |
| K11 | Nits batch: TrustProxies/HSTS, video update, `form_id` log, dead code (§11a/c/e/f) | impl | P2 | `todo` → `ready` (single batch card) |

**Suggested sequencing:** K2a + K10 decisions first (one meeting) → K8 (the release lock) → K1, K2b, K9, K7a (P1 build) → K3–K6, K7b, K11 (P2 hardening). Re-run this report's probe set (sanitizer payloads, `oc_user` query, contact round-trip, `isSecure()`-behind-proxy check, temp-dir listing) as acceptance on each card's `review` step.

---

*End of review. No repository code was modified; this document is the sole artifact.*
