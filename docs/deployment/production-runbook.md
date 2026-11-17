# Company 59 - Production Deployment Runbook & Operations Guide

> **Status: planning/runbook — no production authorization and no production
> verification.** The local code/config is applied for B-01..B-14 and B-17, but
> browser QA, MySQL, CI, WAF/CDN, real alert delivery, log shipping, TLS/HSTS
> probes and the production migration are **NOT RUN**. OD-08/OD-11/OD-13/OD-21
> remain open. Use [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md) for the current
> gate list; a checked box in this runbook still requires attached evidence.

**System:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Architecture:** Laravel **12.70.1** / PHP **8.2** verified (deployment target **8.3**, OD-08) / MySQL 8.0 / Nginx or Apache / cPanel  
**Document Version:** 1.2.0 (B-18 truth pass; B-17 operational readiness)  
**Date:** October 27, 2026  

---

## 1. System Requirements & Prerequisites

### 1.1 Server Environment
- **PHP Version:** PHP **8.2** minimum (verified on 8.2.12); **PHP 8.3** is the deployment target (OD-08). PHP 8.2 reaches security EOL 2026-12-31.
- **Required PHP Extensions:**
  - `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- **Database Engine:** MySQL 8.0+ or MariaDB 10.5+
- **Recommended Memory Limit:** `256M` or `512M`
- **Max Upload File Size:** `50M` (`upload_max_filesize` and `post_max_size`)

### 1.2 Required Directory Permissions
Ensure web server user (`www-data`, `nginx`, or cPanel account user) has write permissions:
```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

---

## 2. Production Environment Configuration (`.env`)

Configure the production environment variables:

```ini
APP_NAME="CÔNG TY TNHH MTV 59"
APP_ENV=production
APP_KEY=base64:YOUR_GENERATED_APP_KEY_HERE
APP_DEBUG=false
APP_URL=https://company59.vn

LOG_CHANNEL=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=company59_prod
DB_USERNAME=company59_user
DB_PASSWORD=YOUR_STRONG_SECURE_PASSWORD
DB_PREFIX=oc_

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
SESSION_DRIVER=file
SESSION_LIFETIME=120

# Private Storage Disk for Candidate CVs
FILESYSTEM_PRIVATE_ROOT=/var/www/company59/storage/app/private
```

---

## 3. Step-by-Step Deployment Procedure

### Step 1: Clone or Sync Repository
```bash
cd /var/www/company59
git pull origin main
```

