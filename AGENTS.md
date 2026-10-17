# AGENTS.md — Standar Operasional & Panduan Pengembang AI
## Proyek: Laundry App (Modern Multi-Tenant Architecture)

Dokumen ini adalah **SOP (Standard Operating Procedure)** wajib bagi setiap AI Agent / Software Engineer yang bekerja pada codebase `C:\Project\laundry-app`. Dokumen ini menjamin bahwa arsitektur tetap bersih, modular, tidak membengkak, dan patuh pada seluruh aturan bisnis laundry.

---

## 1. Aturan Anti-Bloatware (Pencegahan File Membengkak)

Salah satu masalah terbesar di sistem lama adalah controller raksasa (>1.400 baris kode). Di sistem baru ini, diberlakukan aturan ketat:

### 1.1. Aturan Controller (Thin Controller)
* Controller **HANYA** bertugas menerima request, memanggil Action/Service, dan mengembalikan response/Inertia view.
* **Panjang maksimal controller method: 15–25 baris kode!**
* Validasi input **DILARANG** ditulis di controller; gunakan selalu **FormRequest Class** (`app/Http/Requests/Tenant/...`).
* Logic bisnis **DILARANG** ditulis di controller; gunakan **Action Class** (`app/Actions/Tenant/...`) atau **Service Class** (`app/Services/...`).

### 1.2. Arsitektur Action-Service-DTO
```text
Client Request
      │
      ▼
FormRequest           ──> Memvalidasi data & sanitasi
      │
      ▼
Controller            ──> Menerima DTO / Validated Data
      │
      ▼
Action Class          ──> Mengorkestrasi 1 aksi tunggal (Single Responsibility)
      │
      ├──> Services   ──> Logic bisnis khusus (Kalkulator diskon, ledger poin, cetak)
      └──> Model      ──> Operasi database via Eloquent
```

### 1.3. Aturan Komponen Frontend (Vue 3 / Inertia)
* Panjang file komponen Vue **maksimal 250 baris kode**.
* Jika komponen mulai panjang, **WAJIB** dipecah menjadi sub-komponen kecil di dalam folder `resources/js/Components/<Modul>/`.
* State keranjang kasir disimpan di Composable khusus (`resources/js/composables/useCart.js`) atau Store Pinia, bukan menumpuk di file `Index.vue`.

---

## 2. Struktur Direktori Lengkap & Penempatan File (Project Layout)

Setiap file baru **HARUS** ditempatkan pada folder yang sesuai dengan fungsinya:

```text
C:\Project\laundry-app/
├── app/
│   ├── Actions/
│   │   ├── Central/                    <-- Aksi Superadmin (CreateTenantAction, dll)
│   │   └── Tenant/
│   │       ├── CreateTransactionAction.php    <-- Aksi simpan order kasir
│   │       ├── ProcessPaymentAction.php       <-- Aksi bayar tagihan
│   │       ├── CancelTransactionAction.php    <-- Aksi batalkan nota
│   │       └── UpdateTransactionItemsAction.php
│   ├── DTOs/                           <-- Data Transfer Objects
│   │   └── TransactionData.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Central/                <-- Controller Super Admin (Web pusat)
│   │   │   └── Tenant/                 <-- Controller Kasir & Admin Cabang
│   │   │       ├── POSController.php
│   │   │       ├── TransactionController.php
│   │   │       ├── CustomerController.php
│   │   │       ├── ExpenseController.php
│   │   │       └── ReportController.php
│   │   ├── Middleware/
│   │   │   └── EnsureUserRole.php      <-- Proteksi RBAC
│   │   └── Requests/
│   │       └── Tenant/                 <-- Validasi Form Request per fitur
│   │           ├── StoreTransactionRequest.php
│   │           └── ProcessPaymentRequest.php
│   ├── Models/
│   │   ├── Central/                    <-- Model Central DB: Tenant, Domain
│   │   └── Tenant/                     <-- Model Tenant DB: Transaction, Customer, dll
│   ├── Services/
│   │   ├── BenefitCalculatorService.php   <-- Kalkulator Diskon Promo & Reward
│   │   ├── PointLedgerService.php         <-- Pengelola Poin Atomik
│   │   ├── ThermalReceiptService.php      <-- Generator Byte ESC/POS Bluetooth
│   │   └── NotificationService.php        <-- WhatsApp Message Builder
│   └── Jobs/
│       └── SendWhatsappNotificationJob.php <-- Background Worker Queue
├── database/
│   ├── migrations/                     <-- KHUSUS Central Database (tenants, domains)
│   └── migrations/tenant/              <-- KHUSUS Tenant Database (transaksi, dll)
├── resources/
│   ├── js/
│   │   ├── Pages/                      <-- Halaman Utama (Inertia View)
│   │   │   ├── POS/Index.vue
│   │   │   ├── Transaksi/Detail.vue
│   │   │   └── Laporan/Index.vue
│   │   ├── Components/
│   │   │   ├── POS/                    <-- Sub-komponen modular POS
│   │   │   │   ├── CategoryTabs.vue
│   │   │   │   ├── PackageGrid.vue
│   │   │   │   ├── CartDrawer.vue
│   │   │   │   ├── QuickKeypad.vue
│   │   │   │   └── PaymentModal.vue
│   │   │   └── UI/                     <-- Komponen Dasar (Button, Badge, Modal, Input)
│   │   └── composables/                <-- Logic reaktif (useCart, useThermalPrinter)
│   └── css/
├── routes/
│   ├── web.php                         <-- Route Central DB
│   └── tenant.php                      <-- Route Tenant DB (darmasaba.xxx, tabanan.xxx)
├── PRD.md
├── AGENTS.md
└── ARCHITECTURE_MULTI_DATABASE.md
```

