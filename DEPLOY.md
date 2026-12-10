# Scholara Production Deployment Guide

Deploy **Scholara ("One System. Every School.")** on a single 4GB RAM VPS running Ubuntu 24.04 LTS, PHP 8.4, Nginx, PostgreSQL 16, Redis, Supervisor, and Let's Encrypt SSL.

---

## 1. VPS Provisioning (Hetzner / DigitalOcean 4GB, Ubuntu 24.04)

Recommended minimum spec: **2 vCPU, 4 GB RAM, 80 GB NVMe SSD** (e.g., Hetzner CX22 / CPX21 or DigitalOcean Basic 4GB Droplet) on **Ubuntu 24.04 LTS**.

```bash
# 1. System update & base tools
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl unzip zip ufw fail2ban supervisor software-properties-common

# 2. Firewall
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw --force enable

# 3. PHP 8.4 + required extensions
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.4-fpm php8.4-cli php8.4-pgsql php8.4-redis php8.4-mbstring \
  php8.4-xml php8.4-bcmath php8.4-curl php8.4-zip php8.4-gd php8.4-intl php8.4-dom

# 4. Composer & Node.js 22 LTS
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs

# 5. Nginx + Certbot SSL
sudo apt install -y nginx certbot python3-certbot-nginx

# 6. PostgreSQL 16
sudo apt install -y postgresql postgresql-contrib
sudo -u postgres psql -c "CREATE USER scholara WITH PASSWORD 'REPLACE_WITH_STRONG_DB_PASSWORD';"
sudo -u postgres psql -c "CREATE DATABASE scholara OWNER scholara;"

# 7. Redis
sudo apt install -y redis-server
sudo systemctl enable --now redis-server
```

### Clone & Build Application

```bash
sudo mkdir -p /var/www/scholara
sudo chown -R www-data:www-data /var/www/scholara
sudo -u www-data git clone https://github.com/your-org/scholara.git /var/www/scholara
cd /var/www/scholara

sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data npm ci && sudo -u www-data npm run build
sudo -u www-data cp .env.example .env
sudo -u www-data php artisan key:generate
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan storage:link
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
```

---

## 2. Production Environment Template (`.env.production`)

Copy into `/var/www/scholara/.env` and replace all placeholder values:

```dotenv
APP_NAME=Scholara
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_PHP_ARTISAN_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://app.scholara.ng

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

# PostgreSQL 16
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=scholara
DB_USERNAME=scholara
DB_PASSWORD=REPLACE_WITH_STRONG_DB_PASSWORD

# Redis (Sessions, Cache, Queues)
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Mail (SMTP / Postmark / Resend)
MAIL_MAILER=smtp
MAIL_HOST=smtp.resend.com
MAIL_PORT=587
MAIL_USERNAME=resend
MAIL_PASSWORD=re_live_REPLACE_ME
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="no-reply@scholara.ng"
MAIL_FROM_NAME="Scholara"

# Paystack Live (https://dashboard.paystack.com/#/settings/developers)
PAYSTACK_PUBLIC_KEY=pk_live_REPLACE_ME
PAYSTACK_SECRET_KEY=sk_live_REPLACE_ME
PAYSTACK_BASE_URL=https://api.paystack.co

# Flutterwave Live (https://app.flutterwave.com/dashboard/settings/apis)
FLUTTERWAVE_PUBLIC_KEY=FLWPUBK-REPLACE_ME-X
FLUTTERWAVE_SECRET_KEY=FLWSECK-REPLACE_ME-X
FLUTTERWAVE_WEBHOOK_HASH=REPLACE_ME

# Stripe Optional (https://dashboard.stripe.com/apikeys)
STRIPE_KEY=pk_live_REPLACE_ME
STRIPE_SECRET=sk_live_REPLACE_ME
STRIPE_WEBHOOK_SECRET=whsec_REPLACE_ME

# Termii Live SMS (https://accounts.termii.com/#/settings)
TERMII_API_KEY=TL_LIVE_REPLACE_ME
TERMII_SENDER_ID=Scholara
TERMII_BASE_URL=https://api.ng.termii.com/api

# BulkSMS Nigeria Live Fallback (https://www.bulksmsnigeria.com/app/api-settings)
BULKSMS_NG_API_TOKEN=REPLACE_ME
BULKSMS_NG_FROM=Scholara

# SaaS Cron Security Token (generate: openssl rand -hex 16)
CRON_TOKEN=REPLACE_WITH_32_CHAR_RANDOM_HEX_TOKEN

# Google OAuth (https://console.cloud.google.com/apis/credentials)
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://app.scholara.ng/oauth/google/callback

# Offsite Backups (S3 / Cloudflare R2 / DigitalOcean Spaces)
BACKUP_OFFSITE_DISK=s3
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=eu-central-1
AWS_BUCKET=scholara-backups
AWS_ENDPOINT=
```

