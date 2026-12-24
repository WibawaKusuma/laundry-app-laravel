# Smart Laundry SaaS Platform (Multi-Tenant POS & Management)

Sistem SaaS Manajemen Laundry Multi-Tenant Modern berbasis **Laravel 11**, **Inertia.js (Vue 3)**, **Tailwind CSS v4**, **PostgreSQL**, dan **Stancl Tenancy v3**.

---

## 🚀 Cara Menjalankan Project

Untuk menjalankan aplikasi di lingkungan pengembangan (*local development*), Anda membutuhkan **2 Terminal**:

### 1. Terminal 1: Backend Laravel
Jalankan server PHP Laravel dengan binding ke host `0.0.0.0` agar bisa diakses baik dari laptop lokal maupun perangkat tablet/HP:
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### 2. Terminal 2: Frontend Asset Bundler (Vite HMR)
Jalankan Vite untuk hot module replacement frontend:
```bash
npm run dev
```

*(Opsional: Jika ingin build aset produksi tanpa menjalankan Vite di terminal terpisah, cukup jalankan `npm run build`)*

---

## 🌐 Alamat Akses (URL)

Sistem ini menggunakan pemisahan domain multi-tenant:

### 1. Aplikasi Kasir & Operasional Laundry (Tenant `IS Laundry`)
* **Akses di Laptop/PC**:  
  👉 [http://islaundry.localhost:8000](http://islaundry.localhost:8000)
* **Akses di Tablet / Smartphone (via Tailscale)**:  
  👉 `http://100.115.94.118:8000`
* **Akses via IP Lokal Wi-Fi**:  
  👉 `http://192.168.1.5:8000`

### 2. Panel Central Superadmin SaaS (Platform Owner)
* **Akses di Laptop/PC**:  
  👉 [http://localhost:8000/superadmin/login](http://localhost:8000/superadmin/login)  
  *(Atau melalui `http://127.0.0.1:8000`)*

---

## 🔑 Kredensial Akun Default (Demo & Testing)

### Akun Tenant Laundry (`islaundry`):
> Akun demo ini hanya dibuat untuk tenant `islaundry` dengan `APP_ENV=local` atau `testing`. Brand baru hanya mendapat akun owner dari form Superadmin.

| Role | Username | Password | PIN Cepat Kasir | Hak Akses |
| :--- | :--- | :--- | :--- | :--- |
| **Owner** | `owner` | `owner123` | `9999` | Akses penuh seluruh cabang, laporan, & pengaturan |
| **Admin Cabang** | `admin` | `admin123` | `1234` | Kelola operasional cabang Darmasaba |
| **Kasir** | `kasir` | `kasir123` | `1234` | Layar Kasir POS, Buka/Tutup Shift, Order |

### Akun Central Superadmin SaaS:
* **Email**: `superadmin@smartlaundry.id`
* **Password**: `superadmin123`

---

## 🛠️ Perintah Penting (CLI Cheatsheet)

* **Migrasi Database Tenant**:
  ```bash
  php artisan tenants:migrate
  ```
* **Seeder Master Data Tenant**:
  ```bash
  php artisan tenants:seed
  ```
* **Lihat Daftar Tenant & Domain**:
  ```bash
  php artisan tenants:list
  ```
* **Jalankan Seluruh Automated Regression Tests (123 Tests)**:
  ```bash
  php tests/run_all.php
  ```
* **Compile Asset Frontend Produksi**:
  ```bash
  npm run build
  ```

---

## 🏢 Alur Bisnis SaaS & Multi-Tenant (Komersial)

### 1. Alur Onboarding Klien Baru
1. **Website & CTA WhatsApp**: Calon klien melihat informasi paket di website utama, lalu menghubungi CS melalui CTA WhatsApp.
2. **Form Data & Provisioning**: Setelah sepakat, klien mengisi form pendaftaran, lalu Superadmin membuatkan tenant melalui `/superadmin/tenants` (memilih paket & durasi awal: Trial 14 hari, 1/3/6/12 bulan).
3. **Kirim Kredensial**: Setelah database tenant terbuat otomatis, Superadmin menyalin **Template Pesan WA Kredensial** (domain login, username, password awal) untuk dikirim ke klien.

### 2. Paket Dinamis & Batasan Kuota (`/superadmin/plans`)
Aturan paket disimpan dinamis di tabel Central `plans` (tidak di-hardcode):
* **Kuota Cabang & User**: Membatasi jumlah cabang aktif (`BranchController`) dan karyawan aktif (`StaffController`).
* **Pembatasan Modul & Fitur**: Modul di sidebar dan route tenant otomatis mengikuti `allowed_modules` dan `allowed_features` pada paket yang dipilih.

### 3. Siklus Masa Langganan (`subscription_expires_at`)
* **H-14 Sebelum Expired**: Banner pengingat sisa hari muncul otomatis di header aplikasi tenant.
* **Setelah Expired**: Modul transaksi inti (**Kasir POS**, input order/shift/pengeluaran baru) otomatis dikunci (*read-only lock*), sementara data historis & laporan tetap dapat dilihat Owner hingga diperpanjang lewat `/superadmin/tenants`.

### 4. Pengaturan Brand & Audit Owner
* **Profil Brand (`/settings/brand`)**: Owner dapat mengubah nama usaha, footer struk, mengunggah logo brand, dan mengatur saklar fitur yang diizinkan paketnya.
* **Log Aktivitas (`/settings/audit-logs`)**: Rekam jejak login, void pengeluaran, dan perubahan pengaturan toko.
