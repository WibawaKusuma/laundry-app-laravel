# Arsitektur & Panduan Sistem: 1 Source Code Multi-Database (Multi-Tenant)

## Proyek: Laundry App (Modern Architecture)

Dokumen ini menjelaskan rancangan arsitektur, siklus kerja (_flow_), skema database, dan manajemen migrasi untuk sistem **1 Source Code dengan Database Terpisah per Cabang** (_Multi-Tenant Database-per-Tenant_).

---

## 1. Perbandingan Konsep: Cara Lama (CI3) vs Cara Modern (Laravel + Tenancy)

```
CARA LAMA (CI3 Manual):
[ Request ] ──> index.php ──> baca sites/hosts.php ──> load sites/darmasaba.php ──> Set konstanta DB
Masalah:
- Nambah cabang baru: Bikin file .php manual, create DB manual di phpMyAdmin, import SQL manual.
- Update fitur/tabel: Harus login phpMyAdmin dan jalankan query SQL satu per satu di tiap database cabang.

CARA BARU (Modern Tenancy):
[ Request ] ──> Nginx/Apache ──> Laravel Routing ──> Tenancy Middleware ──> Auto Switch Koneksi DB
Keunggulan:
- Nambah cabang baru: Cukup 1 perintah / klik di menu Admin -> Database otomatis terbuat & terisi data awal.
- Update fitur/tabel: 1 perintah terminal `php artisan tenants:migrate` -> Semua database cabang ter-update otomatis!
```

---

## 2. Topologi Database: Central DB vs Tenant DBs

Sistem ini membagi database menjadi dua kategori:

```mermaid
graph TD
    subgraph Server MySQL / MariaDB
        CentralDB[(Database Pusat: laundry_central)]
        TenantDB1[(Database Cabang: islaundry_darmasaba)]
        TenantDB2[(Database Cabang: islaundry_tabanan)]
        TenantDB3[(Database Cabang: islaundry_gianyar)]
    end

    App[1 Source Code Laravel] --> CentralDB
    App -. Koneksi Dinamis .-> TenantDB1
    App -. Koneksi Dinamis .-> TenantDB2
    App -. Koneksi Dinamis .-> TenantDB3
```

### A. Central Database (`laundry_central`)

Hanya menyimpan data konfigurasi tenant/cabang dan domain:

1. **`tenants`**:
   - `id`: identifier cabang (contoh: `darmasaba`, `tabanan`, `gianyar`)
   - `name`: Nama resmi cabang (contoh: `IS Laundry Darmasaba`)
   - `db_name`: Nama database fisik (`islaundry_darmasaba`)
   - `status`: `active`, `suspended`, `maintenance`
   - `created_at`, `updated_at`
2. **`domains`**:
   - `domain`: host yang dipakai (contoh: `darmasaba.islaundry.id`, `localhost:8000`)
   - `tenant_id`: relasi ke tabel `tenants`

### B. Tenant Database (`islaundry_darmasaba`, `islaundry_tabanan`, dst.)

Menyimpan **seluruh data operasional lokal** cabang tersebut:

- `config` (pengaturan harga promo, threshold reward, nomor telepon toko)
- `m_users` (kasir & admin cabang)
- `m_pelanggan` (data pelanggan lokal cabang beserta saldo poin)
- `poin_member_log` (histori mutasi poin)
- `m_paket_laundry`, `m_kategori`, `m_tipe`, `m_satuan`
- `transaksi` & `transaksi_detail` (beserta billing snapshot)
- `pengeluaran` (kas kecil toko)

---

## 3. Siklus Alur Request (Request Lifecycle Flow)

Bagaimana aplikasi tahu database mana yang harus diakses ketika kasir membuka halaman web?

```mermaid
sequenceDiagram
    autonumber
    actor Kasir
    participant Browser
    participant Router as Laravel Web / API Router
    participant Tenancy as Tenancy Middleware
    participant CentralDB as Central Database
    participant TenantDB as Tenant Database (Cabang)

    Kasir->>Browser: Akses http://darmasaba.islaundry.id/transaksi
    Browser->>Router: HTTP Request (Host: darmasaba.islaundry.id)
    Router->>Tenancy: Cek Host pada Middleware
    Tenancy->>CentralDB: Cari domain 'darmasaba.islaundry.id' di tabel `domains`
    CentralDB-->>Tenancy: Return tenant_id = 'darmasaba'
    Tenancy->>Tenancy: Switch koneksi default MySQL ke 'islaundry_darmasaba'
    Tenancy->>TenantDB: Query data transaksi & pelanggan milik Darmasaba
    TenantDB-->>Router: Return data operasional
    Router-->>Browser: Tampilkan halaman POS Kasir Darmasaba
```

---

## 4. Skema Database Migration yang "Gak Ribet"

Inilah solusi dari kekhawatiran terbesar: **bagaimana cara update database di banyak cabang tanpa buka phpMyAdmin satu-satu?**

### Struktur Folder Migrasi

