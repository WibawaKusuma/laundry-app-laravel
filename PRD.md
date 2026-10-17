# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Proyek: Laundry App (Modern Multi-Tenant POS & Management System)

---

## 1. Visi Produk & Ringkasan Eksekutif
Laundry App adalah platform Point-of-Sale (POS) dan manajemen operasional laundry skala multi-cabang yang dibangun dengan arsitektur modern **Laravel 12 + Vue 3 / Inertia.js + PostgreSQL**. 

Aplikasi ini mengedepankan:
1. **Mobile & Tablet-First POS**: Antarmuka kasir super responsif, tanpa reload layar (*Single Page Application*), ramah sentuhan tangan.
2. **Modular & Bebas File Membengkak**: Mengadopsi arsitektur *Action-Domain-Responder* / *Service Layer* agar kode rapi, terurai, dan mudah dikembangkan jangka panjang.
3. **Integritas Finansial Ketat**: Mengunci angka tagihan dalam *Billing Snapshot* permanen ("Nota WhatsApp adalah Kontrak").
4. **Isolasi Database Cabang Ketat**: 1 source code dengan database terpisah per cabang (*Multi-Tenant Database-per-Tenant*) menggunakan `stancl/tenancy` v3.
5. **Role-Based Access Control (RBAC) Jelas**: Hak akses terpisah tegas antara Super Admin, Admin Cabang, Kasir, dan Pelanggan.

---

## 2. Matriks Hak Akses & Peran Pengguna (Role-Based Access Control / RBAC)

Aplikasi memiliki 4 level entitas peran dengan batasan yang ketat:

| Fitur / Modul | Super Admin (Pusat) | Admin Cabang | Kasir | Pelanggan (Publik) |
|---|:---:|:---:|:---:|:---:|
| **Akses Database** | Central DB | Tenant DB (Cabang Sendiri) | Tenant DB (Cabang Sendiri) | Read-only Token Tokenized |
| **Kelola Tenant / Tambah Cabang** | ✅ Penuh | ❌ Dilarang | ❌ Dilarang | ❌ Dilarang |
| **Monitoring Omset Lintas Cabang** | ✅ Penuh | ❌ Dilarang | ❌ Dilarang | ❌ Dilarang |
| **Kelola Akun Kasir Cabang** | ✅ | ✅ Penuh | ❌ Dilarang | ❌ Dilarang |
| **Master Paket & Harga Cabang** | ✅ | ✅ Penuh | 👁️ Hanya Lihat | ❌ Dilarang |
| **Setting Promo & Reward Cabang** | ✅ | ✅ Penuh | 👁️ Hanya Lihat | ❌ Dilarang |
| **Kasir / POS (Buat Nota & Timbang)**| ❌ (Bukan Kasir) | ✅ | ✅ Penuh | ❌ Dilarang |
| **Pembayaran & Cetak Struk** | ❌ | ✅ | ✅ Penuh | ❌ Dilarang |
| **Pembatalan Transaksi** | ✅ | ✅ (Dengan Alasan) | ⚠️ Terbatas (Status Baru) | ❌ Dilarang |
| **Catat Pengeluaran Kas Toko** | ❌ | ✅ Penuh | ✅ Penuh | ❌ Dilarang |
| **Laporan Finansial & Export Excel**| ✅ Konsolidasi | ✅ Cabang Sendiri | ❌ Dilarang | ❌ Dilarang |
| **Tracking Status Nota Online** | ✅ | ✅ | ✅ | ✅ (Via Link WA / QR Code) |

---

## 3. Spesifikasi UI/UX: Mobile, Tablet, & Desktop Responsive

Antarmuka dirancang dari awal dengan prinsip **Mobile/Tablet First**:

### 3.1. Breakpoint & Perilaku Layar
* **Mobile (< 768px — Smartphone Kasir / Kurir)**:
  - Header ramping dengan nama cabang & status shift kasir.
  - Katalog paket tampil dalam 1-2 kolom dengan chip kategori geser horizontal (*horizontal scrollable pills*).
  - Keranjang belanja melayang di bagian bawah (*Sticky Bottom Bar*) yang jika diketuk akan membuka **Bottom Sheet Drawer** (menampilkan rincian cucian & snapshot tagihan).
* **Tablet (768px – 1024px — Layar Utama Kasir di Meja Operasional)**:
  - **Landscape Mode**: Layar terbagi 2 porsi fleksibel (55% Katalog Layanan & Timbangan, 45% Keranjang Transaksi & Tombol Bayar Instan).
  - Terdapat panel **Quick Numpad** untuk input berat kiloan dan tombol cepat nominal uang pas (`10k`, `20k`, `50k`, `100k`, `Uang Pas`).
