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
