# B18-REPORT.md — documentation truthfulness and continuous assurance

**Card:** B-18 only (`PLAN-REVISED.md` §0.8, §5 B-18)
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete (docs only, isolated copy)** — no application behavior,
route, controller, migration, Composer file or `.env.production` changed.
**Workspace:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b18-20261027-203326`
**Owner checkout:** `D:\Web 59` — **not edited**.
**Out of scope / not started:** B-15, B-16, B-07 follow-up and every other card.
No production access, deployment, mail, DB or provider change.

> **This report does not authorize a production release.** It corrects
> documentation and records the open gates. CSP remains report-only; browser QA,
> MySQL, CI, WAF/SIEM, real alert delivery and the production migration are
> **NOT RUN**. Open owner decisions remain OD-08..OD-22 (see
> `docs/CURRENT-STATUS.md`).

---

## 1. Result

| Item | Value |
|---|---|
| Baseline full suite (before edits) | **542 passed / 4,107 assertions**, exit 0 (123.99 s) |
| Final full suite (after edits) | **542 passed / 4,107 assertions**, exit 0 (92.85 s) |
| Regressions | **0** |
| Application code changed | **0 files** (hash comparison against `D:\Web 59`) |
| Docs/config text modified | **25** files |
| Docs/config text added | **6** files (plus this report and `docs/evidence/b18/`) |
| Files deleted | **0** |
| Static relative links | **113 checked / 0 broken** (104 Markdown files) |
| Markdown structure | **31 files / 0 errors** |
| Stale-claim scan (current docs) | **23 files / 0 stale claims** |
| Secret/PII scan (changed docs) | **0 secret patterns, 0 non-company emails, 0 phone-like matches**, production env absent |
| `security.txt` HTTP | **200** `text/plain; charset=UTF-8`; RFC fields present |
| Composer audit | **0 advisories**; `security/audit-gate.php` **PASS** |
| `.env.production` | absent from copy; original metadata unchanged (2,890 B, 2026-10-22 09:24:20) |

---

## 2. Documentation changed

### Added

1. `docs/CURRENT-STATUS.md` — single current-status index: card matrix, verification status, open ODs, technical baseline, latest reports, documentation map.
2. `docs/operations/incident-response.md` — roles, severity, detection, containment playbooks (site/DB, takeover, malware, PII breach, backup, mail/queue, SEO), evidence, communications, PIR, drills.
3. `docs/operations/dependency-review.md` — weekly/monthly/quarterly cadence, critical/high/medium targets, commands, allowlist policy, support dates, records.
4. `docs/operations/logging-retention-siem.md` — log sources, classification/redaction, retention table, SIEM integration outline, audit handling, gaps.
5. `docs/seo/locale-and-canonical-policy.md` — locale trees, canonical/hreflang/robots rules, slug/301 policy, sitemap/schema, verification gaps, change control.
6. `company59-cms/public/.well-known/security.txt` — contact, expiry, languages, canonical URL; no secret/PII.

### Modified

- **Current/operating docs:** `README.md`, `SECURITY.md`, `HERMES_PROJECT_GUIDE.md`, `Gemini.md`, `security/README.md`.
- **Architecture:** `docs/architecture/SYSTEM_ARCHITECTURE_2026.md`, `backend.md`, `database.md`, `storage.md`, `hermes-workflow.md`.
- **Handover/audit history:** `docs/audit/final-project-handover-report.md`, `current-state.md`, `project-current-state.md`, `recommended-target-architecture.md`.
- **Deployment/operations:** `docs/deployment/production-runbook.md`, `backup-restore.md`, `web-server-hardening.md`; `docs/operations/production-checklist.md`, `ADMIN_HANDOVER_MANUAL.md`.
- **SEO/performance/QA:** `docs/seo/report.md`, `docs/performance/report.md`, `docs/qa/release-report.md`.
- **Security:** `docs/security/csp-policy.md`, `security-audit.md`, `security-remediation.md`.

`docs/evidence/B07..B13-B14` reports and older evidence were **not rewritten**;
they are historical evidence. Their contradictions with the current tree are
resolved by `docs/CURRENT-STATUS.md` and by the banners added to the current-state
documents.

---

## 3. Stale claims removed or corrected

| Stale claim / contradiction | Correction |
|---|---|
| README: “Laravel 10”, PHP 8.1+, CI PHP 8.2 | Laravel **12.70.1**, PHP **8.2** verified / **8.3** target, CI **8.3**, MySQL job not run |
| Final handover: “100% Operational / Production Ready / 0 Critical Defects”, “ready for immediate production” | Historical banner; launch/zero-defect claim withdrawn; test metrics marked superseded; unsigned sign-off replaced with gate/evidence requirement |
| SEO report: “100% INDEXABLE & COMPLIANT”, `?lang=` URLs as canonical | Withdrawn; real `/en` canonical/hreflang policy documented; external crawl/Search Console marked NOT RUN |
| Performance report: “PRODUCTION READY”, LCP 0.68 s / CLS 0.01 / INP 45 ms / TTFB 112 ms | Withdrawn as unmeasured; replaced with B-09/B-12 server-side query/byte evidence and a list of NOT RUN CWV/Lighthouse work |
| `docs/audit/current-state.md`, `project-current-state.md`: current Laravel 10 / 98 or 72 tests / 100% pass | Marked historical (Aug 2026), current framework and **542 / 4,107** baseline stated |
| Release QA: “RECOMMENDED FOR PRODUCTION DEPLOYMENT” | Historical banner; recommendation withdrawn; current gates linked |
| Target architecture: Phase 1 “COMPLETED”, 98 tests | Historical blueprint banner; CSP report-only and current baseline noted |
| `security/README.md`: 5 advisories, audit “fails by design”, `config.audit.block=false` | Laravel 12.70.1, **0 advisories**, empty allowlist, `block=true`; CI still never run |
| `HERMES_PROJECT_GUIDE.md` / `Gemini.md`: 156 tests / 876 assertions, “~13 s” | **79 test files / 542 tests / 4,107 assertions**; timing and CI claims removed |
| Production checklist: all boxes checked, static CSP with `unsafe-inline` | Unchecked template; “no deployment verified” banner; app nonce CSP is authoritative, no conflicting edge CSP |
| Production runbook: Laravel 10 / PHP 8.2+ | Laravel 12.70.1 / PHP 8.2 (target 8.3); planning/runbook banner; SIEM/dependency/IR links |
| Architecture: Laravel 10, 156 test suites, plain CSP claim | Laravel 12.70.1, 542/4,107, CSP nonce/report-only, RBAC, slug canonical, backups, health checks |
| Backup runbook: “production-ready” wording | “launch-ready” wording; MySQL restore still NOT RUN |
| Security audit/remediation: blanket “REMEDIATED”, 30-test 100% pass | Historical banners; current baseline and NOT RUN gates linked |
| Admin handover: no status caveat | Status note; default accounts must not be used in production |

Historical audit/QA/migration documents that still describe the August 2026
state are retained with dates/banners; they are not treated as current status.

---

## 4. Operational assurance added

- **Incident response:** `docs/operations/incident-response.md` (SEV-1/2/3, IC/ops/security/comms/scribe roles, playbooks, PII breach path, evidence, PIR, drills). Linked from the production runbook and backup runbook.
- **Dependency cadence:** `docs/operations/dependency-review.md` (weekly audit, monthly review, quarterly window, critical same-day/high ≤7d/medium-low ≤30d, allowlist expiry, support dates, records).
- **Security contact:** `company59-cms/public/.well-known/security.txt` (RFC 9116 fields) + `SECURITY.md` reporting policy. Mailbox is the currently published `info@company59.vn`; a dedicated monitored security mailbox remains OD-21.
- **SIEM/log retention:** `docs/operations/logging-retention-siem.md` (sources, redaction, retention proposal, SIEM outline, audit handling). No shipper/SIEM is configured; `OPS_LOG_SHIPPING_ENABLED=false`.
- **Existing runbooks linked, not duplicated:** B-06 `docs/deployment/backup-restore.md` and B-17 `docs/deployment/production-runbook.md` are cross-referenced; no secret/PII values were copied.

---

## 5. Architecture / SEO / performance corrections

- **Architecture:** Laravel **12.70.1**, PHP **8.2.12** verified, target **PHP 8.3** (OD-08), SQLite tests / MySQL 8 target; CSP nonce + **report-only**; B-05 RBAC matrix and middleware order; B-08 slug canonical/301; B-09 public cache; B-06 encrypted backups; B-17 `/health` + `ops:check`; B-10 MFA disabled; B-12 upload/PDF controls.
- **SEO/locale:** real `/en` tree, no visible `/vi`, canonical from `SeoPresenter`, hreflang only with real translations, slug-only sitemap, robots policy, draft privacy `noindex`, one-hop 301s. External validation NOT RUN.
- **Performance:** replaced unmeasured CWV claims with B-09/B-12 evidence: 9-card/108,342 B homepage, 0 repeat project-fragment queries, 900 s sitemap cache, 881 KB → 216,864 B hero + variants, immutable static assets, HTML `max-age=0`. Remaining hero images/fonts/WebP/AVIF are B-15.

---

## 6. Commands and results (PASS / FAIL / NOT RUN are literal)

| # | Command | Result | Evidence |
|---|---|---|---|
| 1 | `robocopy "D:\Web 59" "<workspace>" /E /XD .git storage\logs /XF .env.production` | **PASS** — exit 1 (≤7), production env absent | this report |
| 2 | Baseline `php artisan test --compact` | **PASS** — 542 / 4,107, exit 0 (123.99 s) | `docs/evidence/b18/baseline-tests.txt` |
| 3 | Final `php artisan test --compact` | **PASS** — 542 / 4,107, exit 0 (92.85 s) | `docs/evidence/b18/final-tests.txt` |
| 4 | `php artisan --version` | **PASS** — Laravel Framework 12.70.1 | `laravel-version.txt` |
| 5 | `composer audit --locked --format=json` | **PASS** — 0 advisories | `composer-audit.json` |
| 6 | `php security/audit-gate.php <captured composer-audit.json>` | **PASS** — 0 records/groups; exit 0 | `audit-gate.txt` |
| 7 | Static relative-link checker (all docs/README/SECURITY/guides) | **PASS** — 113 links, 0 broken | `links.txt` |
| 8 | Markdown structure checker (31 changed docs) | **PASS** — 0 errors (H1, heading jumps, fences, replacement chars) | `markdown.txt` |
| 9 | Stale-claim scan (23 current docs) | **PASS** — 0 claims | `stale-claims.txt` |
| 10 | Secret/PII scan (32 changed docs/security.txt) | **PASS** — 0 secrets, 0 non-company emails, 0 phones; production env absent | `secret-scan.txt` |
| 11 | HTTP `GET /.well-known/security.txt` (PHP built-in server, 127.0.0.1:8098) | **PASS** — 200, `text/plain`, Contact/Expires/Preferred-Languages/Canonical present | `security-txt.txt` |
| 12 | Tree hash comparison vs `D:\Web 59` | **PASS** — **0 code files changed**, 25 docs modified, 6 docs + B-18 evidence added, 0 only-in-original | `tree-diff.txt` |
| 13 | Browser QA | **NOT RUN** — no attached browser; required for B-04/B-05/B-10/B-12/B-13/B-14 | — |
| 14 | MySQL 8 suite | **NOT RUN** — no MySQL listener | — |
| 15 | GitHub Actions | **NOT RUN** — workflow exists, never executed | — |
| 16 | CSP enforcement / report review | **NOT RUN** — remains report-only | — |
| 17 | WAF/CDN, real alert, log shipping/SIEM, TLS/HSTS, DB grants | **NOT RUN** — OD-21 | — |
| 18 | Production migration/deploy/real `.env.production` | **NOT RUN** — owner-managed, no OD-15 authorization | — |
| 19 | Rich Results / Search Console / Bing / staging crawl | **NOT RUN** — external services | — |

PHP lint was not re-run because no PHP file changed; the tree comparison shows
0 code changes. Blade/config caches were not rebuilt for the same reason.

---

## 7. Rollback

The change is file-level and isolated; no production data, dependency, schema or
deployment changed.

1. Restore the **25 modified** docs from `D:\Web 59` (hashes differ only on the
   documentation paths listed in §2).
2. Delete the **6 added** docs plus `B18-REPORT.md` and `docs/evidence/b18/` if a
   clean tree is required.
3. No `composer install`, migration, cache rebuild or code revert is needed.
4. The only runtime artifact is `company59-cms/public/.well-known/security.txt`;
   removing it reverts the security-contact surface. No route/controller change
   exists.
5. If the copy is discarded, `D:\Web 59` and the real `.env.production` remain
   untouched.

---

## 8. Residuals and next card

- **Browser QA NOT RUN** for B-04/B-05/B-10/B-12/B-13/B-14; still the largest G5-B gap.
- **MySQL 8 NOT RUN**; B-06 MySQL restore and B-07 staging/load/DAST also NOT RUN.
- **CI never executed** on GitHub; `test-mysql` and the audit job are unproven.
- **CSP remains report-only**; `style-src 'unsafe-inline'` residual.
- **OD-08/09/10/11/12/13/14/15/17/19/20/21/22 remain open**; MFA/CAPTCHA/retention/AV/`OPS_*` ship disabled/placeholder.
- **External SEO validation NOT RUN**; production crawl/indexation is unproven.
- **No production authorization**; no deploy, DB, mail or provider change was made.
- Historical audit/QA/migration reports still contain their original dated
  statements; they are banners/linked as historical, not current status sources.

**Next card:** **B-15** (performance/image delivery, fonts, CDN/OPcache) or
**B-16** (admin preview/draft workflow/UX). **B-07** remains the highest-risk
launch gate and needs PHP 8.3/MySQL/load/DAST/staging evidence before G5-B.

---

## 9. Secret / PII hygiene

- `.env.production` is absent from the isolated copy and was never read, printed,
  copied or modified. Owner metadata is unchanged (2,890 B, 2026-10-22 09:24:20).
- The dev `.env` copied by `robocopy` was not read by the scan or any command that
  prints values; no `.env` value is present in this report or evidence.
- The only email in the new docs/security.txt is the already public
  `info@company59.vn`; no candidate/contact PII, phone number or credential was
  added.
- Secret scan: **0** patterns; production env absent.
- No production access, DB connection, mail send or deployment.

**Verification statement:** every PASS above corresponds to a command run in
`C:\Users\roman\AppData\Local\Temp\opencode\c59-b18-20261027-203326`; raw output
is under `docs/evidence/b18/`. Browser QA, MySQL, CI, CSP enforcement, WAF/SIEM,
TLS/HSTS, real alerts, external SEO validation and production deployment are
explicitly **NOT RUN** with reasons and are not reported as passing by inference.
`D:\Web 59` was not edited.
