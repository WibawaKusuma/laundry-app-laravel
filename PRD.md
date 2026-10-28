# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Proyek: Laundry App (Multi-Tenant SaaS Platform & Touch-First POS)

---

## 1. Visi Produk & Ringkasan Eksekutif

Laundry App adalah platform **Multi-Tenant SaaS (Software-as-a-Service)** dan kasir (POS) modern untuk industri laundry skala multi-brand dan multi-cabang. Dibangun dengan stack mutakhir **Laravel 12 + Vue 3 / Inertia.js + PostgreSQL 16**.

### Pilar Utama Sistem:
1. **Hierarki SaaS 3-Tingkat (Platform $\rightarrow$ Brand Klien $\rightarrow$ Outlet Cabang)**: Mendukung ekspansi multi-cabang internal (seperti IS Laundry) sekaligus siap disewakan ke brand laundry lain (seperti Rahpo Laundry).
2. **Feature Toggles (Saklar Fitur Modular)**: Setiap pemilik brand laundry memiliki fleksibilitas untuk mematikan atau menyalakan modul sesuai kebutuhan bisnisnya (misal: mematikan poin loyalty jika tidak ingin menggunakannya).
3. **Touch-First POS (Mobile & Tablet First)**: Antarmuka kasir super responsif tanpa reload layar (*Single Page Application*), ramah sentuhan jari dengan tombol minimal 48px.
4. **Integritas Finansial Baku ("Nota WhatsApp adalah Kontrak")**: Angka tagihan dikunci dalam *Billing Snapshot* permanen yang tidak dapat bergeser oleh perubahan masa depan.
5. **Isolasi Database Fisik (Database-per-Brand)**: Setiap brand laundry memiliki database PostgreSQL terpisah, menjamin keamanan privasi data 100%.

---

## 2. Model Hierarki Sistem & Paket Berlangganan

### 2.1. Struktur Hierarki 4 Level
* **Tingkat 0: Platform SaaS (Milik Anda / Super Admin)**
  * Database: `laundry_central`
  * Mengelola akun brand klien, paket langganan, masa aktif lisensi, dan domain mapping.
* **Tingkat 1: Brand / Perusahaan Laundry (Tenant Terisolasi Fisik)**
  * Database: `tenant_<slug>` (contoh: `tenant_islaundry`, `tenant_rahpolaundry`).
  * Dimiliki oleh Brand Owner. Melihat konsolidasi total omset seluruh cabangnya, mengelola master paket global brand, dan saklar fitur toko.
* **Tingkat 2: Cabang / Outlet (Multi-Branch)**
  * Data terikat pada kolom `branch_id` di dalam database tenant bersangkutan.
  * Memiliki stok operasional lokal, kas kecil toko, dan printer thermal masing-masing.
* **Tingkat 3: Operator Kasir (POS)**
  * Karyawan toko yang bertugas di cabang tertentu (terkunci otomatis ke `branch_id`).
  * Melayani pelanggan, input berat cucian, terima pembayaran, dan cetak struk.

### 2.2. Paket Berlangganan SaaS (Subscription Tiers)
| Tier Paket | Kuota Cabang | Fitur yang Didapatkan |
|---|:---:|---|
| **Starter** | 1 Cabang | POS Kasir lengkap, Cetak Thermal Bluetooth, Nota WhatsApp Manual, Laporan Standar. |
| **Bisnis** | s/d 3 Cabang | Semua fitur Starter + Konsolidasi Multi-Cabang, Manajemen Kas Kecil, Ekspor Excel Laporan, WhatsApp Bot Otomatis. |
| **Enterprise** | Unlimited Cabang | Semua fitur Bisnis + Custom Domain (`pos.namalaundry.com`), API Webhook Eksternal, Prioritas Antrean Queue. |

---

## 3. Sistem Saklar Fitur Modular (Feature Toggles)

Aplikasi memiliki saklar konfigurasi modular yang disimpan di tabel `config` database masing-masing tenant. Jika sebuah fitur dimatikan oleh Owner:
1. **Sidebar Menu**: Menu terkait otomatis disembunyikan.
2. **Layar POS**: Input, kolom, dan badge terkait otomatis hilang dari tampilan kasir.
3. **Struk & Nota WhatsApp**: Informasi terkait tidak dicetak.
4. **Proteksi Backend**: Akses rute langsung dihadang oleh middleware (`403 Forbidden`).
5. **Keamanan Data**: Data lama tidak dihapus, hanya disembunyikan sementara.

