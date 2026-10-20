# Company 59 - Production Deployment Runbook & Operations Guide

**System:** CÔNG TY TNHH MTV 59 - BỘ QUỐC PHÒNG  
**Architecture:** Laravel 10 / PHP 8.2+ / MySQL 8.0 / Nginx or Apache / cPanel  
**Document Version:** 1.0.0 (Production Release)  
**Date:** August 18, 2026  

---

## 1. System Requirements & Prerequisites

### 1.1 Server Environment
- **PHP Version:** PHP 8.2.0 or higher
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

### Step 3b: Create the Bootstrap Administrator
The sanitized SQL dump (and a fresh migration) intentionally contains no user accounts.
Set `BOOTSTRAP_ADMIN_PASSWORD` in `.env` first, then run:
```bash
php artisan db:seed --class=UserSeeder --force
```
`UserSeeder` uses `firstOrCreate` and will not reset an existing administrator password.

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

### Step 6: Execute Automated Production Diagnostics
```bash
php artisan deploy:verify
```
Verify that all diagnostic checks return `<fg=green>PASS</>`.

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
    add_header X-XSS-Protection "1; mode=block" always;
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
