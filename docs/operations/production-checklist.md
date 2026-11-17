# Production deployment and operations checklist

**System:** Cổng Thông Tin & CMS Quản Trị — Công ty TNHH MTV 59 (Bộ Quốc Phòng)
**Document version:** 1.1.0 (B-18 truth pass)
**Target:** Linux (Ubuntu 22.04 LTS / RHEL 9), Nginx or Apache 2.4, PHP **8.3**
target (8.2 verified locally), MySQL 8.x

> **This is a template, not evidence.** No production deployment has been
> performed or verified from this repository. Every checkbox stays open until the
> command/output is attached to the release record. Browser QA, MySQL, CI,
> WAF/CDN, alerts, TLS probes and the production migration are **NOT RUN**. See
> [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

---

## 1. Pre-deployment configuration (`.env`)

Use `company59-cms/.env.production.example` as the key list, not as a secret
source. Set real values on the host/secret manager only.

```ini
APP_NAME="Company 59 CMS"
APP_ENV=production
# Generate on the production server only: php artisan key:generate --force
APP_KEY=<set-via-key-generate-on-server>
APP_DEBUG=false
APP_URL=https://company59.vn

LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<owner-database>
DB_USERNAME=<app-user>
DB_PASSWORD=<from-secret-store>
DB_PREFIX=oc_

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_DRIVER=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database

CSP_REPORT_ONLY=true
MFA_ENABLED=true
OPS_ALERTS_ENABLED=false
OPS_LOG_SHIPPING_ENABLED=false
```

Production runs with `MFA_ENABLED=true` (the template value). OD-12 still owns
the MFA policy (mandatory-for-admins, IP/VPN allowlist), so record OD-12
approval and test enrolment, challenge and recovery-code login before the
release. Turning MFA off is not a rollback step; it needs explicit owner
approval and a re-enable date.

Do not turn on `CSP_REPORT_ONLY=false`, CAPTCHA, retention, AV or any `OPS_*`
control until the corresponding owner decision and browser/provider test are
recorded. See [`../CURRENT-STATUS.md`](../CURRENT-STATUS.md).

## 2. Deployment steps

1. **Freeze and back up.** Stop the queue worker and scheduler, put the site in
   maintenance mode, confirm a verified database backup, record the current
   release SHA/lock hash, and snapshot the **active** `.env` (not the
   secret-manager copy) to `/etc/company59/secrets/production.env.previous`
   with mode `600`, owner `root:root`. The snapshot is the only source for the
   paired config + DB credential rollback.
2. **Install from the lock.**
   ```bash
   cd /var/www/company59/current/company59-cms
   composer install --no-dev --optimize-autoloader --no-interaction
   ```
3. **Permissions.** `storage` and `bootstrap/cache` writable by the web user;
   code read-only. `storage/app/private` must never be web-served.
4. **Migrate additively.**
   ```bash
   php artisan migrate --force
   ```
   Never run `migrate:fresh` against an existing database. The B-08/B-10/B-11/B-14
   migrations need OD-13 approval and a verified backup before production.
5. **Seed only the approved baseline.**
   ```bash
   php artisan db:seed --class=ProductionSeeder --force
   ```
   Until OD-14 is approved, `ProductionSeeder` intentionally fails after
   structural rows. Do not run demo seeders in production.
6. **Storage link.** `php artisan storage:link`; verify CVs remain private.
7. **Caches.** `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
8. **Health and config gates.**
   ```bash
   php artisan ops:check
   php artisan ops:check --json
   curl -sS -o /dev/null -w '%{http_code}\n' https://<host>/health
   php artisan deploy:verify --full
   ```
   `deploy:verify --full --strict` must pass (or every residual is explicitly
   accepted by the owner) before release. It currently fails on the local
   configuration and does not prove production.

## 3. Nginx template (review against the host)

```nginx
server {
    listen 80;
    server_name company59.vn www.company59.vn;
    return 301 https://company59.vn$request_uri;
}

server {
    listen 443 ssl http2;
    server_name company59.vn;
    root /var/www/company59/current/company59-cms/public;

    ssl_certificate /etc/letsencrypt/live/company59.vn/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/company59.vn/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    index index.php index.html;

    # Security headers. Do not set a second CSP here: the application emits the
    # nonce-based CSP (report-only by default). A static edge CSP would break it.
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css application/javascript application/json application/xml image/svg+xml;

    location ~* \.(jpg|jpeg|png|gif|ico|css|js|webp|svg|woff|woff2|ttf)$ {
        expires 365d;
        add_header Cache-Control "public, max-age=31536000, immutable";
        access_log off;
    }

    location ~ /\.(env|git|htaccess|sql|bak|log) { deny all; return 404; }

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
}
```

Nginx does not read `.htaccess`; copy the rules from
[`../deployment/web-server-hardening.md`](../deployment/web-server-hardening.md) and verify script execution
is denied in `uploads/`, `images/`, `pictures/` and `storage/`.

## 4. Scheduler and backups

Use the application scheduler, not a hand-written `mysqldump` cron, so the B-06
encryption/manifest/retention path is used:

```cron
* * * * * cd /var/www/company59/current/company59-cms && php artisan schedule:run >> /dev/null 2>&1
```

The schedule expects database backup 01:30 and full backup Sunday 02:30 (Asia/Ho_Chi_Minh).
Verify with `php artisan schedule:list`; a schedule entry is not proof the cron
runs. Offsite provider/key custody/RPO/RTO are **OD-11**; see
[`../deployment/backup-restore.md`](../deployment/backup-restore.md).

## 5. Verification matrix (all unchecked until evidenced)

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, valid `APP_KEY`, HTTPS `APP_URL`.
- [ ] `php artisan deploy:verify --full --strict` passes (or residuals accepted).
- [ ] `php artisan ops:check` exits 0; `/health` returns 200 with all checks `ok`.
- [ ] Controlled DB failure returns `/health` 503 without leaking DSN/exception.
- [ ] MySQL 8 full suite passes (`test-mysql`); migration applied from a verified backup.
- [ ] Browser QA: desktop + 320 px, no console/CSP violations, login/MFA/CV/contact/admin flows.
- [ ] CSP reviewed and (only after clean QA) enforced; `style-src` residual resolved or accepted.
- [ ] WAF/CDN, origin lockdown, edge rate limits and bot challenge verified (OD-21).
- [ ] TLS 1.2/1.3, valid chain, HTTP→HTTPS 301, one HSTS header, expiry alert.
- [ ] Separate DB app/backup accounts; `SHOW GRANTS` evidence; app cannot DDL.
- [ ] Uptime monitor from two regions; 5xx/mail/queue/backup/login alerts tested.
- [ ] Backup restore drill (MySQL) and offsite copy verified.
- [ ] Audit retention approved (OD-13); log shipping/SIEM live or explicitly deferred.
- [ ] Incident contact/escalation/status page filled; on-call knows the runbook.
- [ ] Search Console/Bing/Rich Results/crawl checks complete (B-13 external validation).
- [ ] Release authorization recorded (OD-15).

## 6. Rollback

1. **Freeze first.** `php artisan down`; stop the queue worker; disable the
   scheduler cron. Do not restore traffic before the previous release answers.
2. Restore the previous release files and `composer.lock`; `composer install`.
   Use an atomic symlink swap (`ln -sfn … current.new && mv -Tf … current`), and
   confirm the release directory exists and has `vendor/` before switching.
3. **Restore config and the DB credential together** while maintenance is still
   on. Install `production.env.previous` to the shared `.env` and re-`ALTER USER`
   to the `DB_PASSWORD` in that same snapshot. Restoring only the env, or only
   the database password, leaves the app unable to connect. Never print either
   value; read it root-side and pass the SQL on stdin.
4. `php artisan optimize:clear`; rebuild config/route/view caches.
5. Verify `/health` `200` through the maintenance bypass cookie, then `up` and
   restart the queue/cron. Re-run `/health`, `ops:check`, login and a public
   detail page; record the result.
6. Roll back migrations only after a verified backup; the B-14/B-10 schema is
   additive but `down()` drops columns.
7. Keep feature flags at their safe defaults (`CSP_REPORT_ONLY=true`,
   `OPS_*` disabled) while investigating. Production runs with
   `MFA_ENABLED=true`; turning MFA off is not a rollback step and requires
   explicit owner approval (OD-12) with a recorded reason and re-enable date.
8. **Rehearse both halves on staging** before production: code rollback, then a
   paired env + DB credential restore with a `/health` check through the bypass
   before `up`. A credential rollback that was never rehearsed is not a
   rollback path.
