# Company 59 CMS — Staging Deployment and Production Cutover Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Prove the existing `41a5f9a` tree on staging as the **baseline**, then build one immutable release commit containing the approved content manifest, the CSP/static-style migration and the documentation fixes. Deploy that exact `RELEASE_SHA` to staging, collect every gate, and only then deploy the **same SHA** to production after OD-12/OD-13/OD-14/OD-15 approval, a verified encrypted backup, and secret rotation.

**Architecture:** Release-directory deploy from a verified B-06 encrypted backup. `current` is always the **repository root** symlink; the Laravel app is always `current/company59-cms`. All composer/artisan/storage/env/queue/Nginx paths append `company59-cms`. Database changes are additive `php artisan migrate --force`; `migrate:fresh` is forbidden. Production stays in maintenance mode and the queue/cron are stopped from the freeze through the final gate; the only traffic-restore action is `php artisan up` after every gate passes. CSP moves report-only → deliberate transitional policy → report-only without `'unsafe-inline'` → enforcing on the **same deployed SHA**. Rollback is a release-symlink swap, an env/config restore, and only then a DB rollback from the verified backup.

**Tech Stack:** Laravel 12.71, PHP 8.3-fpm (8.2 local verification), MySQL 8.0 with `oc_` prefix, Nginx, ClamAV, database queue (`QUEUE_CONNECTION=database`), GitHub Actions.

**Spec:** [`docs/operations/production-checklist.md`](../../operations/production-checklist.md) (v1.1.0), [`docs/security/csp-policy.md`](../../security/csp-policy.md), [`docs/deployment/production-runbook.md`](../../deployment/production-runbook.md), [`company59-cms/.env.production.example`](../../../company59-cms/.env.production.example).

## Global Constraints

- **Two SHAs, never one.** `STAGING_BASELINE_LABEL=41a5f9a` is a short label for the current `main` commit and is only a staging baseline; every comparison resolves it first with `BASELINE_SHA=$(git rev-parse 41a5f9a^{commit})` and compares the full 40-character SHA. `RELEASE_SHA` is the commit created by Tasks 1–5 after the env/docs/CSP/manifest changes, tagged `release-2026-11-18`. `41a5f9a` can never be the production release SHA because it does not contain those commits.
- **Path contract.** A release directory is a clone of the repository root. The app lives in `company59-cms/`. Therefore `current` points at a release **root**, and every app command is `.../current/company59-cms/artisan`, every Nginx root is `.../current/company59-cms/public`, and shared env/storage are under `shared/company59-cms/`. Never run composer/artisan at the release root and never link `.env` or `storage` there.
- **No production application/database write before Task 6 Step 2.** OD-12/OD-13/OD-14/OD-15 must be approved, the operator must be authenticated/authorized, production must be frozen, and the encrypted backup must pass `cms:restore-drill` before any credential, database or content mutation. Copying evidence files, creating the evidence directory and installing the root-owned `company59-env` helper plus its sudoers drop-in in Step 1 are the only allowed writes before the freeze; those are host provisioning and touch no application data. The one documented audit exception is the freeze/backup window itself: `app:backup` and `cms:restore-drill` append `backup_created`/`restore_drill_completed` rows through `AuditLogService` (`BackupApplicationCommand.php:59`, `RestoreDrillCommand.php:55`). Those rows are written after the archive is sealed, touch no content, credential or session table, and are not part of the restored state; they are the only application-table writes allowed while maintenance is on.
- **Never** run `migrate:fresh`, `migrate:refresh`, `db:wipe` or `DatabaseSeeder` against staging or production. The only production seed path is `php artisan db:seed --class=ProductionSeeder --force`.
- No production database writes from a workstation. Server commands run as the `deploy` user over SSH; MySQL commands use a root-only defaults file, never a password on the command line or in process arguments.
- No real credentials in the repository, shell history, tickets or chat. Secrets live in `/etc/company59/secrets/*` (mode `600`, root-owned) and reach the app through `.env` copies only.
- **CSP transitional policy.** Once `style-src` contains a nonce, CSP Level 2+ browsers ignore `'unsafe-inline'` in that directive. Therefore `CSP_STYLE_UNSAFE_INLINE=true` is **not** a fallback while the nonce is present. The deliberate sequence is: (A) report-only + nonce (collect violations; no breakage because report-only), (B) report-only + no `'unsafe-inline'`, (C) enforcing header. Rollback from enforcement is `CSP_REPORT_ONLY=true`, not flipping `CSP_STYLE_UNSAFE_INLINE` alone.
- Every gate output is written under `docs/evidence/cutover-2026-11-18/`. A checked box without an output file is not evidence. Evidence must not contain PII, passwords, tokens, `APP_KEY`, mail credentials or raw database rows.
- Test numbers come only from captured output. Keep **local SQLite (PHP 8.2)**, **CI SQLite (PHP 8.3)** and **CI MySQL 8** separate, each tied to the exact commit and workflow run id. No pre-filled total.
- Target hostnames: `staging.company59.vn` and `company59.vn` (`www.company59.vn` redirects). Target roots: `/var/www/company59-staging`, `/var/www/company59`.
- Commands are bash for the Linux hosts. PowerShell equivalents are given only for the repository-only tasks (1–3).

## Release inputs and path contract

| Input | Value |
|---|---|
| Staging baseline label / SHA | `41a5f9a` / `BASELINE_SHA=$(git rev-parse 41a5f9a^{commit})` (baseline only; never production) |
| Release tag | `release-2026-11-18` (annotated, immutable) |
| Release SHA | `RELEASE_SHA=$(git rev-parse release-2026-11-18^{commit})` |
| App subdirectory | `company59-cms` |
| Staging root / current | `/var/www/company59-staging` / `/var/www/company59-staging/current` |
| Staging release root | `/var/www/company59-staging/releases/$RELEASE_SHA` |
| Staging app dir | `/var/www/company59-staging/current/company59-cms` |
| Staging shared env | `/var/www/company59-staging/shared/company59-cms/.env` |
| Staging shared storage | `/var/www/company59-staging/shared/company59-cms/storage` |
| Production root / current | `/var/www/company59` / `/var/www/company59/current` |
| Production release root | `/var/www/company59/releases/$RELEASE_SHA` |
| Production app dir | `/var/www/company59/current/company59-cms` |
| Production shared env | `/var/www/company59/shared/company59-cms/.env` |
| Production shared storage | `/var/www/company59/shared/company59-cms/storage` |
| Secret-manager drop | `/etc/company59/secrets/staging.env`, `/etc/company59/secrets/production.env` |
| MySQL defaults file | `/etc/company59/secrets/mysql-staging.cnf`, `/etc/company59/secrets/mysql-production.cnf` |
| Evidence root | `/var/www/company59-staging/shared/evidence/2026-11-18/`, `/var/www/company59/shared/evidence/2026-11-18-production/`, and `docs/evidence/cutover-2026-11-18/` |
| Queue worker | `company59-staging-queue.service`, `company59-queue.service` |

Every host task starts by asserting the contract:

```bash
ROOT=/var/www/company59-staging          # or /var/www/company59
APP=$ROOT/current/company59-cms
test -f "$APP/artisan"
test -f "$APP/composer.json"
test -L "$APP/.env"
test -L "$APP/storage"
test -d "$APP/public"
test -f "$ROOT/current/.git/HEAD" || test -f "$ROOT/current/.git"
readlink -f "$APP/.env" | grep -q "/shared/company59-cms/.env$"
readlink -f "$APP/storage" | grep -q "/shared/company59-cms/storage$"
```

A failed assertion stops the task. Do not "fix" it by running artisan at the root.

## Release manifest

Create `docs/evidence/cutover-2026-11-18/release/release-manifest.txt` after the tag and copy it to both hosts. It is the single identity record for the candidate:

```text
release_tag=release-2026-11-18
release_sha=<git rev-parse release-2026-11-18^{commit}>
baseline_sha=<git rev-parse 41a5f9a^{commit}, full 40 hex>
composer_lock_sha256=<sha256sum company59-cms/composer.lock>
od14_manifest_sha256=<sha256sum company59-cms/database/seeders/demo-content-manifest.php>
od14_status=<approved|pending>
csp_report_only=<true|false at release time>
csp_style_unsafe_inline=<true|false at release time>
artisan_version=<php artisan --version output>
```

`od14_status=pending` means production is NO-GO. A release that changes `demo-content-manifest.php` must commit the owner-approved manifest **before** tagging; otherwise the manifest hash in production differs from the one staging tested.

---

### Task 1: Production env-template parity and MFA reconciliation

**Status:** the template parity block is applied in this working tree for review. The checklist MFA line is corrected in this working tree too.

**Files:**
- Modify: `company59-cms/.env.production.example:46-65`
- Modify: `docs/operations/production-checklist.md:52-60` (`MFA_ENABLED=false` → `MFA_ENABLED=true` and the OD-12 note)
- Reference: `company59-cms/.env.example:44-72`, `company59-cms/config/mfa.php`

**Interfaces:**
- Consumes: key names and non-secret defaults from `.env.example`; the existing template value `MFA_ENABLED=true`.
- Produces: nine documented template keys and one reconciled MFA policy: the template, checklist and runtime gate all say `MFA_ENABLED=true`, gated on OD-12 evidence.

- [ ] **Step 1: Add the commented parity blocks after the mail block**

Insert exactly this text after `MAIL_FROM_NAME="${APP_NAME}"` and before the trusted-proxy comment:

```ini
# Admin panel path and throttles. Names mirror .env.example; the panel ships at
# /cpanellogin (routes/admin.php), so these are recorded for parity and future
# wiring. Non-secret defaults:
# ADMIN_PREFIX=cpanellogin
# RATE_LIMIT_LOGIN=5
# RATE_LIMIT_CONTACT=10

# Public form abuse controls (B-14). Non-secret defaults mirrored from
# .env.example; change only with an owner-approved reason.
# PUBLIC_FORM_MIN_SECONDS=3
# PUBLIC_FORM_CONTACT_DAILY_LIMIT=20
# PUBLIC_FORM_CAREER_DAILY_LIMIT=5
# PUBLIC_FORM_CV_QUOTA_BYTES=5368709120

# Bootstrap panel accounts (B-03). Set these only in the server-side secret
# manager and export them for the single `db:seed --class=ProductionSeeder`
# run; leave the file empty. UserSeeder refuses to create the production
# superadmin without BOOTSTRAP_ADMIN_PASSWORD. Never commit a real value.
# BOOTSTRAP_ADMIN_PASSWORD=
# BOOTSTRAP_EDITOR_PASSWORD=
```

The admin path is still hardcoded in `company59-cms/routes/admin.php:35`; the comment says so on purpose. `RATE_LIMIT_LOGIN` and `RATE_LIMIT_CONTACT` are not yet read by `app/Providers/RouteServiceProvider.php` (the login limiter is a literal 5/minute at line 51), so do not claim they change runtime behaviour.

- [ ] **Step 2: Verify all nine names are present**

Run from `D:\Web 59\company59-cms` in PowerShell:

```powershell
$keys = 'ADMIN_PREFIX','RATE_LIMIT_LOGIN','RATE_LIMIT_CONTACT',
  'PUBLIC_FORM_MIN_SECONDS','PUBLIC_FORM_CONTACT_DAILY_LIMIT',
  'PUBLIC_FORM_CAREER_DAILY_LIMIT','PUBLIC_FORM_CV_QUOTA_BYTES',
  'BOOTSTRAP_ADMIN_PASSWORD','BOOTSTRAP_EDITOR_PASSWORD'
$missing = @()
foreach ($k in $keys) {
  if (-not (Select-String -Path .env.production.example -Pattern "^#? ?$k=" -CaseSensitive)) {
    $missing += $k
  }
}
if ($missing.Count -eq 0) { "ALL 9 KEYS PRESENT" } else { "MISSING: $($missing -join ', ')" }
```

Expected: `ALL 9 KEYS PRESENT`.

Bash equivalent (staging checkout):

```bash
cd company59-cms
for k in ADMIN_PREFIX RATE_LIMIT_LOGIN RATE_LIMIT_CONTACT \
  PUBLIC_FORM_MIN_SECONDS PUBLIC_FORM_CONTACT_DAILY_LIMIT \
  PUBLIC_FORM_CAREER_DAILY_LIMIT PUBLIC_FORM_CV_QUOTA_BYTES \
  BOOTSTRAP_ADMIN_PASSWORD BOOTSTRAP_EDITOR_PASSWORD; do
  grep -qE "^#? ?${k}=" .env.production.example || { echo "MISSING ${k}"; exit 1; }
done
echo "ALL 9 KEYS PRESENT"
```

Expected: `ALL 9 KEYS PRESENT` and exit `0`.

- [ ] **Step 3: Prove the template contains no non-empty secret, commented or not**

This check must not print the matched line: a future mistake would otherwise copy the secret into the terminal and the evidence log. It covers every secret-bearing key in the template.

```bash
cd company59-cms
failed=0
for key in APP_KEY DB_PASSWORD MAIL_PASSWORD MAIL_USERNAME \
  BOOTSTRAP_ADMIN_PASSWORD BOOTSTRAP_EDITOR_PASSWORD \
  TURNSTILE_SECRET_KEY HCAPTCHA_SECRET_KEY \
  OPS_ALERT_WEBHOOK_URL BACKUP_ALERT_WEBHOOK_URL; do
  value=$(grep -E "^[[:space:]]*#?[[:space:]]*${key}=" .env.production.example \
    | tail -1 | cut -d= -f2- | tr -d "[:space:]\"'")
  if [ -n "$value" ]; then
    echo "FAIL: ${key} has a non-empty value (commented or active)"
    failed=1
  fi
done
if [ "$failed" -eq 0 ]; then
  echo "OK: all template secret values are empty"
else
  echo "FAIL: fix the template; do not echo the value"
  exit 1
fi
```

Expected: `OK: all template secret values are empty`, exit `0`. The value is trimmed of whitespace and surrounding single/double quotes before the emptiness test, so `KEY=` , `KEY=   ` and `KEY=""` all count as empty; any real character fails without being printed. Both bootstrap keys are included. A commented example such as `# CSP_REPORT_URI=https://example.invalid/csp-report` is not a secret and is not in the list.

- [ ] **Step 4: Reconcile MFA across template, checklist and gate**

The template already has `MFA_ENABLED=true`. Change the checklist block so it agrees, and keep the OD-12 note next to it:

```ini
CSP_REPORT_ONLY=true
MFA_ENABLED=true
OPS_ALERTS_ENABLED=false
OPS_LOG_SHIPPING_ENABLED=false
```

Then prove there is no contradictory value left:

```bash
cd company59-cms
grep -n '^MFA_ENABLED=' .env.production.example
grep -n 'MFA_ENABLED=' ../docs/operations/production-checklist.md
if grep -q 'MFA_ENABLED=false' ../docs/operations/production-checklist.md; then
  echo "FAIL: checklist still disables MFA"; exit 1
fi
echo "MFA POLICY RECONCILED"
```

Expected: template `MFA_ENABLED=true`, checklist `MFA_ENABLED=true`, `MFA POLICY RECONCILED`. Turning MFA off later is not a rollback step; it needs explicit owner approval (OD-12) and a re-enable date.

- [ ] **Step 5: Confirm the template is a key-list template, not a config source**

```bash
cd company59-cms
php artisan about --only=environment
```

Expected locally: `Environment ... local`, `Debug Mode ... ENABLED`, `URL ... 127.0.0.1:8000`, proving `.env.production.example` is not auto-loaded. Do not copy it over `.env`.

- [ ] **Step 6: Commit**

```bash
git add company59-cms/.env.production.example docs/operations/production-checklist.md
git commit -m "docs(env): mirror admin/rate-limit/form keys and reconcile MFA policy"
```

---

### Task 2: Narrow the gitleaks allowlist and fix the CI sequence

**Status:** the rule-scoped allowlist is applied in this working tree. The exact fixture values and the commit-before-push sequence below correct the earlier plan.

**Files:**
- Modify: `.gitleaks.toml:1-22`
- Reference: `company59-cms/tests/Feature/B14WorkflowAndPrivacyTest.php:300-301`, `:341`, `:351`, `:359`; `company59-cms/tests/Feature/B14UxAccessibilityTest.php:88`; `company59-cms/tests/Feature/ProductionDataCheckTest.php:155`, `:165`; `company59-cms/tests/Feature/SeederEnvironmentGateTest.php:249`, `:276`
- CI: `.github/workflows/secret-scan.yml`

**Interfaces:**
- Consumes: default gitleaks rules via `[extend] useDefault = true`.
- Produces: one rule-scoped allowlist on `generic-api-key` containing only the exact synthetic values used by tests plus four exact placeholder words. No path-wide exclusion exists, and no prefix rule can silently allow a future real key.

- [ ] **Step 1: Write the exact-value allowlist**

The fixture values in the tree are `synthetic-b14-secret`, `synthetic-b14-site-key`, `synthetic-b14-token`, `synthetic-token` and `synthetic-test-password`. Write exactly:

```toml
title = "Company 59 CMS"

[extend]
useDefault = true

# The former directory-wide excludes for company59-cms/tests/ and docs/audit/
# are removed. Only the exact synthetic/placeholder values those trees used are
# allowlisted, and only for the generic-api-key rule. A real credential
# anywhere in those trees is still reported; every other rule still applies.
#
# Keep this list exact. A prefix rule such as ^synthetic-.* would let a future
# real key pass merely because it starts with the word "synthetic".

[[rules]]
id = "generic-api-key"

[rules.allowlist]
description = "Exact synthetic PHPUnit fixture values and explicit placeholder prose only."
regexTarget = "secret"
regexes = [
  '''^(synthetic-b14-secret|synthetic-b14-site-key|synthetic-b14-token|synthetic-token|synthetic-test-password)$''',
  '''^(?i)(redacted|changeme|change-me|placeholder|dummy)$''',
]
```

Do not add `paths = [...]`. A path entry ORs with the regexes in gitleaks and silently recreates the directory-wide exclusion. Do not widen the synthetic regex to a prefix.

- [ ] **Step 2: Parse the TOML before scanning**

```bash
cd "D:/Web 59"
python -c "import tomllib, pathlib; tomllib.loads(pathlib.Path('.gitleaks.toml').read_text()); print('TOML OK')"
```

Expected: `TOML OK`. Parsing is a syntax check only: it does not prove gitleaks honours the rule-scoped allowlist. The behaviour proof is Steps 5–6 with the pinned binary; do not substitute a successful `tomllib` parse for either control. If Python is unavailable, use `ruby -e "require 'toml-rb'; TOML.load_file('.gitleaks.toml')"` after installing the pinned gitleaks, but still run both controls.

- [ ] **Step 3: Commit the config before any scan or push**

The previous plan pushed first and committed later, so CI scanned the old commit without the new config. The config must be in the commit under test.

```bash
cd "D:/Web 59"
git add .gitleaks.toml
git commit -m "chore(security): scope gitleaks allowlist to exact synthetic fixtures"
COMMIT=$(git rev-parse HEAD)
git show "$COMMIT:.gitleaks.toml" | sha256sum
sha256sum .gitleaks.toml
test -z "$(git status --porcelain .gitleaks.toml)"
```

Expected: both hashes are identical and `git status` is empty for the file. Record `COMMIT` in the evidence file.

- [ ] **Step 4: Export and scan the committed tree, not the worktree**

```bash
set -euo pipefail
cd "D:/Web 59"
GITLEAKS_VERSION=8.30.1
COMMIT=$(git rev-parse HEAD)
SCAN="/tmp/company59-scan-$COMMIT"
rm -rf "$SCAN" && mkdir -p "$SCAN"
git archive "$COMMIT" | tar -x -C "$SCAN"
test -f "$SCAN/.gitleaks.toml"
cmp "$SCAN/.gitleaks.toml" .gitleaks.toml
gitleaks version | tee "$SCAN/gitleaks-version.txt"
grep -qxE "v?$GITLEAKS_VERSION" "$SCAN/gitleaks-version.txt" || { echo "FAIL: pin gitleaks $GITLEAKS_VERSION"; exit 1; }
cd "$SCAN"
set -o pipefail
set +e
gitleaks dir . --config "$SCAN/.gitleaks.toml" --redact 2>&1 | tee gitleaks.txt
SCAN_STATUS=${PIPESTATUS[0]}
set -e
echo "gitleaks exit=$SCAN_STATUS" | tee -a gitleaks.txt
test "$SCAN_STATUS" -eq 1
```

Expected: gitleaks `8.30.1` pinned (not "a version that supports…"), `cmp` silent, both streams captured (`2>&1`), and exit `1` recorded because the known findings below are present. Exit `2` is a config/runtime error, not a finding: stop and fix it. Known pre-existing findings outside the two fixture trees are listed for review, not as a pass count:

