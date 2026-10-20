# Security policy

## Reporting

Report vulnerabilities privately to the repository owner. Do not open a public
issue containing credentials, personal data, or exploitable details.

## Secrets

- `.env`, `.env.*` (except `.env.example`), database dumps, applicant CVs, and
  runtime uploads are not versioned.
- Production bootstrap credentials come from `BOOTSTRAP_ADMIN_PASSWORD`.
- If a credential is exposed, rotate it first, then remove it from history.
  Removing a commit is not a substitute for rotation.

## Supported versions

Only the current `main` branch is supported. Deployments are manual and require
explicit owner authorization.
