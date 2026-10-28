# Authenticated RBAC/DAST smoke — 2026-10-28

`scripts/authenticated-smoke.py` exercises a disposable instance with temporary
**superadmin** and **editor** accounts. Credentials are supplied via environment
variables; no test password is committed.

```bash
DAST_SUPER_USER=... DAST_SUPER_PASS=... \
DAST_EDITOR_USER=... DAST_EDITOR_PASS=... \
python scripts/authenticated-smoke.py https://staging.example.com
```

## Result

**26 checks, 0 failures.** Raw output: [`authenticated.txt`](authenticated.txt).

| Area | Verified |
|---|---|
| Anonymous | `/cpanellogin/users` ends at the login page |
| Superadmin | dashboard, users, contact inbox, audit logs, settings, news edit all 200 |
| Admin pages | `noindex` present |
| MFA | setup returns 404 while `MFA_ENABLED=false` |
| Editor | dashboard and news edit allowed |
| Editor denials | users, settings, audit logs, contact inbox, candidate PII — all **403** |
| Editor destructive | cannot disable a superadmin (403) |
| Editor settings API | PUT `/api/v1/admin/settings` — **403** |
| Logout | superadmin session no longer reaches `/cpanellogin` |

## Notes

- The disposable database was a copy of `database/testing.sqlite`; the two
  temporary users were deleted with it. No owner database or real account was
  touched.
- The **admin login throttle** (5/min/IP) can reject repeated runs; wait for the
  window to reset. This is expected limiter behaviour, not a defect.
- Not covered: upload abuse, MFA enrol/verify/recovery, password-reset session
  invalidation, destructive CRUD side effects, business-logic abuse, TLS/WAF.
- Full authenticated DAST on staging remains **NOT RUN**.
