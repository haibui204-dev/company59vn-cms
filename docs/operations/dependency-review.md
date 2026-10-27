# Dependency review and patching cadence

**Status:** policy and commands. The automated checks exist in
`.github/workflows/ci.yml` and `security/audit-gate.php`, but **CI has never run
on GitHub**. The local audit currently reports 0 advisories on the locked set.

**Scope:** Composer packages (`company59-cms/composer.json` / `composer.lock`),
the reserved frontend assets under `company59-cms/public/vendor/`, and the
runtime stack (PHP, MySQL/MariaDB, web server, TLS/OpenSSL, ClamAV when enabled).

---

## 1. Cadence

| Trigger | Action | Owner | Target |
|---|---|---|---|
| **Every push / PR** | `composer audit --locked` through `security/audit-gate.php` | CI (when enabled) | Blocking |
| **Weekly** | Review the automated audit result and any advisory feed; record “no change” or the action | Ops lead | Every Monday |
| **Monthly** | `composer outdated --direct`; review Laravel/PHP support dates, PHP/MySQL patch level and public vendor assets | Ops lead | First week |
| **Quarterly** | Planned upgrade window: patch/minor Composer updates, PHP/MySQL patch, browser/asset re-check | Ops lead + owner window | Quarterly |
| **Critical advisory** | Triage, patch or mitigate; consider taking the site offline if the advisory is exploitable and exposed (**OD-19**) | IC + ops lead | Same day |
| **High advisory** | Patch or documented mitigation with owner approval | Ops lead | ≤ 7 days |
| **Medium / low** | Patch in the next planned window; allowlist only with an expiring owner-approved entry | Ops lead | ≤ 30 days |
| **End of support** | Plan the next major/minor before the security-EOL date | Owner + lead | Before EOL |

Current support dates that drive the plan:

- **Laravel 12** security fixes until **2027-02-24** (B-07 recommendation: 12.70.1 now, plan the 12 → 13 jump before that date).
- **PHP 8.2** security EOL **2026-12-31**; the target runtime is **PHP 8.3** (OD-08).
- PHP 8.3/8.4 execution, MySQL 8 and staging are **NOT RUN** on this host.

## 2. Commands

Run from the repository root unless noted:

```bash
cd company59-cms

# What is installed / locked
composer validate --no-check-publish
composer check-platform-reqs
composer show --direct

# Advisory gate (same command as CI)
composer audit --locked --format=json > ../build/composer-audit.json
php ../security/audit-gate.php ../build/composer-audit.json

# Policy self-test (no network)
php ../security/audit-gate.php --self-test

# Review available direct updates; do not apply blindly
composer outdated --direct
```

The gate policy (also documented in `security/README.md`):

| Severity | Result |
|---|---|
| critical / high / unknown | **Fail.** Never allowlistable. |
| medium / low | Fail unless a matching, unexpired allowlist entry names the advisory, package, reason, linked card and approver. |

Allowlist entries are exceptions with an owner and an expiry, not a way to make
CI green. `security/audit-allowlist.json` is currently **empty**.

## 3. Change procedure

1. **Freeze**: record the current `composer.lock` SHA-256 and the test baseline.
2. **Resolve on a branch/copy**, never by hand-editing `vendor/`.
3. **Review the lock diff** for new transitive packages, abandoned packages and
   platform requirement changes; `composer why-not <package> <version>` explains
   blockers.
4. **Run**: `composer audit`, `security/audit-gate.php`, the full SQLite suite,
   PHP lint, Blade compile and route/config cache. MySQL/CI/staging are required
   before release, not optional.
5. **Record** the before/after lock hashes, audit output, suite counts, the
   reason and the rollback lock hash.
6. **Deploy** with the paired `composer.json` + `composer.lock`; run
   `composer install --no-dev --optimize-autoloader` from the lock, then
   `php artisan optimize:clear` and the production caches.

Never run `composer update` on a production host. Never add a package to satisfy
a test or a one-off script without the same review.

## 4. Public frontend assets

`company59-cms/public/vendor/` contains pinned libraries. They are not covered by
Composer audit. Check them during the monthly review:

- record the library name, version, upstream URL and local file hash;
- prefer a local pinned copy with an integrity/version note over a CDN;
- re-check when the upstream project publishes a security release;
- do not add a CDN origin to CSP just to avoid vendoring.

## 5. Runtime and infrastructure patches

- **PHP**: patch within the supported minor; the target is PHP 8.3 (OD-08). Record `php -v` and `php -m` on the host.
- **MySQL/MariaDB**: patch during the provider window; the MySQL suite is **NOT RUN** here.
- **Web server/TLS**: follow the provider; TLS 1.2/1.3, valid chain and HSTS verification are B-17/G5-B items.
- **ClamAV** (if enabled): keep signatures current (`freshclam`) and alert on scan errors; see [`../security/upload-scanning.md`](../security/upload-scanning.md).

## 6. Current state and residuals

| Item | State |
|---|---|
| Laravel | **12.70.1**; `composer audit` = **0 advisories**; `config.audit.block=true` |
| Allowlist | **Empty** |
| CI audit job | Defined; **never executed on GitHub** |
| MySQL suite | **NOT RUN** |
| PHP 8.3/8.4 | **NOT RUN** (host is PHP 8.2.12) |
| Frontend vendor inventory | Reviewed ad hoc; no signed inventory yet |
| Owner decisions | **OD-08** (target), **OD-19** (exposure) |

## 7. Records

Keep for each review: date, reviewer, lock hash, audit JSON, gate result, suite
result, decisions/exceptions and the next review date. Store them with the
release/operations evidence, not in chat. Do not include credentials or `.env`
values in the record.
