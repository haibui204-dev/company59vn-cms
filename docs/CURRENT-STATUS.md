# Current status — Company 59 CMS

**As of:** 2026-11-13 (Asia/Ho_Chi_Minh)
**Scope:** repository `D:\Web 59`, branch `main`, code baseline `b5afb31`, plus docs/CI-only commits on `main` (no app logic change), tag `release-candidate-2026-11-13` (fast-forwarded from `fix/symfony-audit-trim-guards`; the older `release-candidate-2026-10-28` tag stays at `900c7b0` and is 2 commits behind).
**Status:** **code/config for B-01..B-18 is applied and frozen as a release candidate.** This is **not** a production-readiness statement and **not** a release authorization.

> **Bottom line.** The application is green locally (**592 tests / 4,500
> assertions**) and in CI (**592/4,495** SQLite; **591 passed + 1 skip / 4,488**
> MySQL 8). The previously reported critical Laravel advisory is cleared by
> Laravel **12.70.1**. Local browser QA, Lighthouse (14/14 pages at 100/100/100)
> and GitHub Actions passed. Production deployment is still blocked by staging
> CSP, real-device/screen-reader checks, DAST/load, offsite restore, the
> owner-managed `.env.production`, and open owner decisions. Do not deploy or
> announce a launch from this document.

---

## 1. What is actually applied