* **Desktop (> 1024px — Admin & Pemilik Toko)**:
  - Tampilan dashboard analitik lengkap dengan Chart grafik omset, tabel data dengan filter periode, dan side-navigation collapsible.

### 3.2. Standar Desain Sentuhan (Touch Target Standards)
* Target sentuh tombol minimal **$48 \times 48\text{ px}$** dengan jarak (*margin/gap*) minimal 8px agar kasir tidak salah tekan saat sibuk.
* Input timbangan menyediakan tombol pintas penambahan berat: `+0.5 kg`, `+1.0 kg`, `+5.0 kg`.
* Dukungan **Dark Mode** & **Light Mode** otomatis atau toggle manual.
* Dukungan PWA (*Progressive Web App*): Dapat di-install di layar utama Android/iPad tanpa *address bar* browser.

---

## 4. Arsitektur Anti-Bloatware (Pencegahan File Membengkak)

Untuk menghindari file raksasa seperti pada sistem lama (misal controller >1.000 baris), sistem memecah tugas berdasarkan prinsip **Single Responsibility**:

```
[ Request Masuk ]
       │
       ▼
1. FormRequest (Hanya memvalidasi input, contoh: StoreTransactionRequest)
       │
       ▼
2. Controller (Sangat tipis, maksimal 15-20 baris! Hanya menerima input & memanggil Action)
       │
       ▼
3. Action Class (Mengatur alur bisnis, contoh: CreateTransactionAction)
       │
       ├───> BenefitCalculatorService (Hitung diskon promo & reward)
       ├───> PointLedgerService (Reserve / release poin atomik)
       ├───> BillingSnapshotService (Kunci nominal tagihan)
       │
       ▼
4. Response / Inertia (Mengembalikan props ke komponen Vue yang modular)
```

### Standar Modularitas Komponen Frontend:
* Halaman POS dipecah menjadi komponen kecil di `resources/js/Components/POS/`:
  - `CategoryFilter.vue`
  - `PackageCard.vue`
  - `WeightKeypad.vue`
  - `CartItemList.vue`
  - `BenefitBadge.vue`
  - `PaymentModal.vue`
* Tidak ada komponen Vue yang melebihi **250 baris kode**.

---

## 5. Aturan Bisnis Inti (Ported dari Sistem Teruji)

### 5.1. Snapshot Tagihan & Immutability ("Nota WA adalah Kontrak")
* Angka tagihan (`subtotal_normal`, `diskon_total`, `total_akhir`) disimpan sebagai snapshot permanen di database saat nota disimpan.
* Halaman detail, cetak struk, dan laporan hanya **membaca snapshot tersimpan**, tidak pernah menghitung ulang.
* Perubahan snapshot hanya diizinkan saat penambahan/pengurangan item pada status `Baru` dan `Belum Dibayar`.

### 5.2. Hirarki Benefit (1 Nota = Maksimal 1 Benefit)
$$\text{Reward Member} \longrightarrow \text{Promo Opening} \longrightarrow \text{Promo Daily} \longrightarrow \text{Promo Sepatu}$$
* **Reward Member**: Poin $\ge$ batas (default 8) saat nota dibuat + layanan Cuci Komplit Reguler/Satu Hari (kg). Poin di-reserve di awal.
* **Promo Opening**: Cucian kg $>$ kuota gratis; tanpa kelipatan; tidak boleh aktif bersamaan dengan Promo Daily.
* **Promo Daily**: Berat $\ge$ minimal (default 7 kg); berlaku kelipatan.
* **Promo Sepatu**: Khusus nota alas kaki (minimal pasang, berlaku kelipatan).
* **Alokasi Diskon**: Selalu memotong harga dari item yang paling murah terlebih dahulu.

### 5.3. Pemisahan Nota Sepatu vs Cucian Pakaian
* Keranjang POS memblokir pencampuran item alas kaki dengan cucian pakaian. Wajib dibuat dalam nota terpisah.

### 5.4. Klasifikasi Mitra (Villa / B2B)
* Pelanggan bertipe `Mitra` tidak mendapatkan diskon promo, reward member, maupun poin loyalty.

### 5.5. Double-Entry Audit Poin (`poin_member_log`)
* Setiap perubahan poin dicatat: `saldo_awal`, `earn` (+1 saat lunas & selesai), `reserve` (-batas saat buat nota), `release` (+batas saat batal), `koreksi`.
* Aturan validasi: `SUM(delta) == m_pelanggan.poin_member`.

---

## 6. Integrasi Periferal & Latar Belakang (Async Jobs)

* **Printer Struk**: Dukungan cetak langsung via **Web Bluetooth API** (ESC/POS 58mm/80mm) tanpa dialog print browser.
* **Notifikasi WhatsApp**: Dijalankan secara asinkron di **Laravel Queue Job** (`SendWhatsappNotificationJob`). Kasir tidak menunggu proses pengiriman pesan.
