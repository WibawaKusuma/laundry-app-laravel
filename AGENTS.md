# AGENTS.md — Standar Operasional & Panduan Pengembang AI
## Proyek: Laundry App (Modern Multi-Tenant Architecture)

Dokumen ini adalah **SOP (Standard Operating Procedure)** wajib bagi setiap AI Agent / Software Engineer yang bekerja pada codebase `C:\Project\laundry-app`. Seluruh modifikasi, penambahan fitur, dan perbaikan bug **WAJIB** tunduk pada aturan di dokumen ini.

---

## 1. Prinsip Utama & Aturan Emas Arsitektur (Golden Rules)

### Aturan 1: Pemisahan Migrasi Multi-Tenant (SANGAT KRUSIAL)
Project ini menggunakan arsitektur **Multi-Tenant Database-per-Tenant** (`stancl/tenancy` v3):
* **`database/migrations/`**: HANYA untuk tabel **Central Database** (`tenants`, `domains`, lisensi superadmin).
* **`database/migrations/tenant/`**: KHUSUS untuk seluruh tabel **Operasional Cabang** (`transaksi`, `pelanggan`, `m_paket_laundry`, `poin_member_log`, `config`, dll.).
* **DILARANG KERAS** mencampur migrasi tenant ke folder central atau sebaliknya!
* Menjalankan migrasi cabang: selalu gunakan `php artisan tenants:migrate`.

### Aturan 2: Integritas Finansial ("Nota WhatsApp adalah Kontrak")
* Nilai tagihan transaksi disimpan sebagai **Billing Snapshot** di tabel `transaksi` (`subtotal_normal`, `diskon_total`, `total_akhir`, `benefit_tipe`, `aturan_promo_*`).
* **DILARANG KERAS** menghitung ulang atau menimpa nilai snapshot saat membaca data (halaman detail transaksi, cetak nota, struk thermal, laporan omset/piutang).
* Nilai tagihan hanya boleh dihitung ulang saat ada perubahan item pada status `Baru` dan `Belum Dibayar`.

### Aturan 3: Perhitungan Benefit Terpusat di Service Class
* Seluruh kalkulasi potongan harga (Promo Opening, Promo Daily, Promo Sepatu, Reward Member) **HARUS** berada di dalam `App\Services\BenefitCalculatorService`.
* **DILARANG** menghitung potongan atau diskon secara ad-hoc di Controller, Model, ataupun Vue template.
* Potongan diskon selalu dialokasikan memotong dari item yang memiliki **harga per unit paling murah terlebih dahulu**.

### Aturan 4: Ledger Poin Member Wajib Mutasi Ganda (Double-Entry Audit)
* Setiap kali mengubah nilai `m_pelanggan.poin_member`, **WAJIB** mencatat baris baru di tabel `poin_member_log` dalam database transaction yang sama.
* Kolom `jenis`: `saldo_awal`, `earn` (+1 saat lunas & selesai), `reserve` (-batas poin saat nota dibuat), `release` (+batas poin saat nota batal), `koreksi`.
* Persamaan mutlak: `SUM(delta)` pada `poin_member_log` harus selalu sama persis dengan saldo `m_pelanggan.poin_member`.

### Aturan 5: Kompatibilitas PostgreSQL 100% (No Raw MySQL Queries)
* Database produksi adalah **PostgreSQL 16+**.
* Gunakan selalu **Laravel Eloquent ORM** dan **Query Builder**.
* **DILARANG** menulis Raw SQL khusus MySQL seperti `DATE_FORMAT()`, `IFNULL()`, `NOW() + INTERVAL ...`. Gunakan standar ANSI SQL (`COALESCE()`) atau library `Carbon` PHP.
* Definisikan `$casts = ['aktif' => 'boolean']` pada Model untuk tipe boolean.

