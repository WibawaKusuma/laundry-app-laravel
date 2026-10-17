# Arsitektur & Panduan Sistem: 1 Source Code Multi-Database (Multi-Tenant)
## Proyek: Laundry App (Modern Architecture)

Dokumen ini menjelaskan rancangan arsitektur, siklus kerja (*flow*), skema database, dan manajemen migrasi untuk sistem **1 Source Code dengan Database Terpisah per Cabang** (*Multi-Tenant Database-per-Tenant*) menggunakan **Laravel 12 + stancl/tenancy v3 + PostgreSQL 16**.

---

## 1. Topologi Database & Isolasi Ketat

Sistem menerapkan isolasi data fisik 100% antar-cabang:

```mermaid
graph TD
    subgraph Server PostgreSQL 16
        CentralDB[(Database Pusat: laundry_central)]
        TenantDB1[(Database Cabang: islaundry_darmasaba)]
        TenantDB2[(Database Cabang: islaundry_tabanan)]
        TenantDB3[(Database Cabang: islaundry_gianyar)]
    end

    App[1 Source Code Laravel 12] --> CentralDB
    App -. Koneksi Dinamis (On-The-Fly) .-> TenantDB1
    App -. Koneksi Dinamis (On-The-Fly) .-> TenantDB2
    App -. Koneksi Dinamis (On-The-Fly) .-> TenantDB3
```

### A. Central Database (`laundry_central`)
* Hanya menyimpan identitas cabang (`tenants`) dan domain yang diizinkan (`domains`).
* Tidak menyimpan transaksi atau data pelanggan cabang sama sekali.
* Dikelola khusus oleh **Super Admin**.

### B. Tenant Database (`islaundry_darmasaba`, `islaundry_tabanan`, dst.)
* Menyimpan seluruh data operasional cabang tersebut secara terisolasi.
* Jika satu database cabang bermasalah/maintenance, cabang lain tetap beroperasi 100% normal tanpa terganggu.
* Tidak ada relasi *foreign key* atau *JOIN* antar database cabang untuk menjaga independensi data.

---

## 2. Alur Request & Resolusi Domain (Request Lifecycle)

```mermaid
sequenceDiagram
    autonumber
    actor Kasir as Kasir / Tablet POS
    participant Router as Laravel Web Router
    participant Tenancy as Tenancy Middleware (InitializeTenancyByDomain)
    participant CentralDB as Database laundry_central
    participant TenantDB as Database Cabang (islaundry_darmasaba)

    Kasir->>Router: GET /transaksi (Host: darmasaba.islaundry.id)
    Router->>Tenancy: Evaluasi domain request
    Tenancy->>CentralDB: Query SELECT tenant_id FROM domains WHERE domain = 'darmasaba.islaundry.id'
    CentralDB-->>Tenancy: Return tenant_id: 'darmasaba'
    Tenancy->>Tenancy: Set koneksi default PostgreSQL ke 'islaundry_darmasaba'
    Tenancy->>TenantDB: Eksekusi query transaksi kasir
    TenantDB-->>Router: Data transaksi cabang Darmasaba
    Router-->>Kasir: Render halaman POS kasir via Inertia.js (Vue 3)
```

---

## 3. Skema Migrasi Massal Otomatis (Anti Buka DB Manual)

### Struktur Folder Migrasi
```text
database/
├── migrations/                 <-- Tabel Central (tenants, domains, failed_jobs)
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 2026_01_01_000001_create_tenants_table.php
│   └── 2026_01_01_000002_create_domains_table.php
└── migrations/tenant/          <-- Tabel Cabang (transaksi, pelanggan, paket, dll)
    ├── 2026_01_01_000010_create_config_table.php
    ├── 2026_01_01_000020_create_customers_table.php
    ├── 2026_01_01_000030_create_packages_table.php
    ├── 2026_01_01_000040_create_transactions_table.php
    ├── 2026_01_01_000050_create_transaction_details_table.php
    ├── 2026_01_01_000060_create_point_ledger_table.php
    └── 2026_01_01_000070_create_expenses_table.php
```

### Eksekusi Sekali Perintah Untuk Semua Cabang
Setiap ada update fitur baru di folder `database/migrations/tenant/`:
```bash
php artisan tenants:migrate
```
Sistem secara otomatis me-looping seluruh database cabang di PostgreSQL:
```text
Tenant: darmasaba (islaundry_darmasaba) ... [MIGRATED]
Tenant: tabanan (islaundry_tabanan)     ... [MIGRATED]
Tenant: gianyar (islaundry_gianyar)     ... [MIGRATED]
Done! Seluruh cabang ter-update serentak tanpa phpMyAdmin.
```

---

## 4. Onboarding Cabang Baru (Zero Manual DB)

Untuk membuka cabang baru:
```bash
php artisan tenant:create gianyar gianyar.islaundry.id
```
**Otomatisasi di Balik Layar:**
1. Membuat record tenant di `laundry_central`.
2. Menjalankan query `CREATE DATABASE islaundry_gianyar`.
3. Menjalankan seluruh file migrasi di folder `database/migrations/tenant/`.
4. Mengisi data master default (Satuan, Kategori, User Admin Cabang Default).
5. Cabang baru langsung siap dipakai detik itu juga!

---

## 5. Struktur Folder Modular (Bebas Bloatware)

```text
C:\Project\laundry-app/
├── app/
│   ├── Actions/Tenant/                 <-- Logika aksi spesifik (Single Responsibility)
│   ├── Http/Controllers/Tenant/        <-- Controller ramping (<25 baris)
│   ├── Http/Requests/Tenant/           <-- Form validation terpisah
│   ├── Services/                       <-- Service layer (Kalkulator Diskon, Poin, Cetak)
│   └── Jobs/                           <-- Background worker (WhatsApp, PDF)
├── database/
│   ├── migrations/                     <-- Migrasi Central
│   └── migrations/tenant/              <-- Migrasi Cabang
└── resources/js/
    ├── Pages/                          <-- Halaman utama Inertia Vue
    ├── Components/POS/                 <-- Sub-komponen modular POS (<250 baris)
    └── composables/                    <-- Logic reaktif keranjang POS
```