### Modul yang Mendukung Saklar Fitur:
* `enable_point_system` (Sistem Poin Loyalty Member): Default `true`. Jika `false`, kasir tidak melihat poin & nota tanpa klausul poin.
* `enable_expenses` (Pencatatan Kas Kecil / Pengeluaran Toko): Default `true`.
* `enable_auto_discounts` (Promo Otomatis Opening / Daily / Sepatu): Default `true`.
* `enable_whatsapp_gateway` (Notifikasi WhatsApp Otomatis API): Default `true` (dapat di-bypass ke mode WhatsApp Web manual).
* `enable_shoes_management` (Pemisahan Khusus Satuan Sepatu): Default `true`.

---

## 4. Matriks Peran Pengguna & Hak Akses (RBAC)

| Modul / Tindakan | Super Admin (Pusat) | Owner Brand | Admin Cabang | Kasir | Pelanggan Publik |
|---|:---:|:---:|:---:|:---:|:---:|
| **Kelola Tenant & Lisensi SaaS** | ✅ Penuh | ❌ | ❌ | ❌ | ❌ |
| **Lihat Omset Gabungan Semua Cabang**| ❌ (Privasi Klien)| ✅ Penuh | ❌ | ❌ | ❌ |
| **Kelola Saklar Fitur (Toggles)** | ⚠️ Kuota Paket | ✅ Penuh | ❌ | ❌ | ❌ |
| **Tambah / Edit Cabang Sendiri** | ❌ | ✅ (Sesuai Kuota) | ❌ | ❌ | ❌ |
| **Kelola Master Harga & Paket** | ❌ | ✅ Penuh | 👁️ Lihat | 👁️ Lihat | ❌ |
| **Layar POS (Input Transaksi)** | ❌ | ✅ | ✅ | ✅ Penuh | ❌ |
| **Bayar Tagihan & Cetak Struk** | ❌ | ✅ | ✅ | ✅ Penuh | ❌ |
| **Pembatalan Transaksi** | ❌ | ✅ Penuh | ✅ Penuh | ⚠️ Hanya Status Baru| ❌ |
| **Catat Kas Masuk & Pengeluaran** | ❌ | ✅ Penuh | ✅ Cabang | ✅ Cabang | ❌ |
| **Laporan Finansial & Export Excel**| ❌ | ✅ Semua Cabang | ✅ Cabang | ❌ | ❌ |
| **Cek Status Cucian Online** | ❌ | ✅ | ✅ | ✅ | ✅ (Via Token WA/QR) |

---

## 5. Spesifikasi UI/UX: Mobile & Tablet First

* **Layar Tablet Kasir (768px – 1024px Landscape — Standar Meja Kasir)**:
  - 55% Layar Kiri: Grid Katalog Layanan & Timbangan Cepat (`+0.5 kg`, `+1.0 kg`, `+5.0 kg`).
  - 45% Layar Kanan: Live Cart reaktif, Billing Snapshot otomatis, Numpad Uang Pas (`10k`, `20k`, `50k`, `100k`, `Pas`).
* **Layar Mobile Kasir / Kurir Antar-Jemput (< 768px)**:
  - Katalog 1-2 kolom dengan tab kategori geser horizontal.
  - Floating Cart Pill di bagian bawah yang membuka **Swipeable Bottom-Sheet Drawer**.
* **Layar Desktop Owner (> 1024px)**:
  - Dashboard eksekutif dengan Chart.js grafik perbandingan omset antar-cabang, rekap laba-rugi, dan tabel riwayat transaksi lengkap.
* **Standar Sentuh (Touch Targets)**:
  - Target sentuh tombol minimal **$48\times48\text{ px}$** dengan margin aman untuk mencegah kasir salah pencet.
  - Support Dark Mode & PWA Fullscreen (*Add to Home Screen*).

---

## 6. Aturan Bisnis Inti (Core Business Rules)