```text
database/
├── migrations/          <-- Khusus untuk Central Database (tabel tenants & domains)
│   ├── 2026_01_01_000001_create_tenants_table.php
│   └── 2026_01_01_000002_create_domains_table.php
└── migrations/tenant/   <-- Khusus untuk Database Seluruh Cabang (tabel operasional)
    ├── 2026_01_01_000010_create_config_table.php
    ├── 2026_01_01_000020_create_pelanggan_table.php
    ├── 2026_01_01_000030_create_transaksi_table.php
    └── 2026_09_25_000040_add_reward_poin_to_transaksi.php  <-- Update fitur baru
```

### 1 Perintah Untuk Semua Cabang

Saat ada fitur baru (contohnya menambahkan kolom baru atau tabel baru di folder `migrations/tenant/`), lu cukup buka terminal dan jalankan:

```bash
php artisan tenants:migrate
```

**Output Terminal Otomatis:**

```text
Tenant: darmasaba (islaundry_darmasaba)
  2026_09_25_000040_add_reward_poin_to_transaksi ......... [DONE]
Tenant: tabanan (islaundry_tabanan)
  2026_09_25_000040_add_reward_poin_to_transaksi ......... [DONE]
Tenant: gianyar (islaundry_gianyar)
  2026_09_25_000040_add_reward_poin_to_transaksi ......... [DONE]

All tenant databases have been successfully updated!
```

Jika suatu saat ada kesalahan koding dan ingin membatalkan perubahan di semua cabang:

```bash
php artisan tenants:rollback
```

Jika hanya ingin menguji di 1 cabang tertentu dulu:

```bash
php artisan tenants:migrate --tenants=darmasaba
```

---

## 5. Alur Penambahan Cabang Baru (Zero Manual DB)

Menambah cabang baru tidak lagi melibatkan buka phpMyAdmin, buat database manual, dan import file SQL.

```mermaid
graph TD
    A[Admin Input Cabang Baru: 'gianyar'] --> B[Sistem membuat record di Central DB]
    B --> C[Sistem otomatis CREATE DATABASE islaundry_gianyar]
    C --> D[Sistem otomatis menjalankan semua migrasi di folder migrations/tenant/]
    D --> E[Sistem mengisi data master default: Satuan, Kategori, User Admin Cabang]
    E --> F[Cabang 'gianyar.islaundry.id' Siap Digunakan!]
```

Semua langkah di atas dijalankan otomatis oleh sebuah event listener bawaan tenancy:

```php
// Cukup eksekusi perintah ini via CLI atau via Form Admin di Web:
$tenant = Tenant::create([
    'id' => 'gianyar',
    'name' => 'IS Laundry Gianyar',
]);
$tenant->domains()->create([
    'domain' => 'gianyar.islaundry.id',
]);
// Database terbuat, tabel terisi, dan domain terhubung otomatis!
```

---

## 6. Penanganan WhatsApp & Background Jobs

Pada aplikasi kasir, saat kasir menekan tombol "Simpan & Kirim Nota WhatsApp", browser tidak boleh _freeze_ atau _loading_ lama menunggu API WhatsApp merespon.

- Menggunakan **Queue Worker (Background Job)** bawaan Laravel.
- Job pengiriman WhatsApp bersifat **Tenant-Aware**:
  Job membawa konteks cabang pengirim (`tenant_id`), sehingga nomor pengirim, nama laundry, dan database yang dibaca tetap konsisten sesuai cabang bersangkutan.

---

## 7. Rekomendasi Struktur Folder Project di `C:\Project\laundry-app`

```text
C:\Project\laundry-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Tenant/            <-- Controller kasir per cabang (POS, Transaksi, dll)
│   │   │   └── Central/           <-- Controller super admin (Kelola cabang, Lisensi)
│   │   └── Middleware/
│   ├── Models/
│   │   ├── Tenant/                <-- Model Transaksi, Pelanggan, Paket
│   │   └── Central/               <-- Model Tenant, Domain
│   └── Services/
│       ├── BenefitCalculator.php  <-- Logika Promo & Reward (dari kalkulator CI3)
│       └── ReceiptBuilder.php     <-- Pembuat pesan WhatsApp & nota struk
├── database/
│   ├── migrations/                <-- Tabel database pusat
│   └── migrations/tenant/         <-- Tabel database cabang
├── resources/
│   ├── js/                        <-- Frontend Vue 3 / React (Inertia.js + Tailwind)
│   └── css/
├── routes/
│   ├── web.php                    <-- Route Central (Superadmin)
│   └── tenant.php                 <-- Route Kasir Cabang (darmasaba.xxx, tabanan.xxx)
└── ARCHITECTURE_MULTI_DATABASE.md <-- Dokumen ini
```

---

## 8. Ringkasan Keuntungan Bagi Owner & Developer

1. **Bebas Error Manusia**: Tidak ada lagi risiko lupa update database cabang tertentu saat rilis fitur baru.
2. **Skalabilitas Mudah**: Mau punya 3 cabang, 20 cabang, atau 50 cabang, cara kerjanya tetap sama dan enteng.
3. **Data Terisolasi Aman**: Jika salah satu database cabang mengalami kendala, cabang lain tetap 100% beroperasi normal tanpa terganggu.
4. **Pengalaman Kasir Modern**: Menggunakan Inertia + Tailwind, transaksi kasir instan tanpa kedip/reload layar.

## Password Postgre

qwerty678
