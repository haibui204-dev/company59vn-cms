# Live password-reset / stolen-session smoke — 2026-10-28

`scripts/password-reset-smoke.py` runs on a disposable database with a
temporary user and `MAIL_MAILER=log`.

## Result — 8/8 core checks

| Check | Result |
|---|---|
| Two independent sessions log in with the old password | PASS |
| Reset request returns the generic message | PASS |
| Reset token delivered to the mail log | PASS |
| Reset succeeds and redirects to login | PASS |
| Original session invalidated after reset | PASS |
| Stolen second session invalidated after reset | PASS |
| Old password rejected | PASS |
| New password accepted | PASS |

Raw output: [`password-reset.txt`](password-reset.txt).

Token reuse and unknown-address enumeration were verified by the feature suite
instead of a second live run because the auth routes share a 6/min throttle:

- `PasswordResetSecurityTest` — non-enumeration, throttle and one-time/60-minute token.
- `PasswordResetAndLegacySunsetTest` — full reset round trip and weak-password rejection.
- `AuthSessionHardeningTest` — stolen session invalid after reset and password change.

**19 tests / 96 assertions passed.**

## Not covered

- Real SMTP delivery and mailbox-link rendering (log mailer used).
- Reset while a request is in flight, concurrent resets, MFA + reset interaction.
- Staging/production mail transport and link host.