```text
company59-cms/.env.example
company59-cms/.env.production.example
docs/evidence/b02/host-probe-headers.txt
docs/evidence/b12-merge/merge-manifest.txt
docs/evidence/mariadb-compat/migrate-fresh-seed.txt (2)
docs/evidence/security-smoke/local.txt (2)
docs/operations/production-checklist.md
```

Do not hardcode `leaks found: 9`: the exact-value allowlist may change the count. The gate is (a) zero findings under `company59-cms/tests/` and `docs/audit/`, (b) no new finding compared with the pre-change scan, and (c) a green `secret-scan` workflow for the exact commit.

- [ ] **Step 5: Negative control — a real-looking, non-allowlisted key must still fail**

```bash
cd "$SCAN"
# Real-looking 40-character API key: not in the exact-value allowlist.
PROBE="ak_live_$(openssl rand -hex 16)"
printf '<?php $probe = ["api_key" => "%s"];\n' "$PROBE" \
  > company59-cms/tests/ProbeSecrets.php
set +e
gitleaks dir . --config "$SCAN/.gitleaks.toml" --redact 2>&1 | tee probe-negative.txt
NEG=${PIPESTATUS[0]}
set -e
echo "negative control exit=$NEG" | tee -a probe-negative.txt
test "$NEG" -eq 1
grep -q 'generic-api-key' probe-negative.txt
grep -q 'ProbeSecrets.php' probe-negative.txt
echo "NEGATIVE CONTROL PASS"
rm company59-cms/tests/ProbeSecrets.php
```

Expected: `NEGATIVE CONTROL PASS`; both `generic-api-key` and the file appear in the captured output. The value is not in the allowlist and does not start with `synthetic-`, so the exact list cannot be bypassed; because the probe targets `generic-api-key`, it also proves the rule-scoped allowlist did not disable the rule itself.

- [ ] **Step 6: Positive control — an exact fixture value is suppressed**

```bash
cd "$SCAN"
printf '<?php $probe = ["secret_key" => "synthetic-b14-secret"];\n' \
  > company59-cms/tests/ProbeSynthetic.php
set +e
gitleaks dir . --config "$SCAN/.gitleaks.toml" --redact 2>&1 | tee probe-positive.txt
POS=${PIPESTATUS[0]}
set -e
echo "positive control exit=$POS" | tee -a probe-positive.txt
if grep -q 'ProbeSynthetic.php' probe-positive.txt; then
  echo "FAIL: exact fixture was reported"; exit 1
fi
echo "POSITIVE CONTROL PASS"
rm company59-cms/tests/ProbeSynthetic.php
```

Expected: `POSITIVE CONTROL PASS`; the exact fixture value is suppressed while the generic `ak_live_…` probe in Step 5 is reported. Exit `1` is still expected because the known pre-existing findings remain; the control is the absence of this file, not a zero exit.

- [ ] **Step 7: Push to a supported branch, then verify the exact-SHA workflow**

```bash
cd "D:/Web 59"
COMMIT=$(git rev-parse HEAD)
BRANCH=release/2026-11-18
test "$(git rev-parse --abbrev-ref HEAD)" = "$BRANCH" || { echo "FAIL: not on $BRANCH"; exit 1; }
git push origin "HEAD:refs/heads/$BRANCH"
RUN_ID=$(gh run list --workflow=secret-scan.yml --branch "$BRANCH" --limit 30 \
  --json databaseId,headSha \
  --jq ".[] | select(.headSha==\"$COMMIT\") | .databaseId" | head -1)
if [ -z "$RUN_ID" ]; then
  gh workflow run secret-scan.yml --ref "$BRANCH"
  sleep 10
  RUN_ID=$(gh run list --workflow=secret-scan.yml --branch "$BRANCH" --limit 30 \
    --json databaseId,headSha \
    --jq ".[] | select(.headSha==\"$COMMIT\") | .databaseId" | head -1)
fi
test -n "$RUN_ID" || { echo "FAIL: no secret-scan run for $COMMIT on $BRANCH"; exit 1; }
gh run watch "$RUN_ID" --exit-status
gh run view "$RUN_ID" --json headSha,conclusion,url | tee "docs/evidence/cutover-2026-11-18/secret-scan-$COMMIT.json"
```

Expected: `headSha` equals `COMMIT` on a branch the workflow actually triggers for (`main`, `master`, `release/**`, `fix/**`), and `conclusion` is `success`. A detached-HEAD `git push origin HEAD` can update no branch and therefore start no run; push the explicit branch ref. If no run appears, dispatch `workflow_dispatch` and re-verify the exact SHA rather than reusing an older run. A red run means a newly added line matches a real rule; fix the line, add a new commit, and repeat from Step 3. Do not widen the allowlist and do not reuse a run from an older SHA. The local full-tree scan is a control; the exact-SHA CI run is the gate.

---

### Task 3: Prepare the CURRENT-STATUS refresh (no invented counts)

**Status:** the TODO block is applied in this working tree; it must not contain a pre-filled expected count.

**Files:**
- Modify: `docs/CURRENT-STATUS.md` §8 (refresh queue)
- Reference lines to replace later: `docs/CURRENT-STATUS.md:3`, `:4`, `:7`, `:8`, `:48`, `:50`

**Interfaces:**
- Consumes: captured `php artisan test --compact` output and CI run ids for the exact commit under test.
- Produces: a grep-able `TODO(2026-11-18)` marker and a six-location replacement list. The page remains the 2026-11-13 baseline until the tester returns exact-commit evidence.

- [ ] **Step 1: Keep the TODO free of pre-filled counts**

The §8 block must say that there is no approved expected count, and must require three separate results: local SQLite (PHP 8.2), CI SQLite (PHP 8.3) and CI MySQL 8, each with commit and run id. Do not copy a total from one environment to another.

- [ ] **Step 2: Verify the marker and line map**

```bash
grep -n 'TODO(2026-11-18)' docs/CURRENT-STATUS.md
grep -n '^\*\*As of:\*\*\|^> \*\*Bottom line\|Full PHPUnit suite (SQLite)\|MySQL 8 suite' docs/CURRENT-STATUS.md
```

Expected:

```text
**As of:** 2026-11-13 (Asia/Ho_Chi_Minh)
**Bottom line.** ...
Full PHPUnit suite (SQLite) | ...
MySQL 8 suite | ...
```

If the line numbers moved because another doc commit landed, update the six references in the TODO block to the actual `grep -n` output. The TODO must point at real lines.

- [ ] **Step 3: Capture the full local suite output and exit code**

Do not pipe through `tail`: it hides the failure and destroys the evidence. Capture the full output and the exit status separately.

```bash
cd company59-cms
SHA=$(git rev-parse HEAD)
mkdir -p ../docs/evidence/cutover-2026-11-18/tests
set -o pipefail
php artisan test --compact 2>&1 | tee "../docs/evidence/cutover-2026-11-18/tests/sqlite-local-php82-$SHA.txt"
STATUS=${PIPESTATUS[0]}
echo "exit=$STATUS" | tee -a "../docs/evidence/cutover-2026-11-18/tests/sqlite-local-php82-$SHA.txt"
test "$STATUS" -eq 0
```

Expected: `exit=0` in the evidence file, and a summary line written by PHPUnit. Record the exact `Tests:` and `Assertions:` values from the file. Do not edit the doc if the command failed.

- [ ] **Step 4: Capture CI SQLite and MySQL 8 per SHA**

For each workflow job, record:

```bash
SHA=$(git rev-parse HEAD)
gh run list --workflow=ci.yml --limit 30 --json databaseId,headSha \
  --jq ".[] | select(.headSha==\"$SHA\") | .databaseId"
```

For the selected run:

```bash
RUN_ID=<id>
gh run view "$RUN_ID" --json headSha,conclusion,jobs,url \
  > "../docs/evidence/cutover-2026-11-18/tests/ci-$SHA.json"
```

Expected: `headSha` equals `SHA`; the SQLite job and the MySQL 8 job both `success`; the run id and job URLs are in the evidence file. If the local and CI counts differ, record both — never reconcile by editing one to match the other.

- [ ] **Step 5: Replace only the six confirmed locations**

Use the exact numbers from the evidence files. For each row, include the commit and environment:

- Line 3: date.
- Line 4: the tested commit (`RELEASE_SHA` when it exists; otherwise the baseline commit being recorded) and the tag history.
- Line 7: local SQLite tests/assertions + PHP version + commit.
- Line 8: CI SQLite and CI MySQL 8 tests/assertions + run ids (keep the passed/skipped split).
- Line 48: local/CI SQLite row + GitHub Actions run id.
- Line 50: MySQL 8 row + run id.

Do not prefill the MySQL split; the total does not determine how many MySQL cases skip. Do not claim a count for a commit that was not tested.

- [ ] **Step 6: Check the diff and commit**

```bash
git diff --check
git diff --stat docs/CURRENT-STATUS.md
git add docs/CURRENT-STATUS.md
git commit -m "docs(status): apply exact-commit test evidence"
```

Expected: no whitespace errors; one file changed. Remove the `TODO(2026-11-18)` heading (or change it to `## 8. Refresh applied 2026-11-18`) after the numbers land.

---

### Task 4: Staging baseline (`41a5f9a`), clean-host rehearsal and path contract

**Files:**
- Read: `company59-cms/.env.production.example`, `docs/operations/production-checklist.md`
- Create on the host: `/etc/systemd/system/company59-staging-queue.service`
- Create evidence: `docs/evidence/cutover-2026-11-18/staging/` (mirror of host evidence)
- No application code changes in this task.

**Interfaces:**
- Consumes: Task 1 key list, Task 2 green exact-SHA secret scan, a staging database with the approved content snapshot.
- Produces: baseline release `/var/www/company59-staging/releases/41a5f9a`, a proven path contract, encrypted backup + restore drill, report-only CSP evidence and a strict-gate result of **exit 1 with exactly one CSP report-only WARN**. Task 5 removes the residual on the candidate SHA.

- [ ] **Step 0a: Bootstrap the clean host from an empty tree**

Provision a disposable Ubuntu 22.04 host (or VM) with PHP 8.3-fpm, Nginx, MySQL 8, Composer 2, ClamAV, the `deploy` user and the two root-only secret files. This host has **no** `current`, `shared`, queue unit or cron file yet, so none of those may be asserted before Step 6 creates them.

```bash
id deploy
php -v | head -1
mysql --version
composer --version
clamscan --version
sudo -n true
test -f /etc/company59/secrets/staging.env
test -f /etc/company59/secrets/mysql-staging.cnf
ROOT=/var/www/company59-staging
sudo install -d -m 750 -o deploy -g www-data "$ROOT/releases" "$ROOT/shared"
test ! -e "$ROOT/current"
```

Expected: `PHP 8.3.x`, MySQL 8.0.x, Composer 2.x, ClamAV 1.x, passwordless sudo for the documented commands, both secret files present, and no pre-existing release tree. The clean-host order is **Step 6 → Step 7 → Step 11 → Step 12 → Step 13**, then the Step 1 contract assertion, then Step 2 onward. Because Step 2 (which creates the evidence directory on the upgrade path) has not run yet, Step 6 creates `$ROOT/shared/evidence/2026-11-18` itself with mode `700` before its first evidence write. Steps 3–5 (rollback release, index baseline, backup/restore drill) belong to the upgrade rehearsal on the real staging host, because an empty host has no application database to back up. If the clean host is unavailable, record `CLEAN-HOST REHEARSAL: BLOCKED`; a path bug found on production is a failed cutover.

- [ ] **Step 0b: Record the upgrade rehearsal on the existing staging tree**

On the real staging host (not the clean host), the pre-existing release, shared links, queue unit and cron file are expected. Record them before any mutation:

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
test -f "$APP/artisan"
test -L "$APP/.env"
test -L "$APP/storage"
readlink -f "$APP/.env" | grep -q '/shared/company59-cms/.env$'
readlink -f "$APP/storage" | grep -q '/shared/company59-cms/storage$'
systemctl show company59-staging-queue.service -p ActiveState,UnitFileState
test -e /etc/cron.d/company59-staging || test -e /etc/cron.d/company59-staging.disabled
```

Expected: the upgrade tree exists and is the tree under test; the queue unit is known and the cron file is present in either its active or `.disabled` name. A missing shared link or unit is an upgrade-path finding to record; it is not a reason to run the clean-host bootstrap order against staging. Do not create release directories on the upgrade host until Step 6.

- [ ] **Step 1: Record the staging preconditions and path contract**

```bash
ssh deploy@staging.company59.vn
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
test -f "$APP/artisan"
test -f "$APP/composer.json"
test -L "$APP/.env"
test -L "$APP/storage"
readlink -f "$APP/.env"
readlink -f "$APP/storage"
php -v | head -1
mysql --version
composer --version
clamscan --version
sudo -u www-data php "$APP/artisan" --version
```

Expected: paths resolve under `shared/company59-cms/`; `PHP 8.3.x`; `mysql Ver 8.0.x`; Composer 2.x; ClamAV 1.x; `Laravel Framework 12.71.x`.

If PHP is 8.2, stop: OD-08 requires 8.3 on the target. If `clamscan` is absent, stop before enabling `UPLOAD_AV_ENABLED=true`; the hook fails closed.

- [ ] **Step 2: Freeze writes, stop background writers, and record the current release**

The queue worker and scheduler can write during the backup. Stop both before taking it.

```bash
set -euo pipefail
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
mkdir -p "$EV"
umask 077
sudo systemctl stop company59-staging-queue.service
if sudo systemctl is-active --quiet company59-staging-queue.service; then
  echo "FAIL: staging queue still active"; exit 1
fi
if [ -e /etc/cron.d/company59-staging ]; then
  sudo mv /etc/cron.d/company59-staging /etc/cron.d/company59-staging.disabled
