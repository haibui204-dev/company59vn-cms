# Security policy

## Reporting a vulnerability

**Do not open a public issue containing credentials, personal data or exploitable
details.**

- Machine-readable contact: `company59-cms/public/.well-known/security.txt`
  (served as `https://company59.vn/.well-known/security.txt` once deployed).
- Security mailbox: **info@company59.vn** — the currently published contact.
  Replace it with a dedicated, monitored security mailbox when OD-21 assigns one;
  do not invent a new address in the repository.
- Include: affected URL/role, reproduction steps, impact, and whether personal
  data or candidate CVs are involved. Do not attach real CVs/contact records.
- The owner triages and coordinates the fix/disclosure; see
  `docs/operations/incident-response.md`. No bounty or response SLA is promised
  unless the owner publishes one.

If a credential is exposed: **rotate it first**, then remove it from history.
Removing a commit is not a substitute for rotation. See
`docs/evidence/B02-REPORT.md` §3.6 for the recorded secrets-hygiene incident.

## Scope and safe harbour

This policy covers the Company 59 CMS, public site and API. Testing is limited to
accounts and data you own or are explicitly authorized to use. Do not run
denial-of-service, spam, social-engineering or destructive tests. Stop and report
if you encounter personal data.

## Supported versions and current stack

Only the current `main` branch is supported. Deployments are manual and require
explicit owner authorization (**OD-15**).

| Item | Current |
|---|---|
| Framework | Laravel **12.70.1** |
| PHP | **8.2.12** verified; **PHP 8.3** is the deployment target (OD-08) |
| Composer audit | **0 advisories**; allowlist empty; `config.audit.block=true` |
| Database | SQLite tests; **MySQL 8 suite NOT RUN** |
| Production | **Not authorized / not verified**; see `docs/CURRENT-STATUS.md` |

Laravel 12 is in security-fix support until **2027-02-24**; PHP 8.2 reaches
security EOL on **2026-12-31**. Plan the 12 → 13 and 8.2 → 8.3 transitions before
those dates. The previous framework critical-advisory backlog is closed by B-07.

## Dependency review

The blocking policy is `security/audit-gate.php` plus
`.github/workflows/ci.yml`; the cadence, commands, exception rules and records are
in `docs/operations/dependency-review.md`.

- Critical/high/unknown: fail; never allowlistable.
- Medium/low: only an expiring, owner-approved entry with a linked card.
- Never run `composer update` on a production host; never hand-edit `vendor/`.
- CI has **never run** on GitHub — the gate is defined but not proven in CI.

## Secrets and data handling

- `.env`, `.env.*` (except `.env.example`), database dumps, applicant CVs and
  runtime uploads are not versioned.
- Production bootstrap credentials come from `BOOTSTRAP_ADMIN_PASSWORD`; store
  provider/database/webhook secrets in the owner's secret manager.
- Backups are encrypted; key custody is **OD-11**. Do not put keys in the repo,
  a ticket, a shell history or an alert payload.
- Logs and alerts must not contain passwords, tokens, CV/contact bodies or raw
  PII. See `docs/operations/logging-retention-siem.md`.

## Security documentation

| Topic | Document |
|---|---|
| Current status / open decisions | `docs/CURRENT-STATUS.md` |
| CSP (report-only) | `docs/security/csp-policy.md` |
| Upload scanning (disabled by default) | `docs/security/upload-scanning.md` |
| Incident response | `docs/operations/incident-response.md` |
| Dependency review | `docs/operations/dependency-review.md` |
| Logging/retention/SIEM | `docs/operations/logging-retention-siem.md` |
| Production/operations runbook | `docs/deployment/production-runbook.md` |
| Backup/restore | `docs/deployment/backup-restore.md` |

**No production-readiness claim is made by this policy.** Browser QA, MySQL, CI,
CSP enforcement, WAF/SIEM, backup restore and the production migration remain
**NOT RUN**; open owner decisions are listed in `docs/CURRENT-STATUS.md`.
