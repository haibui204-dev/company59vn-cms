# B01-REPORT.md — Evidence, CI and audit gate (B0 + B-01)

**Card:** B0 baseline + B-01 evidence/CI/audit gate
**Date:** 2026-10-27 (Asia/Ho_Chi_Minh)
**Status:** **complete** (slice scope), with environment-bound checks **NOT RUN** and one pre-existing CI defect recorded
**Applied to owner checkout:** 2026-10-27 after isolated verification. Backup: `C:\Users\roman\AppData\Local\Temp\opencode\c59-b01-apply-backup-20261027`
**Isolated copy:** `C:\Users\roman\AppData\Local\Temp\opencode\c59-b01-20261027-100735`
**Pinned commit:** `a52f3e31d3fce628597e3f96e701a364785a9de4` (read from `.git/refs/heads/main`; no `git` binary on host)
**Evidence pack:** `docs/evidence/BASELINE-B.md` + `docs/evidence/raw/`

B-02 through B-18 were **not** started. No application code, route, view,
controller, migration, seeder, config value, Composer package or database schema
was changed.

---

## 1. Files changed

| # | Path | Type | Purpose |
|---|---|---|---|
| 1 | `.github/workflows/ci.yml` | modified | Adds `audit`, `php-lint`, `test-mysql`, `static-analysis-advisory`; existing `test` job unchanged |
| 2 | `security/audit-gate.php` | new | Dependency-free policy engine (dedupe, severity tiers, expiry, linked card, fail-closed) |
| 3 | `security/audit-allowlist.json` | new | Two expiring low/medium entries (both linked to B-07); critical/high cannot be added |
| 4 | `security/README.md` | new | Policy, schema, usage and out-of-scope statement |
| 5 | `docs/evidence/BASELINE-B.md` | new | Baseline evidence, static confirmations, NV closure, PASS/FAIL/NOT RUN |
| 6 | `docs/evidence/raw/` (15 files) | new | Raw command outputs (list in §2.2) |
| 7 | `B01-REPORT.md` | new | This report |

### 1.1 Diff summary

- `.github/workflows/ci.yml`: **77 → 249 lines**. Four jobs added; the existing
  `test` job body and all existing triggers/permissions are byte-for-byte
  preserved. No `pull_request_target`, no secrets, `permissions: contents: read`
  retained.