fi
test ! -e /etc/cron.d/company59-staging
test -e /etc/cron.d/company59-staging.disabled
sudo -u www-data php "$APP/artisan" down --retry=60 --with-secret >/dev/null
sleep 2
CODE=$(curl -sS -o /dev/null -w '%{http_code}' https://staging.company59.vn/)
echo "public => $CODE"
test "$CODE" = 503
git -C "$ROOT/current" rev-parse HEAD | tee "$EV/previous-sha.txt"
sha256sum "$APP/composer.lock" | tee "$EV/previous-composer-lock.sha256"
test -s "$EV/previous-sha.txt"
sudo install -m 600 -o root -g root "$APP/.env" /etc/company59/secrets/staging.env.previous
sudo cmp -s /etc/company59/secrets/staging.env.previous "$APP/.env"
sudo stat -c '%a %U %n' /etc/company59/secrets/staging.env.previous
```

Expected: queue **inactive**, active cron name gone, public request returns exactly `503`, `previous-sha.txt` contains the pre-cutover commit (not necessarily `41a5f9a`), both hashes recorded, and a `600 root` snapshot of the **actual active** env exists for the credential/config rollback rehearsal. The snapshot is taken from `$APP/.env`, not from the secret-manager file, so it contains the password the app is really using. The maintenance secret is in `$APP/storage/framework/down`; never print it or write it to evidence.

- [ ] **Step 3: Prepare a rollback release for the previous commit**

A symlink rollback only works if `releases/$PREV` exists. If the old tree was a single directory, clone and install it now, before switching:

```bash
ROOT=/var/www/company59-staging
PREV=$(cat "$ROOT/shared/evidence/2026-11-18/previous-sha.txt")
ROLLBACK=$ROOT/releases/$PREV
if [ ! -d "$ROLLBACK/.git" ]; then
  mkdir -p "$ROOT/releases"
  git clone https://github.com/haibui204-dev/company59vn-cms.git "$ROLLBACK"
  git -C "$ROLLBACK" checkout -f "$PREV"
  sudo install -d -m 750 -o deploy -g www-data "$ROOT/shared/company59-cms"
  sudo install -d -m 750 -o deploy -g www-data "$ROOT/shared/company59-cms/storage"
  ln -sfn "$ROOT/shared/company59-cms/.env" "$ROLLBACK/company59-cms/.env"
  rm -rf "$ROLLBACK/company59-cms/storage"
  ln -sfn "$ROOT/shared/company59-cms/storage" "$ROLLBACK/company59-cms/storage"
  (cd "$ROLLBACK/company59-cms" && composer install --no-dev --optimize-autoloader --no-interaction)
fi
test -f "$ROLLBACK/company59-cms/artisan"
test -f "$ROLLBACK/company59-cms/vendor/autoload.php"
test "$(git -C "$ROLLBACK" rev-parse HEAD)" = "$PREV"
test -L "$ROLLBACK/company59-cms/.env"
```

Expected: the rollback release has the app tree, vendor and shared links, and `HEAD` equals the recorded `PREV`. This is the rollback target used by Step 17; a directory that exists but cannot boot is not a rollback target.

- [ ] **Step 4: Capture the `oc_redirects` index baseline**

```bash
export EV=/var/www/company59-staging/shared/evidence/2026-11-18
mysql --defaults-extra-file=/etc/company59/secrets/mysql-staging.cnf \
  company59_staging \
  -e "SHOW INDEX FROM oc_redirects" | tee "$EV/redirects-index-before.txt"
mysql --defaults-extra-file=/etc/company59/secrets/mysql-staging.cnf \
  company59_staging \
  -e "SHOW CREATE TABLE oc_redirects\G" | tee "$EV/redirects-create-before.txt"
```

Expected before the migration: `redirects_source_path_unique` on `source_path`, `redirects_source_path_is_active_index` on `source_path,is_active`, and `SHOW CREATE TABLE` reports `source_path` as `varchar(255)`. These files contain schema only, no row data.

- [ ] **Step 5: Take an encrypted full backup and prove it restores**

```bash
set -euo pipefail
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
umask 077
php "$APP/artisan" app:backup --type=full --no-offsite \
  | tee "$EV/pre-cutover-backup.txt"
BACKUP=$(grep -oE '/[^ ]+\.zip\.enc' "$EV/pre-cutover-backup.txt" | tail -1)
test -n "$BACKUP" && test -f "$BACKUP"
sha256sum "$BACKUP" | tee "$EV/pre-cutover-backup.sha256"
php "$APP/artisan" cms:restore-drill "$BACKUP" \
  --scratch-db=company59_restore_drill \
  --require-encryption --require-db-restore \
  | tee "$EV/pre-cutover-restore-drill.txt"
grep -q 'BACKUP COMPLETED SUCCESSFULLY' "$EV/pre-cutover-backup.txt"
grep -q 'RESTORE DRILL PASSED' "$EV/pre-cutover-restore-drill.txt"
```

Expected: `BACKUP COMPLETED SUCCESSFULLY`, an `.enc` path, a checksum sidecar, and `RESTORE DRILL PASSED` (encrypted + database restored into the named scratch DB), with both strings asserted from the saved files rather than from a terminal that scrolled. `set -o pipefail` makes the `| tee` exit code the command's, so a failed backup cannot look green. The scratch DB is pre-created empty by the backup operator with the root-only defaults file and dropped after the drill; the app DB is never the target. If the drill cannot connect to the scratch DB it reports `NOT RUN`, which is a blocked release, not a warning. A checksum alone is not a verified backup. `app:backup` and `cms:restore-drill` each append one post-dump audit row (the documented write exception in Global Constraints); no content, credential or session row is written.

**No raw `mysqldump` file is written.** The full backup already contains the database dump inside the encrypted archive. If an operator genuinely needs a separate dump, it must be created under `mktemp -d` with mode `700`, piped immediately through the approved encryption key (`openssl enc`/`age`), mode `600`, plaintext shredded, and deleted after the rollback window. Never use a predictable `/var/backups/*.sql` path; it would persist PII unencrypted.

- [ ] **Step 6: Check out the baseline release and install from the lock**

```bash
ROOT=/var/www/company59-staging
BASELINE_LABEL=41a5f9a
export EV=$ROOT/shared/evidence/2026-11-18
# The clean-host order reaches Step 6 before Step 2 creates $EV. Create it here, deploy-only.
install -d -m 700 "$EV"
RELEASE=$ROOT/releases/$BASELINE_LABEL
mkdir -p "$ROOT/releases"
if [ ! -d "$RELEASE/.git" ]; then
  git clone https://github.com/haibui204-dev/company59vn-cms.git "$RELEASE"
fi
BASELINE=$(git -C "$RELEASE" rev-parse "$BASELINE_LABEL^{commit}")
test "${#BASELINE}" -eq 40
echo "$BASELINE" | tee "$EV/baseline-sha.txt"
git -C "$RELEASE" checkout -f "$BASELINE"
test "$(git -C "$RELEASE" rev-parse HEAD)" = "$BASELINE"
# Link the shared env/storage before composer scripts boot the application.
sudo install -d -m 750 -o deploy -g www-data "$ROOT/shared/company59-cms"
sudo install -m 640 -o deploy -g www-data \
  /etc/company59/secrets/staging.env "$ROOT/shared/company59-cms/.env"
ln -sfn "$ROOT/shared/company59-cms/.env" "$RELEASE/company59-cms/.env"
sudo install -d -m 750 -o deploy -g www-data "$ROOT/shared/company59-cms/storage"
rm -rf "$RELEASE/company59-cms/storage"
ln -sfn "$ROOT/shared/company59-cms/storage" "$RELEASE/company59-cms/storage"
cd "$RELEASE/company59-cms"
composer install --no-dev --optimize-autoloader --no-interaction
composer audit --locked | tee "$EV/composer-audit.txt"
```

Expected: `HEAD is now at` the full `BASELINE` SHA (the short label `41a5f9a` is resolved with `git rev-parse` first; never compare a full SHA to the label); `Generating optimized autoload files`; `No security vulnerability advisories found.` (composer audit exits 0). All composer commands run in `company59-cms/`. The evidence directory was created mode `700` by this step, so the clean-host order cannot fail on a missing `$EV`.

- [ ] **Step 7: Link the shared env and storage, and set permissions**

```bash
ROOT=/var/www/company59-staging
RELEASE=$ROOT/releases/41a5f9a
APP=$RELEASE/company59-cms
sudo install -d -m 750 -o deploy -g www-data "$ROOT/shared/company59-cms"
sudo install -m 640 -o deploy -g www-data \
  /etc/company59/secrets/staging.env "$ROOT/shared/company59-cms/.env"
ln -sfn "$ROOT/shared/company59-cms/.env" "$APP/.env"
sudo install -d -m 750 -o deploy -g www-data "$ROOT/shared/company59-cms/storage"
rm -rf "$APP/storage"
ln -sfn "$ROOT/shared/company59-cms/storage" "$APP/storage"
sudo chown -R deploy:www-data "$ROOT/shared/company59-cms/storage" "$APP/bootstrap/cache"
sudo find "$ROOT/shared/company59-cms/storage" "$APP/bootstrap/cache" -type d -exec chmod 775 {} \;
sudo find "$ROOT/shared/company59-cms/storage" "$APP/bootstrap/cache" -type f -exec chmod 664 {} \;
sudo chmod -R 750 "$ROOT/shared/company59-cms/storage/app/private"
test -L "$APP/.env" && test -L "$APP/storage"
cd "$APP"
php artisan about --only=environment
for KEY in BOOTSTRAP_ADMIN_PASSWORD BOOTSTRAP_EDITOR_PASSWORD; do
  VALUE=$(grep -m1 "^$KEY=" "$ROOT/shared/company59-cms/.env" | cut -d= -f2- | tr -d "\"' \t\r")
  test -n "$VALUE" || { echo "staging $KEY MISSING"; exit 1; }
  echo "staging $KEY set"
done
unset VALUE
grep -E '^(APP_URL|TRUSTED_PROXIES|TRUSTED_HOSTS)=' "$ROOT/shared/company59-cms/.env"
```

Expected: `environment ... staging`, `debug ... OFF`, `url ... https://staging.company59.vn`; both `staging bootstrap ... set` lines. An empty, whitespace-only or quoted-empty (`""`/`''`) value counts as missing and exits nonzero, because `UserSeeder` treats it as no password. `APP_URL` points at the HTTPS staging host and `TRUSTED_PROXIES`/`TRUSTED_HOSTS` are non-empty (use `127.0.0.1` and `staging.company59.vn` for the documented Nginx-on-the-same-host layout). `MAIL_MAILER` must be a delivering transport with a real staging host/from address (OD-09) so the mail checks pass; `log` is a failure. The bootstrap values are staging-only and come from the secret manager; never print them.

- [ ] **Step 8a: Pretend the additive migrations and freeze the reviewed output**

The pretend run is read-only and is a **separate step** from the real run. Both the artisan exit and the `tee` exit must be `0` (a full evidence filesystem must not leave an incomplete capture that still gets hashed), the output must be written to evidence, and it must be reviewed by a human before Step 8b may execute; the real `migrate --force` never sits in the same block as the command whose exit code gates it.

```bash
set -euo pipefail
APP=/var/www/company59-staging/releases/41a5f9a/company59-cms
export EV=/var/www/company59-staging/shared/evidence/2026-11-18
cd "$APP"
set +e
php artisan migrate --force --pretend 2>&1 | tee "$EV/migrate-pretend.txt"
PIPE_STATUS=("${PIPESTATUS[@]}")
PRETEND=${PIPE_STATUS[0]}
PRETEND_TEE=${PIPE_STATUS[1]}
set -e
test "$PRETEND" -eq 0
test "$PRETEND_TEE" -eq 0
test -s "$EV/migrate-pretend.txt"
printf 'pretend=%s\ntee=%s\n' "$PRETEND" "$PRETEND_TEE" | tee "$EV/migrate-pretend-status.txt"
sha256sum "$EV/migrate-pretend.txt" | tee "$EV/migrate-pretend.sha256"
grep -Ein '(^|[[:space:]])(drop|rename|truncate|delete)[[:space:]]' "$EV/migrate-pretend.txt" \
  > "$EV/migrate-destructive.txt" || true
wc -l "$EV/migrate-destructive.txt"
```

Expected `pretend=0`, `tee=0`, and the `--pretend` output includes the pending migrations (at minimum `2026_11_14_000001_add_migration_source_key_to_content_tables`, `2026_11_14_000002_widen_redirect_paths`, `2026_11_17_000001_add_migration_source_key_to_corporate_content_tables`). Both codes are written to `migrate-pretend-status.txt` and must be `0` before the checksum is produced; a `tee` failure (`No space left on device`) means the captured output is incomplete and possibly truncated, so fix the evidence filesystem and rerun the whole step rather than approving that hash. `migrate-destructive.txt` is the review list: empty means no destructive statement was seen; any entry must be classified by the reviewer before Step 8b. **Stop here and do not run the real migration yet.** A human reads `migrate-pretend.txt`, records the decision in `$EV/migrate-approval.txt` bound to the printed hash, and only then runs Step 8b:

```
approver: <name>
date: 2026-11-18
decision: approved
pretend_sha256: <sha256 of the reviewed migrate-pretend.txt>
od13: none | <OD-13 written-approval reference>
```

If `--pretend` shows a `drop`/`rename` of a populated column, `od13` must carry the written OD-13 approval reference; `none` is then invalid and Step 8b refuses. If a new pretend run is needed, re-review it and update the hash in the approval file.

- [ ] **Step 8b: Run the approved additive migrations**

```bash
set -euo pipefail
APP=/var/www/company59-staging/releases/41a5f9a/company59-cms
export EV=/var/www/company59-staging/shared/evidence/2026-11-18
cd "$APP"
test -s "$EV/migrate-pretend.txt"
grep -qx 'pretend=0' "$EV/migrate-pretend-status.txt"
grep -qx 'tee=0' "$EV/migrate-pretend-status.txt"
test -s "$EV/migrate-approval.txt"
for KEY in approver date decision pretend_sha256 od13; do
  grep -Eq "^$KEY: .+" "$EV/migrate-approval.txt" || { echo "approval missing $KEY"; exit 1; }
done
grep -qx 'decision: approved' "$EV/migrate-approval.txt"
pretend_matches_approval() {
  local sha
  sha=$(sha256sum "$1" | cut -d' ' -f1)
  grep -qx "pretend_sha256: $sha" "$EV/migrate-approval.txt"
}
pretend_matches_approval "$EV/migrate-pretend.txt" \
  || { echo "FAIL: pretend output does not match the approved hash"; exit 1; }
# Rehearsal: a pretend output edited after approval must be refused.
REHEARSAL=$(mktemp)
cp "$EV/migrate-pretend.txt" "$REHEARSAL"
printf 'edited after approval\n' >> "$REHEARSAL"
if pretend_matches_approval "$REHEARSAL"; then
  echo "FAIL: approval gate accepted a pretend output edited after approval"
  rm -f "$REHEARSAL"; exit 1
fi
rm -f "$REHEARSAL"
recheck_destructive() {
  local src=$1 out=$2 rc
  rm -f "$out"
  if grep -Ein '(^|[[:space:]])(drop|rename|truncate|delete)[[:space:]]' "$src" > "$out"; then
    rc=0
  else
    rc=$?
  fi
  case "$rc" in
    0|1) ;;
    *) echo "FAIL: destructive recheck grep exited $rc (read or write error)"; return 1 ;;
  esac
  test -f "$out" || { echo "FAIL: destructive recheck did not create $out"; return 1; }
}
recheck_destructive "$EV/migrate-pretend.txt" "$EV/migrate-destructive-recheck.txt"
wc -l "$EV/migrate-destructive-recheck.txt"
# Rehearsal: an unwritable recheck destination must be refused, not read as "no matches".
REFUSAL=$(mktemp -d)
if recheck_destructive "$EV/migrate-pretend.txt" "$REFUSAL"; then
  rmdir "$REFUSAL"
  echo "FAIL: recheck accepted an unwritable destination"
  exit 1
fi
rmdir "$REFUSAL"
if [ -s "$EV/migrate-destructive-recheck.txt" ] && grep -qx 'od13: none' "$EV/migrate-approval.txt"; then
  echo "FAIL: destructive statement reviewed without an OD-13 reference"; exit 1
fi
set +e
php artisan migrate --force 2>&1 | tee "$EV/migrate.txt"
MIGRATE_STATUS=("${PIPESTATUS[@]}")
MIGRATE=${MIGRATE_STATUS[0]}
MIGRATE_TEE=${MIGRATE_STATUS[1]}
set -e
test "$MIGRATE" -eq 0
test "$MIGRATE_TEE" -eq 0
test -s "$EV/migrate.txt"
printf 'migrate=%s\ntee=%s\n' "$MIGRATE" "$MIGRATE_TEE" | tee "$EV/migrate-status.txt"
sha256sum "$EV/migrate.txt" | tee "$EV/migrate.sha256"
grep -Eq 'DONE|Nothing to migrate' "$EV/migrate.txt"
```

Expected: each pending migration `DONE`; both `migrate=0` and `tee=0`; `migrate.txt` non-empty with its `sha256sum` recorded. The approval gate recomputes `sha256sum migrate-pretend.txt` and compares it directly to `pretend_sha256` in the approval, so the stored checksum file cannot vouch for a changed output; the rehearsal (a copy edited after approval) must be refused or the step stops. `migrate-destructive-recheck.txt` is deleted and recomputed from the same pretend file immediately before OD-13 enforcement, so a stale or incomplete `migrate-destructive.txt` cannot wave a destructive change through. The recheck accepts only grep exit `0` (matches) or `1` (no matches) and stops on any other status: a read error is not "no matches", and a failed write must not leave an empty file that reads as an empty review list. The recheck file must exist after the command, and the rehearsal points the same function at an unwritable destination (a directory) and must be refused before the real recheck is trusted. Failures split by when they are detected. Pre-migration approval failures — a missing or malformed approval file, a decision other than `approved`, a pretend output changed after approval, a failed pretend status (`pretend` or `tee`), an unreadable recheck, an unwritable recheck destination, or a destructive statement with `od13: none` — stop before any database write, so fixing the cause and rerunning the whole step is safe. Post-migration evidence failures — a non-zero `migrate`, a non-zero `tee`, an empty `migrate.txt`, or a `migrate.txt` with neither `DONE` nor `Nothing to migrate` — are detected only after `migrate --force` has already run: the step stops, the database is inspected to establish which migrations actually applied, and Step 8b is not blindly rerun. Never re-run Step 8b against a pretend output that was not approved.

- [ ] **Step 9: Run the OD-14-gated production seeder and record the refusal**

```bash
APP=/var/www/company59-staging/releases/41a5f9a/company59-cms
export EV=/var/www/company59-staging/shared/evidence/2026-11-18
cd "$APP"
set +e
php artisan db:seed --class=ProductionSeeder --force 2>&1 | tee "$EV/production-seeder.txt"
SEED_STATUS=${PIPESTATUS[0]}
set -e
echo "seeder exit: $SEED_STATUS" | tee -a "$EV/production-seeder.txt"
```

Expected: structural rows run, then `RuntimeException` containing `OD-14 is not approved` and `seeder exit: 1`. That exit is the correct safe state. Do not run `DatabaseSeeder`, `DemoUserSeeder` or any demo seeder as a workaround. If OD-14 is already approved for this staging baseline, the command instead exits `0`; record that decision reference and continue with the approved baseline.

Browser QA requires content. The staging database must already hold the approved ingest snapshot from `2026_11_17_000001` / `15c671e`; if it is empty, stop and obtain the OD-14 baseline. An empty staging database is a gate failure, not a reason to seed demo data.

- [ ] **Step 10: Create the storage link and prove CVs stay private**

```bash
APP=/var/www/company59-staging/releases/41a5f9a/company59-cms
cd "$APP"
php artisan storage:link
readlink -f public/storage
test -d storage/app/private/cv && echo "private CV dir present"
curl -sS -o /dev/null -w 'storage/cv => %{http_code}\n' https://staging.company59.vn/storage/cv/
curl --path-as-is -sS -o /dev/null -w 'private path => %{http_code}\n' https://staging.company59.vn/storage/../app/private/cv/
```

Expected: `readlink -f` ends in `shared/company59-cms/storage/app/public`; `storage/cv => 403` or `404`; the traversal probe is `400` or `404`, never `200`. A `200` on either probe is a release blocker.

- [ ] **Step 11: Rebuild caches and point the symlink at the baseline release**

The symlink switch happens while maintenance mode is on; it is not a traffic restore.

```bash
set -euo pipefail
ROOT=/var/www/company59-staging
export EV=$ROOT/shared/evidence/2026-11-18
BASELINE=$(cat "$EV/baseline-sha.txt")
test "${#BASELINE}" -eq 40
RELEASE=$ROOT/releases/41a5f9a
test -d "$RELEASE/company59-cms"
test -f "$RELEASE/company59-cms/artisan"
test "$(git -C "$RELEASE" rev-parse HEAD)" = "$BASELINE"
APP=$RELEASE/company59-cms
cd "$APP"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
ln -sfn "$RELEASE" "$ROOT/current.new"
mv -Tf "$ROOT/current.new" "$ROOT/current"
sudo systemctl reload php8.3-fpm
test "$(git -C "$ROOT/current" rev-parse HEAD)" = "$BASELINE"
```

Expected: `Configuration cached successfully.`, `Routes cached successfully.`, `Blade templates cached successfully.` No route-cache closure error. The switch is a temporary symlink plus `mv -Tf` (an atomic rename), not a two-step unlink/link. `HEAD` is compared to the full resolved `BASELINE`, never the 7-character label. Public traffic is still `503`.

- [ ] **Step 12: Install the Nginx block with the actual app public root**

Create `/etc/nginx/sites-available/company59-staging` with:

```nginx
server {
    listen 80;
    server_name staging.company59.vn;
    return 301 https://staging.company59.vn$request_uri;
}

server {
    listen 443 ssl http2;
    server_name staging.company59.vn;
    root /var/www/company59-staging/current/company59-cms/public;
    index index.php index.html;

    ssl_certificate /etc/letsencrypt/live/staging.company59.vn/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/staging.company59.vn/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # The app emits the nonce-based CSP. Never add a second CSP here.
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    charset utf-8;
    client_max_body_size 50M;

    location ~* \.(?:php[0-9]?|phtml|phar|cgi|pl|py|sh|bash|asp|aspx|jsp)$ { return 403; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
    }
    location ~ ^/(?:uploads|images|pictures|storage)/ {
        location ~* \.(?:php[0-9]?|phtml|phar|cgi|pl|py)$ { return 403; }
    }
    location ~ /\.(env|git|htaccess|sql|bak|log) { deny all; return 404; }
    location / { try_files $uri $uri/ /index.php?$query_string; }
}
```

```bash
sudo ln -sfn /etc/nginx/sites-available/company59-staging /etc/nginx/sites-enabled/company59-staging
sudo nginx -t
sudo systemctl reload nginx
```

Expected: `nginx: configuration file ... test is successful`; the root is the app public directory, not the release root.

- [ ] **Step 13: Install the queue worker and scheduler cron**

Create `/etc/systemd/system/company59-staging-queue.service`:

```ini
[Unit]
Description=Company 59 CMS staging queue worker
After=network.target mysql.service

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=5
WorkingDirectory=/var/www/company59-staging/current/company59-cms
ExecStart=/usr/bin/php8.3 artisan queue:work --sleep=3 --tries=3 --max-time=3600
KillSignal=SIGTERM

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable company59-staging-queue.service
echo '* * * * * www-data cd /var/www/company59-staging/current/company59-cms && /usr/bin/php8.3 artisan schedule:run >> /dev/null 2>&1' \
  | sudo tee /etc/cron.d/company59-staging.disabled
sudo chmod 644 /etc/cron.d/company59-staging.disabled
sudo -u www-data php /var/www/company59-staging/current/company59-cms/artisan schedule:list
```

Expected: `schedule:list` shows `app:backup --type="database"` at `01:30`, the full backup at `02:30` Sundays, and the disabled PII purge/audit prune entries. The file stays `.disabled` and the service stays stopped until the Step 16 post-up health passes.

- [ ] **Step 14: Run the runtime gates while maintenance mode is still on**

Get the maintenance bypass cookie without exposing the secret in process arguments or evidence:

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
COOKIE=$EV/maintenance.cookies
DOWN_SECRET=$(sudo -u www-data php -r 'echo json_decode(file_get_contents($argv[1]), true)["secret"] ?? "";' "$APP/storage/framework/down")
test -n "$DOWN_SECRET"
umask 077
printf 'url = "https://staging.company59.vn/%s"\n' "$DOWN_SECRET" | curl -sS -K - -c "$COOKIE" -o /dev/null
chmod 600 "$COOKIE"
```

Then:

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
COOKIE=$EV/maintenance.cookies
cd "$APP"
php artisan ops:check | tee "$EV/ops-check.txt"
curl -fsS -b "$COOKIE" https://staging.company59.vn/health | tee "$EV/health.json"
curl -sS -b "$COOKIE" -o /dev/null -w '%{http_code}\n' https://staging.company59.vn/health | tee "$EV/health-status.txt"
set +e
php artisan deploy:verify --full 2>&1 | tee "$EV/deploy-verify-full.txt"
FULL_STATUS=${PIPESTATUS[0]}
php artisan deploy:verify --full --strict 2>&1 | tee "$EV/deploy-verify-strict-report-only.txt"
STRICT_STATUS=${PIPESTATUS[0]}
set -e
echo "full=$FULL_STATUS strict=$STRICT_STATUS" | tee "$EV/deploy-verify-status.txt"
curl -sSI -b "$COOKIE" https://staging.company59.vn/ \
  | grep -Ei '^(HTTP|content-security-policy|x-content-type-options|x-frame-options|referrer-policy|strict-transport-security)' \
  | tee "$EV/headers-report-only.txt"
```

Expected `full=0`: every row `PASS` except `Content Security Policy` = `WARN` (report-only) and `⚠ 1 warning(s) detected.` The command still prints `✔ ALL PRODUCTION READINESS CHECKS PASSED.`

Expected `strict=1`: the same table plus `⚠ STRICT MODE: 1 warning(s) detected. Warnings are treated as failures.` and `✖ STRICT MODE: warnings are treated as failures.` This is the pre-Task-5 residual. Any second WARN or any FAIL is a release blocker. If `No Active Test/Fixture Accounts` fails, disable those rows (`status=0`) with owner approval and re-run; do not delete rows and do not seed demo content. If `No Legacy MD5/SHA1 Password Hashes` fails, reset or disable each legacy account (the Task 6 Step 5 query works on staging with the staging defaults file) before re-running the gate. If `Historical Contact Messages` WARNs, review the NULL `message` rows with the owner; do not delete them and do not paste their contents into the evidence. `--strict` cannot pass until that WARN is resolved (owner-approved backfill) or the residual is explicitly accepted and recorded as a known gate exception.

Expected headers: `Content-Security-Policy-Report-Only` (not enforcing), one HSTS, and the three Nginx hardening headers. A second CSP header is a failure.

- [ ] **Step 15: Capture the post-migration index evidence and diff**

```bash
export EV=/var/www/company59-staging/shared/evidence/2026-11-18
mysql --defaults-extra-file=/etc/company59/secrets/mysql-staging.cnf \
  company59_staging \
  -e "SHOW INDEX FROM oc_redirects" | tee "$EV/redirects-index-after.txt"
mysql --defaults-extra-file=/etc/company59/secrets/mysql-staging.cnf \
  company59_staging \
  -e "SHOW CREATE TABLE oc_redirects\G" | tee "$EV/redirects-create-after.txt"
diff -u "$EV/redirects-index-before.txt" "$EV/redirects-index-after.txt" \
  | tee "$EV/redirects-index.diff" || true
grep -E '`source_path`' "$EV/redirects-create-after.txt"
```

Expected: the diff is empty (the site is frozen, so `Cardinality` cannot move); `SHOW CREATE TABLE` reports `source_path varchar(512)`; both index names still exist. If the diff is non-empty, compare only `Key_name`/`Seq_in_index`/`Column_name` and record why `Cardinality` moved. Do not include row data.

- [ ] **Step 16: Browser QA at desktop and 320 px**

Staging is not production, so after Step 14's runtime gates pass, restore staging traffic for the browser sweep. Production keeps maintenance on through its browser gate (Task 7); do not copy this staging shortcut to production.

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
sudo -u www-data php "$APP/artisan" up
sudo systemctl start company59-staging-queue.service
if [ -e /etc/cron.d/company59-staging.disabled ]; then
  sudo mv /etc/cron.d/company59-staging.disabled /etc/cron.d/company59-staging
fi
test -e /etc/cron.d/company59-staging
curl -sS -o /dev/null -w 'staging health => %{http_code}\n' https://staging.company59.vn/health
if [ -e "$EV/maintenance.cookies" ]; then shred -u "$EV/maintenance.cookies"; fi
```

Expected: `Application is now live.`, `staging health => 200`. If the post-up health is not `200`, immediately `down`, roll back and record a failed gate.

Open Chrome DevTools with **Preserve log** and the Console filtered to `CSP`. Visit and verify:

```text
https://staging.company59.vn/
https://staging.company59.vn/tin-tuc
https://staging.company59.vn/cong-trinh
https://staging.company59.vn/du-an
https://staging.company59.vn/tuyen-dung
https://staging.company59.vn/lien-he
https://staging.company59.vn/tim-kiem?q=59
https://staging.company59.vn/gioi-thieu
https://staging.company59.vn/ban-lanh-dao
https://staging.company59.vn/nang-luc-thiet-bi
https://staging.company59.vn/don-vi-thanh-vien
https://staging.company59.vn/cpanellogin/login
https://staging.company59.vn/cpanellogin
https://staging.company59.vn/cpanellogin/banners
```

Open the first published article from `/tin-tuc` and the first edit form from `/cpanellogin/news` (do not hardcode an ID that may not exist on staging). Also open `/api/docs` as a superadmin (the Swagger bundle is scoped to that route) and the `/cpanellogin` dashboard, banners, media and settings pages. If Swagger UI breaks because it injects style attributes, add a route-scoped `style-src-attr 'unsafe-inline'` exception for `/api/docs` in `SecurityHeaders::policy()`; do not re-enable it globally.

Check on each: admin topbar/dropdown, every modal (delete confirm, media picker, command palette `Ctrl+K`), banner carousel, homepage section tabs, contact form validation, login + MFA enrolment, CV upload, list filters and bulk actions.

Expected: console has **0** CSP violations; Network → Headers shows `Content-Security-Policy-Report-Only` (not the enforcing header); GA4 real-time still fires. At `320 px` (`document.documentElement.scrollWidth <= window.innerWidth`) there is no horizontal overflow, and the topbar toggle, modals and tables remain usable. Save screenshots to `docs/evidence/cutover-2026-11-18/staging/desktop/` and `.../320/`. If any check fails, immediately `down` and perform the rollback in Step 17; do not leave a failed baseline serving.

- [ ] **Step 17: Rehearse the staging rollback (code + config + DB credential)**

The rehearsal proves the rollback order used in production: freeze, restore code, restore the env **and** the matching DB credential together while maintenance is down and writers are stopped, verify through the maintenance bypass, and only then restore traffic. Never `up` on code alone when the DB password was rotated.

```bash
set -euo pipefail
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
PREV=$(cat "$EV/previous-sha.txt")
test -d "$ROOT/releases/$PREV/company59-cms"
test -f "$ROOT/releases/$PREV/company59-cms/artisan"
test -f "$ROOT/releases/$PREV/company59-cms/vendor/autoload.php"

# 1. Freeze and stop every writer.
sudo -u www-data php "$APP/artisan" down --retry=60 --with-secret >/dev/null
sudo systemctl stop company59-staging-queue.service
if sudo systemctl is-active --quiet company59-staging-queue.service; then
  echo "FAIL: staging queue still active"; exit 1
fi
if [ -e /etc/cron.d/company59-staging ]; then
  sudo mv /etc/cron.d/company59-staging /etc/cron.d/company59-staging.disabled
fi
test ! -e /etc/cron.d/company59-staging

# 2. Code rollback (atomic symlink swap).
ln -sfn "$ROOT/releases/$PREV" "$ROOT/current.new"
mv -Tf "$ROOT/current.new" "$ROOT/current"
cd "$ROOT/current/company59-cms"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo systemctl reload php8.3-fpm
test "$(git -C "$ROOT/current" rev-parse HEAD)" = "$PREV"

# 3. Verify the rolled-back code through the maintenance bypass, before any traffic.
mkdir -p "$EV/staging"
COOKIE=$EV/rollback.cookies
DOWN_SECRET=$(sudo -u www-data php -r 'echo json_decode(file_get_contents($argv[1]), true)["secret"] ?? "";' "$ROOT/current/company59-cms/storage/framework/down")
test -n "$DOWN_SECRET"
umask 077
printf 'url = "https://staging.company59.vn/%s"\n' "$DOWN_SECRET" | curl -sS -K - -c "$COOKIE" -o /dev/null
chmod 600 "$COOKIE"
CODE=$(curl -sS -b "$COOKIE" -o /dev/null -w '%{http_code}' https://staging.company59.vn/health)
echo "rollback health => $CODE" | tee "$EV/staging/rollback-health.txt"
test "$CODE" = 200
shred -u "$COOKIE"
```

Expected: `rollback health => 200` **while public traffic is still 503**. Record the code rollback output in `staging/rollback-rehearsal.txt`. Then rehearse the credential + config pair on the baseline release (staging only; this is the only place the DB credential rollback is exercised):

```bash
set -euo pipefail
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
MYSQL="mysql --defaults-extra-file=/etc/company59/secrets/mysql-staging.cnf"

# Return to the baseline release first.
ln -sfn "$ROOT/releases/41a5f9a" "$ROOT/current.new"
mv -Tf "$ROOT/current.new" "$ROOT/current"
cd "$ROOT/current/company59-cms"
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl reload php8.3-fpm

# Rotate the app DB user to a temporary password, leaving the env stale.
DB_USER=$(grep -m1 '^DB_USERNAME=' "$APP/.env" | cut -d= -f2-)
DB_HOST=$($MYSQL -N -B -e "SELECT host FROM mysql.user WHERE user = '$DB_USER' ORDER BY host LIMIT 1;")
test -n "$DB_USER" && test -n "$DB_HOST"
TMPPASS=$(openssl rand -hex 16)
printf "ALTER USER '%s'@'%s' IDENTIFIED BY '%s';\nFLUSH PRIVILEGES;\n" "$DB_USER" "$DB_HOST" "$TMPPASS" | $MYSQL
unset TMPPASS

# Restore the active env and re-ALTER the DB user to the password in that env,
# both while maintenance is down and the queue/cron are stopped.
sudo install -m 640 -o deploy -g www-data /etc/company59/secrets/staging.env.previous "$ROOT/shared/company59-cms/.env"
OLD_DB_PASSWORD=$(sudo grep -m1 '^DB_PASSWORD=' /etc/company59/secrets/staging.env.previous | cut -d= -f2-)
printf "ALTER USER '%s'@'%s' IDENTIFIED BY '%s';\nFLUSH PRIVILEGES;\n" "$DB_USER" "$DB_HOST" "$OLD_DB_PASSWORD" | $MYSQL
unset OLD_DB_PASSWORD
php artisan config:clear && php artisan config:cache
php artisan tinker --execute="DB::select('select 1'); echo 'db credential rollback ok'.PHP_EOL;"

# Prove /health 200 via the bypass, then restore traffic.
COOKIE=$EV/rollback-cred.cookies
DOWN_SECRET=$(sudo -u www-data php -r 'echo json_decode(file_get_contents($argv[1]), true)["secret"] ?? "";' "$APP/storage/framework/down")
printf 'url = "https://staging.company59.vn/%s"\n' "$DOWN_SECRET" | curl -sS -K - -c "$COOKIE" -o /dev/null
chmod 600 "$COOKIE"
CODE=$(curl -sS -b "$COOKIE" -o /dev/null -w '%{http_code}' https://staging.company59.vn/health)
echo "credential rollback health => $CODE" | tee -a "$EV/staging/rollback-rehearsal.txt"
test "$CODE" = 200
shred -u "$COOKIE"
sudo -u www-data php "$APP/artisan" up
sudo systemctl start company59-staging-queue.service
if [ -e /etc/cron.d/company59-staging.disabled ]; then
  sudo mv /etc/cron.d/company59-staging.disabled /etc/cron.d/company59-staging
fi
test -e /etc/cron.d/company59-staging
CODE=$(curl -sS -o /dev/null -w '%{http_code}' https://staging.company59.vn/health)
echo "baseline health => $CODE" | tee -a "$EV/staging/rollback-rehearsal.txt"
test "$CODE" = 200
```

Expected: `db credential rollback ok`; `credential rollback health => 200` before `up`; `baseline health => 200` after. The rehearsal mutates staging only and ends on the snapshot env/password. If the app cannot connect after the paired restore, the rollback procedure is wrong: stop and fix the plan, do not proceed to production. If the new migrations must be reverted, use `php artisan migrate:rollback --step=3 --force` only after the encrypted backup from Step 5 is verified; otherwise leave additive columns in place (they are backward-compatible).

- [ ] **Step 18: Commit the evidence summary**

Copy only the allowlisted, sanitized evidence. A recursive `scp -r` would also carry `maintenance.cookies`/`rollback*.cookies`, encrypted archives and any stray dump; exclude them explicitly and assert the result.

```bash
set -euo pipefail
ROOT=/var/www/company59-staging
EV=$ROOT/shared/evidence/2026-11-18
HANDOFF=$EV/handoff
rm -rf "$HANDOFF"
install -d -m 750 "$HANDOFF"
cd "$EV"
find . -maxdepth 1 -type f \( -name '*.txt' -o -name '*.json' -o -name '*.sha256' -o -name '*.md' \) -exec cp -p {} "$HANDOFF/" \;
for DIR in staging csp smoke; do
  if [ -d "$DIR" ]; then
    find "$DIR" -type f \( -name '*.png' -o -name '*.txt' -o -name '*.json' -o -name '*.md' \) -exec install -D -m 640 {} "$HANDOFF/{}" \;
  fi
done
find "$HANDOFF" \( -name '*.cookies' -o -name '*.enc' -o -name '*.zip' -o -name '*.sql' -o -name '*.key' -o -name '.env*' \) -print -delete
test -z "$(find "$HANDOFF" \( -name '*.cookies' -o -name '*.enc' -o -name '*.zip' -o -name '*.sql' -o -name '*.key' -o -name '.env*' \) -print -quit)"
cd "D:/Web 59"
mkdir -p docs/evidence/cutover-2026-11-18/staging
scp -r deploy@staging.company59.vn:"$HANDOFF/." docs/evidence/cutover-2026-11-18/staging/
git add docs/evidence/cutover-2026-11-18/staging
git commit -m "docs(ops): record staging 41a5f9a baseline report-only evidence"
```

Expected: the commit contains text/JSON/checksum/screenshot evidence only; `git status --porcelain docs/evidence/cutover-2026-11-18/staging` shows no `.cookies`, `.enc`, `.zip`, `.sql`, `.key` or `.env*` file. The maintenance secret, cookies, backup archives and database rows are never committed.

---

### Task 5: CSP candidate, immutable release, and staging report-only → enforcing sweep

**Files:**
- Modify: `company59-cms/app/Http/Middleware/SecurityHeaders.php:115-124`
- Modify: `company59-cms/config/security.php:65-69` (comments only; keep the default `true` until staging passes)
- Create: `company59-cms/app/Support/Csp/InlineStyleCompiler.php`
- Create: `company59-cms/scripts/csp/compile-inline-styles.php`
- Create (generated): `company59-cms/public/css/modules/csp-inline.css`
- Create: `company59-cms/public/js/csp-inline-style.js`
- Modify: `company59-cms/resources/views/admin/layouts/admin.blade.php:14-18`
- Modify: `company59-cms/resources/views/frontend/layouts/main.blade.php:79-99` (add stylesheet/JS links)
- Modify: 7 `<style>` blocks: `resources/views/admin/change-password.blade.php:7`, `admin/dashboard.blade.php:7`, `admin/audit_logs/index.blade.php:7`, `admin/banners/index.blade.php:7`, `admin/components/image-uploader.blade.php:207`, `admin/mfa/challenge.blade.php:8`, `api/docs.blade.php:15`
- Modify: `company59-cms/resources/views/admin/components/image-uploader.blade.php:41-44`, `:67-72` (targeted, preserve `dropzone-content` / `preview-container`)
- Modify: `company59-cms/public/css/modules/components.css` (image-uploader layout classes) and `company59-cms/public/css/admin.css` (module badge classes)
- Modify: `company59-cms/tests/Feature/CspStaticGuardTest.php:231-271`
- Test: `company59-cms/tests/Unit/InlineStyleCompilerTest.php` (new)
- Modify: `company59-cms/database/seeders/demo-content-manifest.php` only if OD-14 approved a manifest change; that change must be in this commit.

**Interfaces:**
- Consumes: Task 4 baseline evidence, the approved OD-14 manifest (or a recorded `pending` state), report-only header, and the inline-style inventory.
- Produces: `InlineStyleCompiler::compile(string $html): string`, `::rules(): array<string,string>`, `::stylesheet(): string`; `style-src 'self' 'nonce-…'`; `CSP_STYLE_UNSAFE_INLINE=false`; `CSP_REPORT_ONLY=false`; `deploy:verify --full --strict` exit `0`; an immutable `RELEASE_SHA` that is the only production candidate.

- [ ] **Step 1: Write the failing compiler tests**

Create `company59-cms/tests/Unit/InlineStyleCompilerTest.php` with these cases (the exact assertions below are the contract):

```php
<?php

namespace Tests\Unit;

use App\Support\Csp\InlineStyleCompiler;
use PHPUnit\Framework\TestCase;

class InlineStyleCompilerTest extends TestCase
{
    public function test_it_replaces_static_styles_and_appends_a_class(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = '<div class="card" style="color: red;">a</div><span style="color: red;">b</span>';

        $out = $compiler->compile($html);
        $class = $compiler->rules()['color: red;'];

        $this->assertStringNotContainsString('style="', $out);
        $this->assertSame(1, count($compiler->rules()));
        $this->assertStringContainsString('class="card ' . $class . '"', $out);
        $this->assertStringContainsString('<' . 'span class="' . $class . '"', $out);
        $this->assertStringContainsString('.' . $class . ' { color: red; }', $compiler->stylesheet());
        $this->assertStringNotContainsString('!important', $compiler->stylesheet());
    }

    public function test_it_preserves_multiline_tags_and_existing_classes(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = "<div\n    class=\"dropzone-content\"\n    style=\"display: none;\n           gap: 0.5rem;\">x</div>";

        $out = $compiler->compile($html);

        $this->assertStringNotContainsString('style="', $out);
        $this->assertMatchesRegularExpression(
            '/^<div\n    class="dropzone-content csp-s[0-9a-f]{8}">x<\/div>$/',
            $out,
            'The newline before class and the closing angle bracket must survive; a greedy one-character whitespace match leaves broken indentation.'
        );
        $this->assertSame(['display: none; gap: 0.5rem;'], array_keys($compiler->rules()));
    }

    public function test_it_leaves_blade_and_single_quoted_styles_untouched(): void
    {
        $compiler = new InlineStyleCompiler();

        foreach ([
            '<div style="width: {{ $percent }}%;">x</div>',
            '<div style="{{ $state ? \'display:none\' : \'display:flex\' }}">x</div>',
            "<div style='color: red;'>x</div>",
        ] as $html) {
            $this->assertSame($html, $compiler->compile($html));
        }

        $this->assertSame([], $compiler->rules());
    }

    public function test_it_keeps_blade_outside_the_style_attribute(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = '<div title="{{ $a > 1 ? \'x\' : \'y\' }}" style="color: red;">x</div>';

        $out = $compiler->compile($html);

        $this->assertStringContainsString('title="{{ $a > 1 ? \'x\' : \'y\' }}"', $out);
        $this->assertStringNotContainsString('style="', $out);
    }

    public function test_it_does_not_split_semicolons_inside_css_functions_or_strings(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = '<div style="background-image: url(\'data:image/svg+xml;base64,AA==\'); color: red;">x</div>';

        $out = $compiler->compile($html);
        $declaration = array_key_first($compiler->rules());

        $this->assertStringNotContainsString('style="', $out);
        $this->assertStringContainsString('base64,AA==', $declaration);
        $this->assertStringContainsString('color: red;', $declaration);
        $this->assertStringContainsString('base64,AA==', $compiler->stylesheet());
    }

    public function test_it_preserves_order_duplicates_and_existing_important(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = '<div style="color: red !important; color: blue;">x</div>';

        $compiler->compile($html);
        $declaration = array_key_first($compiler->rules());

        $this->assertSame('color: red !important; color: blue;', $declaration);
        $this->assertStringContainsString('color: red !important; color: blue;', $compiler->stylesheet());
        $this->assertSame(1, substr_count($compiler->stylesheet(), '!important'));
    }

    public function test_it_leaves_comments_and_closing_tags_alone(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = '<!-- <div style="color:red">not a tag</div> --><div>x</div></div>';

        $this->assertSame($html, $compiler->compile($html));
    }

    public function test_it_does_not_rewrite_a_tag_with_a_blade_directive(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = '<div @if($x > 1) class="a" @endif style="color: red;">x</div>';

        $this->assertSame($html, $compiler->compile($html));
    }

    public function test_it_appends_to_a_single_quoted_class_without_duplicating_it(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = "<div class='card' style=\"color: red;\">a</div>";

        $out = $compiler->compile($html);
        $class = $compiler->rules()['color: red;'];

        $this->assertSame("<div class='card {$class}'>a</div>", $out);
        $this->assertSame(1, substr_count($out, 'class='));
        $this->assertStringNotContainsString('class="', $out);
    }

    public function test_it_does_not_rewrite_tags_inside_scripts_styles_or_comments(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = <<<'HTML'
<script>if (a < b) { var s = '<div style="color: red;">x</div>'; }</script>
<style>.x::after { content: "<span style='color:red'>"; }</style>
<!-- <div style="color: red;">x</div> -->
{{-- <div style="color: red;">x</div> --}}
@php $x = '<div style="color: red;">x</div>'; @endphp
<div style="color: blue;">y</div>
HTML;

        $out = $compiler->compile($html);
        $unchanged = substr($html, 0, strrpos($html, '<div style='));

        $this->assertSame($unchanged, substr($out, 0, strlen($unchanged)));
        $this->assertStringNotContainsString('style="color: blue;"', $out);
        $this->assertSame(1, count($compiler->rules()));
    }

    public function test_it_is_idempotent(): void
    {
        $compiler = new InlineStyleCompiler();
        $html = '<div class="card" style="color: red;">x</div>';
        $once = $compiler->compile($html);

        $this->assertSame($once, (new InlineStyleCompiler())->compile($once));
    }

    public function test_it_does_not_corrupt_the_image_uploader_template(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/views/admin/components/image-uploader.blade.php';
        $html = (string) file_get_contents($path);
        $compiler = new InlineStyleCompiler();

        $out = $compiler->compile($html);

        $this->assertSame(substr_count($html, 'dropzone-content'), substr_count($out, 'dropzone-content'));
        $this->assertSame(substr_count($html, 'preview-container'), substr_count($out, 'preview-container'));
        $this->assertSame(substr_count($html, '{{'), substr_count($out, '{{'));
        $this->assertSame(substr_count($html, '<style'), substr_count($out, '<style'));
        $this->assertLessThan(substr_count($html, 'style="'), substr_count($out, 'style="'));
        $this->assertSame(0, preg_match('/class="[^"]*"[^>]*class="[^"]*"/', $out));
    }
}
```

- [ ] **Step 2: Run the tests and confirm they fail**

```bash
cd company59-cms
php artisan test --filter=InlineStyleCompilerTest
```

Expected: `FAIL` / `Class "App\Support\Csp\InlineStyleCompiler" not found`.

- [ ] **Step 3: Implement the compiler with a region-aware scanner**

Create `company59-cms/app/Support/Csp/InlineStyleCompiler.php`:

```php
<?php

namespace App\Support\Csp;

/**
 * Converts static style="" attributes to deterministic classes.
 *
 * It is deliberately conservative: a tag is changed only when the style value
 * is double-quoted, contains no Blade expression and matches a static
 * declaration grammar. <script>, <style>, HTML comments, Blade comments,
 * @php blocks and <?php ?> blocks are copied verbatim. Tags that contain a
 * Blade directive, a dynamic class attribute or an unsupported value are left
 * untouched so the driver can list them for a targeted, reviewed edit.
 * Declarations are emitted verbatim (including existing !important) so
 * url(data:...;...) and duplicate declarations are not split or reordered. The
 * generated stylesheet loads last; a visual regression gate proves the cascade.
 */
class InlineStyleCompiler
{
    /** @var array<string, string> declaration => class */
    private array $rules = [];

    public function compile(string $html): string
    {
        $out = '';
        $offset = 0;
        $length = strlen($html);

        while ($offset < $length) {
            $protected = $this->protectedEnd($html, $offset);

            if ($protected === null) {
                $out .= $this->compileMarkup(substr($html, $offset));
                break;
            }

            [$start, $end] = $protected;
            $out .= $this->compileMarkup(substr($html, $offset, $start - $offset));
            $out .= substr($html, $start, $end - $start);
            $offset = $end;
        }

        return $out;
    }

    /**
     * Finds the next region that must be copied verbatim.
     *
     * @return array{int, int}|null  [start, end) of the protected region
     */
    private function protectedEnd(string $html, int $offset): ?array
    {
        $found = null;

        foreach ([
            '<!--' => '-->',
            '{{--' => '--}}',
            '<?php' => '?>',
            '@php' => '@endphp',
        ] as $open => $close) {
            $pos = stripos($html, $open, $offset);
            if ($pos !== false && ($found === null || $pos < $found[0])) {
                $found = [$pos, $open, $close];
            }
        }

        foreach (['<script' => '</script>', '<style' => '</style>'] as $open => $close) {
            $pos = stripos($html, $open, $offset);
            if ($pos === false || ! $this->isWordBoundary($html, $pos + strlen($open))) {
                continue;
            }
            if ($found === null || $pos < $found[0]) {
                $found = [$pos, $open, $close];
            }
        }

        if ($found === null) {
            return null;
        }

        $closePos = stripos($html, $found[2], $found[0] + 1);
        $end = $closePos === false ? strlen($html) : $closePos + strlen($found[2]);

        return [$found[0], $end];
    }

    private function isWordBoundary(string $html, int $offset): bool
    {
        $char = $html[$offset] ?? '';

        return $char === '' || preg_match('/[A-Za-z0-9_-]/', $char) !== 1;
    }

    private function compileMarkup(string $html): string
    {
        $out = '';
        $offset = 0;
        $length = strlen($html);

        while ($offset < $length) {
            $start = strpos($html, '<', $offset);

            if ($start === false) {
                $out .= substr($html, $offset);
                break;
            }

            $out .= substr($html, $offset, $start - $offset);

            // A "<" that cannot open a tag is text (for example "a < b").
            if (preg_match('/[a-zA-Z\/!?]/', $html[$start + 1] ?? '') !== 1) {
                $out .= '<';
                $offset = $start + 1;
                continue;
            }

            $end = $this->tagEnd($html, $start);

            if ($end === null) {
                $out .= substr($html, $start);
                break;
            }

            $out .= $this->compileTag(substr($html, $start, $end - $start + 1));
            $offset = $end + 1;
        }

        return $out;
    }

    private function tagEnd(string $html, int $start): ?int
    {
        $quote = null;
        $length = strlen($html);

        for ($i = $start + 1; $i < $length; $i++) {
            $char = $html[$i];

            if ($quote !== null) {
                if ($char === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;
                continue;
            }

            if ($char === '{' && ($html[$i + 1] ?? '') === '{') {
                $close = strpos($html, '}}', $i + 2);
                if ($close === false) {
                    return null;
                }
                $i = $close + 1;
                continue;
            }

            if ($char === '{' && substr($html, $i, 3) === '{!!') {
                $close = strpos($html, '!!}', $i + 3);
                if ($close === false) {
                    return null;
                }
                $i = $close + 2;
                continue;
            }

            // Blade directives can contain ">" inside their parentheses.
            if ($char === '@' && preg_match('/[a-zA-Z]/', $html[$i + 1] ?? '') === 1) {
                $open = strpos($html, '(', $i);
                if ($open !== false) {
                    $depth = 0;
                    for ($j = $open; $j < $length; $j++) {
                        if ($html[$j] === '(') {
                            $depth++;
                        } elseif ($html[$j] === ')') {
                            $depth--;
                            if ($depth === 0) {
                                break;
                            }
                        }
                    }
                    if ($j < $length) {
                        $i = $j;
                        continue;
                    }
                }
            }

            if ($char === '>') {
                return $i;
            }
        }

        return null;
    }

    private function compileTag(string $tag): string
    {
        // Comments, doctypes, processing instructions and closing tags are not
        // rewrite targets. A Blade directive anywhere in the tag is dynamic.
        if (preg_match('/^(?:<!--|<!|\?|<\/)/', $tag) === 1 || str_contains($tag, '@')) {
            return $tag;
        }

        if (! preg_match('/\s+style="([^"]*)"/s', $tag, $match, PREG_OFFSET_CAPTURE)) {
            return $tag;
        }

        $value = $match[1][0];

        if (! $this->isStaticValue($value)) {
            return $tag;
        }

        $declaration = $this->normalize($value);

        if ($declaration === '') {
            return $tag;
        }

        if (! str_ends_with($declaration, ';')) {
            $declaration .= ';';
        }

        // A dynamic class cannot be extended safely; leave the whole tag for a
        // targeted edit instead of dropping the style and inventing a class.
        if (preg_match('/\sclass=(["\'])(.*?)\1/s', $tag, $classMatch, PREG_OFFSET_CAPTURE) === 1) {
            if (str_contains($classMatch[2][0], '{{') || str_contains($classMatch[2][0], '{!!')) {
                return $tag;
            }
        }

        $class = $this->rules[$declaration] ??= 'csp-s' . substr(sha1($declaration), 0, 8);
        $tag = substr_replace($tag, '', $match[0][1], strlen($match[0][0]));

        // Extend an existing class attribute in place, preserving its quote
        // style. Matching both quote styles prevents a second class attribute.
        if (preg_match('/\sclass=(["\'])(.*?)\1/s', $tag, $classMatch, PREG_OFFSET_CAPTURE) === 1) {
            $quote = $classMatch[1][0];
            $existing = trim($classMatch[2][0]);
            $value = $existing === '' ? $class : $existing . ' ' . $class;

            return substr_replace(
                $tag,
                ' class=' . $quote . $value . $quote,
                $classMatch[0][1],
                strlen($classMatch[0][0])
            );
        }

        return (string) preg_replace(
            '/^<([a-zA-Z][a-zA-Z0-9:-]*)/',
            '<$1 class="' . $class . '"',
            $tag,
            1
        );
    }

    private function isStaticValue(string $value): bool
    {
        $value = trim($value);

        return $value !== ''
            && str_contains($value, ':')
            && preg_match('/[<>{}@\\\\]/', $value) !== 1
            && str_contains($value, '{{') === false
            && str_contains($value, '{!!') === false;
    }

    /**
     * Collapses formatting whitespace outside quoted CSS strings so a
     * multi-line attribute and its one-line form share one class.
     */
    private function normalize(string $value): string
    {
        $value = trim($value);
        $out = '';
        $quote = null;
        $pendingSpace = false;
        $length = strlen($value);

        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];

            if ($quote !== null) {
                $out .= $char;
                if ($char === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($char === "'" || $char === '"') {
                if ($pendingSpace && $out !== '') {
                    $out .= ' ';
                }
                $pendingSpace = false;
                $quote = $char;
                $out .= $char;
                continue;
            }

            if (ctype_space($char)) {
                $pendingSpace = true;
                continue;
            }

            if ($pendingSpace && $out !== '') {
                $out .= ' ';
            }
            $pendingSpace = false;
            $out .= $char;
        }

        return rtrim($out);
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return $this->rules;
    }

    public function stylesheet(): string
    {
        $rules = $this->rules;
        ksort($rules);
        $css = "/* Generated by scripts/csp/compile-inline-styles.php. Do not edit by hand. */\n";

        foreach ($rules as $declaration => $class) {
            $css .= '.' . $class . ' { ' . $declaration . " }\n";
        }

        return $css;
    }
}
```

There is no forced `!important`. If a visual check shows a declaration lost the cascade, fix that declaration deliberately (usually by using an existing component/utility class) and record it; do not add `!important` to every rule.

The scanner never treats `<script>`, `<style>`, HTML comments, Blade comments, `@php` blocks or `<?php ?>` blocks as markup, and it never edits a tag that contains a Blade directive, a dynamic class or a style value outside the strict static grammar. Those are reported as skipped and fixed by targeted, reviewed edits in Step 7. The compiler must not be extended with a fallback that guesses at dynamic values.

- [ ] **Step 4: Run the unit tests and confirm they pass**

```bash
cd company59-cms
php artisan test --filter=InlineStyleCompilerTest
```

Expected: `PASS` with all compiler tests.

- [ ] **Step 5: Add the dry-run/apply driver**

Create `company59-cms/scripts/csp/compile-inline-styles.php`:

```php
<?php

require __DIR__ . '/../../vendor/autoload.php';

$root = dirname(__DIR__, 2);
$views = $root . '/resources/views';
$cssDir = $root . '/public/css/modules';
$cssPath = $cssDir . '/csp-inline.css';
$proposedRoot = dirname($root) . '/docs/evidence/cutover-2026-11-18/csp-proposed';
$write = in_array('--write', $argv, true);
$compiler = new App\Support\Csp\InlineStyleCompiler();
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($views, FilesystemIterator::SKIP_DOTS)
);
$changed = 0;
$dynamic = 0;

foreach ($files as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }

    $html = (string) file_get_contents($file->getPathname());

    preg_match_all('/\s+style="([^"]*)"/s', $html, $values);
    foreach ($values[1] as $value) {
        if (str_contains($value, '{{') || str_contains($value, '{!!') || str_contains($value, '@')) {
            $dynamic++;
        }
    }

    $new = $compiler->compile($html);
    if ($new === $html) {
        continue;
    }

    $changed++;
    $relative = substr($file->getPathname(), strlen($root) + 1);

    if ($write) {
        file_put_contents($file->getPathname(), $new);
        continue;
    }

    $target = $proposedRoot . '/' . $relative;
    if (! is_dir(dirname($target))) {
        mkdir(dirname($target), 0755, true);
    }
    file_put_contents($target, $new);
}

