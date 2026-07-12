# Deploy cPanel - IS Laundry Laravel

Panduan ini untuk shared hosting/cPanel tanpa VPS. Targetnya: tidak bergantung pada Redis, Supervisor, Horizon, WebSocket, atau worker permanen.

## Build Lokal

Jalankan di komputer lokal sebelum upload:

```powershell
composer install --no-dev --optimize-autoloader
npm install
npm run build
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

Folder yang wajib ikut ter-upload:

- `app`
- `bootstrap`
- `config`
- `database`
- `public`
- `resources`
- `routes`
- `storage`
- `vendor`
- `composer.json`
- `composer.lock`
- `.env` produksi

Folder/file yang tidak perlu di-upload:

- `node_modules`
- `tests`
- `.git`
- `.env` lokal

## Struktur Folder cPanel

Rekomendasi:

- Taruh source Laravel di luar `public_html`, misalnya `laundry-app`.
- Arahkan document root domain/subdomain ke `laundry-app/public`.

Jika paket cPanel tidak mengizinkan ubah document root, alternatif:

- Isi folder `public` Laravel dipindah ke `public_html`.
- File `index.php` di `public_html` harus menyesuaikan path ke source Laravel.

Contoh perubahan path:

```php
require __DIR__.'/../laundry-app/vendor/autoload.php';
$app = require_once __DIR__.'/../laundry-app/bootstrap/app.php';
```

## `.env` Produksi

Gunakan database MySQL dari cPanel:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

## Setelah Upload

Jika hosting menyediakan Terminal:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

Jika tidak ada Terminal, jalankan migration di lokal terhadap database hosting hanya kalau koneksi remote MySQL diizinkan. Jika tidak diizinkan, gunakan fitur import SQL/phpMyAdmin setelah schema stabil.

## PWA

PWA memakai:

- `public/manifest.webmanifest`
- `public/sw.js`
- `public/icons/pwa-icon.svg`

Service worker hanya cache asset statis seperti `/build`, `/icons`, dan manifest. Halaman transaksi tetap online-first agar data operasional tidak memakai cache lama.

## Catatan Rumahweb Unlimited S Small

- Hindari worker permanen.
- Jangan memakai Redis sebagai syarat utama.
- Jalankan `npm run build` di lokal, lalu upload hasil `public/build`.
- Scheduler intensif belum dipakai pada fase awal.
- Jika nanti migrasi ke VPS, struktur ini tetap aman karena masih mengikuti standar Laravel.