### 6.1. Billing Snapshot Immutability ("Nota WA adalah Kontrak")
* Snapshot tagihan (`subtotal_normal`, `diskon_total`, `total_akhir`) disimpan secara permanen saat nota dibuat.
* Tampilan detail, cetak struk, dan laporan omset **hanya membaca snapshot**. Dilarang melakukan kalkulasi ulang pada operasi baca.

### 6.2. Hirarki Benefit (1 Nota = Maksimal 1 Benefit)
$$\text{Reward Member} \longrightarrow \text{Promo Opening} \longrightarrow \text{Promo Daily} \longrightarrow \text{Promo Sepatu}$$
* **Reward Member**: Aktif jika poin $\ge$ batas (default 8) + item Cuci Komplit Reguler/Satu Hari. Poin langsung di-reserve secara atomik.
* **Promo Opening**: Cucian kg $>$ kuota gratis; tanpa kelipatan.
* **Promo Daily**: Berat $\ge$ minimal; berlaku kelipatan.
* **Alokasi Diskon**: Selalu memotong dari item yang memiliki harga satuan termurah terlebih dahulu.

### 6.3. Pemisahan Nota Sepatu vs Pakaian
* Keranjang POS memvalidasi dan memblokir pencampuran item alas kaki dan cucian pakaian dalam satu nota transaksi.

### 6.4. Pelanggan Mitra (Villa / B2B)
* Pelanggan bertipe `Mitra` dibebaskan dari seluruh promo, reward loyalty, dan perolehan poin earn.

### 6.5. Double-Entry Audit Poin (`poin_member_log`)
* Setiap perubahan poin dicatat dengan tipe: `saldo_awal`, `earn` (+1 saat lunas & selesai), `reserve` (-batas saat nota dibuat), `release` (+batas saat batal), `koreksi`.
* Persamaan mutlak: `SUM(delta) == m_pelanggan.poin_member`.

---

## 7. Integrasi Periferal & Latar Belakang (Async Jobs)

* **Printer Struk**: Integrasi langsung via **Web Bluetooth API & Web Serial API** (ESC/POS 58mm/80mm) tanpa memunculkan dialog print browser.
* **Background Queue**: Seluruh pengiriman WhatsApp API dan pembuatan dokumen PDF diproses melalui **Laravel Queue Worker** tanpa menahan antarmuka kasir.

---

## 8. Standar Desain UI/UX & Tipografi (Clean SaaS Standard)

* **Skala Tipografi Harmonis**:
  - Dilarang memakai `font-black` (900) pada teks antarmuka atau tombol umum agar tidak bantet/kaku.
  - Judul kartu layanan dan harga wajib seimbang (`font-semibold`), menghindari judul terlalu pekat sementara harga pudar.
  - Baris tombol filter selevel (kategori, durasi) wajib menggunakan bobot seragam (`font-medium`).
  - Tombol aksi utama (CTA) menggunakan `font-bold text-sm sm:text-base`.
* **Minimasi Elemen Redundan**: Seluruh kartu layanan interaktif berfungsi sebagai tombol; tombol `+` tambahan ditiadakan untuk menjaga tata letak tetap lapang dan bersih.
* **Layout Responsif Tablet**: Modal input bobot otomatis 2-kolom pada mode landscape untuk mencegah tombol simpan terpotong.
* **Kontrol Status Biner vs Tombol Aksi**:
  - Kolom `STATUS` wajib menggunakan **Toggle Switch** (saklar) terpisah dari kolom `AKSI`, menolak pola penumpukan ikon power di deretan tombol edit demi menjamin kejelasan status biner (*visual state clarity*) dan *zero-misclick* di layar sentuh tablet kasir.
  - Tombol aksi baris data menggunakan kontainer berbingkai halus (`rounded-xl border`) dengan efek hover semantik, bukan ikon kecil berjejer tanpa batas.
* **Standar Lebar Kontainer Halaman (Uniform Full-Width Stretching)**:
  - Seluruh pembungkus konten halaman wajib menggunakan `w-full max-w-7xl mx-auto` untuk mencegah penyusutan lebar (*width collapse*) akibat perilaku horizontal auto margin pada container flexbox layout utama (`<main class="flex-1 flex flex-col">`).
  - Menjamin seluruh modul (Paket Layanan, Data Pelanggan, Laporan, dsb.) memiliki lebar, simetri, dan margin samping yang 100% konsisten pada layar tablet maupun desktop.