if ($write) {
    if (! is_dir($cssDir)) {
        mkdir($cssDir, 0755, true);
    }
    file_put_contents($cssPath, $compiler->stylesheet());
} else {
    echo "review: git diff --no-index -- resources/views ../docs/evidence/cutover-2026-11-18/csp-proposed\n";
}

echo "files changed: {$changed}\n";
echo "rules: " . count($compiler->rules()) . "\n";
echo "dynamic style attributes left: {$dynamic}\n";
echo $write ? "applied\n" : "dry run: review the proposal diff before --write\n";
```

`@` is skipped because Blade directives inside an attribute are as dynamic as `{{ }}`; the targeted list covers them. The dry run writes the proposed file tree under `docs/evidence/cutover-2026-11-18/csp-proposed/` so the change is reviewed as a real diff before anything is written. It is evidence, not a committed artifact.

- [ ] **Step 6: Dry-run and reconcile the inventory**

```bash
cd company59-cms
set -o pipefail
php scripts/csp/compile-inline-styles.php 2>&1 | tee ../docs/evidence/cutover-2026-11-18/csp-dry-run.txt
grep -rE 'style="[^"]+"' resources/views | wc -l
set +e
git diff --no-index -- resources/views ../docs/evidence/cutover-2026-11-18/csp-proposed \
  > ../docs/evidence/cutover-2026-11-18/csp-proposed.diff