---

## 3. Supervisor Queue Workers

Create `/etc/supervisor/conf.d/scholara-worker.conf` to run queued jobs continuously (`DueFeeReminderJob`, `AbsentAlertJob`, `BulkSmsJob`, `DailySnapshotJob`, `AtRiskDetectionJob`, `PruneApiLogsJob`):

```ini
[program:scholara-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/scholara/artisan queue:work redis --queue=default,notifications,sms,reports --sleep=3 --tries=3 --max-time=3600 --memory=256
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/scholara/storage/logs/worker.log
stopwaitsecs=60
```

Reload Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start scholara-worker:*
sudo supervisorctl status
```

---

## 4. Cron Scheduler

Add the Laravel scheduler entry to `www-data`'s crontab (`sudo crontab -u www-data -e`):

```cron
* * * * * cd /var/www/scholara && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled tasks defined in `routes/console.php`:
- `00:30` daily: SaaS subscription status check (`SaaSService::checkSubscriptions()`, also reachable via `GET /cron/subscription_check?token={CRON_TOKEN}`)
- `01:00` daily: `php artisan backup:run` (per-school DB + uploads backup)
- `02:00` daily: `DailySnapshotJob` (analytics snapshots)
- `03:00` daily: `PruneApiLogsJob` (30-day API log retention)
- `08:00` daily: `DueFeeReminderJob` (automated overdue fee reminders)
- `06:00` Mondays: `AtRiskDetectionJob` (weekly AI at-risk student scan)

---

## 5. Daily Backups & Offsite Upload (S3 / Google Drive)

`php artisan backup:run` runs `App\Modules\SaaS\Services\BackupService::createDatabaseBackup()` for every active school and stores encrypted/isolated dumps under `storage/app/uploads/school-{id}-{slug}/backups/`.

When `BACKUP_OFFSITE_DISK=s3` is configured, `BackupService::uploadToOffsiteDisk()` streams each dump to your S3 / Cloudflare R2 / DigitalOcean Spaces bucket.

To mirror backups to **Google Drive** using `rclone`, add a daily cron entry after `01:30`:

```cron
30 1 * * * rclone sync /var/www/scholara/storage/app/uploads gdrive:ScholaraBackups --include "*/backups/**" --log-file=/var/log/scholara-rclone.log
```

Manual verification:

```bash
sudo -u www-data php /var/www/scholara/artisan backup:run
```

---

## 6. Nginx Config, SSL & Directory Permissions

Create `/etc/nginx/sites-available/scholara`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name app.scholara.ng;
    root /var/www/scholara/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    index index.php;
    charset utf-8;
    client_max_body_size 32M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable site, issue SSL certificate, and lock down permissions:

```bash
sudo ln -s /etc/nginx/sites-available/scholara /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

# Provision Let's Encrypt SSL + automatic renewal
sudo certbot --nginx -d app.scholara.ng --non-interactive --agree-tos -m ops@scholara.ng

# Strict permissions: storage/ and bootstrap/cache writable by www-data only
sudo chown -R www-data:www-data /var/www/scholara/storage /var/www/scholara/bootstrap/cache
sudo chmod -R 775 /var/www/scholara/storage /var/www/scholara/bootstrap/cache
```

### Zero-Downtime Update Routine

```bash
cd /var/www/scholara
sudo -u www-data php artisan down --refresh=15
sudo -u www-data git pull origin main
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize
sudo supervisorctl restart scholara-worker:*
sudo -u www-data php artisan up
```