- `security/`: new directory, 3 files, no Composer dependencies.
- `docs/evidence/`: new directory at the repo root (the plan's path), 1 report +
  15 raw outputs.
- No changes under `company59-cms/app`, `routes`, `resources`, `config`,
  `database`, `tests`, `composer.json`, `composer.lock` or `phpunit.xml`.
- `composer.json` `config.audit.block` remains **`false`** — B-07 owns the flip.

### 1.2 Isolation-only artefacts (not part of the change set)

| Path | Why |
|---|---|
| `company59-cms/.env.production` | Synthetic, non-secret placeholders; gitignored; reproduces the `APP_KEY` FAIL. Values not reproduced anywhere. |
| `build/` | Gate fixtures generated during verification (`audit-low-medium-only.json`). |
| `company59-cms/database/testing.sqlite`, `.phpunit.result.cache` | Runtime test artefacts, gitignored. |
| `company59-cms/storage/logs`, `storage/framework/*`, `bootstrap/cache` | Runtime directories recreated by Laravel/`deploy:verify`. |

---

## 2. Commands and raw results

### 2.1 Result register

| # | Command | Result |
|---|---|---|
| 1 | `php -v` | **PASS** — PHP 8.2.12 (ZTS) |
| 2 | `php composer.phar --version` | **PASS** — Composer 2.10.2 |
| 3 | `php artisan --version` | **PASS** — Laravel 10.50.2 |
| 4 | `php artisan test --compact` | **PASS** — 267 tests, 1,136 assertions, 0 failures (23.13 s final run) |
| 5 | `php composer.phar audit --format=json` | **FAIL (expected)** — 5 records / 4 GHSA groups; 1 critical; exit 1 |
| 6 | `php composer.phar audit --locked --format=json` | **PASS (parity)** — identical 5 advisory IDs (CI path) |
| 7 | `php artisan deploy:verify --env=production` | **FAIL (expected)** — 12 PASS / 1 FAIL (`APP_KEY`), exit 1 |
| 8 | Static confirmation of 4 XSS sink classes | **PASS** — all confirmed at `a52f3e3` |
| 9 | Static confirmation of PII/authorization gaps | **PASS** — all four gaps confirmed |
| 10 | `php security/audit-gate.php --self-test` | **PASS** — 13/13 fixtures |
| 11 | `php security/audit-gate.php docs/evidence/raw/composer-audit-locked.json` | **FAIL (expected)** — 3 blocking (critical/high/unknown), 2 allowlisted, exit 1 |
| 12 | Gate against low+medium-only fixture | **PASS** — 2 records, 2 allowlisted, exit 0 |
| 13 | `php -l security/audit-gate.php` | **PASS** — no syntax errors |
| 14 | Workflow YAML parse (PyYAML 6.0.3) | **PASS** — 5 jobs parsed |
| 15 | Full suite **without** `.env.production` | **FAIL** — 1 failed / 266 passed / 1,132 assertions (pre-existing, §4) |
| 16 | MySQL 8 suite | **NOT RUN** — no MySQL server on host (port 3306 closed); job defined and must run in CI |
| 17 | GitHub Actions execution | **NOT RUN** — no runner/dispatch from this host |
| 18 | HTTP smoke / mail send / DB row counts | **NOT RUN** — out of bounded B0 list, no production access, no mail send |
| 19 | `.env` values in generated artefacts | **PASS** — 0 matches (§5) |
| 20 | `git rev-parse HEAD^{tree}`, `git status --short` | **NOT RUN** — `git` binary absent |

### 2.2 Raw evidence files

`docs/evidence/raw/`:

`artisan-test-baseline.txt`, `artisan-test-without-production-env.txt`,
`composer-audit-baseline.json`, `composer-audit-locked.json`,
`deploy-verify-baseline.txt`, `config-probe.txt`, `php-version.txt`,
`composer-version.txt`, `laravel-version.txt`, `php-lint.txt`,
`audit-gate-selftest.txt`, `audit-gate-real-output.txt`,
`audit-gate-low-medium-only.txt`, `ci-yml.diff`, `change-manifest.sha256`.

### 2.3 Audit counts — exact

```
records    : 5
advisories : 5 unique (deduplicated by advisory ID)
titles     : 5 distinct title strings
groups     : 4 distinct vulnerability groups (GHSA, title fallback)
```

| Advisory ID | Severity | Gate decision |
|---|---|---|
| `PKSA-b41t-wbzk-9q51` | critical (CVE-2026-114509) | **BLOCK** — never allowlistable |
| `PKSA-3r5d-mb8f-1qw9` | high | **BLOCK** — never allowlistable |
| `PKSA-mdq4-51ck-6kdq` | unknown (`null` in composer JSON) | **BLOCK** — fail-closed, and the same GHSA as the high record |
| `PKSA-m5cs-t1y6-qpcs` | medium | ALLOW to 2026-12-31, card B-07 |
| `PKSA-d5tc-s1qs-h781` | low | ALLOW to 2026-12-31, card B-07 |

The plan's "5 records / 4 distinct titles" is confirmed as **5 records → 4 GHSA
groups**. The fifth title string is the FriendsOfPHP duplicate of the CRLF
advisory. The gate prints `titles` and `groups` separately so no reviewer has to
guess which count is meant.

---

## 3. What the gate enforces

- **critical / high** → immediate failure; the allowlist loader refuses to accept
  an entry for them (configuration error, exit 2).
- **unknown / missing severity** → failure. Composer omits severity for some
  advisory sources; an ungraded advisory is not "low".
- **low / medium** → pass only with a matching advisory ID, package, severity,
  non-empty reason, `linkedCard` matching `B-xx`, and an `expiresOn` that is not
  in the past.
- **Dedupe by advisory ID** before policy evaluation; duplicates counted, not
  silently merged.
- **Fail closed** on missing/empty/malformed audit JSON (exit 2), so a network
  failure cannot produce a green job.
- Unused allowlist entries warn; expired or stale entries fail.

B-01 does **not** set `composer.json` `config.audit.block=true`. The CI job is the
blocking control until B-07 lands; B-07 then removes both entries and flips the
Composer flag.

---

## 4. CI changes and the pre-existing red job

### 4.1 Added jobs

| Job | Trigger | Blocking | What it does |
|---|---|---|---|
| `audit` | push/PR | **yes** | `composer audit --locked --format=json` → `php security/audit-gate.php`; uploads the JSON |
| `php-lint` | push/PR | **yes** | `php -l` on PHP files changed in the PR/commit (`git ls-files` fallback when no parent) |
| `test` | push/PR | yes | unchanged baseline SQLite job |
| `test-mysql` | push/PR | **yes** | MySQL 8.0 service container, `migrate:fresh`, full suite with `DB_CONNECTION=mysql`, `DB_PREFIX=oc_` |
| `static-analysis-advisory` | push/PR | no (`continue-on-error`) | documented PHPStan/Larastan placeholder; **nothing installed** |

The MySQL job uses only an ephemeral service-container password (`root`/`root`
inside the runner); it needs **no repository secret** and no repo-admin change to
run. Making any job a *required* status check is a branch-protection action for a
repo admin — recommended, but not needed for the jobs to execute and block their
own workflow run.

### 4.2 Pre-existing defect (recorded, not fixed by B-01)

`Tests\Feature\ConfigCacheSmokeTest::test_production_env_template_disables_debug_and_legacy_migration`
reads `base_path('.env.production')`. That file is gitignored, absent from
`.git/index`, and never created by the baseline workflow. The existing `test` job
is therefore **red at `a52f3e3` before B-01**; the isolated copy reproduces it
(1 failed / 266 passed / 1,132 assertions) when the file is removed.

B-01 deliberately does **not** edit the test or fabricate a committed production
env: production env provisioning is B-02/OD-09, and test hermeticity should be a
conscious decision. Recommended follow-up: add a non-secret production template
(or make the test skip with an explicit message) under B-02.

---

## 5. Secrets hygiene

- No `.env` or `.env.production` value, credential or PII appears in the
  workflow, gate, allowlist, report, evidence or raw outputs.
- Verification method: every local `.env` value of length ≥ 8 was searched
  in-memory across all generated artefacts (`docs/evidence/**`, `security/**`,
  `.github/workflows/ci.yml`, `build/**`, `B01-REPORT.md`). **Result: 0 matches**
  after restricting the scan to generated/changed files. One earlier hit was the
  non-secret `APP_NAME` display string inside the pre-existing
  `.github/CODEOWNERS`, which is neither generated nor modified by this slice.
- Values were never printed; only variable names appear in documentation.
- No production access, database connection, mail send or deployment occurred.

---

## 6. Remaining work and owner decisions

| Item | Owner | Detail |
|---|---|---|
| **OD-08** | Owner / `c59-lead` | Approve the target Laravel major and the two allowlist entries (`PKSA-d5tc-…` low, `PKSA-m5cs-…` medium) expiring **2026-12-31**. Without approval the entries are proposed, not accepted risk. |
| **OD-17** | Owner | Governance docs (`AGENTS.md`, `docs/agents/`) were copied from the working tree; no commit was made. Owner must decide commit/stash/exclude before any branch is pushed. |
| **OD-19** | Owner | Internet exposure not determined. If the CMS is public, the critical TokenGuard advisory is an emergency and B-07 moves to the first wave. |
| Test hermeticity / red `test` job | `c59-lead` → B-02 or a dedicated card | `.env.production` is untracked but required by a test. Decide template vs skip. |
| B-07 | Future card | Remove both allowlist entries, `composer audit` clean, flip `audit.block=true`, run `test-mysql` green. |
| MySQL job execution | CI | Must run on GitHub; **NOT RUN** locally (no server). |
| Branch protection | Repo admin (optional) | Mark `audit`, `php-lint`, `test-mysql` as required checks. No secrets change needed. |

No blocking owner decision was required to *complete* this slice; the items above
gate later cards, not the evidence pack.

---

## 7. Rollback

No application behaviour changed. Rollback is file-level:

1. Revert `.github/workflows/ci.yml` to the baseline (77-line) version.
2. Delete `security/`, `docs/evidence/` and `B01-REPORT.md`.
3. Delete `build/` (generated).
4. No `composer.json`/`composer.lock` change, no migration, no schema, no data.

If applied to the real repository as one commit, `git revert <sha>` restores the
previous CI. The allowlist is inert without the gate/job.

---

## 8. Next card

Per plan §3.3 and §5, **B-01 is not a gate for B-02/B-03**. Recommended next:

1. **B-02** — P0-3 production configuration (APP_KEY, mail, queue, logging,
   session encryption, proxies, `deploy:verify --full`), which also resolves the
   red `test` job via a proper production-env decision.
2. **B-03** — P0-2 seeder gating and production data check.
3. Then **B-04 / B-05 / B-06**, and **B-07** last unless OD-19 says the CMS is
   already internet-reachable.

---

**Verification statement:** every PASS/FAIL above corresponds to a command that
was actually executed in the isolated copy and whose raw output is stored under
`docs/evidence/raw/`. Checks that could not run are marked **NOT RUN** with the
reason; none is reported as passing by inference.