DIFF_STATUS=$?
set -e
test "$DIFF_STATUS" -eq 1
wc -l ../docs/evidence/cutover-2026-11-18/csp-proposed.diff
```

Expected: a `files changed` count, a `dynamic style attributes left` count and a non-empty proposed diff. **Read the whole diff before writing.** Every hunk must be either a removed static `style="…"` attribute or the matching `class="… csp-s…"` insertion; anything else is a scanner bug, not a template to fix by hand. Do **not** assert 89/9 from the old plan. Use the dry-run count as the authoritative inventory; if the number differs from `grep`, reconcile before writing. Save the list of dynamic files:

```bash
grep -rnE 'style="[^"]*(\{\{|\{!!|@)' resources/views | tee ../docs/evidence/cutover-2026-11-18/csp-dynamic-list.txt
```

A dynamic attribute that is not in the targeted table below stops the codemod.

- [ ] **Step 7: Apply the reviewed proposal, then make the targeted edits**

```bash
cd company59-cms
test -s ../docs/evidence/cutover-2026-11-18/csp-proposed.diff
php scripts/csp/compile-inline-styles.php --write
php scripts/csp/compile-inline-styles.php | tee ../docs/evidence/cutover-2026-11-18/csp-post-write.txt
git diff --stat
git diff --check
rm -rf ../docs/evidence/cutover-2026-11-18/csp-proposed
```

Expected: the second run is `files changed: 0`; `public/css/modules/csp-inline.css` exists; `git diff --stat` shows only Blade files plus generated CSS, matching the reviewed proposal; `git diff --check` is silent. If a file outside the reviewed proposal changed, revert it and treat it as a scanner bug. Then replace the dynamic attributes deliberately:

| File:line | Replacement |
|---|---|
| `admin/banners/index.blade.php:161` | `<div class="banner-preview-box" data-csp-style="background-image: url('{{ $page['effective_img_url'] }}');">` |
| `admin/categories/index.blade.php:79` | `class="badge module-badge module-badge-{{ $c->module_type }}"`; add `.module-badge`/`.module-badge-*` rules to `public/css/admin.css` (preserve the existing badge classes) |
| `admin/components/image-uploader.blade.php:41-44` | `class="dropzone-content image-dropzone {{ $currentValue ? 'd-none' : 'flex' }}"`; add `.image-dropzone` layout rules to `public/css/modules/components.css` |
| `admin/components/image-uploader.blade.php:67-72` | `class="preview-container image-preview {{ $currentValue ? 'flex' : 'd-none' }}"`; add `.image-preview` layout rules to `public/css/modules/components.css` |
| `admin/recruitment/index.blade.php:52` | `<span data-csp-style="color: {{ $isExpired ? '#ef4444' : '#16a34a' }};">` |
| `admin/users/index.blade.php:103` | `data-csp-style="padding: 0.25rem 0.5rem; font-size: 0.75rem; {{ (int) $u->status === 1 ? 'background:#f59e0b;color:#fff;' : '' }}"` |
| `frontend/home/partials/video-showcase.blade.php:28` | `data-csp-style="{{ $index === 0 ? 'opacity: 1; z-index: 2;' : 'opacity: 0; z-index: 1; pointer-events: none;' }}"` |
| `frontend/home/partials/video-showcase.blade.php:75` | `<div class="progress-bar-fill" data-csp-style="width: {{ $vStat['percent'] ?? '100' }}%;"></div>` |

The image-uploader rows previously dropped `dropzone-content` and `preview-container`; the classes above preserve them. Edit the whole multi-line tag, not just the first line. `data-csp-style` values must not contain a literal `;` except as a declaration separator; a URL with a semicolon needs a dedicated class or CSS variable.

After this step:

```bash
cd company59-cms
php scripts/csp/compile-inline-styles.php
grep -rnE 'style="[^"]+"' resources/views || echo "NO NON-EMPTY DOUBLE-QUOTED INLINE STYLE ATTRIBUTES"
grep -rnE "style='[^']+'" resources/views || echo "NO NON-EMPTY SINGLE-QUOTED INLINE STYLE ATTRIBUTES"
```

Expected: `files changed: 0`; no non-empty static `style=""` remains (empty `style=""` in comments is allowed); no non-empty single-quoted `style='…'` remains, because the compiler intentionally leaves those for a reviewed edit. If either grep prints a file, edit that tag in the same commit and re-run.

- [ ] **Step 8: Load the generated CSS and the dynamic-style helper**

Add to both layouts **after** the existing `utilities.css` link, so the generated classes load last:

```blade
<link rel="stylesheet" href="{{ asset_versioned('css/modules/csp-inline.css') }}">
```

Create `company59-cms/public/js/csp-inline-style.js`:

```js
(function () {
  'use strict';

  function apply(root) {
    (root || document).querySelectorAll('[data-csp-style]').forEach(function (el) {
      el.getAttribute('data-csp-style').split(';').forEach(function (declaration) {
        var split = declaration.indexOf(':');
        if (split < 1) { return; }
        var property = declaration.slice(0, split).trim();
        var value = declaration.slice(split + 1).trim();
        if (property && value) { el.style.setProperty(property, value); }
      });
      el.removeAttribute('data-csp-style');
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { apply(document); });
  } else {
    apply(document);
  }

  window.applyCspStyles = apply;
})();
```

Add `<script src="{{ asset_versioned('js/csp-inline-style.js') }}" defer></script>` to the end of both layouts, next to `csp-actions.js`. Programmatic CSSOM (`el.style.setProperty`) is not blocked by CSP; the `data-csp-style` attribute is inert without the script.

- [ ] **Step 9: Nonce the seven remaining `<style>` blocks**

Change each opening tag to `<style nonce="{{ csp_nonce() }}">`:

```text
resources/views/admin/change-password.blade.php:7
resources/views/admin/dashboard.blade.php:7
resources/views/admin/audit_logs/index.blade.php:7
resources/views/admin/banners/index.blade.php:7
resources/views/admin/components/image-uploader.blade.php:207
resources/views/admin/mfa/challenge.blade.php:8
resources/views/api/docs.blade.php:15
```

`resources/views/frontend/layouts/main.blade.php:141` already carries the nonce.

- [ ] **Step 10: Add the nonce to `style-src` and document the transitional semantics**

Modify `SecurityHeaders::policy()`:

```php
$styleSources = ["'self'", "'nonce-" . $nonce . "'"];
if ((bool) config('security.csp.style_unsafe_inline', true)) {
    $styleSources[] = "'unsafe-inline'";
}
```

Add a feature assertion to `CspStaticGuardTest`:

```php
public function test_style_src_carries_a_nonce(): void
{
    $policy = app(\App\Http\Middleware\SecurityHeaders::class)->policy();
    $this->assertMatchesRegularExpression("/style-src [^;]*'nonce-[A-Za-z0-9+\\/_-]{16,128}={0,2}'/", $policy);
}
```

Run:

```bash
cd company59-cms
php artisan test --filter=CspStaticGuardTest
```

Expected: `PASS`. The existing `test_security_headers_have_no_script_unsafe_inline_source` still passes because the only literal `'unsafe-inline'` remains the style residual.

Add a comment beside the flag explaining that a nonce makes `'unsafe-inline'` inert in CSP2+ browsers, so the flag is only a reporting/rollback marker and cannot re-permit inline styles while the nonce is present.

- [ ] **Step 11: Tighten the guard test to zero and assert stylesheet order**

Change `test_inline_style_attribute_count_does_not_regress` to assert exactly zero non-empty `style=""` attributes:

```php
$count = 0;
foreach ($this->bladeFiles() as $path) {
    $contents = (string) file_get_contents($path);
    $count += preg_match_all('/style="[^"]+"/', $contents);
}
$this->assertSame(0, $count, "Inline style attributes remain: {$count}. Migrate them before enforcing CSP.");
```

Add a static cascade assertion to both layouts:

```php
$css = (string) file_get_contents(base_path('resources/views/frontend/layouts/main.blade.php'));
$this->assertGreaterThan(
    strpos($css, "asset_versioned('css/modules/utilities.css')"),
    strpos($css, "asset_versioned('css/modules/csp-inline.css')"),
    'csp-inline.css must load after utilities.css.'
);
```

Run:

```bash
cd company59-cms
php artisan test --filter=CspStaticGuardTest
```

Expected: `PASS` with count 0. If it fails, the remaining count is the exact number of attributes to migrate; do not lower the assertion.

- [ ] **Step 12: Commit the candidate, then test the committed tree**

Commit first so the suite and the evidence file refer to a real commit, not an uncommitted worktree. Do not tag until the test passes.

```bash
cd "D:/Web 59"
git add company59-cms/app/Http/Middleware/SecurityHeaders.php \
  company59-cms/app/Support/Csp/InlineStyleCompiler.php \
  company59-cms/scripts/csp/compile-inline-styles.php \
  company59-cms/public/css/modules/csp-inline.css \
  company59-cms/public/css/modules/components.css \
  company59-cms/public/css/admin.css \
  company59-cms/public/js/csp-inline-style.js \
  company59-cms/tests/Unit/InlineStyleCompilerTest.php \
  company59-cms/tests/Feature/CspStaticGuardTest.php \
  company59-cms/resources/views \
  company59-cms/database/seeders/demo-content-manifest.php
git commit -m "feat(csp): migrate inline styles to nonced stylesheet and enforce policy"
SHA=$(git rev-parse HEAD)
cd company59-cms
mkdir -p ../docs/evidence/cutover-2026-11-18/tests
set -o pipefail
php artisan test --compact 2>&1 | tee "../docs/evidence/cutover-2026-11-18/tests/candidate-sqlite-local-php82-$SHA.txt"
STATUS=${PIPESTATUS[0]}
echo "exit=$STATUS" | tee -a "../docs/evidence/cutover-2026-11-18/tests/candidate-sqlite-local-php82-$SHA.txt"
test "$STATUS" -eq 0
```

Expected: `exit=0` and the full output retained; the filename contains the committed SHA. If the suite fails, fix it with a new commit and re-run; never tag a failing commit.

- [ ] **Step 13: Tag and verify CI for the exact SHA**

```bash
cd "D:/Web 59"
test -z "$(git status --porcelain --untracked-files=no)"
git tag -a release-2026-11-18 -m "Company 59 CMS release 2026-11-18"
RELEASE_SHA=$(git rev-parse release-2026-11-18^{commit})
BASELINE_SHA=$(git rev-parse 41a5f9a^{commit})
test "${#BASELINE_SHA}" -eq 40
mkdir -p docs/evidence/cutover-2026-11-18/release
echo "$RELEASE_SHA" | tee docs/evidence/cutover-2026-11-18/release/release-sha.txt
printf 'release_tag=release-2026-11-18\nrelease_sha=%s\nbaseline_sha=%s\ncomposer_lock_sha256=%s\nod14_manifest_sha256=%s\nod14_status=%s\n' \
  "$RELEASE_SHA" \
  "$BASELINE_SHA" \
  "$(sha256sum company59-cms/composer.lock | cut -d' ' -f1)" \
  "$(sha256sum company59-cms/database/seeders/demo-content-manifest.php | cut -d' ' -f1)" \
  "$(php -r '$m = require "company59-cms/database/seeders/demo-content-manifest.php"; echo (($m["owner_decision"]["status"] ?? "pending") === "approved") ? "approved" : "pending";')" \
  > docs/evidence/cutover-2026-11-18/release/release-manifest.txt
git push origin "HEAD:refs/heads/release/2026-11-18"
git push origin release-2026-11-18
```

Then verify CI and secret-scan for `$RELEASE_SHA` as in Task 2 Step 7 and Task 3 Step 4. Expected: both workflows green on that exact SHA. Do not deploy a SHA that is not green.

- [ ] **Step 14: Deploy the exact candidate SHA to staging**

This is a second staging deployment; it must use `$RELEASE_SHA` and the same path contract.

```bash
ROOT=/var/www/company59-staging
export EV=$ROOT/shared/evidence/2026-11-18
mkdir -p "$EV/release"
# From the workstation, copy the release identity files first:
# scp -r docs/evidence/cutover-2026-11-18/release/. deploy@staging.company59.vn:$EV/release/
RELEASE_SHA=$(cat "$EV/release/release-sha.txt")
RELEASE=$ROOT/releases/$RELEASE_SHA
mkdir -p "$ROOT/releases"
if [ ! -d "$RELEASE/.git" ]; then
  git clone https://github.com/haibui204-dev/company59vn-cms.git "$RELEASE"
fi
cd "$RELEASE"
git checkout -f "$RELEASE_SHA"
test "$(git rev-parse HEAD)" = "$RELEASE_SHA"
# Link the shared env/storage before composer scripts boot the application.
ln -sfn "$ROOT/shared/company59-cms/.env" "$RELEASE/company59-cms/.env"
rm -rf "$RELEASE/company59-cms/storage"
ln -sfn "$ROOT/shared/company59-cms/storage" "$RELEASE/company59-cms/storage"
cd "$RELEASE/company59-cms"
composer install --no-dev --optimize-autoloader --no-interaction
composer audit --locked | tee "$EV/candidate-composer-audit.txt"
php artisan migrate --force --pretend | tee "$EV/candidate-migrate-pretend.txt"
php artisan migrate --force | tee "$EV/candidate-migrate.txt"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
ln -sfn "$RELEASE" "$ROOT/current"
sudo systemctl reload php8.3-fpm
cd "$ROOT/current/company59-cms"
test "$(git rev-parse HEAD)" = "$RELEASE_SHA"
sha256sum composer.lock | tee "$EV/candidate-composer-lock.sha256"
test -f public/css/modules/csp-inline.css
test -f public/js/csp-inline-style.js
```

Expected: SHA and lock hash match the release manifest; both generated assets exist. Do not edit files on the host after checkout; if a hotfix is needed, build a new commit/tag and repeat. Staging is not production and may serve during this deploy; for zero exposure, put it down before the symlink switch and up before Step 15. Production never uses this shortcut.

- [ ] **Step 15: Report-only sweep with the deliberate transitional policy**

State A: report-only header, nonce present, `'unsafe-inline'` still in the policy string. Because the nonce is present, browsers ignore `'unsafe-inline'`; report-only means nothing is blocked, and the violation reports show every remaining inline style. This is the violation-collection phase, not a style allowance.

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
# set both values in the shared env (use the secret manager, not echo)
# CSP_REPORT_ONLY=true
# CSP_STYLE_UNSAFE_INLINE=true
cd "$APP"
php artisan config:clear && php artisan config:cache
sudo systemctl reload php8.3-fpm
curl -sSI https://staging.company59.vn/ | grep -i '^content-security-policy' | tee "$EV/csp-report-only-state-a.txt"
```

Expected: `Content-Security-Policy-Report-Only` and `style-src 'self' 'nonce-...' 'unsafe-inline'` (the literal string is present but inert because of the nonce). Repeat the browser matrix from Task 4 Step 16 (the URL list and checks only) and save to `staging/csp-report-only-state-a/`. Expected: 0 blocking failures; report-only violations are collected and listed.

State B: report-only, `CSP_STYLE_UNSAFE_INLINE=false`:

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
# CSP_REPORT_ONLY=true
# CSP_STYLE_UNSAFE_INLINE=false
cd "$APP"
php artisan config:clear && php artisan config:cache
sudo systemctl reload php8.3-fpm
curl -sSI https://staging.company59.vn/ | grep -i '^content-security-policy' | tee "$EV/csp-report-only-state-b.txt"
```

Expected: `Content-Security-Policy-Report-Only` and `style-src 'self' 'nonce-...'` with **no** `'unsafe-inline'`. Repeat the browser matrix and save to `staging/csp-report-only-state-b/`. Expected: 0 CSP violations and no visual diff. Any violation is fixed in a new commit and the whole candidate step repeats; do not deploy an untested hotfix.

- [ ] **Step 16: Flip to the enforcing header on the same release**

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
RELEASE_SHA=$(cat "$EV/release/release-sha.txt")
# CSP_REPORT_ONLY=false
# CSP_STYLE_UNSAFE_INLINE=false
cd "$APP"
php artisan config:clear && php artisan config:cache
sudo systemctl reload php8.3-fpm
curl -sSI https://staging.company59.vn/ | grep -i '^content-security-policy:' | tee "$EV/csp-enforcing-header.txt"
php artisan deploy:verify --full --strict; echo "strict exit: $?"
test "$(git -C "$ROOT/current" rev-parse HEAD)" = "$RELEASE_SHA"
```

Expected header: `Content-Security-Policy:` (not `Report-Only`), `script-src` has a nonce and no `'unsafe-inline'`, `style-src 'self' 'nonce-...'` with no `'unsafe-inline'`. Expected command output: no warnings, `✔ ALL PRODUCTION READINESS CHECKS PASSED.` and `strict exit: 0`. Save the strict output and the SHA proof in `csp/`.

- [ ] **Step 17: Re-run the editor/superadmin XSS matrix and public forms**

Repeat the payload matrix from `docs/security/csp-policy.md` §"Enforcing the policy" (steps 1–4): editor and superadmin save titles/bodies containing `<script>`, `javascript:`, `data:` and protocol-relative URLs; confirm the sanitizer rejects/escapes them and no CSP violation appears. Submit the contact form and a CV upload; confirm the acknowledgement queue jobs run and the admin notification arrives. Test MFA enrolment, challenge and a recovery-code login with a dedicated test account; do not print the TOTP secret or recovery codes in evidence.

Expected: 0 console violations, 0 unexpected 5xx, queue `jobs` drains, `failed_jobs` empty, MFA flow passes.

- [ ] **Step 18: Record the rollback one-liner and restore enforcement for handover**

```bash
ROOT=/var/www/company59-staging
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18
# rollback: header returns to report-only; this is the real one-line rollback
# CSP_REPORT_ONLY=true
cd "$APP"
php artisan config:cache
sudo systemctl reload php8.3-fpm
curl -sSI https://staging.company59.vn/ | grep -i '^content-security-policy' | tee "$EV/csp-rollback-report-only.txt"
```

Expected: header returns to `Content-Security-Policy-Report-Only`. **Do not claim** that setting `CSP_STYLE_UNSAFE_INLINE=true` re-permits inline styles while the nonce is present and the header is enforcing; it does not. Restore `CSP_REPORT_ONLY=false` and `CSP_STYLE_UNSAFE_INLINE=false`, re-cache, reload FPM, confirm the enforcing header again, and record the rehearsal in `csp/rollback.txt`.

- [ ] **Step 19: Commit only the evidence**

```bash
cd "D:/Web 59"
git add docs/evidence/cutover-2026-11-18
git commit -m "docs(ops): record CSP staging sweep for release-2026-11-18"
```

Do not amend the tagged release commit. Evidence commits are separate and do not change `RELEASE_SHA`.

---

### Task 6: Production preflight, verified backup, and secret rotation

**Files:**
- Reference: `company59-cms/.env.production.example:9`, `:20-21`, `:37-44`, `:46-65`, `:72-73`, `:81-84`, `:90-91`
- Server-only: `/etc/company59/secrets/production.env`, `/etc/company59/secrets/admin-password.txt`, `/etc/company59/secrets/db-app-password.txt`, `/etc/company59/secrets/mysql-production.cnf`, `/etc/company59/secrets/production.env.previous`
- No repository file may contain the values.

**Interfaces:**
- Consumes: Task 5 `RELEASE_SHA` + green CI, OD-12/OD-13/OD-14/OD-15 written approvals, Task 4 host/path pattern.
- Produces: an authenticated, authorized, frozen production host with a verified encrypted backup; rotated APP_KEY/admin/DB/mail credentials; `MFA_ENABLED=true`; an env rollback copy. No migration or content seed happens until Task 7.

- [ ] **Step 1: Confirm authorization and authenticate the operator before any write**

From the workstation, copy the signed decision record and the release manifest to the host evidence directory (never copy secrets):

```bash
ssh deploy@company59.vn 'sudo install -d -m 750 -o deploy -g www-data /var/www/company59/shared/evidence/2026-11-18-production/release'
scp docs/evidence/cutover-2026-11-18/go-no-go.md \
  deploy@company59.vn:/var/www/company59/shared/evidence/2026-11-18-production/
scp docs/evidence/cutover-2026-11-18/release/release-manifest.txt \
  docs/evidence/cutover-2026-11-18/release/release-sha.txt \
  deploy@company59.vn:/var/www/company59/shared/evidence/2026-11-18-production/release/
```

Expected: the manifest lands at `$EV/release/release-manifest.txt` (the only path every later step reads). A recursive `scp -r release` into an existing directory can create `release/release/`; copy the named files instead.

Then, on the production host:

```bash
cd /var/www/company59
export EV=/var/www/company59/shared/evidence/2026-11-18-production
grep -n 'OD-12\|OD-13\|OD-14\|OD-15' "$EV/go-no-go.md"
ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub
sudo sshd -T | grep -E '^(pubkeyauthentication|passwordauthentication|permitrootlogin)'
whoami
sudo -l | tee "$EV/operator-sudo-scope.txt"
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
test -n "$RELEASE_SHA"
git -C /var/www/company59/current rev-parse HEAD | tee "$EV/previous-sha.txt"
```

Expected: OD-12/OD-13/OD-14/OD-15 each `approved` with a date, approver and scope; the SSH host-key fingerprint matches the recorded value; `pubkeyauthentication yes`, `passwordauthentication no`, `permitrootlogin no`; `whoami` is `deploy` (not root); `sudo -l` shows only the documented commands; `RELEASE_SHA` is the tagged candidate. The previous SHA is the current production release, not `RELEASE_SHA`. If any decision is `pending`, the SHA is missing, or `RELEASE_SHA` equals the previous SHA, stop: production is NO-GO and no command below may run.

Also stop if the rollback target is missing or cannot boot. A symlink swap to a directory without `vendor/` is not a rollback:

```bash
set -euo pipefail
ROOT=/var/www/company59
export EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
case "$RELEASE_SHA" in ''|*[!0-9a-f]*) echo "FAIL: release_sha is not hex"; exit 1;; esac
test "${#RELEASE_SHA}" -eq 40
PREV=$(cat "$EV/previous-sha.txt")
test "${#PREV}" -eq 40
test -d "$ROOT/releases/$PREV/company59-cms" || { echo "FAIL: rollback release $PREV missing"; exit 1; }
test -f "$ROOT/releases/$PREV/company59-cms/artisan"
test -f "$ROOT/releases/$PREV/company59-cms/vendor/autoload.php"
test "$(git -C "$ROOT/releases/$PREV" rev-parse HEAD)" = "$PREV"
git -C "$ROOT/releases/$PREV" status --porcelain --untracked-files=no | tee "$EV/rollback-release-status.txt"
test ! -s "$EV/rollback-release-status.txt"
```

Expected: a full 40-hex `RELEASE_SHA`, a full `PREV`, and a clean, installed rollback release. If `$ROOT/releases/$PREV` is absent (the old tree was a single directory), stop and prepare it from Task 4 Step 3's procedure before any production write; the previous code must be runnable before the candidate is installed.

**Root-owned handoff helper (install once).** `deploy` cannot read the root `0600` secrets or create a `mktemp` file in `/etc/company59/secrets`, so every privileged env/DB operation goes through one root-owned helper. It is the only secret-reading path; do not add a `cat`/`sed`/`mktemp` grant for the secrets directory.

Create `/usr/local/sbin/company59-env` as root:

```bash
#!/usr/bin/env bash
set -euo pipefail
umask 077
SECRETS=/etc/company59/secrets
ENV=$SECRETS/production.env
ROOT=/var/www/company59
ACTIVE=$ROOT/shared/company59-cms/.env
CNF=$SECRETS/mysql-production.cnf

fingerprint() {
  grep -E '^(APP_KEY|DB_PASSWORD|MAIL_PASSWORD|CSP_REPORT_ONLY|CSP_STYLE_UNSAFE_INLINE|MFA_ENABLED|TRUSTED_PROXIES|TRUSTED_HOSTS)=' "$1" \
    | sort | sha256sum | cut -d' ' -f1
}

case "${1:-}" in
  sync)
    # Adopt an existing active APP_KEY only when the authoritative env has none.
    # Never overwrite a key that is already in production.env (MFA/session data).
    if ! grep -q '^APP_KEY=base64:' "$ENV" && grep -q '^APP_KEY=base64:' "$ACTIVE"; then
      key=$(grep -m1 '^APP_KEY=' "$ACTIVE")
      tmp=$(mktemp "$SECRETS/env.XXXXXX")
      trap 'shred -u "$tmp" 2>/dev/null || rm -f "$tmp"' EXIT
      { cat "$ENV"; printf '%s\n' "$key"; } > "$tmp"
      install -m 600 -o root -g root "$tmp" "$ENV"
      shred -u "$tmp"
    fi
    install -m 640 -o deploy -g www-data "$ENV" "$ACTIVE"
    [ "$(fingerprint "$ENV")" = "$(fingerprint "$ACTIVE")" ]
    echo "env synced (fingerprints match)"
    ;;
  import-key)
    key=$(grep -m1 '^APP_KEY=' "$ACTIVE" || true)
    [[ $key == APP_KEY=base64:* ]] || { echo "FAIL: active APP_KEY missing"; exit 1; }
    tmp=$(mktemp "$SECRETS/env.XXXXXX")
    trap 'shred -u "$tmp" 2>/dev/null || rm -f "$tmp"' EXIT
    { grep -v '^APP_KEY=' "$ENV" || true; printf '%s\n' "$key"; } > "$tmp"
    install -m 600 -o root -g root "$tmp" "$ENV"
    echo "APP_KEY imported into production.env"
    ;;
  rotate-db)
    pass=$(cat "$SECRETS/db-app-password.txt")
    [[ $pass =~ ^[[:alnum:]]{32}$ ]] || { echo "FAIL: db password must be 32 alphanumeric"; exit 1; }
    [[ $(grep -m1 '^DB_PASSWORD=' "$ENV" | cut -d= -f2-) == "$pass" ]] \
      || { echo "FAIL: production.env DB_PASSWORD is stale; update it before rotating"; exit 1; }
    printf "ALTER USER 'company59_app'@'127.0.0.1' IDENTIFIED BY '%s';\nFLUSH PRIVILEGES;\n" "$pass" \
      | mysql --defaults-extra-file="$CNF"
    install -m 640 -o deploy -g www-data "$ENV" "$ACTIVE"
    [ "$(fingerprint "$ENV")" = "$(fingerprint "$ACTIVE")" ]
    shred -u "$SECRETS/db-app-password.txt"
    echo "db password rotated, env synced, password file destroyed"
    ;;
  verify)
    [ "$(fingerprint "$ENV")" = "$(fingerprint "$ACTIVE")" ] || { echo "FAIL: env drift"; exit 1; }
    echo "env fingerprints match"
    ;;
  check-key)
    a=$(grep -m1 '^APP_KEY=' "$ENV" || true)
    b=$(grep -m1 '^APP_KEY=' "$ACTIVE" || true)
    if [ -n "$a" ] && [ -n "$b" ] && [ "$a" != "$b" ]; then
      echo "FAIL: APP_KEY differs between production.env and the active env"; exit 1
    fi
    echo "APP_KEY compatible (one side empty, or both equal)"
    ;;
  restore-previous)
    install -m 640 -o deploy -g www-data "$SECRETS/production.env.previous" "$ACTIVE"
    [ "$(fingerprint "$SECRETS/production.env.previous")" = "$(fingerprint "$ACTIVE")" ]
    echo "previous env restored"
    ;;
  restore-db)
    pass=$(grep -m1 '^DB_PASSWORD=' "$SECRETS/production.env.previous" | cut -d= -f2-)
    [[ -n $pass && $pass != *"'"* && $pass != *'\'* ]] \
      || { echo "FAIL: previous DB password is empty or cannot be safely quoted"; exit 1; }
    printf "ALTER USER 'company59_app'@'127.0.0.1' IDENTIFIED BY '%s';\nFLUSH PRIVILEGES;\n" "$pass" \
      | mysql --defaults-extra-file="$CNF"
    echo "db user restored to previous env password"
    ;;
  *)
    echo "usage: company59-env {sync|import-key|rotate-db|verify|check-key|restore-previous|restore-db}"; exit 2;;
esac
```

Install it and grant only the subcommands plus the admin-password read/destroy:

```bash
sudo chown root:root /usr/local/sbin/company59-env
sudo chmod 750 /usr/local/sbin/company59-env
printf '%s\n' \
  'deploy ALL=(root) NOPASSWD: /usr/local/sbin/company59-env sync, /usr/local/sbin/company59-env import-key, /usr/local/sbin/company59-env rotate-db, /usr/local/sbin/company59-env verify, /usr/local/sbin/company59-env check-key, /usr/local/sbin/company59-env restore-previous, /usr/local/sbin/company59-env restore-db, /usr/bin/cat /etc/company59/secrets/admin-password.txt, /usr/bin/shred -u /etc/company59/secrets/admin-password.txt' \
  | sudo tee /etc/sudoers.d/company59-deploy >/dev/null
sudo chmod 440 /etc/sudoers.d/company59-deploy
sudo visudo -cf /etc/sudoers.d/company59-deploy
sudo -n -l /usr/local/sbin/company59-env | tee "$EV/company59-env-sudo-scope.txt"
```

Expected: the helper is `750 root:root`; `sudo -n -l` lists exactly the nine entries and no wildcard; the script refuses an unknown subcommand. If the script or the sudoers file is missing, every later `sudo -n /usr/local/sbin/company59-env` fails closed.

- [ ] **Step 2: Freeze, stop writers, and take a verified encrypted backup**

This is the first application/database write (the maintenance flag) plus the post-dump audit rows documented in Global Constraints. It is allowed only after Step 1.

```bash
set -euo pipefail
ROOT=/var/www/company59
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18-production
umask 077
sudo systemctl stop company59-queue.service
if sudo systemctl is-active --quiet company59-queue.service; then
  echo "FAIL: queue still active"; exit 1
fi
if [ -e /etc/cron.d/company59 ]; then
  sudo mv /etc/cron.d/company59 /etc/cron.d/company59.disabled
fi
test ! -e /etc/cron.d/company59
test -e /etc/cron.d/company59.disabled
sudo -u www-data php "$APP/artisan" down --retry=60 --with-secret >/dev/null
sleep 2
CODE=$(curl -sS -o /dev/null -w '%{http_code}' https://company59.vn/)
echo "public => $CODE" | tee "$EV/public-during-freeze.txt"
test "$CODE" = 503
git -C "$ROOT/current" rev-parse HEAD | tee "$EV/previous-sha.txt"
sha256sum "$APP/composer.lock" | tee "$EV/previous-composer-lock.sha256"
# Snapshot the ACTIVE env, not the secret-manager copy: rollback must restore
# the DB password the app is really using.
sudo install -m 600 -o root -g root "$APP/.env" /etc/company59/secrets/production.env.previous
sudo cmp -s /etc/company59/secrets/production.env.previous "$APP/.env"
sudo stat -c '%a %U %G' /etc/company59/secrets/production.env.previous | grep -qx '600 root root'
sudo sha256sum /etc/company59/secrets/production.env.previous | tee "$EV/active-env.previous.sha256"
php "$APP/artisan" app:backup --type=full --no-offsite 2>&1 | tee "$EV/pre-cutover-backup.txt"
grep -q 'BACKUP COMPLETED SUCCESSFULLY' "$EV/pre-cutover-backup.txt"
BACKUP=$(grep -oE '/[^ ]+\.zip\.enc' "$EV/pre-cutover-backup.txt" | tail -1)
test -n "$BACKUP" && test -f "$BACKUP"
sha256sum "$BACKUP" | tee "$EV/pre-cutover-backup.sha256"
php "$APP/artisan" cms:restore-drill "$BACKUP" \
  --scratch-db=company59_restore_drill \
  --require-encryption --require-db-restore \
  2>&1 | tee "$EV/pre-cutover-restore-drill.txt"
grep -q 'RESTORE DRILL PASSED' "$EV/pre-cutover-restore-drill.txt"
```

Expected: queue **inactive** (the `is-active` check fails the block, not `|| true`), active cron name gone, public exactly `503`, previous SHA/lock recorded, the active env snapshotted at `600 root root` with its checksum recorded, `BACKUP COMPLETED SUCCESSFULLY`, an `.enc` archive, and `RESTORE DRILL PASSED` asserted from the saved file. `set -o pipefail` plus the `grep -q` assertions mean a failed backup or a `tee` failure cannot be mistaken for success. The scratch DB is pre-created empty by the backup operator with the root-only defaults file and dropped after the drill. If the drill says `NOT RUN` for MySQL, the backup is **not verified**; stop. Never continue on a checksum alone. The only writes are the maintenance flag and the two post-dump audit rows (`BackupApplicationCommand.php:59`, `RestoreDrillCommand.php:55`); no content, credential or session row is touched.

- [ ] **Step 3: Install the candidate release directory without switching `current`**

```bash
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
case "$RELEASE_SHA" in ''|*[!0-9a-f]*) echo "FAIL: release_sha is not hex"; exit 1;; esac
test "${#RELEASE_SHA}" -eq 40
RELEASE=$ROOT/releases/$RELEASE_SHA
APP=$RELEASE/company59-cms
mkdir -p "$ROOT/releases"
if [ ! -d "$RELEASE/.git" ]; then
  git clone https://github.com/haibui204-dev/company59vn-cms.git "$RELEASE"
fi
cd "$RELEASE"
git checkout -f "$RELEASE_SHA"
test "$(git rev-parse HEAD)" = "$RELEASE_SHA"
test -f "$APP/artisan"
test "$(sha256sum "$APP/composer.lock" | cut -d' ' -f1)" = "$(grep '^composer_lock_sha256=' "$EV/release/release-manifest.txt" | cut -d= -f2)"
# Link the shared env/storage before composer scripts boot the application.
ln -sfn "$ROOT/shared/company59-cms/.env" "$APP/.env"
rm -rf "$APP/storage"
ln -sfn "$ROOT/shared/company59-cms/storage" "$APP/storage"
cd "$APP"
composer install --no-dev --optimize-autoloader --no-interaction
composer audit --locked | tee "$EV/composer-audit.txt"
sudo chown -R deploy:www-data "$ROOT/shared/company59-cms/storage" "$APP/bootstrap/cache"
sudo find "$ROOT/shared/company59-cms/storage" "$APP/bootstrap/cache" -type d -exec chmod 775 {} \;
sudo find "$ROOT/shared/company59-cms/storage" "$APP/bootstrap/cache" -type f -exec chmod 664 {} \;
sudo chmod -R 750 "$ROOT/shared/company59-cms/storage/app/private"
test -L "$APP/.env" && test -L "$APP/storage"
```

Expected: the manifest SHA is a full 40-hex value, the candidate directory exists, `HEAD` and the `composer.lock` hash match the release manifest, and `No security vulnerability advisories found.` The `current` symlink still points at the old release; public traffic remains `503` because maintenance is shared.

- [ ] **Step 4: Import the authoritative env, then rotate `APP_KEY` only when safe**

The pre-rotation env snapshot is the one taken in Step 2 from the **active** file. Do not overwrite it here. `production.env` is authoritative: sync it to the app, and write a generated key back to `production.env` before the next sync, or the later mail/CSP copies would silently drop the new key.

```bash
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
sudo sha256sum -c "$EV/active-env.previous.sha256"
sudo -n /usr/local/sbin/company59-env check-key
sudo -n /usr/local/sbin/company59-env sync
sudo -n /usr/local/sbin/company59-env verify
cd "$ROOT/releases/$RELEASE_SHA/company59-cms"
if grep -q '^APP_KEY=base64:' "$ROOT/shared/company59-cms/.env"; then
  echo "APP_KEY already set; not rotating"
else
  php artisan key:generate --force
  sudo -n /usr/local/sbin/company59-env import-key
  sudo -n /usr/local/sbin/company59-env sync
  sudo -n /usr/local/sbin/company59-env verify
fi
php -r '$lines = file($argv[1], FILE_IGNORE_NEW_LINES); foreach ($lines as $line) { if (str_starts_with($line, "APP_KEY=")) { $value = substr($line, 8); echo str_starts_with($value, "base64:") && strlen($value) > 40 ? "APP_KEY OK\n" : "APP_KEY BAD\n"; } }' "$ROOT/shared/company59-cms/.env"
```

Expected: the snapshot checksum still verifies (it was not overwritten), `APP_KEY compatible (one side empty, or both equal)`, `env synced (fingerprints match)`, then `APP_KEY OK`; or `APP_KEY already set; not rotating` when encrypted `mfa_secret` values exist. A differing key in both envs stops the step: choosing one would break MFA/session data, so obtain an owner decision instead of rotating. **Do not rotate** an existing key that protects MFA/session data; rotating invalidates them and forces re-enrolment. Record the decision, but never the key. `sync` adopts an active key only when `production.env` has none, so a key generated here is never silently overwritten by the next mail/CSP sync; if `production.env` already has a key, `sync` uses it and never replaces it.

- [ ] **Step 5: Prove the legacy admin password `ABC@123` is not valid**

```bash
mysql --defaults-extra-file=/etc/company59/secrets/mysql-production.cnf \
  company59 -e "
    SELECT user_id, username, role, status,
           LENGTH(password) AS hash_len,
           LEFT(password, 4) AS hash_prefix,
           must_change_password, session_version
    FROM oc_user ORDER BY user_id;"
```

Expected: every `hash_prefix` is `$2y$` (bcrypt) and `hash_len` is 60; no `editor`/`demo`/`test` rows beyond the owner-approved list. This query prints no hash beyond a 4-character prefix; do not select the full hash. Confirm the legacy password is rejected without a session or HTTP request:

```bash
cd /var/www/company59/releases/$RELEASE_SHA/company59-cms
php artisan tinker --execute="\$u = App\Models\User::where('username', 'admin')->first(); echo (\$u && Illuminate\Support\Facades\Hash::check('ABC@123', \$u->password)) ? 'LEGACY PASSWORD STILL VALID'.PHP_EOL : 'legacy password rejected'.PHP_EOL;"
```

Expected: `legacy password rejected`. If it prints `LEGACY PASSWORD STILL VALID`, the legacy hash is active; stop and reset that account before proceeding. The real new-password login is performed after Task 7 Step 9 restores traffic.

- [ ] **Step 6: Rotate the admin password and revoke sessions without a password argument**

The secret manager writes the new password to `/etc/company59/secrets/admin-password.txt` (mode `600`, root:root). `deploy` reads it through the granted `sudo -n cat` pipe; the password stays on stdin, never in `argv`, and the file is destroyed after the update.

```bash
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
sudo stat -c '%a %U %G' /etc/company59/secrets/admin-password.txt | grep -qx '600 root root'
cd "$ROOT/releases/$RELEASE_SHA/company59-cms"
sudo -n cat /etc/company59/secrets/admin-password.txt | php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$password = trim(stream_get_contents(STDIN));
if ($password === "") { fwrite(STDERR, "empty admin password\n"); exit(1); }
$user = App\Models\User::where("username", "admin")->firstOrFail();
$user->password = Illuminate\Support\Facades\Hash::make($password);
$user->must_change_password = true;
$user->revokeSessions();
echo "admin rotated\n";'
sudo -n shred -u /etc/company59/secrets/admin-password.txt
test ! -e /etc/company59/secrets/admin-password.txt
mysql --defaults-extra-file=/etc/company59/secrets/mysql-production.cnf \
  company59 -e "SELECT username, must_change_password, session_version FROM oc_user WHERE username='admin';"
```

Expected: `admin rotated`; the password file no longer exists; `must_change_password=1`; `session_version` increased by at least 1. The real new-password login is performed after Task 7 Step 9 restores traffic; until then maintenance blocks the form. Record the DB result, never the password.

- [ ] **Step 7: Rotate the MySQL app password through the root helper, then verify the app**

The secret manager writes the new password to `/etc/company59/secrets/db-app-password.txt` and updates `DB_PASSWORD` in `/etc/company59/secrets/production.env`. Prove both agree before the ALTER: the helper runs as root, reads the password from the file, and refuses if the authoritative env is stale. It never creates a SQL file as `deploy`, never puts the password in `argv`, and destroys the password file after a successful rotation.

```bash
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
sudo stat -c '%a %U %G' /etc/company59/secrets/db-app-password.txt | grep -qx '600 root root'
sudo -n /usr/local/sbin/company59-env rotate-db
sudo -n /usr/local/sbin/company59-env verify
test ! -e /etc/company59/secrets/db-app-password.txt
cd "$ROOT/releases/$RELEASE_SHA/company59-cms"
php artisan config:clear && php artisan config:cache
sudo systemctl reload php8.3-fpm
php artisan tinker --execute="DB::select('select 1'); echo 'db ok'.PHP_EOL;"
```

Expected: `db password rotated, env synced, password file destroyed`; `env fingerprints match`; `db ok`. Public health is still `503` because maintenance is on; do not treat that as a failure. The HTTP `/health` `200` gate runs in Task 7 Step 7 through the maintenance bypass. If the app returns `500`, use the rollback in Task 7 Step 10: restore `production.env.previous` to the shared env and re-ALTER the user to the same previous password, both before `up`; never echo either value.

Generate the password as 32 alphanumeric characters (no quote or backslash) so it can pass through the SQL string safely; the helper rejects anything else. Record the rotation time and the `mysql.user` grant host; never echo the value. The backup user must remain separate and must not be rotated with the app user.

- [ ] **Step 8: Rotate the mail credential and send a real test (OD-09)**

Update `/etc/company59/secrets/production.env` through the secret manager, re-copy it, and re-cache:

```bash
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
sudo -n /usr/local/sbin/company59-env sync
sudo -n /usr/local/sbin/company59-env verify
cd "$ROOT/releases/$RELEASE_SHA/company59-cms"
php artisan config:clear && php artisan config:cache
php artisan tinker --execute="DB::select('select 1'); echo 'db ok'.PHP_EOL;"
php -r '$lines = file($argv[1], FILE_IGNORE_NEW_LINES); foreach ($lines as $line) { if (str_starts_with($line, "APP_KEY=")) { $value = substr($line, 8); echo str_starts_with($value, "base64:") && strlen($value) > 40 ? "APP_KEY OK\n" : "APP_KEY BAD\n"; } }' "$ROOT/shared/company59-cms/.env"
php artisan tinker --execute="Illuminate\Support\Facades\Mail::raw('Company 59 production mail test', fn (\$m) => \$m->to('ops@company59.vn')->subject('Company 59 cutover mail test')); echo 'mail dispatched'.PHP_EOL;"
```

Expected: `env fingerprints match`, `db ok`, `APP_KEY OK`, `mail dispatched`; no exception. The mail credential copied from the authoritative env must not clobber the key or the DB password — the helper's fingerprint check proves the eight critical keys still match. The message arrives at the ops inbox and SPF/DKIM/DMARC pass. Check `storage/logs/laravel.log` for `mail` errors (expect none). Then trigger a real password reset for a non-admin test account and confirm delivery; record the timestamp, not the token.

- [ ] **Step 9: Set and verify trusted proxies/hosts and MFA**

Set in the secret-manager env and re-copy:

```ini
TRUSTED_PROXIES=127.0.0.1
TRUSTED_HOSTS=company59.vn,www.company59.vn
MFA_ENABLED=true
CSP_REPORT_ONLY=false
CSP_STYLE_UNSAFE_INLINE=false
```

`127.0.0.1` is the safe default for the documented cPanel local TLS terminator. If the origin is behind Cloudflare, replace it with the comma-separated contents of `https://www.cloudflare.com/ips-v4` and `https://www.cloudflare.com/ips-v6` verbatim, and do not add any origin that is not a proxy.

```bash
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
sudo -n /usr/local/sbin/company59-env sync
sudo -n /usr/local/sbin/company59-env verify
cd "$ROOT/releases/$RELEASE_SHA/company59-cms"
php artisan config:clear && php artisan config:cache
sudo systemctl reload php8.3-fpm
php artisan tinker --execute="echo 'mfa='.(config('mfa.enabled') ? 'on' : 'off').PHP_EOL; echo 'hosts='.count((array) config('app.trusted_hosts')).PHP_EOL; echo 'csp='.(config('security.csp.report_only') ? 'report-only' : 'enforcing').'/'.(config('security.csp.style_unsafe_inline') ? 'unsafe-inline' : 'nonce').PHP_EOL;"
php artisan tinker --execute="DB::select('select 1'); echo 'db ok'.PHP_EOL;"
```

Expected: `env fingerprints match`; `mfa=on`; a positive trusted-host count; `csp=enforcing/nonce`; `db ok`. The `sync` is the missing copy step: editing only the secret-manager file would leave the app on the old cache. Task 7 Step 7 verifies the enforcing header. Do not print secrets; the proxy list is non-secret but keep evidence to the key names.

- [ ] **Step 10: Keep the bootstrap passwords until the one-shot seed**

`BOOTSTRAP_ADMIN_PASSWORD`/`BOOTSTRAP_EDITOR_PASSWORD` are one-shot inputs and must stay in `/etc/company59/secrets/production.env` through Task 7 Step 4. Do not blank them now: `UserSeeder` throws if the production superadmin seed has no password. Task 7 Step 4 blanks them immediately after the successful seed.

- [ ] **Step 11: Commit only the non-secret runbook notes**

```bash
git add docs/evidence/cutover-2026-11-18/production/secrets-rotation.md
git commit -m "docs(ops): record production secret rotation evidence"
```

The evidence file records timestamps, operators, key ids and command exit codes. It must not contain a password, token, `APP_KEY` or mail credential.

---

### Task 7: Production cutover after all gates

**Files:**
- Read: `docs/operations/production-checklist.md` §5
- Create evidence: `docs/evidence/cutover-2026-11-18/production/`
- No code changes in this task; it deploys the tagged `RELEASE_SHA` that Task 5 tested.

**Interfaces:**
- Consumes: Task 4 staging baseline, Task 5 exact-SHA staging report-only/enforcing evidence and green CI, Task 6 rotated secrets and verified backup, OD-12/OD-13/OD-14/OD-15 approvals.
- Produces: production release `RELEASE_SHA` live with the enforcing CSP, a recorded strict pass, and a rehearsed rollback path for code, config and DB.

- [ ] **Step 1: Confirm the go/no-go record and the same-SHA rule**

```bash
set -euo pipefail
ROOT=/var/www/company59
export EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
case "$RELEASE_SHA" in ''|*[!0-9a-f]*) echo "FAIL: release_sha is not hex"; exit 1;; esac
test "${#RELEASE_SHA}" -eq 40
PREV=$(cat "$EV/previous-sha.txt")
test "${#PREV}" -eq 40
test -d "$ROOT/releases/$RELEASE_SHA/company59-cms"
test -d "$ROOT/releases/$PREV/company59-cms"
test -f "$ROOT/releases/$PREV/company59-cms/vendor/autoload.php"
cd "$ROOT/releases/$RELEASE_SHA/company59-cms"
grep -n 'OD-12\|OD-13\|OD-14\|OD-15' "$EV/go-no-go.md"
cat "$EV/release/release-manifest.txt"
test "$(git rev-parse HEAD)" = "$RELEASE_SHA"
test "$(sha256sum composer.lock | cut -d' ' -f1)" = "$(grep '^composer_lock_sha256=' "$EV/release/release-manifest.txt" | cut -d= -f2)"
```

Expected: all four decisions `approved`; the full 40-hex `RELEASE_SHA` on disk equals the staging-tested SHA; the lock hash matches; both the candidate and the previous release directories exist and the previous release has `vendor/`. If any is `pending`, the manifest is missing, the SHA is short/not hex, or the rollback target is incomplete, stop; production is NO-GO.

- [ ] **Step 2: Confirm maintenance, stopped writers, and the verified backup are still in place**

```bash
set -euo pipefail
ROOT=/var/www/company59
APP=$ROOT/current/company59-cms
EV=$ROOT/shared/evidence/2026-11-18-production
test -f "$APP/storage/framework/down"
if sudo systemctl is-active --quiet company59-queue.service; then
  echo "FAIL: queue is still active"; exit 1
fi
test ! -e /etc/cron.d/company59
test -e /etc/cron.d/company59.disabled
test -s "$EV/pre-cutover-restore-drill.txt"
grep -q 'RESTORE DRILL PASSED' "$EV/pre-cutover-restore-drill.txt"
test -s "$EV/active-env.previous.sha256"
sudo sha256sum -c "$EV/active-env.previous.sha256"
CODE=$(curl -sS -o /dev/null -w '%{http_code}' https://company59.vn/)
echo "public still frozen => $CODE" | tee "$EV/public-before-migrate.txt"
test "$CODE" = 503
```

Expected: the maintenance file exists; the queue is **inactive**; the cron file is still in its `.disabled` name; the restore drill passed; the pre-rotation env snapshot still verifies; public is exactly `503`. Do not proceed on a partial backup, a running worker or a drifted rollback snapshot.

- [ ] **Step 3: Run the additive migrations, approved seed, and storage link**

```bash
set -o pipefail
ROOT=/var/www/company59
export EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
APP=$ROOT/releases/$RELEASE_SHA/company59-cms
cd "$APP"
set +e
php artisan migrate --force --pretend 2>&1 | tee "$EV/migrate-pretend.txt"
PRETEND=${PIPESTATUS[0]}
php artisan migrate --force 2>&1 | tee "$EV/migrate.txt"
MIGRATE=${PIPESTATUS[0]}
php artisan db:seed --class=ProductionSeeder --force 2>&1 | tee "$EV/production-seeder.txt"
SEED=${PIPESTATUS[0]}
set -e
php artisan storage:link
readlink -f public/storage | tee "$EV/storage-link.txt"
echo "pretend=$PRETEND migrate=$MIGRATE seed=$SEED" | tee "$EV/migrate-seed-status.txt"
test "$PRETEND" -eq 0
test "$MIGRATE" -eq 0
test "$SEED" -eq 0
grep -q 'shared/company59-cms/storage/app/public' "$EV/storage-link.txt"
```

Expected: `pretend=0 migrate=0 seed=0`; migrations `DONE`; `ProductionSeeder` exits `0` (OD-14 is approved by now) and writes only the approved manifest seeders; `public/storage` resolves to `shared/company59-cms/storage/app/public`. The three exit codes are captured with `PIPESTATUS`, so a failed migration or seeder cannot be hidden by `tee`. If the seeder still throws `OD-14 is not approved`, stop: the manifest was not updated and production content is not authorized. If `--pretend` shows a destructive schema change, stop and require OD-13 written approval.

- [ ] **Step 4: Blank the one-shot bootstrap passwords**

Only after Step 3 succeeds, edit `/etc/company59/secrets/production.env` and set:

```ini
BOOTSTRAP_ADMIN_PASSWORD=
BOOTSTRAP_EDITOR_PASSWORD=
```

Then sync and verify both keys without printing values. Whitespace-only and quoted-empty values (`""`, `''`) count as set, so the check trims them and exits nonzero:

```bash
set -euo pipefail
ROOT=/var/www/company59
export EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
sudo -n /usr/local/sbin/company59-env sync
sudo -n /usr/local/sbin/company59-env verify
cd "$ROOT/releases/$RELEASE_SHA/company59-cms"
php artisan config:clear && php artisan config:cache
php -r '
require "vendor/autoload.php"; $app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$bad = [];
foreach (["app.bootstrap_admin_password", "app.bootstrap_editor_password"] as $key) {
    $value = config($key);
    if (! is_string($value) || trim($value, " \t\n\r\0\x0B\"\x27") !== "") { $bad[] = $key; }
}
if ($bad !== []) { fwrite(STDERR, "FAIL: still set: " . implode(",", $bad) . "\n"); exit(1); }
echo "bootstrap admin and editor passwords cleared\n";'
```

Expected: `bootstrap admin and editor passwords cleared`, exit `0`. Both keys are checked; a whitespace-only or quoted-empty value is normalized before the comparison, and either remaining key fails nonzero. Never print the values. A future `ProductionSeeder` run now fails safe instead of reusing a stale bootstrap password.

- [ ] **Step 5: Rebuild caches and run CLI gates on the candidate before switching the symlink**

```bash
ROOT=/var/www/company59
export EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
APP=$ROOT/releases/$RELEASE_SHA/company59-cms
cd "$APP"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
set +e
php artisan deploy:verify --full --strict 2>&1 | tee "$EV/deploy-verify-strict-pre-symlink.txt"
STRICT=${PIPESTATUS[0]}
php artisan ops:check 2>&1 | tee "$EV/ops-check-pre-symlink.txt"
OPS=${PIPESTATUS[0]}
set -e
echo "strict=$STRICT ops=$OPS" | tee "$EV/gate-status-pre-symlink.txt"
test "$STRICT" -eq 0
test "$OPS" -eq 0
```

Expected: `strict=0 ops=0`; every `deploy:verify` row `PASS`; `OPS CHECK PASSED`. If either fails, do **not** switch the symlink. Keep maintenance on, keep the queue/cron stopped, fix the candidate with a new commit/tag, and repeat Task 5/6; never hotfix the tagged release in place.

**Failure handling from here on:** before `up`, any failed gate means: keep maintenance on, stop the queue, run the code/config rollback lines from Step 10 (skip the smoke/`up` lines), verify the previous release answers through the maintenance bypass, then `up` the previous release. After `up`, any failed smoke check means: run `down`, stop the queue, roll back code/config, verify, then `up` the previous release. Never leave a failed candidate serving traffic.

- [ ] **Step 6: Switch the symlink and reload FPM while maintenance is still on**

```bash
set -euo pipefail
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
RELEASE_SHA=$(grep '^release_sha=' "$EV/release/release-manifest.txt" | cut -d= -f2)
case "$RELEASE_SHA" in ''|*[!0-9a-f]*) echo "FAIL: release_sha is not hex"; exit 1;; esac
test "${#RELEASE_SHA}" -eq 40
test -d "$ROOT/releases/$RELEASE_SHA/company59-cms"
test -f "$ROOT/releases/$RELEASE_SHA/company59-cms/artisan"
test -f "$ROOT/releases/$RELEASE_SHA/company59-cms/vendor/autoload.php"
test "$(git -C "$ROOT/releases/$RELEASE_SHA" rev-parse HEAD)" = "$RELEASE_SHA"
ln -sfn "$ROOT/releases/$RELEASE_SHA" "$ROOT/current.new"
mv -Tf "$ROOT/current.new" "$ROOT/current"
sudo systemctl reload php8.3-fpm
test "$(git -C "$ROOT/current" rev-parse HEAD)" = "$RELEASE_SHA"
CODE=$(curl -sS -o /dev/null -w '%{http_code}' https://company59.vn/)
echo "public during maintenance => $CODE" | tee "$EV/public-after-symlink.txt"
test "$CODE" = 503
```

Expected: the manifest is read from `release/release-manifest.txt` (the same path Task 6 Step 1 copied and every other step reads), the SHA is a full 40-hex value, the candidate directory and `vendor/` exist, the switch is a temporary symlink plus `mv -Tf` (an atomic rename), the symlink points at `RELEASE_SHA`, public is still `503`, and the queue/cron remain stopped. Do not call `up` yet.

- [ ] **Step 7: Run HTTP gates through the maintenance bypass, still without public traffic**

```bash
ROOT=/var/www/company59
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18-production
COOKIE=$EV/maintenance.cookies
DOWN_SECRET=$(sudo -u www-data php -r 'echo json_decode(file_get_contents($argv[1]), true)["secret"] ?? "";' "$APP/storage/framework/down")
test -n "$DOWN_SECRET"
umask 077
printf 'url = "https://company59.vn/%s"\n' "$DOWN_SECRET" | curl -sS -K - -c "$COOKIE" -o /dev/null
chmod 600 "$COOKIE"
cd "$APP"
curl -fsS -b "$COOKIE" https://company59.vn/health | tee "$EV/health.json"
curl -sS -b "$COOKIE" -o /dev/null -w 'health => %{http_code}\n' https://company59.vn/health | tee "$EV/health-status.txt"
curl -sSI -b "$COOKIE" https://company59.vn/ \
  | grep -Ei '^(HTTP|content-security-policy|x-content-type-options|x-frame-options|referrer-policy|strict-transport-security)' \
  | tee "$EV/csp-header.txt"
curl -fsS -b "$COOKIE" https://company59.vn/sitemap.xml -o /dev/null -w 'sitemap => %{http_code}\n' | tee "$EV/sitemap-status.txt"
curl -fsS -b "$COOKIE" https://company59.vn/robots.txt -o /dev/null -w 'robots => %{http_code}\n' | tee "$EV/robots-status.txt"
```

Expected: `/health` `200` with `"status": "ok"`; the CSP header is the **enforcing** `Content-Security-Policy` with a nonce, no `'unsafe-inline'` in `script-src` or `style-src`; exactly one HSTS; sitemap/robots `200`; no PII in the files. If any gate fails: keep maintenance on, perform the rollback in Step 10, and do not restore traffic.

- [ ] **Step 8: Run the browser gate on the isolated candidate**

Start the queue worker so the contact/CV acknowledgement jobs can run; leave the cron disabled and maintenance mode on so public traffic is still isolated.

```bash
ROOT=/var/www/company59
sudo systemctl start company59-queue.service
sudo systemctl status company59-queue.service --no-pager | head -5
curl -sS -o /dev/null -w 'public still isolated => %{http_code}\n' https://company59.vn/
```

Expected: queue `active (running)`; public `503`. With the maintenance bypass cookie imported into the browser (or via the documented operator IP), verify:

- Admin login + forced password change + **MFA enrolment, challenge, and recovery-code login**.
- Contact form submission and CV upload (ClamAV clean); acknowledgement queue jobs run.
- Banner carousel, modals, command palette, topbar and 320 px no-overflow.
- CSP console: 0 violations; header is not `Report-Only`.

Save evidence under `docs/evidence/cutover-2026-11-18/production/smoke/`. Do not include candidate PII in screenshots; use the approved test account and test CV.

Expected: every flow passes. Any failure is a hold; keep maintenance on and roll back in Step 10.

- [ ] **Step 9: Restore traffic only after every gate passes**

```bash
set -euo pipefail
ROOT=/var/www/company59
APP=$ROOT/current/company59-cms
export EV=$ROOT/shared/evidence/2026-11-18-production
sudo -u www-data php "$APP/artisan" up
sudo systemctl start company59-queue.service
if ! sudo systemctl is-active --quiet company59-queue.service; then
  echo "FAIL: queue did not start"; exit 1
fi
if [ -e /etc/cron.d/company59.disabled ]; then
  sudo mv /etc/cron.d/company59.disabled /etc/cron.d/company59
fi
test -e /etc/cron.d/company59
curl -fsS https://company59.vn/health | tee "$EV/health-post-up.json"
curl -sSI https://company59.vn/ \
  | grep -Ei '^(HTTP|content-security-policy|strict-transport-security)' \
  | tee "$EV/csp-header-post-up.txt"
if [ -e "$EV/maintenance.cookies" ]; then shred -u "$EV/maintenance.cookies"; fi
```

Expected: `Application is now live.`; queue `active (running)`; `/health` `200`; the same enforcing CSP header. This is the first traffic-restore action. If the post-up check differs from Step 7, immediately `down`, stop the queue, roll back, and record a failed gate.

- [ ] **Step 10: Production smoke and rollback hold**

```bash
ROOT=/var/www/company59
export EV=$ROOT/shared/evidence/2026-11-18-production
curl -sS -o /dev/null -w 'home %{http_code}\n' https://company59.vn/
curl -sS -o /dev/null -w 'news %{http_code}\n' https://company59.vn/tin-tuc
curl -sS -o /dev/null -w 'projects %{http_code}\n' https://company59.vn/cong-trinh
curl -sS -o /dev/null -w 'contact %{http_code}\n' https://company59.vn/lien-he
curl -sS -o /dev/null -w 'login %{http_code}\n' https://company59.vn/cpanellogin/login
curl -sS -o /dev/null -w 'legacy-redirect %{http_code} %{redirect_url}\n' https://company59.vn/tin-tuc/tin-cong-ty.html
```

Expected: `200` for every page; `301` with `https://company59.vn/tin-tuc` for `/tin-tuc/tin-cong-ty.html`. Then verify scheduler/queue/backups:

```bash
cd /var/www/company59/current/company59-cms
sudo -u www-data php artisan schedule:list | tee "$EV/schedule-list.txt"
sudo systemctl status company59-queue.service --no-pager | head -5 | tee "$EV/queue-status.txt"
sudo -u www-data php artisan queue:monitor default --max=100 | tee "$EV/queue-monitor.txt"
mysql --defaults-extra-file=/etc/company59/secrets/mysql-production.cnf \
  company59 -e "SELECT COUNT(*) AS failed_jobs FROM oc_failed_jobs;" | tee "$EV/failed-jobs.txt"
```

Expected: backup jobs at 01:30/02:30; queue active; `failed_jobs` is `0`. Wait for the next minute and confirm `journalctl -u cron` shows `schedule:run`; a listed schedule is not proof the cron fires.

Record the rollback commands, including the paired env + DB credential restore, before closing:

```bash
set -euo pipefail
export EV=/var/www/company59/shared/evidence/2026-11-18-production
PREV=$(cat "$EV/previous-sha.txt")
test "${#PREV}" -eq 40
test -f "/var/www/company59/releases/$PREV/company59-cms/vendor/autoload.php"
cat > "$EV/rollback.txt" <<EOF
# 0. Freeze and stop every writer. Never restore traffic first.
sudo -u www-data php /var/www/company59/current/company59-cms/artisan down --retry=60 --with-secret
sudo systemctl stop company59-queue.service
if sudo systemctl is-active --quiet company59-queue.service; then echo "FAIL: queue active"; exit 1; fi
if [ -e /etc/cron.d/company59 ]; then sudo mv /etc/cron.d/company59 /etc/cron.d/company59.disabled; fi
test ! -e /etc/cron.d/company59

# 1. Code: atomic symlink swap to the verified previous release.
test -d /var/www/company59/releases/$PREV/company59-cms
test -f /var/www/company59/releases/$PREV/company59-cms/vendor/autoload.php
ln -sfn /var/www/company59/releases/$PREV /var/www/company59/current.new
mv -Tf /var/www/company59/current.new /var/www/company59/current
sudo systemctl reload php8.3-fpm
test "\$(git -C /var/www/company59/current rev-parse HEAD)" = "$PREV"

# 2. Config + DB credential together, both from the same 600 snapshot taken in
#    Task 6 Step 2. Restoring only one half leaves the app unable to connect.
sudo -n /usr/local/sbin/company59-env restore-previous
sudo -n /usr/local/sbin/company59-env restore-db
cd /var/www/company59/current/company59-cms
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache

# 3. Verify through the maintenance bypass BEFORE \`up\`.
COOKIE=$EV/rollback.cookies
DOWN_SECRET=\$(sudo -u www-data php -r 'echo json_decode(file_get_contents(\$argv[1]), true)["secret"] ?? "";' /var/www/company59/current/company59-cms/storage/framework/down)
test -n "\$DOWN_SECRET"
umask 077
printf 'url = "https://company59.vn/%s"\n' "\$DOWN_SECRET" | curl -sS -K - -c "\$COOKIE" -o /dev/null
chmod 600 "\$COOKIE"
CODE=\$(curl -sS -b "\$COOKIE" -o /dev/null -w '%{http_code}' https://company59.vn/health)
echo "rollback health => \$CODE"
test "\$CODE" = 200
shred -u "\$COOKIE"

# 4. Traffic restore only after the previous release answers.
sudo -u www-data php /var/www/company59/current/company59-cms/artisan up
sudo systemctl start company59-queue.service
if [ -e /etc/cron.d/company59.disabled ]; then sudo mv /etc/cron.d/company59.disabled /etc/cron.d/company59; fi
curl -fsS https://company59.vn/health

# 5. Restore the authoritative env to the same previous values before any later
#    sync, or the next mail/CSP copy reintroduces the rotated password.
#    (root, from production.env.previous; never echo the value)

# 6. DB schema/content (only after the verified backup; count the migrations from migrate.txt)
# cd /var/www/company59/current/company59-cms && php artisan migrate:rollback --step=<N> --force
# Content rollback: docs/migration/company59/rollback-plan.md §3, keyed by migration_source='company59'

# 7. CSP rollback: set CSP_REPORT_ONLY=true in production.env, config:clear/config:cache, reload FPM.
# Do not rely on CSP_STYLE_UNSAFE_INLINE=true while the nonce is present; it does not re-permit inline styles.
EOF
cat "$EV/rollback.txt"
```

Expected: the file is a complete, executable sequence: freeze, atomic code swap, **paired** env + DB credential restore from the same snapshot, cache rebuild, a `/health` `200` check through the maintenance bypass, and only then `up`. The env and credential are never restored separately, and `up` never precedes the verified health check. The credential/config pair is rehearsed on staging in Task 4 Step 17; do not run the production rollback during the cutover window unless a go/no-go rollback decision is recorded.

- [ ] **Step 11: Close the release record**

Copy only allowlisted, sanitized evidence. The recursive copy would also carry `maintenance.cookies`/`rollback.cookies`, encrypted archives and any stray dump:

```bash
set -euo pipefail
ROOT=/var/www/company59
EV=$ROOT/shared/evidence/2026-11-18-production
HANDOFF=$EV/handoff
rm -rf "$HANDOFF"
install -d -m 750 "$HANDOFF"
cd "$EV"
find . -maxdepth 1 -type f \( -name '*.txt' -o -name '*.json' -o -name '*.sha256' -o -name '*.md' \) -exec cp -p {} "$HANDOFF/" \;
for DIR in release csp smoke; do
  if [ -d "$DIR" ]; then
    find "$DIR" -type f \( -name '*.png' -o -name '*.txt' -o -name '*.json' -o -name '*.md' \) -exec install -D -m 640 {} "$HANDOFF/{}" \;
  fi
done
find "$HANDOFF" \( -name '*.cookies' -o -name '*.enc' -o -name '*.zip' -o -name '*.sql' -o -name '*.key' -o -name '.env*' -o -name '*.log' -o -name '*.bak' \) -print -delete
test -z "$(find "$HANDOFF" \( -name '*.cookies' -o -name '*.enc' -o -name '*.zip' -o -name '*.sql' -o -name '*.key' -o -name '.env*' -o -name '*.log' -o -name '*.bak' \) -print -quit)"
cd "D:/Web 59"
mkdir -p docs/evidence/cutover-2026-11-18/production
scp -r deploy@company59.vn:"$HANDOFF/." docs/evidence/cutover-2026-11-18/production/
git add docs/evidence/cutover-2026-11-18/production
git commit -m "docs(ops): record production cutover evidence for release-2026-11-18"
```

Expected: only text/JSON/checksum/screenshot evidence is committed; `git status --porcelain docs/evidence/cutover-2026-11-18/production` shows no `.cookies`, `.enc`, `.zip`, `.sql`, `.key`, `.env*`, `.log` or `.bak` file. Attach: the release manifest and SHA/lock proof, strict gate output, CSP header, `/health` JSON, encrypted-backup checksum and restore-drill result, smoke screenshots, queue/scheduler status, secrets-rotation record, and the signed OD-12/OD-13/OD-14/OD-15 approvals. Only then may the release be announced.

---

## Self-review

**Spec coverage:** Task 1 covers the template keys, the secret check (commented and uncommented, no value printing) and the MFA reconciliation. Task 2 uses exact fixture values, commits the config before scanning/pushing, scans the committed tree with both streams captured, proves a real-looking negative control and an exact-value positive control, and verifies the exact-SHA CI run on a supported branch. Task 3 captures full output and exit status and keeps local SQLite, CI SQLite and CI MySQL 8 separate. Task 4 splits the empty clean-host bootstrap from the upgrade rehearsal, resolves the baseline label to a full SHA before every comparison, takes an encrypted backup with a restore drill, and rehearses the code, config and DB-credential rollback on staging. Task 5 builds the immutable candidate with a region-aware, reviewed style migration (script/style/comment bodies and single-quoted classes covered by tests) and sweeps report-only → report-only-without-unsafe-inline → enforcing on the same release. Task 6 authenticates/authorizes, verifies the rollback release, snapshots the active env, installs the candidate without switching traffic, and rotates credentials through a root-owned helper with no secret in `argv` and no `deploy` read of a root `0600` file. Task 7 runs CLI gates before the symlink, asserts the maintenance/backup state, switches atomically, verifies HTTP/browser gates under maintenance, and only then `up`; its rollback restores the env and DB credential together and proves `/health` through the bypass before traffic. Production stays NO-GO until every gate is evidenced.

**Placeholder scan:** no `TBD`, no "implement later", no unspecified file. `RELEASE_SHA` is resolved from the tag in every command; `41a5f9a` appears only as the baseline label, resolved with `git rev-parse` before any comparison. Secret values are referenced through `/etc/company59/secrets/*`, never written into the repository.

**Type consistency:** `InlineStyleCompiler::compile()`, `rules()` and `stylesheet()` are used with the same names in the tests, the driver and the CSS step. The class prefix is `csp-s` + 8 hex characters everywhere. The CSP flags are `CSP_REPORT_ONLY` and `CSP_STYLE_UNSAFE_INLINE` in every command. All app paths append `company59-cms`. `release/release-manifest.txt` is the only manifest path in every task.

**Known residual:** the generated CSS loads last and does not add `!important`; any visual diff is fixed deliberately in the affected component and re-tested. The CSP `'unsafe-inline'` string can remain in the report-only policy for one state, but it is inert once the nonce is present; the enforcing state removes it.

## Execution handoff

Plan complete and saved to `docs/superpowers/plans/2026-11-18-staging-production-cutover.md`.
Two execution options:

1. **Subagent-driven (recommended):** dispatch a fresh subagent per task with review between tasks.
2. **Inline execution:** execute the tasks in one session with checkpoints.

Which approach?
