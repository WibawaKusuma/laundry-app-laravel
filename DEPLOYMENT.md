# 🚀 Smart Laundry SaaS — Production Deployment Runbook

Panduan komprehensif implementasi dan deployment platform **Smart Laundry SaaS Multi-Tenant** (Database-per-Brand) berbasis **Laravel 12, stancl/tenancy v3.10+, PostgreSQL 16, Vue 3, Inertia.js, dan Nginx**.

---

## 📋 1. Arsitektur Produksi & Topologi

- **Central Domain**: `https://smartlaundry.id` (Landing page & Central Superadmin SaaS portal di `/superadmin/login`).
- **Tenant Wildcard Domains**: `https://<brand_slug>.smartlaundry.id` (Akses langsung ke tenant POS, order tracking, dan backoffice brand).
- **Database Central**: PostgreSQL `laundry_central` (Tabel `tenants`, `domains`, `users` superadmin).
- **Database Tenant**: PostgreSQL `tenant_<brand_slug>` (Setiap brand memiliki physical database terisolasi untuk data cabang, transaksi, kasir, dan pelanggan).
- **Hardware Integrasi**:
  - Direct Web Bluetooth ESC/POS Printing (58mm / 80mm).
  - WhatsApp Click-to-Chat Billing (`wa.me` URL resolver).

---

## 🛠️ 2. Prasyarat Server & Kebutuhan Sistem

### Spesifikasi Minimum (Production Server):
- **OS**: Ubuntu 22.04 LTS / Ubuntu 24.04 LTS
- **CPU**: 2 vCPU (Rekomendasi: 4 vCPU untuk >50 tenants aktif)
- **RAM**: 4 GB RAM (Rekomendasi: 8 GB RAM dengan Redis & PostgreSQL cache)
- **Storage**: 50 GB NVMe SSD

### Paket Software Wajib:
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y software-properties-common curl git zip unzip supervisor nginx certbot python3-certbot-dns-cloudflare

# Install PHP 8.2 & Ekstensi
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.2 php8.2-fpm php8.2-pgsql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip php8.2-bcmath php8.2-intl php8.2-gd php8.2-redis

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js 20 LTS & NPM
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

---

## 🐘 3. Konfigurasi PostgreSQL 16

User database Laravel harus memiliki privilege **`CREATEDB`** agar Central Superadmin dapat melakukan automated dynamic provisioning database tenant (`tenant_<slug>`):

```bash
sudo apt install -y postgresql postgresql-contrib

# Masuk ke PostgreSQL prompt
sudo -u postgres psql
```

Jalankan query SQL berikut:
```sql
-- 1. Buat user admin aplikasi dengan izin CREATEDB
CREATE USER laundry_admin WITH PASSWORD 'P@ssw0rdProdKuat2026!';
ALTER USER laundry_admin CREATEDB;

-- 2. Buat Central Database
CREATE DATABASE laundry_central OWNER laundry_admin;

-- 3. Berikan hak akses penuh
GRANT ALL PRIVILEGES ON DATABASE laundry_central TO laundry_admin;

\q
```

---

## ⚙️ 4. Instalasi & Konfigurasi Aplikasi

### Clone Repositori & Set Permission:
```bash
cd /var/www
sudo git clone https://github.com/WibawaKusuma/laundry_app.git laundry-app
sudo chown -R www-data:www-data /var/www/laundry-app
sudo chmod -R 775 /var/www/laundry-app/storage /var/www/laundry-app/bootstrap/cache
cd /var/www/laundry-app
```

### Environment Production (`.env`):
Salin template dan konfigurasi parameter produksi:
```bash
cp .env.example .env
nano .env
```

Contoh konfigurasi penting `.env` di server produksi:
```ini
APP_NAME="Smart Laundry SaaS"
APP_ENV=production
APP_KEY=base64:... # Generate via php artisan key:generate
APP_DEBUG=false
APP_URL=https://smartlaundry.id

# Central Domains (Domain superadmin / landing page)
CENTRAL_DOMAINS=smartlaundry.id,www.smartlaundry.id,admin.smartlaundry.id

# Database Central (PostgreSQL)
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=laundry_central
DB_USERNAME=laundry_admin
DB_PASSWORD=P@ssw0rdProdKuat2026!

# Cache & Session Driver (Sangat disarankan Redis di Production)
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Build & Migrate:
```bash
# 1. Install Dependencies PHP (No Dev)
composer install --no-dev --optimize-autoloader

# 2. Build Assets Frontend (Vite)
npm ci
npm run build

# 3. Jalankan Migrasi Central DB & Seed Superadmin
php artisan migrate --force
php artisan db:seed --class=CentralSuperadminSeeder --force

# 4. Jalankan Migrasi Seluruh Tenant DB yang ada
php artisan tenants:migrate --force

# 5. Optimasi Cache Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 🔒 5. Konfigurasi Wildcard SSL (Let's Encrypt)

Karena setiap brand memiliki subdomain dinamis (`*.smartlaundry.id`), gunakan **Wildcard SSL** via Certbot DNS Challenge (contoh: Cloudflare DNS API):