### Aturan 6: Touch-First & Responsif (Mobile/Tablet POS)
* Semua elemen interaktif di antarmuka kasir (POS) harus memiliki target sentuh minimal **$48\times48\text{ px}$**.
* Jangan membuat form yang memaksa kasir mengetik manual jika bisa digantikan dengan **Quick Numpad** atau **Quick Weight Button** (`+0.5 kg`, `+1 kg`).
* Gunakan layout 2-kolom pada tablet landscape, dan drawer modal *bottom-sheet* pada layar mobile vertikal.

### Aturan 7: Jangan Pernah Memblokir Request Kasir (Async Background Jobs)
* Operasi lambat seperti kirim pesan WhatsApp API, generate PDF berat, atau audit logging massal **HARUS** dikirim ke antrean latar belakang (`dispatch(new SendWhatsappReceiptJob(...))`).
* Kasir harus langsung menerima konfirmasi dalam waktu < 200ms setelah menekan tombol Simpan/Bayar.

---

## 2. Struktur Direktori Standar

```text
C:\Project\laundry-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Tenant/             <-- Controller POS, Transaksi, Kasir Cabang
│   │   │   └── Central/            <-- Controller Kelola Cabang Super Admin
│   │   └── Middleware/
│   ├── Models/
│   │   ├── Tenant/                 <-- Model Transaksi, Pelanggan, Paket
│   │   └── Central/                <-- Model Tenant, Domain
│   ├── Services/
│   │   ├── BenefitCalculatorService.php   <-- Single Source of Truth Diskon
│   │   ├── PointLedgerService.php         <-- Pengelola Poin Atomik
│   │   ├── ThermalReceiptService.php      <-- Format Byte ESC/POS
│   │   └── NotificationService.php        <-- WhatsApp Message Builder
│   └── Jobs/
│       └── SendWhatsappNotificationJob.php <-- Background Queue Job
├── database/
│   ├── migrations/                 <-- Tabel Central (tenants, domains)
│   ├── migrations/tenant/          <-- Tabel Cabang (transaksi, dll.)
│   └── seeders/
├── resources/
│   ├── js/
│   │   ├── Pages/                  <-- Halaman Vue 3 (Inertia.js)
│   │   │   ├── POS/Index.vue       <-- Layar Utama Kasir Tablet
│   │   │   ├── Transaksi/          <-- Detail & Riwayat
│   │   │   ├── Pelanggan/
│   │   │   └── Laporan/
│   │   └── Components/             <-- Komponen Reusable (Shadcn-Vue)
│   └── css/
├── routes/
│   ├── web.php                     <-- Route Central (Superadmin)
│   └── tenant.php                  <-- Route Cabang (darmasaba.xxx, tabanan.xxx)
├── PRD.md                          <-- Product Requirements Document
├── AGENTS.md                       <-- Dokumen ini (SOP Pengembang AI)
└── ARCHITECTURE_MULTI_DATABASE.md  <-- Panduan Teknis Arsitektur
```

---

## 3. Checklist Sebelum Menyelesaikan Task (Quality Gate)

Setiap AI Agent sebelum menganggap sebuah task/fitur selesai, wajib memvalidasi hal berikut:

- [ ] **Migrasi Berjalan Mulus**: Menjalankan `php artisan tenants:migrate` tanpa error sintaks di PostgreSQL.
- [ ] **Tidak Ada Raw SQL**: Tidak ada fungsi khusus MySQL yang terselip di query.
- [ ] **Billing Snapshot Teruji**: Transaksi yang dibuat menghasilkan `subtotal_normal`, `diskon_total`, dan `total_akhir` yang terkunci dengan benar.
- [ ] **Pemisahan Sepatu Terjaga**: Input item alas kaki dan cucian pakaian dalam satu keranjang tetap ditolak oleh validasi backend & frontend.
- [ ] **Poin Ledger Konsisten**: Perubahan poin member selalu tercatat ke `poin_member_log`.
- [ ] **Responsif & Touch Friendly**: Tombol dan form nyaman digunakan pada mode sentuh tablet.