### Step 2: Install Composer Dependencies (Production Mode)
```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

### Step 3: Run Database Migrations
```bash
php artisan migrate --force
```

### Step 3b: Seed the Production Baseline
The sanitized SQL dump (and a fresh migration) intentionally contains no user accounts.
Set `BOOTSTRAP_ADMIN_PASSWORD` in `.env` first, then run **only**:
```bash
php artisan db:seed --class=ProductionSeeder --force
```
`ProductionSeeder` runs the structural seeders (languages, taxonomy, navigation, UI
labels, bootstrap admin) and `UserSeeder` uses `firstOrCreate`, so an existing
administrator password is never reset.

> [!IMPORTANT]
> **OD-14 is the owner gate for company content.** Until the owner supplies and
> signs off the truthful baseline in `database/seeders/demo-content-manifest.php`,
> `ProductionSeeder` deliberately **fails** after the structural rows with an
> explicit OD-14 message. This is the correct safe state: it never invents or
> publishes demo content. Do **not** run `DatabaseSeeder` or a demo seeder in
> production.
>
> **Never run `migrate:fresh` against an existing database.** It destroys real
> content and candidate/contact data. Use `php artisan migrate --force` for
> additive migrations.
>
> Existing databases are cleaned with the owner-gated procedure in
> `docs/deployment/demo-content-cleanup.md`; there is no automatic purge command.

### Step 4: Link Public Storage & Verify Isolation
```bash
php artisan storage:link
```
> [!NOTE]
> Ensure candidate CVs in `storage/app/private/cv` are never symlinked to public directory.

### Step 5: Warm & Optimize Caches
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 5b: Generate responsive image derivatives (B-15)
```bash
# Always safe to rerun; existing current files are skipped.
php artisan images:variants --group=hero
php artisan images:variants --group=pictures --limit=200
# Upstream production-sync media on the public disk (required after an ingest,
# and after `storage:link`; derives are written next to the source files).
php artisan images:variants --group=production_sync
```
This writes AVIF/WebP/JPEG siblings next to hero/picture images. It does not
change database URLs and a missing derivative falls back to the original
`<img>`. Preview a first batch with `--dry-run`; use `--force` only when a
source was replaced but kept its filename. Run it after every content import or
bulk media upload, and keep the command output in the release evidence. See
[`../performance/image-delivery.md`](../performance/image-delivery.md).

> [!IMPORTANT]
> Derivatives are public files. If the release uses a CDN, purge the generated
> `-480/-768/-1280` prefixes after a forced regeneration; edge CDN/WAF remains
> **B-17 / OD-21**.

### Step 6: Execute Automated Production Diagnostics
```bash
php artisan deploy:verify --full
```
Every check must be **PASS**. As of B-03, demo content is a hard **FAIL**; the
only remaining WARN is the CSP `unsafe-inline` defect owned by B-04.
`--strict` promotes every WARN to a failure and is the G5-B gate:
```bash
php artisan deploy:verify --full --strict
```
Also run the read-only demo audit and keep the JSON with the release evidence:
```bash
php artisan cms:demo-content-audit --json > demo-audit-release.json
```

---

## 4. Web Server Configuration

### 4.1 Nginx Server Block (`/etc/nginx/sites-available/company59.vn`)
```nginx
server {
    listen 80;
    server_name company59.vn www.company59.vn;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name company59.vn www.company59.vn;

    root /var/www/company59/public;
    index index.php index.html;

    ssl_certificate /etc/letsencrypt/live/company59.vn/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/company59.vn/privkey.pem;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "0" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    charset utf-8;
    client_max_body_size 50M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 4.2 cPanel / Apache (`public/.htaccess`)
The repository includes an optimized `.htaccess` inside `public/`. In cPanel:
1. Point DocumentRoot to `public_html/public` or `/home/user/company59/public`.
2. Select PHP version 8.2 via **cPanel MultiPHP Manager**.
3. Enable `mod_rewrite`, `mod_headers`, and `mod_expires`.

---

## 5. Scheduled Tasks & Automation (Cron Job)

Add the Laravel scheduler to server crontab:
```bash
crontab -e
```
Add the following single line:
```cron
* * * * * cd /var/www/company59 && php artisan schedule:run >> /dev/null 2>&1
```

---

## 6. Post-Deployment Verification Checklist

- [ ] Verify homepage loads with SSL: `https://company59.vn/`
- [ ] Test admin authentication: `https://company59.vn/cpanellogin/login`
- [ ] Confirm audit log record appears in `https://company59.vn/cpanellogin/audit-logs`
- [ ] Test API Documentation: `https://company59.vn/api/docs`
- [ ] Test Search API endpoint: `curl https://company59.vn/api/v1/search?q=59`
- [ ] Test online career CV upload and check private storage isolation.
- [ ] Test legacy URL 301 redirects (e.g. `/index.php?route=news/article&news_id=8`).
- [ ] Confirm `GET /health` returns **200** and every check is `ok` (B-17).
- [ ] Confirm `php artisan ops:check` returns **0** and shows the expected operations controls (B-17).
- [ ] Confirm the edge WAF/CDN, TLS/HSTS, trusted proxies/hosts and DB users with §9 (B-17 / OD-21).
- [ ] Confirm a hero/card image serves `<picture>` with AVIF/WebP `source` tags, and the original still loads if a derivative is missing (B-15).
- [ ] Confirm `Cache-Control: max-age=31536000, public, immutable` on `-480.avif` and `/fonts/*.woff2`, and `max-age=0` on HTML (B-15).
- [ ] Confirm Brotli/gzip and OPcache with `web-server-hardening.md` §5; record the probe output (B-15 / B-17).

---

## 7. Rollback Procedure

If critical issues arise during deployment:
```bash
# 1. Put application into maintenance mode
php artisan down --secret="emergency-bypass-token"

# 2. Revert code to previous release tag
git checkout <PREVIOUS_STABLE_TAG>

# 3. Clear cached configurations
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 4. Re-optimize
php artisan config:cache
php artisan route:cache

# 5. Bring application back online
php artisan up
```

---

## 8. Backup and Restore

Encrypted backups, the schedule, encryption-key custody, offsite hook and the
restore drill are documented in
[`docs/deployment/backup-restore.md`](backup-restore.md). A backup must be
verified with `php artisan cms:restore-drill` before it is counted as release
evidence; offsite provider and key custody remain OD-11 decisions.

---

# 9. Operational readiness (B-17, pre-launch)

B-17 covers the controls that must be true **before** public traffic: edge
WAF/CDN and rate limits, TLS/HSTS, trusted proxies/hosts, health monitoring,
alerting, audit retention/offsite, database least privilege and the incident
runbook. The provider choice is **OD-21**; until the owner answers it, the
application ships with safe disabled defaults and placeholders only.

Filling `OPS_*` variables does **not** create a WAF, CDN, webhook receiver,
log shipment or database grant. Each control is applied in its provider and
verified with the commands below; record the output in the release evidence.

## 9.1 Health and readiness probes

Two public, unauthenticated endpoints are registered outside the `web`
middleware group so a database/cache outage cannot be turned into a 500 by
session or URL-alias middleware before the probe runs:

| Endpoint | Purpose | Healthy | Failure |
|---|---|---|---|
| `GET /health` | Readiness: application key, database, cache, queue, storage | `200`, `{"status":"ok","checks":{...}}` | `503`, `{"status":"failed",...}` |
| `GET /health/live` | Liveness: PHP/application only | `200` | process/host down |

`/health` runs these checks:

| Check | What it does | Typical failure |
|---|---|---|
| `app` | Confirms `APP_KEY` is configured (never prints it) | missing/invalid key |
| `database` | Opens the configured connection and runs `select 1` | credentials, server down, wrong DB |
| `cache` | Writes/reads/forgets a random probe key | cache server unreachable or read-only |
| `queue` | Validates the queue connection; for `database`, the jobs table exists | missing `jobs` table or unsupported driver |
| `storage` | Verifies `storage/app`, `storage/framework/cache` and `bootstrap/cache` exist and are writable | permissions, full/read-only volume |

The HTTP response contains only check names and `ok`/`failed`; exception
messages, DSNs, paths and credentials are **not** returned. Reason codes are
available to operators:

```bash
php artisan ops:check
php artisan ops:check --json
```

`ops:check` also prints the operations-control state: edge provider label,
WAF/CDN/origin-lockdown flags, uptime monitoring, alert hook configured yes/no,
log shipping, audit retention, DB separate-user policy and incident contact.
It never prints the webhook URL. Exit code is `0` only when every runtime check
is `ok`, otherwise `1`.

`deploy:verify --full` remains the **configuration** gate (mail, queue, session,
CSP, logging, demo content, schema). `ops:check` is the **runtime** probe. Run
both: `deploy:verify` does not make HTTP requests, and `/health` does not check
configuration policy.

Monitor `/health` over HTTPS from at least two regions every 60 seconds; alert
after **2 consecutive failures** (avoid paging on a single deploy restart).
`/health/live` is for process supervision only. Do not put either endpoint
behind admin authentication, and do not cache the response: both send
`Cache-Control: no-store, max-age=0`.

## 9.2 WAF/CDN, edge rate limits and origin lockdown

Pick the provider under **OD-21** and record its label in
`OPS_PROVIDER_LABEL`, then apply the controls in the provider console:

| Control | Minimum configuration | Evidence |
|---|---|---|
| WAF | Managed OWASP/core rules in blocking mode; logging on | attack payload blocked; rule IDs recorded |
| Bot management | Challenge managed bots on auth, contact, career and search endpoints | challenge/block events visible |
| Edge rate limits | Login ≤ 10/min/IP; contact/CV ≤ 10/min/IP; API search ≤ 60/min/IP; global ≤ 300/min/IP with burst allowance | `429` on a controlled burst |
| Origin lockdown | Origin firewall accepts only provider IP ranges (or mTLS); no public alternate hostname/IP | direct-to-origin request times out/403 |
| Upload limit | Edge request body limit matches the application (50 MB) | oversized request rejected at edge |
| Cache policy | HTML and authenticated/admin/API responses not cached; static assets immutable | response headers + provider cache rules |

The application already throttles login (`5/min` per username+IP), public forms
(`throttle:10,1`), API (`60/min`) and media uploads (`throttle:media-upload`,
`UPLOAD_MEDIA_RATE_LIMIT`). Edge limits are a second layer, not a replacement.

**Origin lockdown verification (run from outside the provider network):**

```bash
# Replace with the real origin IP and host; do not publish the origin IP.
curl -sS -o /dev/null -w '%{http_code}\n' --max-time 5 \
  --resolve company59.vn:443:<ORIGIN_IP> https://company59.vn/health
# Expected: timeout, connection refused, or 403 — never 200.

curl -sSI https://company59.vn/ | grep -iE 'server:|cf-ray:|x-served-by:'
# Record the edge provider's marker; origin must not be directly reachable.
```

Spoofed `X-Forwarded-For`/`X-Real-IP` from an untrusted source must not change
the logged client IP. Only trust provider ranges in `TRUSTED_PROXIES`; never set
`*` on a host that can be reached directly. The application's `TrustProxies`
reads this list.

**Rollback:** disable the new WAF rules or restore the previous DNS record;
keep the origin firewall in place. Rate-limit changes are independent and can
be reverted one rule at a time. Do not remove origin lockdown to "test" unless
the window is announced and time-boxed.

## 9.3 TLS, HSTS, trusted hosts and proxies

Requirements:

- TLS **1.2 and 1.3** only; weak ciphers disabled; valid certificate chain;
  HTTP on port 80 redirects to HTTPS with a 301.
- `APP_URL=https://<production-host>`; `TRUSTED_HOSTS` lists every accepted
  hostname (the APP_URL host and subdomains are always accepted).
- `TRUSTED_PROXIES` lists the actual proxy/edge ranges. Empty means the app
  ignores forwarded headers; `*` is acceptable only when the origin is
  unreachable except through the proxy.
- HSTS is emitted by `SecurityHeaders` when `APP_URL` is HTTPS or the request
  is secure: `Strict-Transport-Security: max-age=31536000; includeSubDomains`.
  Do not add a second, conflicting HSTS header at the edge. HSTS **preload**
  (and extending `includeSubDomains` to every subdomain) requires owner approval
  and every subdomain being HTTPS-ready.
- Certificate expiry alert at 21 days; renewal owner recorded.

Verify (replace the host):

```bash
curl -sSI https://company59.vn/ | grep -iE 'strict-transport-security|x-frame-options|x-content-type-options|content-security-policy'
echo | openssl s_client -connect company59.vn:443 -servername company59.vn 2>/dev/null \
  | openssl x509 -noout -subject -issuer -dates
curl -sSI http://company59.vn/ | head -n 5          # expect 301 to https
php artisan deploy:verify --full                      # trusted proxies/hosts, URL, CSP, session
```

If `TRUSTED_PROXIES` is wrong, password-reset links, secure-cookie detection
and `request()->ip()` (rate limits/audit) become unreliable even though the
site appears to work. Re-test login throttling and the audit IP after any proxy
change.

## 9.4 Database least privilege (OD-21)

**Never run the application as MySQL `root`.** Use three separate accounts and
keep their passwords in the secret store, not in this document or the repo:

| Account | Purpose | Grants |
|---|---|---|
| `<app_user>` | Runtime web/queue | `SELECT, INSERT, UPDATE, DELETE` on the application database; no DDL, `FILE`, `SUPER`, `GRANT OPTION` or global privileges |
| `<migrate_user>` | Deploy-time migrations only | DDL on the application database; disabled or rotated outside the deploy window |
| `<backup_user>` | `mysqldump` / restore drill | `SELECT, SHOW VIEW, TRIGGER, EVENT` on the application database; add `LOCK TABLES` only if a non-transactional table requires it; no write grants |

Template (placeholders intentionally not executable as-is):

```sql
CREATE USER '<app_user>'@'<app-host>' IDENTIFIED BY '<from-secret-store>';
GRANT SELECT, INSERT, UPDATE, DELETE ON `<database>`.* TO '<app_user>'@'<app-host>';

CREATE USER '<backup_user>'@'<backup-host>' IDENTIFIED BY '<from-secret-store>';
GRANT SELECT, SHOW VIEW, TRIGGER, EVENT ON `<database>`.* TO '<backup_user>'@'<backup-host>';

-- Migration user: grant only for the deploy window, then revoke.
-- GRANT CREATE, ALTER, INDEX, DROP, REFERENCES ON `<database>`.* TO '<migrate_user>'@'<deploy-host>';
FLUSH PRIVILEGES;
```

Verify least privilege:

```bash
mysql -u <app_user> -p -e "SELECT CURRENT_USER(); SHOW GRANTS;"
mysql -u <app_user> -p <database> -e "CREATE TABLE __should_fail (id INT);"
# Expected: ERROR 1142 (access denied).

mysql -u <backup_user> -p -e "SHOW GRANTS;"
mysqldump --defaults-extra-file=<0600-option-file> --single-transaction \
  --routines --triggers --no-tablespaces <database> > /dev/null
# Expected: dump succeeds; option file keeps the password out of ps/history.
```

Record the account names in `OPS_DB_APP_USER_LABEL` / `OPS_DB_BACKUP_USER_LABEL`
(names only, never passwords). `OPS_DB_REQUIRE_SEPARATE_USERS=true` is the
documented policy; `ops:check` reports whether it is still set. The application
does not verify MySQL grants at runtime — the `SHOW GRANTS` evidence does.

Rotate the app password and update `.env` plus the secret store; restart
PHP-FPM/queue workers so the new credential is loaded. Do not grant `FILE`,
`SUPER`, `PROCESS` or global `ALL` to the runtime user.

## 9.5 Audit retention, offsite copy and log shipping

`audit_logs` records authentication, role/user changes, settings, PII
views/downloads, exports and destructive actions (B-05/B-11). Retention is a
legal decision (**OD-13**); the shipped default is 90 days to match
`audit:prune --days=90` and is a placeholder, not an approved policy.

```bash
# Review first; this deletes rows.
php artisan audit:prune --days=<approved-days> --force

# Offsite/immutable copy is disabled until OD-13/OD-11 name the destination.
# OPS_AUDIT_OFFSITE=false
```

- Do not enable scheduled pruning until OD-13 confirms the retention period,
  legal hold and candidate/contact PII rules.
- Offsite audit copies must be encrypted, access-controlled and retained for
  the approved period; record the destination and immutability mode.
- Dependency and runtime patch cadence (weekly audit, monthly review, quarterly
  window) is in [`../operations/dependency-review.md`](../operations/dependency-review.md).
- Log shipping is **disabled** by default (`OPS_LOG_SHIPPING_ENABLED=false`).
  The integration design, fields, retention and SIEM connection outline are in
  [`../operations/logging-retention-siem.md`](../operations/logging-retention-siem.md).
  No shipper or SIEM is configured or verified. Until one is, logs stay in
  `storage/logs` with the daily channel and `LOG_DAILY_DAYS` rotation.
- Never put request bodies, passwords, CV contents or contact messages into
  alert payloads or shipped logs. The application logs identifiers and
  bounded messages only.

## 9.6 Monitoring and alert rules

Set the receiver under OD-21:

```dotenv
OPS_ALERTS_ENABLED=true
OPS_ALERT_WEBHOOK_URL=<https-secret-webhook-from-secret-store>
OPS_ALERT_CHANNEL=<slack|opsgenie|pagerduty|email>
OPS_UPTIME_ENABLED=true
OPS_UPTIME_ENDPOINTS=/health
```

Delivery rules:

1. When `OPS_ALERTS_ENABLED=true` and `OPS_ALERT_WEBHOOK_URL` is set, the
   operations hook is used for all events, including **backup failure**.
2. While operations alerts are disabled, a backup failure falls back to
   `BACKUP_ALERT_WEBHOOK_URL` (B-06 compatibility).
3. Production rejects a plain-HTTP webhook; use HTTPS only.
4. Payloads are size-bounded; secret-looking keys (`password`, `token`,
   `api_key`, `authorization`, `cookie`, `dsn`, …) are dropped and
   secret-looking values are replaced with `[redacted]`. Do not rely on this as
   the only control: never place secrets in an alert context in the first place.
5. A failed webhook never masks the original failure; it logs only the event,
   status/exception class and continues.

Backup failure is already wired: `BackupAlerter` emits `backup.failed` through
`OperationsAlertHook`. The remaining rules are for the edge/log platform and
must be created in the chosen provider (or a scheduled query) — they are not
application-side detectors in this card.

| Alert | Signal / query | Threshold | Severity | First action |
|---|---|---|---|---|
| **5xx rate** | Edge/WAF analytics or `storage/logs/laravel-*.log` level `error`/`critical` | > 1% of requests over 5 min, or ≥ 10 errors/5 min | Critical | Check `/health`, recent deploy, DB/cache; roll back if new |
| **Mail failure** | Failed mail jobs, `Failed to send` log lines, reset-form reports | Any failure in 10 min, or reset delivery fails | High | Check SMTP credentials/quota; resend via queue retry |
| **Queue backlog** | `SELECT COUNT(*) FROM jobs;` oldest `available_at`; `failed_jobs` | > `OPS_QUEUE_BACKLOG_WARNING` (1000) or oldest > 15 min; any `failed_jobs` growth | High | Start/scale worker; inspect failed job; retry after fix |
| **Backup failure** | `backup.failed` webhook, `backup_failed` audit rows, missing `backup_created` | Any failure, or no `backup_created` by 03:00 | Critical | Follow backup-restore.md §5/§8; do not prune backups |
| **Login anomalies** | `Failed admin login attempt`, lockout warnings, successful logins from new IP/ASN | > 10 failures/IP/5 min, > 5 lockouts/15 min, or success from unexpected geography | High | Block IP at edge, disable account, rotate sessions/passwords |
| **Health** | External `/health` probe | 2 consecutive non-200 | Critical | Check the failed dependency; use `/health/live` to separate app from DB |
| **TLS expiry** | Certificate monitor | < 21 days | High | Renew certificate; verify chain |
| **Disk** | Host/volume monitor | > 85% used | High | Free space; check logs/backups/uploads |
| **DB saturation** | MySQL metrics | Connections > 80% or slow queries sustained | High | Identify query; add index/capacity; do not restart blindly |

Useful manual checks:

```bash
php artisan ops:check
tail -n 100 storage/logs/laravel-$(date +%F).log   # keep PII out of tickets
php artisan queue:failed
mysql -u <app_user> -p <database> -e "SELECT COUNT(*) AS jobs FROM jobs;"
```

Post-launch: watch the 24–72 h window (`OPS_UPTIME_REVIEW_WINDOW_HOURS`), confirm
backups ran, review CSP reports, and only then close G6.

## 9.7 Incident response

The full runbook (roles, severity, playbooks, PII/breach handling, evidence,
communications and post-incident review) is
[`../operations/incident-response.md`](../operations/incident-response.md). The
summary below is the operator quick reference; keep both in sync.

Contacts are owner-supplied placeholders:

```dotenv
OPS_INCIDENT_CONTACT=<on-call/security contact>
OPS_INCIDENT_ESCALATION=<manager/owner escalation>
OPS_STATUS_PAGE_URL=<status page, if any>
```

Do not invent names, phone numbers or a rota in the repository.

Severity guide:

| Severity | Example | Response |
|---|---|---|
| **SEV-1** | Site down, data breach, admin takeover, backups failing for > 24 h | Page on-call immediately; notify owner; preserve evidence; consider maintenance mode |
| **SEV-2** | Login broken, mail down, queue stalled, sustained 5xx | Acknowledge in 15 min; fix or work around; update status page |
| **SEV-3** | Single feature degraded, elevated errors without data risk | Next business day; track to closure |

Procedure:

1. **Detect and record.** Open an incident note: start time (UTC+7), detector,
   affected hosts/endpoints, first evidence. Do not paste secrets or PII.
2. **Triage.** Use `/health`, `/health/live`, `ops:check`, `deploy:verify --full`,
   logs, edge analytics and the alert rule table. Decide severity and owner.
3. **Contain.** Block the source at the edge, disable the affected admin
   account/session, rotate exposed credentials, or put the site in maintenance
   mode (`php artisan down --secret=...`). Do not destroy logs.
4. **Eradicate.** Fix the cause (deploy rollback, config/grant fix, dependency
   patch). For a suspected compromise, rotate DB/mail/webhook/APP_KEY material
   and invalidate sessions.
5. **Recover.** Use `docs/deployment/backup-restore.md`; verify `/health`,
   `deploy:verify --full`, login, CV download, upload and public pages. Confirm
   backups and alerts work before closing.
6. **Notify.** Candidate/contact PII exposure triggers the owner/legal
   notification path (OD-13). Do not speculate in public messages.
7. **Review.** Within 5 business days: timeline, root cause, what worked, action
   items with owners/dates. Update this runbook and the alert rules.

Evidence to keep: alert payloads, request IDs, edge rule IDs, audit rows,
`/health` responses, deploy/rollback commands, backup archive names and hashes.
Store access-controlled; never include credentials or raw PII.

## 9.8 B-17 go-live checklist

Every item needs evidence attached to the release record. A checked box without
evidence is not a pass.

- [ ] **OD-21 answered:** WAF/CDN provider, alert receiver, log shipment target
      and DB least-privilege owners/budget recorded.
- [ ] `OPS_PROVIDER_LABEL`, WAF/CDN flags and origin lockdown reflect the real
      edge configuration (not just the labels).
- [ ] Edge WAF managed rules block a controlled test payload; bot challenge and
      rate limits return `429`/challenge as configured.
- [ ] Origin accepts traffic only from the edge; direct-to-origin probe fails.
- [ ] TLS 1.2/1.3 only, valid chain, HTTP→HTTPS 301, HSTS header present once,
      certificate expiry alert configured.
- [ ] `APP_URL`, `TRUSTED_HOSTS` and `TRUSTED_PROXIES` match the topology;
      forwarded-IP spoof test does not change the audit/log IP.
- [ ] DB runtime, migration and backup accounts are separate; `SHOW GRANTS`
      evidence attached; app user cannot `CREATE`/`DROP`; backup dump succeeds.
- [ ] `GET /health` returns 200 with all checks `ok`; `/health/live` returns 200;
      a controlled failure returns 503 (test evidence attached).
- [ ] `php artisan ops:check` exits 0 on the production host; `--json` is archived.
- [ ] `php artisan deploy:verify --full --strict` passes (or each residual is
      explicitly accepted by the owner).
- [ ] Uptime monitor is active from two regions at 60 s; alert after 2 failures;
      test alert received and acknowledged.
- [ ] 5xx, mail, queue backlog, backup failure and login-anomaly alert rules are
      live in the chosen provider/log platform, with owners and escalation.
- [ ] Backup failure reaches the operations hook; a staging test event arrived
      with no secret/PII leakage.
- [ ] Audit retention period is approved (OD-13), pruning is scheduled only if
      approved, and offsite/immutable audit copy is configured or explicitly
      deferred with owner sign-off.
- [ ] Incident contact/escalation/status page are filled; on-call knows the
      runbook and the restore procedure.
- [ ] Log shipping/SIEM is either live (provider integration) or explicitly
      deferred; B-18 documents the design only and no shipper is configured.
- [ ] Rollback for each B-17 control is recorded and, where practical, rehearsed.

## 9.9 B-17 rollback

| Control | Rollback | Data risk |
|---|---|---|
| Edge WAF/CDN | Disable new rules or restore previous DNS; keep origin firewall | none |
| Edge rate limits | Remove/revert the rule one at a time | none |
| Alerts | `OPS_ALERTS_ENABLED=false`; clear `OPS_ALERT_WEBHOOK_URL`; backup fallback remains | none |
| Uptime monitor | Disable the external check | none |
| Log shipping | `OPS_LOG_SHIPPING_ENABLED=false` | none |
| Audit retention | Do not run `audit:prune`; restore the previous `OPS_AUDIT_RETENTION_DAYS` | deleted audit rows are not recoverable without a backup |
| DB least privilege | Re-grant the previous account only during an announced window; keep the backup user | credential changes require app restart |
| Health/ops code | Remove the two routes, controller/service/command and test; revert `RouteServiceProvider` and `BackupAlerter` | none (no schema/data change) |

The code portion of B-17 is additive: `config/operations.php`, the
`App\Services\Operations` classes, `HealthController`,
`OperationsCheckCommand`, the two health routes and the B-17 test. Reverting
them leaves the B-05/B-12/B-04b controls untouched.

## 9.10 Remaining OD-21 decisions

1. WAF/CDN provider, plan/budget, DNS ownership and change window.
2. Alert receiver (Slack/Opsgenie/PagerDuty/email), escalation rota, ack SLA
   and whether the same receiver handles backup failures.
3. Log shipping/SIEM destination and retention, or a documented deferral (B-18
   provides the design only; no shipper/SIEM is configured).
4. DB least-privilege account names/owners and rotation procedure; confirm no
   shared root account remains.
5. Incident contact, status page and legal/PII notification route (OD-13).
6. Final audit retention period and offsite/immutable destination.

Until these are answered, do not report B-17 as production-complete. The code
and runbook are ready; the provider controls are **NOT RUN**.

