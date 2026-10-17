# Arsitektur & Panduan Sistem: Multi-Tenant SaaS Platform (Multi-Database)
## Proyek: Laundry App (Modern Architecture)

Dokumen ini menjelaskan rancangan arsitektur, topologi database, dan manajemen multi-outlet untuk platform SaaS laundry berbasis **Laravel 12 + stancl/tenancy v3 + PostgreSQL 16**.

---

## 1. Topologi Database & Hierarki SaaS

Sistem menerapkan isolasi data fisik tingkat tinggi antar-perusahaan/brand (Database-per-Brand):

```mermaid
graph TD
    classDef platform fill:#1e293b,stroke:#3b82f6,stroke-width:2px,color:#fff;
    classDef tenant fill:#0f766e,stroke:#14b8a6,stroke-width:2px,color:#fff;
    classDef branch fill:#b45309,stroke:#f59e0b,stroke-width:2px,color:#fff;

    subgraph CentralLevel ["TINGKAT 0: CENTRAL PLATFORM (Milik Anda)"]
        Central[Super Admin Panel]
        CentralDB[(Database Pusat: laundry_central)]
        Central --- CentralDB
    end

    subgraph TenantLevel ["TINGKAT 1: BRAND TENANT (Database Terpisah Fisik di PostgreSQL)"]
        Brand1[Brand: IS LAUNDRY]
        DB1[(Database: tenant_islaundry)]
        Brand1 --- DB1

        Brand2[Brand: RAHPO LAUNDRY]
        DB2[(Database: tenant_rahpolaundry)]
        Brand2 --- DB2
    end

    subgraph BranchLevel ["TINGKAT 2: CABANG / OUTLET (Tabel branches di DB Tenant)"]
        Cab1[Cabang Darmasaba]
        Cab2[Cabang Tabanan]

        Cab3[Cabang Kuta]
        Cab4[Cabang Ubud]
    end

    CentralDB -->|Kelola Tenant & Subdomain| Brand1
    CentralDB -->|Kelola Tenant & Subdomain| Brand2

    DB1 --> Cab1
    DB1 --> Cab2

    DB2 --> Cab3
    DB2 --> Cab4

    class Central,CentralDB platform;
    class Brand1,Brand2,DB1,DB2 tenant;
    class Cab1,Cab2,Cab3,Cab4 branch;
```

---

## 2. Struktur Data Central vs Tenant

### A. Central Database (`laundry_central`)
Hanya menyimpan data akun langganan brand dan pemetaan domain:
1. **`tenants`**:
   - `id`: identifier brand (contoh: `islaundry`, `rahpolaundry`)
   - `name`: Nama resmi brand (contoh: `IS Laundry`, `Rahpo Laundry`)
   - `plan`: Paket langganan (`starter`, `bisnis`, `enterprise`)
   - `max_branches`: Kuota maksimal cabang (1, 3, 999)
   - `subscription_expires_at`: Batas waktu aktif langganan
2. **`domains`**:
   - `domain`: host yang dipakai (`app.islaundry.id`, `pos.rahpolaundry.com`, `localhost`)
   - `tenant_id`: relasi ke tabel `tenants`

### B. Tenant Database (`tenant_<tenant_id>`)
Menyimpan **seluruh data operasional lokal** brand tersebut secara terisolasi 100%:
1. **`branches`**: Master cabang/outlet milik brand tersebut (`id`, `nama_cabang`, `alamat`, `no_hp_cabang`, `aktif`).
2. **`config`**: Pengaturan lokal brand, termasuk **Feature Toggles** (`enable_point_system`, `enable_expenses`, dll.) serta setting promo & reward.
3. **`users`**: Akun kasir dan admin cabang, dengan kolom `branch_id`.
4. **`customers`**: Data pelanggan brand (poin loyalty berlaku di seluruh cabang brand tersebut).
5. **`packages`**: Master layanan & harga laundry brand.
6. **`transactions` & `transaction_details`**: Data transaksi kasir dengan kolom `branch_id` dan *Billing Snapshot*.
7. **`point_ledger`**: Histori mutasi poin ganda (*double-entry audit*).
8. **`expenses`**: Catat pengeluaran kas toko per `branch_id`.

---

## 3. Alur Request & Resolusi Domain (Request Lifecycle)

```mermaid
sequenceDiagram
    autonumber
    actor Kasir as Kasir Rahpo Kuta (Tablet POS)
    participant Router as Laravel Web Router
    participant Tenancy as Tenancy Middleware (InitializeTenancyByDomain)
    participant CentralDB as Database laundry_central
    participant TenantDB as Database tenant_rahpolaundry

    Kasir->>Router: GET /pos (Host: pos.rahpolaundry.com)
    Router->>Tenancy: Evaluasi domain request
    Tenancy->>CentralDB: SELECT tenant_id FROM domains WHERE domain = 'pos.rahpolaundry.com'
    CentralDB-->>Tenancy: Return tenant_id: 'rahpolaundry'
    Tenancy->>Tenancy: Alihkan koneksi default PostgreSQL ke 'tenant_rahpolaundry'
    Tenancy->>TenantDB: Query data user kasir (terikat branch_id = 1 / Kuta)
    Tenancy->>TenantDB: Query katalog paket & setting fitur Rahpo
    TenantDB-->>Router: Data operasional cabang Kuta
    Router-->>Kasir: Render halaman POS Touch-First via Inertia.js (Vue 3)
```

---

## 4. Skema Migrasi Massal Otomatis (Batch Migration)

### Struktur Folder Migrasi
```text
database/
├── migrations/                 <-- Tabel Central (tenants, domains, cache, jobs)
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 2026_01_01_000001_create_tenants_table.php
│   └── 2026_01_01_000002_create_domains_table.php
└── migrations/tenant/          <-- Tabel Brand (branches, transactions, customers, dll)
    ├── 2026_01_01_000010_create_branches_table.php
    ├── 2026_01_01_000020_create_config_table.php
    ├── 2026_01_01_000030_create_customers_table.php
    ├── 2026_01_01_000040_create_packages_table.php
    ├── 2026_01_01_000050_create_transactions_table.php
    ├── 2026_01_01_000060_create_transaction_details_table.php
    ├── 2026_01_01_000070_create_point_ledger_table.php
    └── 2026_01_01_000080_create_expenses_table.php
```

### 1 Baris Perintah untuk Update Seluruh Brand Klien:
```bash
php artisan tenants:migrate
```
**Output Eksekusi Otomatis:**
```text
Tenant: islaundry (tenant_islaundry)       ... [MIGRATED]
Tenant: rahpolaundry (tenant_rahpolaundry) ... [MIGRATED]
Semua database brand ter-update serentak tanpa phpMyAdmin!
```

---

## 5. Onboarding Brand Klien Baru (Zero Manual DB)

Ketika ada pengusaha laundry baru mendaftar (misal: Rahpo Laundry):
```bash
php artisan tenant:create rahpolaundry pos.rahpolaundry.com --plan=bisnis --max-branches=3
```
**Sistem otomatis mengeksekusi:**
1. Membuat record tenant di `laundry_central`.
2. Menjalankan query `CREATE DATABASE tenant_rahpolaundry`.
3. Menjalankan seluruh migrasi di `database/migrations/tenant/`.
4. Mengisi data master awal (Satuan default, Akun Owner Rahpo, 1 Cabang Utama).
5. Sistem langsung aktif detik itu juga!
