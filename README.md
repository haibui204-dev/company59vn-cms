# Company 59 CMS

Laravel 10 content-management system and public website for Company 59.
The legacy OpenCart reference project lives outside this repository.

## Requirements

- PHP 8.1+ (CI uses 8.2) with `pdo_sqlite`, `gd`, `mbstring`, `xml`, `dom`, `curl`, `zip`, `fileinfo`
- Composer 2
- SQLite for local development/tests, MySQL/MariaDB for production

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

## Tests

```bash
cd company59-cms
php artisan test --compact
```

CI bootstraps a clean SQLite database (`migrate:fresh --seed`), runs
`php artisan deploy:verify`, then the test suite. Do not rely on a pre-populated
`database/testing.sqlite`; CI creates its own.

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
