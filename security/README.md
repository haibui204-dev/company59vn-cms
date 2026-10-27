# `security/` — advisory gate (B-01)

This directory is the CI-enforced dependency policy for the CMS. B-07 completed
the Laravel 12 upgrade and emptied the allowlist; the remaining work is to prove
the gate in CI/staging and keep the cadence.

## Files

| File | Purpose |
|---|---|
| `audit-allowlist.json` | Machine-readable, expiring exceptions for low/medium advisories only |
| `audit-gate.php` | Dependency-free policy engine used by `.github/workflows/ci.yml` |

## Policy

| Severity (Composer) | Result |
|---|---|
| `critical` | **Fail immediately.** Never allowlistable. |
| `high` | **Fail immediately.** Never allowlistable. |
| `unknown` (missing/`null` severity) | **Fail immediately.** Ungraded advisories fail closed. |
| `medium` | Pass **only** with a matching allowlist entry that has an unexpired `expiresOn` and a linked `B-xx` card. |
| `low` | Same as `medium`. |

Additional rules enforced by the gate:

- Records are deduplicated by **advisory ID** before evaluation.
- An allowlist entry must name the advisory ID, package, severity, reason,
  linked card (`B-07`), expiry (`YYYY-MM-DD`) and approver.
- Allowlist entries for `critical`/`high`/unknown are rejected as a
  configuration error — the file cannot be used to waive the critical advisory.
- An expired entry, a stale severity or a package mismatch fails the job.
- Entries that match no current advisory produce a warning (cleanup prompt), not
  a failure.
- Malformed/missing audit JSON exits `2` (fail closed). A network failure that
  produces no JSON therefore fails the job rather than silently passing.

## Current state (2026-10-27)

B-07 upgraded the framework and emptied the allowlist. On the installed
`composer.lock` (Laravel **12.70.1**), `composer audit --locked` reports **0
advisories** and `composer.json` has `config.audit.block=true`. The gate is
therefore green **locally**, but the GitHub Actions workflow has **never executed**
and the MySQL job has **never run**. Do not present the local result as CI
evidence.

The historical B-01 baseline (5 records / 4 GHSA groups, audit job intentionally
red) is recorded in [`../docs/evidence/raw/composer-audit-baseline.json`](../docs/evidence/raw/composer-audit-baseline.json)
and [`../docs/evidence/B07-REPORT.md`](../docs/evidence/B07-REPORT.md). It is not
the current state.

Cadence, expiry and ownership rules: [`../docs/operations/dependency-review.md`](../docs/operations/dependency-review.md).

## Usage

```bash
# from the repository root
php security/audit-gate.php --self-test
php security/audit-gate.php build/composer-audit.json
php security/audit-gate.php docs/evidence/raw/composer-audit-baseline.json
```

Exit codes: `0` pass, `1` policy failure, `2` usage/config/input error.

To produce the input:

```bash
cd company59-cms
composer audit --locked --format=json > ../build/composer-audit.json
```

`--locked` audits `composer.lock` without requiring `vendor/`, which keeps the
gate job cheap and independent of the test install.

## Allowlist schema

```json
{
  "schemaVersion": 1,
  "entries": [
    {
      "advisoryId": "PKSA-...",
      "package": "laravel/framework",
      "severity": "low",
      "title": "…",
      "reason": "Why the residual risk is acceptable until the linked card lands.",
      "linkedCard": "B-07",
      "expiresOn": "2026-12-31",
      "approvedBy": "c59-lead (B-01); owner OD-08 pending"
    }
  ]
}
```

Keep expiry windows short (the gate warns beyond 120 days). Do not add entries to
make CI green: fix, upgrade, or take the risk to the owner.

## Deliberately out of scope

- `composer.json` `config.audit.block` is now `true` (B-07). The CI job remains
  the visible blocking control; it has **never executed on GitHub**.
- No PHPStan/Larastan or other Composer package is installed by B-01. The
  workflow contains an advisory, non-blocking placeholder.
- CI does not run the MySQL suite in this workstation; see the `test-mysql` job
  definition and `docs/CURRENT-STATUS.md`.