---

## 3. SOP Isolasi Database Cabang (Multi-Tenant Strict Isolation)

1. **Pemisahan Migrasi**:
   - Jika membuat tabel untuk cabang (seperti tabel pelanggan atau transaksi), file migrasi **WAJIB** berada di `database/migrations/tenant/`.
   - Jalankan migrasi cabang hanya via: `php artisan tenants:migrate`.
   - **DILARANG KERAS** menjalankan migrasi tenant ke database pusat (`laundry_central`).
2. **Koneksi Dinamis**:
   - Semua route di `routes/tenant.php` berada di bawah middleware `InitializeTenancyByDomain`.
   - Saat request masuk, koneksi PostgreSQL otomatis beralih ke database cabang tersebut.
   - Jangan pernah melakukan cross-database query (misal JOIN antara tabel central dengan tabel tenant).

---

## 4. SOP Role-Based Access Control (RBAC)

1. **Role Yang Diakui**:
   - `superadmin`: Akses Central Portal (Kelola Cabang).
   - `admin_cabang`: Akses Penuh Cabang (Master Paket, Laporan, User Kasir, Promo).
   - `kasir`: Akses POS, Transaksi, Pelanggan, Bayar, Catat Pengeluaran.
2. **Penegakan Hak Akses**:
   - Setiap route tenant harus diproteksi middleware role, contoh: `middleware(['role:admin_cabang'])`.
   - Tombol sensitif di frontend (seperti tombol Hapus Paket, Pengaturan Promo, Batal Transaksi) harus dicek dengan permissions:
     `v-if="$page.props.auth.user.role === 'admin_cabang'"`.

---

## 5. SOP Desain UI/UX (Mobile & Tablet First)

1. **Target Sentuh**: Semua tombol, kartu layanan, dan input di layar kasir wajib memiliki area sentuh minimal **$48\times48\text{ px}$**.
2. **Tata Letak**:
   - Tablet (Landscape): Layar terbagi 2 porsi (Katalog Layanan & Live Cart + Numpad).
   - Mobile: Katalog 1-kolom dengan tombol Floating Cart yang membuka Bottom-Sheet Drawer.
3. **Pencegahan Reload**: Seluruh interaksi keranjang dan filter harus reaktif (Inertia + Vue). Jangan pernah memicu full-page browser reload.

---

## 6. SOP Integritas Bisnis & Finansial

1. **Snapshot Billing**: Nilai tagihan disimpan di kolom `subtotal_normal`, `diskon_total`, dan `total_akhir`. Dilarang menghitung ulang pada view/laporan!
2. **Kalkulator Terpusat**: Seluruh aturan diskon harus memanggil `BenefitCalculatorService::calculate()`.
3. **Pemisahan Sepatu**: Tolak penyimpanan keranjang yang mencampur kategori alas kaki dengan pakaian.
4. **Poin Ledger**: Setiap mutasi poin wajib disertai pencatatan baris di `poin_member_log`.
