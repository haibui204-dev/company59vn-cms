# HTTP security smoke — 2026-10-28

`scripts/security-smoke.py` is a dependency-free DAST-style probe for a running
instance. It is **not** a replacement for OWASP ZAP or a staging penetration
test; it is a repeatable preflight gate for headers, auth boundaries, CSRF,
reflection, method handling, path exposure, host validation, CSP nonces and
sitemap shape.

## Local result

```bash
python scripts/security-smoke.py http://127.0.0.1:8000
# {"base": "...", "total": 54, "failed": 0}
```

**54 checks, 0 failures.** Raw output: [`local.txt`](local.txt).

Checks include:

- CSP, `nosniff`, frame options, Referrer-Policy and Permissions-Policy on
  public pages;
- CSP nonce rotates between responses;
- admin UI redirects anonymous users and admin API rejects anonymous POSTs;
- `/.env`, `.git/config`, storage logs and traversal paths are not exposed;
- search XSS is escaped and SQL errors/stack traces are not leaked;
- TRACE/PUT/DELETE/PATCH are rejected;
- contact POST without CSRF returns 419;
- session cookie has `HttpOnly`/`SameSite`;
- `security.txt` and a canonical-only sitemap are served.

## Staging

Run against staging with strict host enforcement:

```bash
python scripts/security-smoke.py https://staging.example.com --strict-host
```

`TrustHosts` deliberately skips `local`/`testing`, so the local run marks the
forged-Host probe as a documented skip. `--strict-host` turns a 200 into a
failure and must be used on staging/production.

## Not covered

- Authenticated admin CRUD, file upload abuse, MFA flows, business-logic abuse.
- TLS/certificate/HSTS probing, WAF/CDN behaviour, rate-limit soak.
- A full DAST/penetration test and staging run remain **NOT RUN**.

## Authenticated extension

`scripts/authenticated-smoke.py` adds **26 authenticated RBAC checks** using
temporary superadmin/editor accounts on a disposable database. Combined with the
54 anonymous checks, 9 upload checks and 8 live password-reset checks:
**97 checks, 0 failures**. See
[`AUTHENTICATED.md`](AUTHENTICATED.md).


## Password reset

`scripts/password-reset-smoke.py` verifies two existing sessions are revoked
after a reset, the old password is rejected and the new one works. See
[`PASSWORD-RESET.md`](PASSWORD-RESET.md). Token reuse and non-enumeration are
covered by `PasswordResetSecurityTest` (19 focused tests / 96 assertions).
