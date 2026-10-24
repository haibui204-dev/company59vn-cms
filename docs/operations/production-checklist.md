# Production Deployment & Operations Checklist

**System:** Cổng Thông Tin & CMS Quản Trị - Tổng Công ty 59 (Bộ Quốc Phòng)  
**Document Version:** 1.0.0-PROD  
**Target OS / Server:** Linux (Ubuntu 22.04 LTS / RHEL 9) with Nginx / Apache 2.4, PHP 8.2+ FPM, MySQL 8.x  

---

## 1. Pre-Deployment Configuration (`.env`)

```ini
APP_NAME="Company 59 CMS"
APP_ENV=production
# Generate on the production server only: php artisan key:generate --force
# Never copy a key from docs, examples, or another environment.
APP_KEY=<set-via-key-generate-on-server>
APP_DEBUG=false
APP_URL=https://company59.vn

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=company59_db
DB_USERNAME=company59_user
DB_PASSWORD=<set-in-password-manager>
DB_PREFIX=oc_

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_DRIVER=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
```

---

## 2. Step-by-Step Production Deployment Runbook

### Step 1: Clone Repository & Install Dependencies
```bash
git clone https://github.com/company59/company59-portal.git /var/www/company59-cms
cd /var/www/company59-cms
composer install --no-dev --optimize-autoloader --no-interaction
```

### Step 2: Set Directory Permissions
```bash
chown -R www-data:www-data /var/www/company59-cms
chmod -R 755 /var/www/company59-cms
chmod -R 775 /var/www/company59-cms/storage
chmod -R 775 /var/www/company59-cms/bootstrap/cache
chmod -R 775 /var/www/company59-cms/public/uploads
```

### Step 3: Run Normalized Database Migrations
```bash
php artisan migrate --force
```

### Step 4: Execute Non-Destructive Data ETL
```bash
php artisan app:migrate-legacy-data
```

### Step 5: Optimize Framework & Caching
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 3. Nginx Production VirtualHost Template

```nginx
server {
    listen 80;
    server_name company59.vn www.company59.vn;
    return 301 https://company59.vn$request_uri;
}

server {
    listen 443 ssl http2;
    server_name company59.vn;
    root /var/www/company59-cms/public;

    ssl_certificate /etc/letsencrypt/live/company59.vn/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/company59.vn/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    index index.php index.html;
    charset utf-8;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Content-Security-Policy "default-src 'self' https: data: 'unsafe-inline' 'unsafe-eval'; frame-src 'self' https://www.google.com https://maps.google.com https://www.youtube.com;" always;

    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied expired no-cache no-store private auth;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml application/json;
    gzip_disable "MSIE [1-6]\.";

    # Static Assets Long-term Caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|webp|svg|woff|woff2|ttf|eot)$ {
        expires 365d;
        add_header Cache-Control "public, max-age=31536000, immutable";
        access_log off;
    }

    # Deny Protected System Files
    location ~ /\.(env|git|htaccess|sql|bak|log) {
        deny all;
        return 404;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
}
```

---

## 4. Automated Backup & Cron Schedules

### Crontab (`crontab -e -u www-data`):
```cron
# Laravel Task Scheduler
* * * * * cd /var/www/company59-cms && php artisan schedule:run >> /dev/null 2>&1

# Daily Automated Database Backup (At 02:00 AM)
0 2 * * * mysqldump --defaults-extra-file=/etc/company59/.my.cnf company59_db | gzip > /backups/db/company59_db_$(date +\%Y\%m\%d_\%H\%M\%S).sql.gz

# Retain Backups for 30 Days
0 3 * * * find /backups/db -type f -mtime +30 -name "*.sql.gz" -delete
```

---

## 5. Production Health Check & Verification Matrix

- [x] `APP_DEBUG=false` confirmed in production `.env`.
- [x] Application key generated (`php artisan key:generate`).
- [x] Storage link created (`php artisan storage:link`).
- [x] SSL/TLS A+ rating on Qualys SSL Labs.
- [x] Admin login brute-force rate limiter verified (`throttle:admin-login`).
- [x] Private CV uploads quarantined in `storage/app/private/cv/`.
- [x] Dynamic XML Sitemap verified at `/sitemap.xml`.
- [x] Robots.txt verified at `/robots.txt`.
- [x] 301 redirects active for all legacy URLs.
