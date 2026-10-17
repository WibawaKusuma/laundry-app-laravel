# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Proyek: Laundry App (Modern Multi-Tenant POS & Management System)

Dokumen ini adalah acuan spesifikasi fungsional dan teknis untuk sistem manajemen laundry modern, siap pakai multi-cabang, berbasis **Laravel 12 + Vue 3 / Inertia.js + PostgreSQL**.

---

## 1. Visi Produk & Ringkasan Eksekutif

Aplikasi ini adalah platform kasir (POS) dan manajemen operasional laundry skala multi-cabang yang dirancang dengan filosofi:
1. **Touch-First POS (Mobile & Tablet First)**: Dioptimalkan untuk tablet kasir dan smartphone, tanpa reload layar (*Single Page Application* via Inertia.js).
2. **Integritas Finansial Ketat**: Tagihan dikunci dalam bentuk *Billing Snapshot* permanen ("Nota WhatsApp adalah Kontrak").
3. **Multi-Tenant Database-per-Tenant**: Satu source code melayani banyak cabang dengan database terisolasi di PostgreSQL, didukung migrasi massal otomatis (*Zero Manual DB*).
4. **Pemberitahuan Otomatis**: Integrasi WhatsApp instan berbasis antrean latar belakang (*background queue*).

---

## 2. Pengguna & Hak Akses (User Roles)

| Role | Deskripsi | Akses Utama |
|---|---|---|
| **Kasir** | Operator toko garis depan (menggunakan tablet/HP). | Input order cepat, timbang cucian, cetak struk thermal, kirim WhatsApp, catat pelunasan, serah terima cucian, catat pengeluaran toko. |
| **Admin Cabang** | Manajer operasional cabang. | Kelola master paket, master pelanggan, audit riwayat transaksi, monitoring kas kecil, laporan omset & piutang cabang. |
| **Super Admin / Owner** | Pemilik bisnis / manajemen pusat. | Dashboard lintas cabang, kelola cabang baru, monitoring performa cabang, konfigurasi promo global & threshold reward. |
| **Pelanggan (Customer)** | Penerima layanan laundry. | Menerima rincian nota & update status cucian via pesan WhatsApp, tracking poin reward loyalty. |

---

## 3. Arsitektur Teknis

* **Backend**: Laravel 12 (PHP 8.2+)
* **Multi-Tenancy Engine**: `stancl/tenancy` v3
* **Frontend**: Vue 3 (Composition API) + Inertia.js
* **Styling**: TailwindCSS + Shadcn-Vue + Lucide Icons (PWA Enabled)
* **Database**: PostgreSQL 16+
  * *Central Database*: `laundry_central` (Tabel `tenants`, `domains`, dll.)
  * *Tenant Database*: `islaundry_<branch>` (Tabel operasional cabang)
* **Antrean / Queue**: Laravel Queue Worker (Database driver di lokal, Redis di VPS)
* **Periferal Kasir**: Web Bluetooth API / ESC-POS printer thermal (58mm/80mm), WhatsApp Webhook API

---

## 4. Aturan Bisnis Inti (Core Business Rules)

Aturan-aturan berikut diadopsi dari sistem yang sudah teruji dan wajib dipatuhi:

### 4.1. Snapshot Tagihan & Immutability ("Nota WA adalah Kontrak")
* Saat nota disimpan, angka tagihan (`subtotal_normal`, `diskon_total`, `total_akhir`) disimpan sebagai snapshot permanen di database.
* Membuka halaman detail transaksi, cetak struk, atau membuka laporan **TIDAK PERNAH menghitung ulang snapshot**.
* Snapshot hanya boleh diperbarui jika ada penambahan/pengurangan item sebelum nota dibayar.

### 4.2. Hirarki Benefit (1 Nota = Maksimal 1 Benefit)
Benefit diskon tidak pernah digabungkan. Prioritas urutan evaluasi:
$$\text{Reward Member} \longrightarrow \text{Promo Opening} \longrightarrow \text{Promo Daily} \longrightarrow \text{Promo Sepatu}$$

1. **Reward Member**:
   * Poin pelanggan $\ge$ batas (default 8) saat nota dibuat.
   * Ada item `Cuci Komplit` (Reguler / Satu Hari, satuan Kg, bukan Express).
   * Potongan: Gratis jatah kg (default 3 kg) dari item termurah.
   * Poin langsung di-reserve secara atomik saat nota dibuat.
2. **Promo Opening**:
   * Berlaku jika aktif; kuota cucian kg harus lebih besar dari jatah gratis; tanpa kelipatan.
   * Dilarang aktif bersamaan dengan Promo Daily.
