# Company 59 CMS

Laravel 12 content-management system and public website for Company 59.
The legacy OpenCart reference project lives outside this repository.

## Current status

The code/config for B-01..B-18 is applied; the latest local suite is
**592 tests / 4,500 assertions** (commit `b5afb31`, PHP 8.2/SQLite). **This is
not a release-authorized state and must not be treated as launch-ready.**
Staging browser QA, WAF/alert/log-shipping controls, CSP enforcement and the
production migration remain unrun; `secret-scan` is red on `main` (local
smoke-evidence token). See
[`docs/CURRENT-STATUS.md`](docs/CURRENT-STATUS.md) for the card-by-card state,
open owner decisions and the latest evidence links.

## Requirements

- PHP **8.2+** (verified on 8.2.12; CI uses **8.3**; PHP 8.3 is the deployment target under OD-08) with `pdo_sqlite`, `gd`, `mbstring`, `xml`, `dom`, `curl`, `zip`, `fileinfo`
- Composer 2
- SQLite for local development/tests; MySQL 8/MariaDB for production (the MySQL suite is **NOT RUN** on this workstation)

## Quick start

```bash
cd company59-cms
cp .env.example .env
composer install
php artisan key:generate

# Local SQLite (edit .env)
# DB_CONNECTION=sqlite
# DB_DATABASE=database/database.sqlite
# DB_PREFIX=oc_
touch database/database.sqlite

php artisan migrate --seed
php artisan storage:link
php artisan serve
```

`php artisan db:seed` creates the first superadmin. In production set
`BOOTSTRAP_ADMIN_PASSWORD` first; the seeder refuses to run without it. In
local/testing a random password is generated and printed to the console.
The seeded account is never overwritten by a later seed (`firstOrCreate`).

## Seeding: demo vs production

Every seeder is classified in
`company59-cms/database/seeders/demo-content-manifest.php` as **real baseline**,
**demo** or **unverified**. Demo and unverified seeders are gated to `local` and
`testing`; a direct `db:seed --class=...` in any other environment throws.

- **Local/testing:** `php artisan migrate --seed` still provides demo data for
  development and browser QA.
- **Production:** seed only through ProductionSeeder:
  ```bash
  php artisan db:seed --class=ProductionSeeder --force
  ```
  Until owner decision **OD-14** approves the truthful content baseline,
  `ProductionSeeder` seeds structural rows only (languages, taxonomy, navigation,
  UI labels, bootstrap admin) and then fails with an explicit message. It never
  invents or publishes company content. Add only owner-approved seeders to
  `production_content_seeders` in the manifest after sign-off.
- **Never run `migrate:fresh` against an existing database.** It destroys real
  content and candidate/contact data. Use `migrate --force` for additive
  migrations.
- Check an existing database read-only at any time:
  ```bash
  php artisan cms:demo-content-audit          # dry run, exit 1 on findings
  php artisan cms:demo-content-audit --json   # structured report
  ```
  Cleanup is owner-gated; see
  `docs/deployment/demo-content-cleanup.md`. There is no automatic purge command.
- `php artisan deploy:verify --full` treats demo content as a **FAIL** (CSP is
  still a WARN until B-04); `--strict` promotes all WARNs to failures.

## Tests

```bash
cd company59-cms
php artisan test --compact

# Order-independence probe (local only; CI keeps the default order for now):
php artisan test --compact --order-by=random
```

`phpunit.xml` keeps `executionOrder="default"` and defines a coverage
placeholder with a **0% floor** (no gate yet). Randomised order is a local
hygiene probe: only switch the CI jobs to `--order-by=random` after a clean
random run is recorded in `docs/evidence/ci/`.

The current baseline is **592 passed / 4,500 assertions** on PHP 8.2/SQLite
(commit `b5afb31`, 2026-11-13). CI uses PHP 8.3 and adds a MySQL 8 `test-mysql`
job; CI is green on `main` (`aa861e4`, run 43435926454) and on
`release/b-hardening-12.70.1` (`607d8ac`, runs 40629300216 / 40629612017).
`secret-scan` flagged one historic local smoke-evidence token (gitleaks
`generic-api-key`, `docs/evidence/security-smoke/local.txt`, commit `cf410f5`);
no production credential is involved and later `main` pushes pass. Do not rely
on a pre-populated `database/testing.sqlite`; CI creates its own. Run the MySQL
job before claiming a release gate.

## Browser and security state

- CSP is **report-only** (`CSP_REPORT_ONLY=true`) with a nonce-based script
  policy; enforcement is blocked on browser QA. See
  [`docs/security/csp-policy.md`](docs/security/csp-policy.md).
- `php artisan deploy:verify --full` is the configuration gate; `php artisan
  ops:check` and `GET /health` are the runtime probes. See
  [`docs/deployment/production-runbook.md`](docs/deployment/production-runbook.md).
- Vulnerabilities: see [`SECURITY.md`](SECURITY.md) and
  `company59-cms/public/.well-known/security.txt`.

## Repository layout

| Path | Purpose |
|---|---|
| `company59-cms/` | Laravel application |
| `company59-cms/public/vendor/` | Pinned self-hosted frontend assets |
| `docs/` | Architecture, deployment, security, audit, migration |
| `execution/` | One-off QA/release scripts (credentials from `C59_ADMIN_PASSWORD`) |
| `.agents/` | Hermes agent skills and configuration |
| `directives/` | Operating procedures |

## Security and Git rules

- Never commit `.env`, database dumps, applicant CVs, or runtime uploads.
- Keep `BOOTSTRAP_ADMIN_PASSWORD` out of source and rotate any leaked credential.
- Work on a short-lived branch, open a PR with evidence, and merge only after CI.
- GitHub Free cannot enforce branch protection on private repositories. Until the repo is on
  GitHub Pro (or made public), PR + green CI is mandatory by convention rather than enforced by
  GitHub. See the note in `docs/audit/git-implementation-audit-2026-10-20.md`.
- Production deployment is manual and separately authorized; a merge does not deploy.

See `docs/deployment/production-runbook.md` and `SECURITY.md`.