| Card | Status | Latest evidence in this repo | Still open |
|---|---|---|---|
| **B-01** | Applied locally (baseline, audit gate, CI workflow) | [`B01-REPORT.md`](../B01-REPORT.md), `security/audit-gate.php`, `.github/workflows/ci.yml` | CI green on `607d8ac` (runs 40629300216 / 40629612017), on `aa861e4` (run 43435926454) and on `a299f1d` (run 43436905929, both PHP 8.3 test jobs); `secret-scan` run 43435926408 failed once on a historic local-token finding (`cf410f5`, `docs/evidence/security-smoke/local.txt`), later pushes pass; no independent G4 review |
| **B-02** | Code/config applied | [`evidence/B02-REPORT.md`](evidence/B02-REPORT.md) | Real `.env.production` still has invalid key/mail/session/proxy values; real reset delivery untested |
| **B-03** | Seeder gate applied | [`evidence/B03-REPORT.md`](evidence/B03-REPORT.md) | **OD-14** truthful content baseline absent; `ProductionSeeder` intentionally fails after structural rows |
| **B-04a / B-04b / B-04c** | Applied; CSP is **report-only** | [`evidence/B04A-REPORT.md`](evidence/B04A-REPORT.md), [`B04B`](evidence/B04B-REPORT.md), [`B04C`](evidence/B04C-REPORT.md) | Local browser QA passed; staging/CSP enforcement pending |
| **B-05** | Applied (RBAC, PII/audit/settings guards) | [`evidence/B05-REPORT.md`](evidence/B05-REPORT.md) | **OD-10** matrix pending owner confirmation; 320 px/MySQL not run |
| **B-06** | Code/config applied (encrypted backup, restore drill) | [`evidence/B06-REPORT.md`](evidence/B06-REPORT.md), [`deployment/backup-restore.md`](deployment/backup-restore.md) | MySQL dump/restore **NOT RUN**; **OD-11** offsite provider/key custody/alert receiver open |
| **B-07** | Applied; status **`needs_work`** (report records the isolated verification; the upgrade is present in the current tree) | [`evidence/B07-REPORT.md`](evidence/B07-REPORT.md) | PHP 8.3/8.4, MySQL, load/DAST and staging smoke **NOT RUN**; **OD-08**, **OD-19** open |
| **B-08** | Applied (indexed slugs, one-hop 301, collision handling) | [`evidence/B08-REPORT.md`](evidence/B08-REPORT.md) | MySQL/production migration **NOT RUN**; **OD-13** pending |
| **B-09** | Applied (bounded queries, cached fragments) | [`evidence/B09-REPORT.md`](evidence/B09-REPORT.md) | MySQL and 320 px not run; non-project homepage sections still query per request |
| **B-10** | Applied (MFA/session/admin lifecycle) | [`evidence/B10-B17-MERGE-REPORT.md`](evidence/B10-B17-MERGE-REPORT.md) | MFA config default is off; the production template sets `MFA_ENABLED=true`; **OD-12** policy approval open; 320 px/MySQL not run |
| **B-11** | Applied (MySQL search, alias, CSV, integrity) | [`evidence/B11-REPORT.md`](evidence/B11-REPORT.md) | MySQL runtime **NOT RUN**; **OD-13** pending |
| **B-12** | Applied (upload/PDF/asset/error-page hardening) | [`evidence/B12-MERGE-REPORT.md`](evidence/B12-MERGE-REPORT.md) | Live ClamAV, MySQL and production vhost **NOT RUN** |
| **B-13** | Applied (SEO/locale) | [`evidence/B13-B14-MERGE-REPORT.md`](evidence/B13-B14-MERGE-REPORT.md), [`seo/locale-and-canonical-policy.md`](seo/locale-and-canonical-policy.md) | Rich Results/Search Console/Bing and staging crawl **NOT RUN** |
| **B-14** | Applied (UX/privacy/workflow) | [`evidence/B13-B14-MERGE-REPORT.md`](evidence/B13-B14-MERGE-REPORT.md) | 320 px/MySQL **NOT RUN**; **OD-13**, **OD-22** open; privacy text still draft |
| **B-17** | Code/config/runbook applied | [`evidence/B10-B17-MERGE-REPORT.md`](evidence/B10-B17-MERGE-REPORT.md), [`deployment/production-runbook.md`](deployment/production-runbook.md) | **OD-21** open; WAF/CDN, real alerts, log shipping/SIEM, DB grants, TLS/HSTS probes all **NOT RUN** |
| **B-18** | Documentation only (this pass) | this page, `incident-response.md`, `dependency-review.md`, `logging-retention-siem.md`, `public/.well-known/security.txt` | No application behavior change; no production authorization |
| **B-15** | Applied (image variants, self-hosted fonts, picture/srcset, cache docs) | `B15-REPORT.md`, `performance/report.md` | Browser/Lighthouse and MySQL **NOT RUN**; only selected hero/news images have committed derivatives; Brotli/gzip/OPcache and CDN/WAF are documentation/B-17 (OD-21) |
| **B-16** | Applied (draft/publish, featured/hot, authenticated preview) | `B16-REPORT.md`, `architecture/admin-content-workflows.md` | Browser/MySQL **NOT RUN**; workflow depth remains follow-up |
| **A workstream** | **Not started** | — | Separate codebase |

---

## 2. Verification status (literal)

