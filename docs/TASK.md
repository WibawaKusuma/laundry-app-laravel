# TASK - Laravel Laundry App

Dokumen ini adalah daftar kerja aktif untuk project Laravel baru. Update status setiap kali sebuah bagian selesai, berubah scope, atau perlu ditunda.

## Legend

- `[ ]` belum dikerjakan
- `[~]` sedang dikerjakan
- `[x]` selesai
- `[!]` butuh keputusan/validasi

## 1. Pondasi Project

- [x] Buat project Laravel baru di `D:\Project\laundry-app-laravel`.
- [x] Pertahankan dokumen `docs/PRD.md` dan `docs/DATABASE_REVIEW.md` sebagai pegangan.
- [x] Buat `docs/TASK.md`.
- [x] Setup `.env` lokal untuk MySQL XAMPP.
- [x] Pastikan konfigurasi tetap cPanel-friendly.
- [x] Jalankan migrate dasar ke database lokal.
- [x] Jalankan test bawaan Laravel.
- [x] Jalankan build asset awal.

## 2. Arsitektur Awal

- [x] Tentukan struktur module/domain awal.
- [x] Tentukan standar enum/constant untuk status transaksi dan pembayaran.
- [x] Siapkan base layout responsive.
- [ ] Siapkan theme warna dan design token.
- [x] Siapkan auth starter.
- [ ] Siapkan role dan permission.
- [ ] Siapkan audit log dasar.

## 3. Database Dan Migration

- [~] Buat migration schema baru berdasarkan `docs/DATABASE_REVIEW.md`.
- [~] Buat tabel users/roles/permissions. Users dan role enum sudah ada; permissions granular belum.
- [x] Buat tabel customers.
- [x] Buat tabel service categories/types/units/packages.
- [x] Buat tabel payment methods.
- [x] Buat tabel transactions dan transaction_items.
- [x] Buat tabel promotion_rules dan applied_promotions.
- [x] Buat tabel billing_snapshots.
- [x] Buat tabel member_point_ledger.
- [x] Buat tabel expenses.
- [x] Buat tabel app_settings.
- [x] Buat tabel audit_logs.
- [x] Buat seeder master awal.

## 4. Promo Engine

- [x] Buat service `PromotionEvaluator`.
- [x] Buat service `PromotionConflictResolver`.
- [x] Buat DTO/result untuk hasil promo.
- [x] Implement reward member.
- [x] Implement promo opening.
- [x] Implement promo daily.
- [x] Implement promo sepatu.
- [x] Buat test promo threshold.
- [x] Buat test promo kelipatan.
- [x] Buat test reward mengalahkan promo.
- [x] Buat test mixed daily + sepatu behavior.

## 5. Modul Inti

- [x] Pelanggan.
- [x] Paket laundry.
- [x] Transaksi. Form create model keranjang, list ringkasan operasional, detail timeline, status workflow, dan pembatalan awal sudah ada.
- [~] Pembayaran. Mark lunas/belum dibayar awal sudah ada; riwayat pembayaran/refund belum.
- [~] Pengambilan. Status diambil awal sudah ada; flow nota/WhatsApp belum.
- [~] Nota print. HTML print receipt awal sudah ada; template thermal final belum.
- [x] Link WhatsApp.
- [x] Dashboard. Pusat informasi operasional, keuangan, pelanggan, master data, promo, transaksi terbaru, pengeluaran terbaru, dan order perlu tindakan sudah terhubung ke data.
- [~] Laporan. Laporan periode awal sudah ada; export belum.
- [~] Keuangan/pengeluaran. CRUD pengeluaran awal sudah ada; laporan keuangan ringkas belum.
- [~] Karyawan/user. CRUD user admin-only sudah ada; permission granular belum.
- [~] Pengaturan promo. Admin bisa edit aturan promo seeded; create/delete aturan baru belum.

## 6. PWA Dan cPanel

- [x] Tambahkan manifest PWA.
- [x] Tambahkan service worker yang hanya cache asset statis.
- [x] Tambahkan icon PWA.
- [x] Buat panduan deploy cPanel.
- [x] Pastikan asset build lokal bisa di-upload ke cPanel.
- [x] Pastikan queue/scheduler tidak membutuhkan worker permanen.

## 7. Migrasi Data Lama

- [x] Buat mapping tabel lama ke tabel baru.
- [x] Buat command import data lama.
- [x] Import customers.
- [x] Import master paket/kategori/tipe/satuan.
- [x] Import users.
- [x] Import payment methods.
- [x] Import transactions.
- [x] Import transaction items.
- [x] Import snapshots.
- [x] Import expenses.
- [x] Validasi baseline total dari `docs/DATABASE_REVIEW.md`.

## 8. Catatan Keputusan

- Project harus cPanel-friendly untuk Rumahweb Unlimited S Small.
- Jangan bergantung pada Redis, Supervisor, Horizon, WebSocket, atau worker permanen di fase awal.
- Gunakan Laravel abstraction agar nanti migrasi ke VPS tetap mudah.
- Jangan meniru schema CodeIgniter lama secara mentah; pertahankan bisnis yang benar, rapikan struktur.
- Promo engine harus modular dan wajib punya test.
- Import data lama memakai database sementara `laundry_legacy_import_codex` saat validasi lokal; database Laravel berhasil match baseline finansial.
- Ringkasan informasi dipusatkan di dashboard; modul lain difokuskan untuk daftar, filter, detail, dan aksi CRUD/status.
