# AGENTS.md — Standar Operasional & Panduan Pengembang AI
## Proyek: Laundry App (Modern Multi-Tenant SaaS Platform)

Dokumen ini adalah **SOP (Standard Operating Procedure)** wajib bagi setiap AI Agent / Software Engineer yang bekerja pada codebase `C:\Project\laundry-app`. Dokumen ini menjamin arsitektur tetap bersih, modular, aman, dan patuh pada seluruh aturan bisnis laundry dan platform SaaS.

---

## 1. Aturan Anti-Bloatware (Pencegahan File Membengkak)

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
FormRequest           ──> Memvalidasi data & sanitasi input
      │
      ▼
Controller            ──> Menerima input & memanggil Action (15 baris)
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

## 2. SOP Saklar Fitur Modular (Feature Toggles)

Setiap fitur yang bersifat opsional (seperti Poin Member, Kas Kecil, WhatsApp Bot) dikendalikan melalui konfigurasi dinamis:

### 2.1. Pemeriksaan di Backend (Middleware & Service)
* Buat helper atau trait: `TenantFeature::isEnabled('points')`.
* Proteksi Route: Gunakan middleware `CheckFeatureToggle:points`. Jika fitur dinonaktifkan oleh owner toko, route mengembalikan `403 Forbidden` atau redirect aman.
* Logic Bypass: Di `BenefitCalculatorService`, jika `points` mati, evaluasi reward member langsung di-bypass tanpa error.

### 2.2. Pemeriksaan di Frontend (Vue 3 / Inertia)
* Seluruh status saklar fitur dikirim otomatis melalui `HandleInertiaRequests` middleware:
  ```php
  'features' => [
      'points' => tenant_config('enable_point_system', true),
      'expenses' => tenant_config('enable_expenses', true),
      'whatsapp_auto' => tenant_config('enable_whatsapp_gateway', true),
  ]
  ```
* Di template Vue, sembunyikan menu atau elemen antarmuka menggunakan `v-if`:
  ```html
  <PointBadge v-if="$page.props.features.points" :points="customer.points" />
  ```

---

## 3. SOP Multi-Cabang di Dalam Tenant (Branch Scoping)

* Setiap brand memiliki banyak cabang di dalam database tenant-nya.
* Semua tabel operasional (`transactions`, `customers`, `expenses`, `users`) **WAJIB** memiliki kolom `branch_id`.
* **Kasir**: Selalu difilter secara otomatis oleh Global Scope `BelongsToBranch` sesuai `branch_id` kasir yang sedang login. Kasir tidak boleh bisa mengakses data cabang lain.
* **Owner Brand**: Memiliki hak akses lintas cabang (`branch_id = null / all`) untuk melihat konsolidasi total laporan seluruh cabangnya.

---

## 4. SOP Isolasi Database Multi-Tenant (`stancl/tenancy` v3)

1. **Pemisahan Migrasi**:
   - `database/migrations/`: HANYA untuk Central Database (`tenants`, `domains`).
   - `database/migrations/tenant/`: KHUSUS tabel operasional brand laundry.
   - **DILARANG KERAS** menjalankan migrasi tenant ke database pusat (`laundry_central`).
2. **Eksekusi Migrasi Massal**:
   - Selalu gunakan: `php artisan tenants:migrate`.
3. **Pemberian Nama Database**:
   - Otomatis menggunakan prefix: `tenant_<tenant_id>` (contoh: `tenant_islaundry`, `tenant_rahpolaundry`).
4. **Koneksi Dinamis**:
   - Request domain `app.islaundry.id` beralih ke database `tenant_islaundry`.
   - Request domain `pos.rahpolaundry.com` beralih ke database `tenant_rahpolaundry`.
   - Tidak boleh ada query cross-database.

---

## 5. SOP Integritas Bisnis & Finansial

1. **Snapshot Billing ("Nota WhatsApp adalah Kontrak")**:
   - Nilai tagihan disimpan di kolom `subtotal_normal`, `diskon_total`, dan `total_akhir`.
   - **DILARANG KERAS** menghitung ulang nilai snapshot pada operasi baca (buka detail nota, cetak struk, laporan omset).
2. **Kalkulator Terpusat**:
   - Seluruh aturan diskon harus memanggil `BenefitCalculatorService::calculate()`.
   - Diskon selalu memotong dari item yang memiliki harga paling murah terlebih dahulu.
3. **Pemisahan Sepatu**:
   - Tolak keranjang yang mencampur kategori alas kaki dengan pakaian.
4. **Poin Ledger Mutasi Ganda**:
   - Setiap mutasi poin wajib disertai pencatatan baris di `poin_member_log`.
   - Aturan emas: `SUM(delta) == m_pelanggan.poin_member`.

---

## 6. SOP Desain UI/UX (Mobile & Tablet First)

1. **Target Sentuh**: Semua tombol, kartu layanan, dan input di layar kasir wajib memiliki area sentuh minimal **$48\times48\text{ px}$**.
2. **Tata Letak**:
   - Tablet (Landscape): Layar terbagi 2 porsi (Katalog Layanan & Live Cart + Numpad Timbangan).
   - Mobile (< 768px): Katalog 1-kolom dengan tombol Floating Cart yang membuka Bottom-Sheet Drawer.
3. **Pencegahan Reload**: Seluruh interaksi keranjang dan filter harus reaktif (Inertia + Vue). Jangan pernah memicu full-page browser reload.

---

## 7. Checklist Kualitas Sebelum Menyelesaikan Task (Quality Gate)

Setiap AI Agent sebelum menganggap sebuah task selesai, wajib memvalidasi hal berikut:

- [ ] **Migrasi Berjalan Mulus**: `php artisan tenants:migrate` sukses tanpa error pada PostgreSQL.
- [ ] **Tidak Ada Raw SQL**: Tidak ada query khusus MySQL; kompatibel murni PostgreSQL.
- [ ] **Thin Controller Dipatuhi**: Tidak ada controller method yang membengkak melebihi 25 baris.
- [ ] **Feature Toggle Diuji**: Fitur opsional (poin, pengeluaran) dapat dimatikan dengan aman tanpa memicu crash.
- [ ] **Branch Scoping Teruji**: Kasir cabang A tidak bisa melihat transaksi cabang B.
- [ ] **Billing Snapshot Teruji**: Angka tagihan terkunci dengan benar pada nota baru.
- [ ] **Responsif & Touch Friendly**: Tombol nyaman disentuh pada mode tablet / mobile.