3. **Promo Daily**:
   * Minimal berat tercapai (default 7 kg); berlaku kelipatan $\lfloor \frac{\text{total kg}}{\text{min kg}} \rfloor \times \text{gratis kg}$.
4. **Promo Sepatu**:
   * Khusus nota alas kaki (minimal pasang, berlaku kelipatan).
5. **Alokasi Potongan**: Selalu memotong harga dari item yang termurah terlebih dahulu.

### 4.3. Pemisahan Nota Sepatu vs Cucian Pakaian
* Item sepatu/sandal **dilarang keras dicampur** dalam 1 keranjang dengan cucian pakaian.
* Keranjang POS memvalidasi dan memblokir input jika terdeteksi percampuran kategori ini.

### 4.4. Klasifikasi Pelanggan: Umum vs Mitra (Villa / B2B)
* Pelanggan dengan tipe **Mitra**:
  * Bebas dari semua diskon promo dan reward.
  * Tidak mendapatkan penambahan poin (+1 poin).
  * Pesan WhatsApp bersih tanpa klausul poin member.

### 4.5. Sistem Poin Member & Audit Ledger
* Dapat **+1 poin per transaksi** yang berstatus **Selesai/Diambil dan Lunas**, jika memuat layanan `Cuci Komplit` atau `Cuci Lipat`.
* Tidak dapat poin: nota setrika saja, nota sepatu, dan nota yang memakai reward.
* Seluruh mutasi poin wajib tercatat ke `poin_member_log` (`saldo_awal`, `earn`, `reserve`, `release`, `koreksi`). Aturan mutlak: `SUM(delta) == m_pelanggan.poin_member`.

---

## 5. Rincian Modul & Fitur

### 5.1. POS Kasir (Touch-First POS)
* Katalog layanan berbasis grid ikon/kartu yang ramah sentuhan (touch area minimal 48px).
* Quick Weight keypad (`+0.5`, `+1.0`, `+5.0` kg) & numpad virtual.
* Keranjang instan reaktif (Inertia.js) dengan auto-evaluasi promo/reward.
* Perhitungan otomatis deadline selesai berdasarkan `max(durasi_jam)` item aktif.
* Cetak struk langsung via Bluetooth printer (tanpa dialog print browser).
* Tombol kirim pesan konfirmasi WhatsApp terintegrasi.

### 5.2. Manajemen Pelanggan
* Form cepat tambah/edit pelanggan (Nama, No HP normalisasi `62...`, Alamat, Tipe Umum/Mitra).
* Pencegahan duplikasi nomor HP dan nama.
* Badge chip poin: Warna hijau bersinar jika poin $\ge$ batas reward.
* Riwayat transaksi dan audit log mutasi poin per pelanggan.

### 5.3. Master Layanan & Paket Laundry
* Kategori: Outlet, Antar Jemput, Satuan Khusus.
* Tipe: Cuci Komplit, Cuci Lipat, Setrika.
* Satuan: kg, pcs, pasang, meter, dll.
* Pengaturan harga dan durasi estimasi pengerjaan dalam jam.

### 5.4. Keuangan & Kas Toko
* Pencatatan pengeluaran harian operasional (deterjen, plastik, operasional kasir).
* Rekap Saldo Kas Operasional Toko: $\text{Total Kas Masuk} - \text{Total Pengeluaran}$.

### 5.5. Laporan & Rekapitulasi
* Laporan Omset (waktu order masuk).
* Laporan Kas Masuk (waktu uang diterima kasir).
* Laporan Piutang (order belum lunas).
* Laporan Pengambilan (cucian yang sudah diserahkan).
* Ekspor laporan ke PDF dan Excel.

### 5.6. Pengaturan Promo & Reward
* Antarmuka Admin untuk mengaktifkan/menonaktifkan promo, mengubah threshold kg/pasang, dan kuota gratis tanpa menyentuh kode program.

### 5.7. Super Admin & Manajemen Multi-Cabang
* Onboarding cabang baru sekali klik (`php artisan tenant:create`).
* Routing otomatis subdomain cabang.
* Dashboard monitoring performa cabang.

---

## 6. Persyaratan Non-Fungsional

1. **Responsivitas**: Respon aksi kasir (tambah item, ubah berat) di bawah 100ms di tablet lokal.
2. **Asinkron**: Eksekusi pengiriman pesan WhatsApp dan PDF tidak boleh menahan UI kasir.
3. **Keandalan Database**: Migrasi tabel pada PostgreSQL menggunakan Transactional DDL sehingga tidak ada risiko database korup di tengah jalan.
4. **PWA Offline Splash**: Kasir tetap dapat membuka halaman POS meskipun koneksi internet sempat terputus sesaat.