| Gate | Status | Evidence / reason |
|---|---|---|
| Full PHPUnit suite (SQLite) | **PASS** — 592 tests / 4,500 assertions locally; 592 / 4,495 on CI | `php artisan test --compact`; [`evidence/release-freeze/full-suite-after-upload-smoke.txt`](evidence/release-freeze/full-suite-after-upload-smoke.txt) |
| PHP 8.3 execution | **PASS in CI** — both test jobs | GitHub Actions run 40629300216 (PHP 8.3) |
| MySQL 8 suite | **PASS — 591 passed, 1 skipped, 0 failed / 4,488 assertions** | [`evidence/ci/README.md`](evidence/ci/README.md); MySQL 8.0 service |
| GitHub Actions | **PASS** — audit, lint, SQLite, MySQL 8, static advisory | [run 40629300216](https://github.com/haibui204-dev/company59vn-cms/actions/runs/40629300216) |
| PHP lint / Blade compile | **PASS** — 431 PHP files, 0 failures; caches warm | [`evidence/release-freeze/php-lint-all.txt`](evidence/release-freeze/php-lint-all.txt) |
| Editor URL safety | **PASS** — 6 tests / 42 assertions | `javascript:`/`data:`/protocol-relative/backslash payloads rejected; [`evidence/browser-qa-2026-10-28/browser-recheck-after-url-safety.json`](evidence/browser-qa-2026-10-28/browser-recheck-after-url-safety.json) |
| Production SQL baseline | **PASS** — 88 tables imported into MariaDB, 0 errors | [`evidence/mariadb-compat/sql-baseline-import.txt`](evidence/mariadb-compat/sql-baseline-import.txt) |
| Browser QA (desktop + 320 px) | **PASS for tested pages** | Lighthouse 14/14 pages at **100/100/100** ([`evidence/lighthouse/README.md`](evidence/lighthouse/README.md)); 320 px screenshots show no horizontal overflow ([`evidence/browser-qa-2026-10-28/320/README.md`](evidence/browser-qa-2026-10-28/320/README.md)); real devices/screen readers **NOT RUN** |
| Local load/stability smoke | **PASS** — 1,500 HTML requests, 0 failed/5xx; API 429s are the expected throttle | [`evidence/load/README.md`](evidence/load/README.md); staging capacity/soak **NOT RUN** |
| DAST | **LOCAL HTTP + AUTHENTICATED SMOKE PASS — 97 checks, 0 failures** | [`evidence/security-smoke/README.md`](evidence/security-smoke/README.md), [`AUTHENTICATED.md`](evidence/security-smoke/AUTHENTICATED.md), [`UPLOAD.md`](evidence/security-smoke/UPLOAD.md) and [`PASSWORD-RESET.md`](evidence/security-smoke/PASSWORD-RESET.md); full staging DAST/MFA abuse **NOT RUN** |
| MySQL-family suite (MariaDB 10.4.32) | **PASS — 588 passed, 1 skipped, 0 failed / 4,481 assertions** | [`evidence/mariadb-compat/REPORT.md`](evidence/mariadb-compat/REPORT.md); MySQL 8 CI is the authoritative result |
| CSP enforcement | **LOCAL QA PASS; staging pending** | 0 violations on 15 tested pages with matching `APP_URL`; template stays report-only |
| MySQL backup/restore drill | **PASS for MySQL-family scratch restore** — 92 tables, HMAC/checksums clean | [`evidence/b06-restore-drill/README.md`](evidence/b06-restore-drill/README.md); offsite/key custody **NOT RUN** (**OD-11**) |
| WAF/CDN, real alert delivery, log shipping/SIEM | **NOT RUN** | **OD-21**; controls ship disabled/placeholder |
| TLS/HSTS/certificate and direct-origin probes | **NOT RUN** | Owner/provider action |
| Rich Results, Search Console, Bing, staging crawl | **NOT RUN** | External services |
| Legacy production baseline (pre-cutover) | **OBSERVED** — PHP 5.6.40, no HSTS/HTTPS redirect/security headers, soft-404 robots/sitemap | [`evidence/production-baseline/README.md`](evidence/production-baseline/README.md); this is the old site, not the candidate |
| Production migration, deploy, real `.env.production` | **NOT RUN** | Owner-managed; no release authorization (**OD-15**) |
| Independent review (G2/G4) | **COMPLETED — `approve-with-gates`** | Final re-review of the security/portability revision; P0/P1 closed; remaining gates are DAST/load, real devices/screen readers, staging CSP and production |

---

## 3. Open owner decisions

The full definitions are in `PLAN-REVISED.md` §9. The following remain open and
are not decided by any code or doc in this repository:

| ID | Decision |
|---|---|
| **OD-08** | Laravel 12 vs 13, PHP 8.3 vs 8.4, hosting and maintenance window |
| **OD-09** | Mail provider, sender domain, secret provisioning/rotation |
| **OD-10** | Role/PII/destructive permission matrix |
| **OD-11** | Offsite backup provider, key custody, retention, RPO/RTO |
| **OD-12** | MFA policy and admin IP/VPN allowlist |
| **OD-13** | Schema/slug approval, PII retention, dual-schema disposition |
| **OD-14** | Which production content is truthful; production seeder contents |
| **OD-15** | Release/deploy authorization |
| **OD-17** | Governance-doc disposition (`AGENTS.md`, `docs/agents/`) |
| **OD-19** | Current internet exposure of the CMS |
| **OD-20** | A vs B launch priority |
| **OD-21** | WAF/CDN, monitoring/alerts, log shipping/SIEM, DB least-privilege provider/budget |
| **OD-22** | CAPTCHA/challenge provider for public forms |

MFA, CAPTCHA, privacy retention, antivirus scanning and every `OPS_*` control
ship **disabled or placeholder** until the relevant decision is recorded.

---

## 4. Current technical baseline

| Item | Value |
|---|---|
| Framework | **Laravel 12.70.1** (`laravel/framework v12.70.1`) |
| PHP (verified) | **8.2.12** CLI |
| PHP (target) | **8.3** — OD-08; PHP 8.2 security EOL 2026-12-31 |
| Composer audit | **0 advisories** at 12.70.1; allowlist empty |
| Database | SQLite for tests; **MySQL 8 target, suite NOT RUN** |
| Routes | 235 routes / 220 named / 0 duplicate names (B-13/B-14/B-15/B-16) |
| CSP | **Report-only**, nonce-based script policy, `style-src 'unsafe-inline'` residual |
| Auth | Bcrypt rounds 12; session versioning; MFA **disabled** |
| Backups | Encrypted archive + schedule; offsite **disabled**; MySQL path **NOT RUN** |
| Health | `GET /health` (readiness) and `GET /health/live` (liveness); `ops:check` |
| Cache | Public fragment/sitemap/redirect/alias cache with 600–900 s TTLs |

---

## 5. Latest reports

Read these in order for the current evidence trail:

1. [`evidence/B07-REPORT.md`](evidence/B07-REPORT.md) — framework/runtime upgrade and residual `needs_work`.
2. [`evidence/B08-REPORT.md`](evidence/B08-REPORT.md) — indexed slugs and canonical redirects.
3. [`evidence/B09-REPORT.md`](evidence/B09-REPORT.md) — query bounds and caching measurements.
4. [`evidence/B10-B17-MERGE-REPORT.md`](evidence/B10-B17-MERGE-REPORT.md) — auth/MFA, sessions, health checks, operations controls.
5. [`evidence/B11-REPORT.md`](evidence/B11-REPORT.md) — MySQL search/data-integrity work.
6. [`evidence/B12-MERGE-REPORT.md`](evidence/B12-MERGE-REPORT.md) — upload/PDF/asset/error-page hardening.
7. [`evidence/B13-B14-MERGE-REPORT.md`](evidence/B13-B14-MERGE-REPORT.md) — SEO/locale and UX/privacy merge.
8. [`deployment/production-runbook.md`](deployment/production-runbook.md) — deployment, B-17 controls, go-live checklist.
9. [`operations/incident-response.md`](operations/incident-response.md) — incident handling.
10. [`operations/dependency-review.md`](operations/dependency-review.md) — dependency cadence.
11. [`operations/logging-retention-siem.md`](operations/logging-retention-siem.md) — logs, retention and SIEM.
12. [`seo/report.md`](seo/report.md) and [`performance/report.md`](performance/report.md) — corrected SEO/performance notes.
13. [`deployment/backup-restore.md`](deployment/backup-restore.md) — B-06 backup/restore runbook.

B-18 verification output (full suite, link/markdown/stale/secret checks, tree diff,
`security.txt` HTTP) is in [`evidence/b18/`](evidence/b18/); the card report is
[`../B18-REPORT.md`](../B18-REPORT.md).

Card reports for B-01..B-06 are in the repository root/`docs/evidence/` as linked
in §1. Planning-level reports live outside this repository under
`Company59-AI-OS/planning/` and are not required to build or run the app.

---

## 6. Documentation map

| Topic | Document |
|---|---|
| Architecture (current + target) | [`architecture/SYSTEM_ARCHITECTURE_2026.md`](architecture/SYSTEM_ARCHITECTURE_2026.md), [`architecture/backend.md`](architecture/backend.md) |
| Security policy and reporting | [`../SECURITY.md`](../SECURITY.md), `../company59-cms/public/.well-known/security.txt` |
| CSP | [`security/csp-policy.md`](security/csp-policy.md) |
| Upload scanning | [`security/upload-scanning.md`](security/upload-scanning.md) |
| Deployment / operations | [`deployment/production-runbook.md`](deployment/production-runbook.md), [`operations/production-checklist.md`](operations/production-checklist.md) |
| Backup and restore | [`deployment/backup-restore.md`](deployment/backup-restore.md) |
| Database least privilege | [`deployment/database-least-privilege.md`](deployment/database-least-privilege.md) |
| SEO / locale / canonical | [`seo/report.md`](seo/report.md), [`seo/locale-and-canonical-policy.md`](seo/locale-and-canonical-policy.md) |
| Performance | [`performance/report.md`](performance/report.md) |
| Historical audits | `audit/` (each historical document carries its own date and is not a current status source) |

---

## 7. Change log

| Date | Change |
|---|---|
| 2026-10-27 | B-18 created this index; corrected stale launch-readiness and percentage claims in handover, SEO and performance docs; added incident, dependency-review, SIEM/log-retention and locale/canonical policies; added `security.txt`; aligned architecture/test metrics with Laravel 12.70.1 and the 542/4,107 suite. No application behavior changed. |
| 2026-11-13 | Tagged `release-candidate-2026-11-13` at `aa861e4` (code commit `b5afb31`); widened CI and secret-scan triggers to `release/**` and `fix/**`; README records 592 tests; this page now reflects `main`, docs-only after `b5afb31`. No application behavior changed. |

---

## 8. TODO(2026-11-18) — refresh queue after the cutover rehearsal

**Status: pending tester confirmation. Do not edit the counts on this page until
the tester returns the exact-commit result.** The page still records the frozen
2026-11-13 baseline (`b5afb31`, 592 tests). There is no approved expected count:
paste only numbers captured in `docs/evidence/cutover-2026-11-18/` from the same
commit, and keep local SQLite (PHP 8.2), CI SQLite (PHP 8.3) and CI MySQL 8 as
three separate results with their run ids. Never copy a total from one
environment into another. Production remains **NO-GO** regardless of test counts
until OD-13/OD-14/OD-15, OD-12, CSP enforcement, `SHOW INDEX` evidence and
`deploy:verify --full --strict` pass.

Update these exact locations after confirmation:

1. **Line 3** — `**As of:** 2026-11-13` → `**As of:** 2026-11-18`.
2. **Line 4** — replace the `b5afb31` baseline sentence with the exact tested
   commit (`RELEASE_SHA`, not `41a5f9a` if the CSP/manifest commit landed later)
   and keep the tag-history sentence unchanged.
3. **Line 7** — `**592 tests / 4,500 assertions**` → the local SQLite
   `tests/assertions` pair, with the PHP version and commit recorded.
4. **Line 8** — `(**592/4,495** SQLite; **591 passed + 1 skip / 4,488** MySQL 8)`
   → the CI SQLite and MySQL 8 pairs and their workflow run ids (keep the
   passed/skipped split).
5. **Line 48** — the `Full PHPUnit suite (SQLite)` row's `PASS — 592 tests /
   4,500 assertions locally; 592 / 4,495 on CI` → the confirmed pairs and the
   exact GitHub Actions run id.
6. **Line 50** — the `MySQL 8 suite` row's `591 passed, 1 skipped, 0 failed /
   4,488 assertions` → the confirmed MySQL 8 result and run id.

Leave every other baseline claim untouched: this is a test-count refresh, not a
new release authorization.
