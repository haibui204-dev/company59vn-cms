# Full Remediation Review — Audit + Code Changes

**Date:** 2026-10-20
**Reviewer role:** senior cybersecurity / code reviewer (independent, read-only; no code modified)
**Inputs reviewed:**
- `docs/audit/system-audit-2026-10-20.md` (audit + remediation log §7)
- `docs/audit/security-expert-review-2026-10-20.md` (second review)
- Live diff (`git diff HEAD`, 12 files) in `company59-cms/`, plus live code, Blade, routes, migrations, and live `database.sqlite`
- Verification: `C:\xampp\php\php.exe artisan test --compact` → **156 passed, 875 assertions, 0 failures** (re-ran during this review)

---

## 1. Executive Summary

**Verdict: NEEDS WORK — do not sign off as "complete" yet.**

The remediation is directionally correct and introduces no test regressions, but several fixes are **partial, ineffective in production conditions, or over-claimed**, and the audit report's §7 handoff ("complete … no regressions") is premature. Concretely:

1. The **legacy MD5/SHA1 gate is a no-op in practice** (`env(..., true)` defaults ON; `env()` in a controller is unreliable under `config:cache`). SEC-E8 is unchanged.
2. The **sanitizer fix (iframe strip) is real but narrow** — I executed the current `HtmlSanitizerService::clean()` against bypass payloads and confirmed **live bypasses survive** (unquoted `href=javascript:`, `<form action>`, `<base href>`, `<table background=javascript:>`). Stored-XSS-via-admin remains possible.
3. **Traversal guards cover only the literal `..` + leading `/`** (drive-letter check exists in exactly one of five paths; no encoded-traversal, no `realpath()` containment). Adequate vs. the classic attack, but inconsistent and overstated as "guarded".
4. **Legacy public-path CV support was deleted without verifying migration.** All 4 live DB rows use `private/cv/…`, so nothing breaks *today*, but any on-disk legacy files are now orphaned (delete paths no longer clean them) and the "migrate-then-remove" precondition in BUG-A3 was never evidenced.
5. **HSTS will likely never emit in production**: gated on `$request->isSecure()` with **no `TrustProxies` middleware in the tree**, so behind any TLS-terminating proxy it stays off. The "HSTS added" claim is effectively false for standard cPanel deployments.
6. **`APP_URL` fix lives only in gitignored `.env`** — it does not travel with the diff and will not deploy.
7. The audit **missed the worst stored-XSS sink** (`{!! $trackingCode !!}` on every public page), the **audit-log prune authorization hole**, the **live contact data-loss bug** (`message`/`ip_address` silently dropped — confirmed NULLs in recent rows), the **`form_id` null bug** in the career API, and **public `/api/docs` exposure**. The expert review caught all of these; the audit did not.

**Conditions for sign-off (all cheap):**
- C1. Flip legacy-hash default to `false` via config (not bare `env()`), or remove the branch with a forced-reset plan. (5 lines)
- C2. Gate `AuditLogController::prune`/`truncate` to superadmin. (5 lines — outside this diff; still open)
- C3. Disable the 5 test accounts (`status=0`) + rotate `admin`/`editor` + scrub handover-doc credentials. (Data change, needs owner approval — still open)
- C4. Fix `ContactService` field mapping (`message`, `ip_address`) + regression test. (Still open; live data loss ongoing)
- C5. Correct the report/handbook language: sanitizer = "hardened, not fixed"; HSTS = "only direct-TLS"; APP_URL = "local-only".
- C6. Decide: restore a *guarded* legacy-CV fallback or evidence the migration; add unique temp names + cap to bulk ZIP (or accept in writing).

Nothing here requires a rewrite. C1–C4 are each <30 minutes. But "complete" today would be a false attestation.

---

## 2. Audit Quality Assessment (`system-audit-2026-10-20.md`)