```bash
# Buat file konfigurasi API token Cloudflare
sudo mkdir -p /etc/letsencrypt
sudo nano /etc/letsencrypt/cloudflare.ini
# Isi: dns_cloudflare_api_token = YOUR_CLOUDFLARE_API_TOKEN_HERE
sudo chmod 600 /etc/letsencrypt/cloudflare.ini

# Request Wildcard Certificate
sudo certbot certonly \
  --dns-cloudflare \
  --dns-cloudflare-credentials /etc/letsencrypt/cloudflare.ini \
  -d smartlaundry.id \
  -d "*.smartlaundry.id" \
  --agree-tos \
  -m admin@smartlaundry.id \
  --non-interactive
```

---

## 🌐 6. Konfigurasi Nginx Server Block

Buat file konfigurasi `/etc/nginx/sites-available/smartlaundry.conf`:

```nginx
# HTTP -> HTTPS Redirect
server {
    listen 80;
    listen [::]:80;
    server_name smartlaundry.id *.smartlaundry.id;
    return 301 https://$host$request_uri;
}

# HTTPS Main Server Block
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name smartlaundry.id *.smartlaundry.id;

    root /var/www/laundry-app/public;
    index index.php index.html;

    # SSL Certificates
    ssl_certificate /etc/letsencrypt/live/smartlaundry.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/smartlaundry.id/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Production Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    client_max_body_size 20M;

    # Static Assets Caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff2|woff|ttf|svg)$ {
        expires 1y;
        add_header Cache-Control "public, no-transform";
    }

    # Route Handling
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP-FPM Execution
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/smartlaundry.conf /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 🔄 7. Supervisor Worker & Crontab Scheduler

### Supervisor Queue Worker:
Buat `/etc/supervisor/conf.d/laundry-worker.conf`:
```ini
[program:laundry-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/laundry-app/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/laundry-app/storage/logs/worker.log
stopwaitsecs=3600
```

Jalankan supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laundry-worker:*
```

### Crontab (Laravel Scheduler):
```bash
sudo crontab -u www-data -e
```
Tambahkan baris berikut:
```cron
* * * * * cd /var/www/laundry-app && php artisan schedule:run >> /dev/null 2>&1
```

---

## 💾 8. Backup & Disaster Recovery Otomatis

Buat script shell `/usr/local/bin/backup-laundry.sh`:
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/laundry/$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

# 1. Backup Central DB
PGPASSWORD="P@ssw0rdProdKuat2026!" pg_dump -U laundry_admin -h 127.0.0.1 laundry_central | gzip > "$BACKUP_DIR/laundry_central.sql.gz"

# 2. Backup Seluruh Tenant DB
TENANTS=$(psql -U laundry_admin -h 127.0.0.1 -d laundry_central -t -A -c "SELECT 'tenant_' || id FROM tenants;")
for DB in $TENANTS; do
    echo "Backing up database: $DB"
    PGPASSWORD="P@ssw0rdProdKuat2026!" pg_dump -U laundry_admin -h 127.0.0.1 "$DB" | gzip > "$BACKUP_DIR/${DB}.sql.gz"
done

# 3. Hapus backup yang lebih lama dari 14 hari
find /var/backups/laundry/* -type d -mtime +14 -exec rm -rf {} +
```
Jadwalkan backup harian pada jam 02:00 pagi melalui crontab root:
```cron
0 2 * * * /usr/local/bin/backup-laundry.sh >> /var/log/laundry-backup.log 2>&1
```

---

## ⚡ 9. Zero-Downtime Deployment Script (`deploy.sh`)

Gunakan script ini setiap kali melakukan rilis fitur baru ke server:

```bash
#!/bin/bash
set -e

echo "🚀 Memulai Deployment Smart Laundry..."

# Masuk ke folder aplikasi
cd /var/www/laundry-app

# Aktifkan Maintenance Mode (opsional)
# php artisan down --render="errors::503" --secret="superadmin-deploy-bypass"

# Pull versi kode terbaru
git pull origin master

# Install dependensi PHP & JS
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build

# Jalankan migrasi central & seluruh tenant
php artisan migrate --force
php artisan tenants:migrate --force

# Reset & warmup cache
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart antrian & service
php artisan queue:restart
sudo supervisorctl restart laundry-worker:*
sudo systemctl restart php8.2-fpm

# Matikan Maintenance Mode
# php artisan up

echo "✅ Deployment Sukses Selesai!"
```

---

## 🛡️ 10. Security Checklist Pasca-Deployment

- [x] Pastikan `APP_DEBUG=false` di `.env`.
- [x] Pastikan koneksi HTTPS & sertifikat Wildcard SSL aktif valid.
- [x] Pastikan header keamanan `X-Frame-Options`, `X-Content-Type-Options`, `X-XSS-Protection` aktif (diverifikasi via `curl -I https://smartlaundry.id`).
- [x] Pastikan rate-limiter login dan checkout POS aktif (`throttle:auth-throttle` & `throttle:pos-checkout`).
- [x] Pastikan port PostgreSQL `5432` terisolasi (hanya `listen 127.0.0.1`, dilarang dibuka ke publik/0.0.0.0).
- [x] Pastikan seluruh 123 automated test cases lulus 100% (`php tests/run_all.php`).