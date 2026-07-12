# IS Laundry Laravel

Aplikasi manajemen laundry berbasis Laravel untuk operasional IS Laundry Darmasaba. Project ini dibuat sebagai migrasi dan penyempurnaan dari sistem lama, dengan fokus pada UI yang lebih modern, struktur data yang lebih rapi, transaksi berbasis keranjang, promo yang lebih terkontrol, PWA, dan deploy yang tetap ramah cPanel.

## Stack

- PHP 8.3
- Laravel 13
- MySQL / MariaDB
- Tailwind CSS 4
- Vite
- PWA sederhana dengan service worker dan manifest

## Fitur Utama

- Login admin dan kasir
- Dashboard ringkasan operasional
- Master pelanggan
- Master paket laundry, kategori, tipe layanan, dan unit
- Transaksi laundry dengan keranjang item
- Pembayaran dan status transaksi
- Cetak/lihat nota transaksi
- Link WhatsApp transaksi
- Promo berbasis rule
- Poin member
- Pengeluaran dan laporan
- Audit log dasar
- Tampilan responsif untuk HP, tablet, dan laptop

## Akun Default Lokal

Seeder menyiapkan akun berikut untuk development:

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin12345` |
| Kasir | `kasir` | `kasir12345` |

Segera ganti password jika data ini dipakai di server publik.

## Setup Lokal Dengan XAMPP

Pastikan XAMPP MySQL aktif. Apache XAMPP tidak wajib jika menjalankan aplikasi memakai `php artisan serve`.

1. Install dependency PHP:

```bash
composer install
```

2. Install dependency frontend:

```bash
npm install
```

3. Salin file environment:

```bash
cp .env.example .env
```

Di Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

4. Generate application key:

```bash
php artisan key:generate
```

5. Buat database MySQL, contoh:

```sql
CREATE DATABASE laundry_app_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

6. Sesuaikan `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laundry_app_laravel
DB_USERNAME=root
DB_PASSWORD=
```

7. Jalankan migrasi dan seeder:

```bash
php artisan migrate --seed
```

8. Build asset frontend:

```bash
npm run build
```

9. Jalankan server lokal:

```bash
php artisan serve
```

Buka aplikasi di:

```text
http://127.0.0.1:8000
```

## Command Development

Jalankan Vite saat mengerjakan UI:

```bash
npm run dev
```

Jalankan test:

```bash
php artisan test
```

Cek format kode PHP:

```bash
vendor/bin/pint --test
```

Build asset produksi:

```bash
npm run build
```

## Catatan Deploy cPanel

Project ini diarahkan agar tetap cPanel-friendly:

- Tidak bergantung pada Redis.
- Tidak wajib memakai Supervisor.
- Queue memakai database, bukan worker long-running.
- Asset frontend dibuild sebelum upload atau saat deploy jika cPanel mendukung Node.js.
- File `.env` tidak boleh dipush ke GitHub.
- Folder `vendor` dan `node_modules` tidak dipush.
- Folder `public/build` di-ignore secara default. Untuk cPanel tanpa Node.js, build asset secara lokal lalu upload hasil `public/build` manual ke server.

Panduan detail deploy tersedia di:

```text
docs/DEPLOY_CPANEL.md
```

## Dokumen Project

- `docs/PRD.md` - product requirement document
- `docs/TASK.md` - daftar task pengembangan
- `docs/DATABASE_REVIEW.md` - review struktur database lama
- `docs/LEGACY_IMPORT_MAPPING.md` - catatan mapping dari sistem lama
- `docs/DEPLOY_CPANEL.md` - panduan deploy cPanel

## Catatan Keamanan

Jangan commit file berikut:

- `.env`
- backup database berisi data pelanggan
- file SQL produksi
- file log
- credential hosting/cPanel
- token API atau password

Gunakan `.env.example` hanya untuk contoh konfigurasi tanpa credential asli.