### 2.1 Strengths (verified against code/DB)
- **SEC-A1 (CSRF):** real, accurately evidenced (`VerifyCsrfToken.php` exempted `api/*`; admin API rides `web` session). Fix direction correct.
- **SEC-A2 (test accounts):** real and **confirmed live**: `user` table contains `bulk_admin_test|superadmin|1`, `editor_settings_test|editor|1`, `editor_test|editor|1`, `superadmin_test|superadmin|1`, `superadmin_ui_test|superadmin|1` (+ `admin`, `editor`). Likelihood/High severity fair.
- **SEC-A6 (traversal):** real — DB-controlled `$cvPath` flowed into `public_path()`/`unlink`. Fix direction correct.
- **SEC-A8/A9/BUG-A1 (YouTube + CSP):** real; browser-console evidence is credible and the middleware diff matches the claimed origins.
- **BUG-A2 (`file_cv`):** real — migration `2026_08_07_000020` defines only `cv_file`; removal is correct cleanup.
- **BUG-A6 (health `env` leak):** real; removal correct and minimal.
- **Method honesty:** reports actual test counts (156/876 baseline → 875 after removing one asserted key — consistent, not hidden), and §7 itemizes what was *not* done (SEC-A2, RBAC). Good.
- **"0 Critical":** fair. No unauthenticated RCE demonstrated; the worst items need an admin account (which loops back to test-account hygiene).

### 2.2 Weaknesses — missed items (all confirmed this review)
| # | Missed finding | Evidence | Severity |
|---|---|---|---|
| M1 | Raw `{!! $trackingCode !!}` stored-XSS sink on **every public page** | `frontend/layouts/main.blade.php:104-105`; any `admin` role can write `config_google_analytics` via `SettingUpdateRequest: '*' => nullable` | High |
| M2 | `AuditLogController::prune` has **zero authorization** — any `editor` can truncate forensics | `AuditLogController.php:67-102`, no `authorize()` call (vs `UserController`/`SettingController` which do) | High |
| M3 | `ContactService` writes non-fillable keys → **message + IP silently dropped (live)** | `ContactService.php:15-23` uses `content`/`ip`; `Contact.php:14` fillable is `message`/`ip_address`. Recent rows: `message:null, ip_address:null` (3/3 sampled) | P1 functional + audit gap |
| M4 | Career API returns null `application_id` | `CareerApiController.php:43` reads `->form_id`; PK is `formtuyendung_id` (`Formtuyendung.php:13`) | Medium functional |
| M5 | Public `/api/docs` + `/api/openapi.yaml` enumerate admin endpoints | `routes/web.php:59-76` | Medium recon |
| M6 | `strip_tags`-with-allowed-tags preserves event attributes | `hero.blade.php:26`, `frontend/partials/footer.blade.php:36`: `<span onclick=…>` survives `strip_tags` | Medium XSS contributor |
| M7 | CSV formula injection; unbounded CSV import in one transaction; bulk-ZIP temp collision/orphans; `doc/docx` macro ingress; no CAPTCHA/honeypot | `DataExchangeService.php`, `FormtuyendungController.php:103-108`, `CareerApplyRequest.php:22` | Medium/Low mix |
| M8 | Weak password policy (`min:6`), no reset flow; remember-me/session posture undocumented | `UserStoreRequest.php:19`, `routes/admin.php` | Low-Med |

M1, M2, M5, M6 were caught by the expert review; M3 (with live NULL-row proof above) and M4 appear under-covered in both reports' remediation plans and remain **unfixed**.

### 2.3 Over-/under-statement
- **Over-stated:** §7 "HSTS added" (ineffective behind proxy, §3.7); "CV/media deletion guarded against path traversal" (literal-`..` only, inconsistent across paths, §3.3–3.4); "APP_URL corrected" (gitignored `.env`, doesn't deploy); "no regressions" (legacy-CV orphaning + `update()` null-overwrite nuance unexamined, §3.5). SEC-A4 rated Medium — defensible alone, but combined with M2 (any editor can wipe audit logs) the *effective* privilege finding is High.
- **Under-stated:** SEC-A12 "regex sanitizer … contained" — true that exploitation needs an admin account, but with 5 known test accounts active (SEC-A2), "needs admin" is a thin barrier; the correct rating is High-as-chained, as the expert review has it. The remediation ("strips iframe tags") does not change this.
- **False positives:** none material. SEC-A11 correctly labeled doc drift; file-size gate and double-extension defenses correctly described as passing.

### 2.4 Expert review (`security-expert-review-2026-10-20.md`) — assessment
Largely accurate and better-calibrated than the audit. Spot-verified claims: prune-without-authz ✅, test accounts ✅, trackingCode sink ✅, ContactService mismatch ✅ (additionally proven live here), `/api/docs` ✅, `form_id` ✅, dead `svg` arm ✅ (still present at `MediaController.php:182`), `user_group_id` dead refs ✅. Two claims need tempering: (a) "unquoted/encoded schemes survive" — confirmed for unquoted/bare-attr cases by live execution, but HTML-entity-encoded `&#106;avascript:` is decoded by browsers at render while the regex sees the entity — my probe shows quoted-encoded is stripped (quotes consumed by regex) but **unquoted-encoded is not**, so the practical bypass set is unquoted + `background` + `form/base`, not all 15 payloads equally; (b) the UUID-gate critique is fine, but accepting any well-formed UUID (incl. nil) is acceptable for a correlation ID — the fix matches the stated threat (log injection). Neither tempering changes the P0/P1 list.

---

## 3. Remediation Review, Per Change

### 3.1 `VerifyCsrfToken.php:14-19` — narrow CSRF exemption ✅ APPROVE
- **What:** `api/*` → exact `api/v1/careers/apply` + `api/v1/contact`. Admin API (`routes/api.php:52-65`, `web`+`admin.auth`) is now CSRF-protected.
- **Correctness:** correct. Exact-path entries match Laravel semantics; the two exempted routes are the only genuinely stateless public POSTs (both additionally `throttle:10,1`). `logout`/deletes are POST/DELETE (no state-changing GETs found). No callers of `/api/v1/admin/*` exist in views/JS (grep empty; admin UI uses web routes), so **no browser regression**. Non-browser machine clients lose access without a token flow — intended; use Sanctum on a separate prefix if ever needed (do not re-exempt).
- **Residual:** public-form abuse (spam/CV disk-fill) is rate-only, no CAPTCHA — P2, unchanged by this diff.

### 3.2 `SecurityHeaders.php:35-51` — CSP alignment + HSTS ⚠️ NEEDS WORK (claims, not bytes)
- **What:** adds `unpkg`, `googletagmanager` (script), `unpkg` (style), `connect-src` GA hosts, YouTube ×2 (frame-src); HSTS on `$request->isSecure()`.
- **Functional fix:** correct and minimal — matches the templates' actual origins (`main.blade.php` AOS/GLightbox/FontAwesome/CDN). `frame-ancestors/base-uri/form-action 'self'` already present. Good.
- **Issue 1 (over-claim):** HSTS gated on `isSecure()` with **no `TrustProxies` middleware anywhere in `app/Http/Middleware/`** → behind a TLS-terminating proxy/CDN/cPanel, `isSecure()` is false and the header never emits. In exactly the production shape this app targets, "HSTS added" is false. Fix: configure trusted proxies and/or check `X-Forwarded-Proto`, or set HSTS unconditionally when `APP_URL` is https.
- **Issue 2 (accepted debt, must be labeled):** `script-src 'unsafe-inline'` remains (required by the raw tracking-code sink M1) — CSP cannot save you from M1. `img-src https: data: blob:` is maximally permissive; GTM is remote-code-exec by design; no SRI on CDN assets. Fine as a functional unblock, not as a security boundary. The report should say so.

### 3.3 `FormtuyendungController.php:24-26,40-44,63-67,121-123` — CV traversal guards + public-fallback removal ⚠️ NEEDS WORK (inconsistency + unevidenced migration)
- **What:** rejects `..`, leading `/` (download adds drive-letter `^[a-zA-Z]:`); drops all `public_path()` fallbacks; bulk-ZIP same.
- **Genuine improvement:** classic `../../.env` read/delete via tampered `cv_file` is blocked on all four paths (single download/destroy/bulk-delete/bulk-ZIP). Live rows all start with `private/` and resolve on the `local` disk. Tests green.
- **Issue 1 — inconsistent guards:** drive-letter rejection exists **only** in `downloadCv` (`:24`), not in `destroy` (`:40`), bulk callback (`:63`), or ZIP (`:121`). Windows absolute paths and backslash forms are therefore handled differently per endpoint. In practice Flysystem prefixes them under `storage/app/` so exploitability is low, but the diff claims uniform guarding — it isn't. One-line each to unify.
- **Issue 2 — encoded traversal:** `%2e%2e`, `%2f`, double-encoding are not normalized before the check. Flysystem's local adapter does not URL-decode, so today's exploitability is low, but the guard is string-matching, not containment. If threat model ever includes malicious local writers, add `realpath()`-starts-with containment in one helper (the audit's own IMP-A5, not done).
- **Issue 3 — legacy removal unevidenced:** BUG-A3 said "drop the public fallback **once legacy CVs are migrated**". The diff drops it with no migration evidence in the report. Current DB (4 non-null rows, 0 non-`private/`) is clean *today*, but (a) any legacy files still on disk under `public/` are now orphaned — `destroy()` no longer cleans them; (b) if any old row reappears (backup restore), downloads 404. Owner decision required: either evidence the disk migration or restore a **guarded** legacy fallback (allowlist `uploads/cv/…` + `realpath()` containment) — C6.
- **No audit-log for single download** (expert SEC-E16): still unlogged while bulk-ZIP is logged (`:144`). P2 compliance nit, still open.

### 3.4 `MediaController.php:152,228-233,259-264` — SVG removal + delete guards ✅ APPROVE WITH NITS
- **What:** `sync()` allowlist drops `svg` (correct — kills stored-XSS-via-sync); `destroy`/bulk-delete skip `..`/leading-`/` paths.
- **Correctness:** SVG removal is the right call; nothing in `upload()` ever accepted SVG (`mimes:jpeg,…,pdf`), so sync was the only ingress. Same traversal-guard caveats as §3.3 (no drive-letter/encoding checks; `public_path()` concatenation). Exploitability low (admin-only `file_path`, UUID-renamed uploads, `mimes` allowlist defeats webshell/double-extension in practice).
- **Nits:** dead `'svg' => 'image/svg+xml'` match arm remains (`:182`) — harmless, remove for clarity. `mime_type` still recorded from client-supplied `getClientMimeType()` (`:87,115`) with only `getimagesize` for `image/*` — reconcile server-side MIME per expert §4.6 (P2). PDFs served inline from webroot bypass middleware `nosniff` — add server-level headers (P2).

### 3.5 `VideoController.php:41,90,184-205` — YouTube URL whitelist ✅ APPROVE WITH NITS
- **What:** `validatedYoutubeUrl()` enforces http(s) + youtube.com/youtube-nocookie.com + `/embed/` prefix, else `null`; applied on store + update. View already escapes (`{{ }}` at `video-showcase.blade.php:17`), so `javascript:` stored-XSS is closed twice.
- **Correctness:** the `javascript:`/`data:` vector from SEC-A8 is fixed. Scheme allowlist precedes host check (good order).
- **Nit 1 — `update()` null-overwrite:** `update()` has **no `video_type` validation** (store requires `in:youtube,mp4,webm`) and calls `validatedYoutubeUrl($request->input('youtube_script'))` unconditionally — omitting the field (or submitting garbage) **nulls a previously valid URL**, and an arbitrary `video_type` string can be stored. The edit form always submits the field, so this is a robustness issue, not a live break. Fix: `sometimes` rule + only overwrite when the key is present.
- **Nit 2 — userinfo/credentials:** `https://user:pass@youtube.com/embed/x` passes (host matches) and is stored verbatim — minor credential-phish vector. Strip userinfo or rebuild from components. Also no length cap. P3.
- **Nit 3:** `update()` path inherits the guard — expert's "lacks re-validation strictness" is overstated; behavior is identical to store. Fine.

### 3.6 `SubpageBannerController.php:76-79` — banner path guard ⚠️ WEAK / PARTIAL
- **What:** rejects `..` and case-insensitive `javascript:` in `banner_image`.
- **Problem:** the threat described is "path traversal / javascript: injection", but the guard misses `data:text/html`, protocol-relative `//evil`, absolute `https://evil/x.js`, leading `/etc/…`, drive letters, backslashes, and encoded forms. `banner_image` also has no scheme/allowlist check, so an external URL stores cleanly and renders wherever `BannerHelper::getBannerUrl()` emits it (an `img src` context — not script execution, so impact is mixed-content/exfiltration, not XSS). The `javascript:` case (the XSS-relevant one) *is* blocked, so this is a partial fix that reads as complete.
- **Recommendation:** allowlist to relative `storage/uploads/…` + `realpath()` containment, or validate as URL with image extension; at minimum also reject `data:`, `//`, and absolute paths. Also note upload path uses `getClientOriginalExtension` (`:84`) — content is `image`-rule-checked so worst case is a mislabeled extension, acceptable.

### 3.7 `AuthController.php:66-93` — legacy-hash gating ❌ INEFFECTIVE AS WRITTEN
- **What:** wraps the MD5/SHA1 fallback in `if (env('LEGACY_HASH_MIGRATION', true))`.
- **Problem 1 — default ON:** every environment without the variable (i.e. all of them today) still accepts 60-year-old hashes. SEC-E8 is unchanged in practice; the diff converts "no sunset" into "sunset mechanism exists but is armed to never fire".
- **Problem 2 — `env()` in a controller:** under `php artisan config:cache` (standard for production), `env()` outside config files is unreliable/returns null → the gate silently reverts to default-true in exactly the environment it matters most. Laravel docs forbid this pattern. Move to a config value (`config('auth.legacy_hash_migration', false)`).
- **Problem 3 — cosmetic:** the inserted `if` re-indents nothing; lines 68–92 sit at the old indent inside a new block (works, but review-hostile; the missing re-indent is how a future edit breaks the brace balance).
- **What good looks like:** default `false`, enable only during a dated window, log every legacy upgrade (already logged at `:85-88` — keep), force-reset stragglers, delete the branch. Until then the audit's SEC-A5/Medium stands **unmitigated**.

### 3.8 `HtmlSanitizerService.php:17-19` — iframe stripping ⚠️ REAL BUT NARROW (XSS NOT FIXED)
- **What:** dangerous-tag regex gains `iframe`; second pass strips self-closing/unclosed `<iframe>`.
- **Genuine improvement:** `<iframe srcdoc="<script>…">` payloads are now neutralized (verified live — OUT empty).
- **But the sanitizer remains bypassable — proven by executing the patched code:**
  - `<a href=javascript:alert(1)>x</a>` → **survives verbatim** (regex requires quotes around the scheme)
  - `<form action="//evil…">` → **survives** (`form`/`action` never touched)
  - `<base href="//evil.example/">` → **survives**
  - `<TABLE BACKGROUND="javascript:alert(1)">` → **survives** (`background` attr never stripped)
  - `<svg><animate onbegin=…>` → event attr stripped but **`<svg>` host tag remains** for the next novel vector
  - (Related sink outside this service: `<span onclick>` survives `strip_tags` at `hero.blade.php:26`, `footer` partial `:36`.)
- **Verdict:** "hardened", not "fixed". The report must not claim XSS closure. Correct fix remains HTMLPurifier with a tight allowlist + the 15-payload regression dataset (expert §4.3), plus treating M1 (`trackingCode`) as the priority sink since CSP `unsafe-inline` exempts it.

### 3.9 `AssignRequestId.php:18-22` — UUID gating ✅ APPROVE
- Correct, minimal, matches the stated threat (log spoofing/injection). Headers can't carry CRLF through Symfony anyway; the regex additionally bounds length/shape. Accepting any well-formed UUID (including nil) is fine for a correlation ID — spoofing a valid UUID is not a vulnerability in this pattern. Good.

### 3.10 `routes/api.php:22-25` + `ApiV1EndpointsTest.php:28-33` — health `env` removal ✅ APPROVE
- Legitimate contract change, not test-weakening: the test drops exactly the removed key from the asserted structure while keeping the envelope assertions (`success/data/meta/error`, `success=true`, `error=null`). 156 passed / 875 assertions (one fewer than the 876 baseline — arithmetically consistent). Fine.

### 3.11 `formtuyendung/index.blade.php` — `file_cv` removal ✅ APPROVE
- Correct dead-code removal; schema has no `file_cv` column, so the old `whereNotNull('file_cv')` counts were always 0 and `|| $s->file_cv` was inert. No behavior change except the counter now reporting the true value.

### 3.12 `.env` (`APP_URL=http://127.0.0.1:8000`, `APP_DEBUG=true`) — local-only, does not deploy
- `git status` shows **no** `.env` modification because `.env` is gitignored: the fix is invisible to the diff and will not reach any environment via deploy. `.env.production` already has `APP_DEBUG=false` + `https://company59.vn` (correct). The report's "BUG-A4 corrected" is true for this workstation only. Deployment must use `.env.production`-equivalent values; add a deploy-verify assertion (`APP_DEBUG=false`, `APP_ENV=production`).

---

## 4. New Risks / Regressions Introduced

| # | Risk | Severity | Status |
|---|---|---|---|
| R1 | Legacy public-path CVs now undownloadable AND undeletable (orphans); restores from backup re-break downloads | Low (0 affected rows today) | Needs owner decision (C6) |
| R2 | `VideoController::update` can null a valid `youtube_script` and store arbitrary `video_type` (no rule on update) | Low | Fix with `sometimes` + key-presence check |
| R3 | `SubpageBannerController` guard gives false confidence — `data:`/`//evil`/absolute/encoded paths still stored | Low (img-src context, `javascript:` blocked) | Tighten to allowlist |
| R4 | Legacy-hash gate default-ON + `env()`-in-controller → team believes sunset exists when it doesn't; worst under `config:cache` | Medium (process risk) | C1 |
| R5 | HSTS/`APP_URL` report claims may lead deploy to skip real prod hardening (proxy + env promotion) | Low-Med (process risk) | C5 + proxy config |
| R6 | Sanitizer "fixed" language may divert priority from M1 (`trackingCode`) + Purifier migration | Medium (process risk) | C5 + P1 plan |

No test regressions (suite green), no syntax errors, no CSRF breakage for current browser consumers, no mass-assignment or SQLi introduced (FormRequests + `$fillable` + bound params unchanged).

---

## 5. Remaining Work (prioritized)

### P0 — before production (or explicit written acceptance)
1. **Test accounts + handover credentials** (audit SEC-A2; expert SEC-E1/E2): `status=0` five `*_test`/`bulk_*` rows; rotate `admin`/`editor`; scrub `final-project-handover-report.md:91`; gate seeders to `local`/`testing`; deploy-verify query. *Destructive parts need owner approval — disable first, delete later.*
2. **Audit-log prune authorization** (expert SEC-E3): superadmin-only gate on `AuditLogController::prune` (+ truncate path). ~5 lines, outsized forensic value. Still completely open.
3. **RBAC decision** (audit SEC-A4/IMP-A1): sign the role matrix (minimum viable: superadmin-only destruction/exports; editors create/edit, no delete/bulk/export-PII). Implementation (one `authorize()` per destructive method) can slip to early P1; the prune gate cannot.
4. **Contact data loss** (M3/SEC-E18): map `message`/`ip_address` in `ContactService.php:15-23`; backfill-check recent NULL rows; add regression test asserting stored `message`+`ip_address`. **Actively losing every contact message today.**
5. **Legacy hash default-off** (C1/SEC-E8): config-driven flag defaulting `false`, dated window, forced reset, branch removal.

### P1 — next sprint
6. **Stored-XSS program** (M1 + §3.8): restrict `config_google_analytics`/map-iframe keys to superadmin; validate map iframe server-side on save; migrate rich-text renders to HTMLPurifier allowlist; fix `strip_tags` title outputs (purify or escape); add 15-payload regression dataset.
7. **API/docs exposure** (M5/SEC-E10): gate `/api/docs` + `/api/openapi.yaml` to `local`/IP/superadmin; never serve from prod.
8. **Career API `application_id`** (M4): return `formtuyendung_id`.
9. **CSV/PII handling** (SEC-E11/E13/E9/E16): formula-injection cell guard; import row caps + chunked commits + generic errors; gate exports per role matrix; log all exports + single-CV downloads.
10. **CV upload ingress** (SEC-E12): PDF-only (or AV + HR handling note for `doc/docx`).

### P2 — hardening backlog
CAPTCHA/honeypot + storage quotas on public forms; unify upload pipeline (finfo → allowlist → `getimagesize` enforcement → re-encode → server MIME); `attachment` disposition + server-level `nosniff` for `public/uploads/*.pdf`; bulk-ZIP caps/unique temp names/scheduled cleanup; `min:12` + complexity + reset flow; self-host AOS/GLightbox/FontAwesome + SRI; deploy-verify gate (`APP_DEBUG`, `APP_ENV`, no `*_test` users).

---

## 6. Recommendations for the Owner

1. **Do not accept "complete".** Accept "12 files improved, tests green, P0 items C1–C4 + decisions C5–C6 outstanding". The current handoff language (§7 "no regressions … remaining: …") understates what is open.
2. **Approve the non-destructive P0s immediately:** disable (not delete) test accounts; prune-gate; contact-mapping fix; legacy-hash default-off. Each is small, reversible, and independently verifiable (login rejections, 403-as-editor, stored-message assertion, `config:cache` behavior).
3. **Withhold approval for destructive actions** (row deletion, log truncation, legacy-file migration, dropping the hash branch outright) until the evidence in §5 (migration proof, reset-flow existence) is produced — the expert review's do-not-implement list stands.
4. **Require the report corrections (C5)** before closing the audit: the sanitizer, HSTS, APP_URL, and traversal-guard claims as written will mislead the next deployer.
5. **Sequence:** P0 data/credential items → prune gate → Purifier + tracking-code lockdown → docs/API gating → P2 hardening. Re-run this review's probe set (sanitizer payloads, `user`-table query, contact round-trip, `isSecure()`-behind-proxy check) as acceptance tests.

*Verification note: this review executed the patched sanitizer, queried the live database (test accounts active; contact messages NULL; CV prefixes clean), inspected all 12 changed files line-by-line, and re-ran the suite (156 passed / 875 assertions). No repository code was modified; temporary probe scripts were removed afterward.*
