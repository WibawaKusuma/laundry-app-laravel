# PRD - Laravel Laundry Management System

## 1. Ringkasan Produk

Produk ini adalah aplikasi manajemen laundry berbasis Laravel untuk menggantikan aplikasi CodeIgniter 3 yang sudah ada. Sistem baru harus mempertahankan fungsi operasional utama aplikasi lama, tetapi dibuat lebih rapi, aman, responsif di semua ukuran layar, dan lebih mudah dikembangkan.

Target utama aplikasi:

- Memudahkan kasir membuat dan mengelola transaksi laundry.
- Memudahkan admin/owner memantau omset, kas masuk, piutang, pengeluaran, promo, dan performa layanan.
- Menyediakan logika promo dan reward member yang tidak saling bertabrakan.
- Menyediakan tampilan modern, rapi, cepat, dan nyaman dipakai di HP, tablet, laptop, dan layar kasir.
- Mendukung mode installable seperti aplikasi melalui PWA, dengan opsi naik ke wrapper native bila dibutuhkan.

## 2. Masalah Pada Sistem Lama

Sistem lama sudah berjalan dan memiliki fitur bisnis yang cukup lengkap, tetapi ada beberapa masalah yang harus diperbaiki di versi Laravel:

- Logika promo tersebar di controller, model, config, dan detail transaksi sehingga rawan bentrok.
- CSRF belum aktif dan beberapa aksi hapus masih menggunakan GET.
- Struktur database belum punya migration resmi yang utuh.
- Belum ada audit log untuk perubahan penting.
- Belum ada automated test untuk transaksi, promo, reward, pembayaran, dan laporan.
- UI belum dirancang sebagai sistem responsif menyeluruh untuk HP, tablet, dan laptop.
- Hard delete masih digunakan di beberapa master data.
- Role akses masih sederhana.
- PWA masih dasar dan perlu dibuat lebih terstruktur untuk Laravel.

## 3. Tujuan Versi Laravel

### 3.1 Tujuan Utama

- Membangun ulang sistem laundry menggunakan Laravel sebagai fondasi utama.
- Menyediakan aplikasi yang siap produksi, mudah dirawat, dan aman.
- Menjaga akurasi transaksi, pembayaran, reward, promo, laporan, dan nota.
- Membuat UI yang lebih bagus, konsisten, dan compatible di semua layar.
- Membuat promo engine yang modular, dapat diuji, dan tidak saling tabrakan.

### 3.2 Bukan Tujuan Awal

Fitur berikut tidak wajib masuk fase pertama, tetapi perlu disiapkan ruang pengembangannya:

- Mobile app native penuh dari awal.
- Integrasi payment gateway otomatis.
- Integrasi WhatsApp API berbayar.
- Multi-cabang kompleks dengan konsolidasi laporan pusat.
- Inventory bahan baku detail.
- Akuntansi penuh setara sistem ERP.

## 4. Target Pengguna

### 4.1 Admin / Owner

Kebutuhan:

- Melihat dashboard bisnis.
- Mengatur paket laundry, promo, karyawan, dan laporan.
- Melihat kas masuk, piutang, pengeluaran, reward, dan diskon promo.
- Mengoreksi data dengan jejak audit yang jelas.

### 4.2 Kasir

Kebutuhan:

- Input transaksi cepat.
- Cari atau tambah pelanggan.
- Pilih paket laundry.
- Input qty/berat/item.
- Cetak nota.
- Kirim nota via WhatsApp.
- Catat pembayaran.
- Tandai cucian sudah diambil.

### 4.3 Staff Produksi

Kebutuhan fase lanjut:

- Melihat antrean kerja.
- Mengubah status pengerjaan.
- Melihat catatan item.
- Menandai cucian selesai.

### 4.4 Customer

Kebutuhan fase lanjut:

- Melihat status laundry melalui link/QR.
- Menerima nota digital.
- Melihat poin member dan riwayat transaksi.

## 5. Stack Teknis Yang Disarankan

Stack utama:

- Laravel versi stabil terbaru.
- PHP 8.3+ jika environment mendukung.
- MySQL/MariaDB.
- Blade untuk templating.
- Livewire untuk komponen interaktif.
- Alpine.js untuk interaksi kecil.
- Tailwind CSS atau Bootstrap 5, dipilih satu dan dibuat konsisten.
- Vite untuk asset build.
- Laravel queues untuk proses background.
- Laravel scheduler untuk reminder, backup, dan rekap.
- Laravel notifications untuk pola notifikasi.
- PWA dengan manifest dan service worker.

Package kandidat:

- Laravel Breeze atau Laravel starter kit untuk auth awal.
- Spatie Laravel Permission untuk role/permission granular.
- Laravel Excel untuk export laporan.
- DomPDF atau Snappy/wkhtmltopdf untuk PDF bila dibutuhkan.
- Pest atau PHPUnit untuk automated tests.

## 6. Prinsip UX/UI

### 6.1 Prinsip Umum

- Mobile-first.
- Cepat dipakai kasir.
- Tidak terlalu banyak dekorasi.
- Tabel besar harus berubah menjadi card/list yang nyaman di HP.
- Aksi penting harus mudah dicapai dengan ibu jari di HP.
- Tombol aksi transaksi harus jelas dan konsisten.
- Warna status harus konsisten di seluruh aplikasi.
- Layout harus tetap rapi di HP, tablet, laptop, dan desktop lebar.

### 6.2 Responsive Requirement

Breakpoint target:

- HP kecil: 360px sampai 480px.
- HP besar: 481px sampai 767px.
- Tablet: 768px sampai 1024px.
- Laptop: 1025px sampai 1440px.
- Desktop lebar: di atas 1440px.

Setiap halaman harus diuji minimal pada:

- 390 x 844.
- 768 x 1024.
- 1366 x 768.
- 1440 x 900.

### 6.3 Navigasi

Desktop/laptop:

- Sidebar tetap atau collapsible.
- Header ringkas.
- Breadcrumb atau title halaman yang jelas.

HP/tablet:

- Sidebar berubah menjadi drawer/offcanvas.
- Menu utama bisa menggunakan bottom navigation bila cocok.
- Tombol tambah transaksi mudah dijangkau.

### 6.4 Halaman Transaksi

Halaman transaksi adalah halaman paling penting.

Requirement:

- Input pelanggan cepat.
- Search pelanggan cepat.
- Tambah pelanggan tanpa meninggalkan alur transaksi.
- Pilih paket dengan search/filter kategori.
- Input qty jelas.
- Preview subtotal, diskon, reward, promo, total akhir.
- Validasi promo langsung terlihat.
- Cart transaksi tidak mudah hilang.
- Tombol simpan transaksi terlihat jelas.
- Tampilan item transaksi nyaman di HP.
- Aksi bayar, cetak, WhatsApp, selesai, diambil, batal harus jelas.

## 7. Modul Fungsional

### 7.1 Authentication

Fitur:

- Login.
- Logout.
- Hash password menggunakan bcrypt/argon Laravel.
- Rate limiting login.
- Session aman.
- Optional remember me.

Requirement:

- User lama dengan hash MD5 harus bisa dimigrasikan atau di-upgrade saat login.
- User baru wajib memakai hash modern.
- CSRF wajib aktif untuk semua form.

### 7.2 Role Dan Permission

Role awal:

- Owner/Admin.
- Kasir.
- Produksi.
- Finance.

Permission awal:

- Kelola pelanggan.
- Kelola paket.
- Buat transaksi.
- Edit transaksi sebelum bayar.
- Batalkan transaksi.
- Catat pembayaran.
- Tandai selesai.
- Tandai diambil.
- Kelola promo.
- Kelola user.
- Lihat laporan.
- Export laporan.
- Kelola pengeluaran.

### 7.3 Dashboard

Dashboard admin/owner:

- Omset periode.
- Kas masuk periode.
- Piutang periode.
- Pengeluaran periode.
- Saldo operasional.
- Total pelanggan.
- Reward member terpakai.
- Promo terpakai.
- Rata-rata kg per hari.
- Grafik omset bulanan.

Dashboard kasir/produksi:

- Order baru.
- Sedang proses.
- Siap diambil.
- Belum lunas.
- Lunas belum diambil.
- Transaksi terbaru.

### 7.4 Pelanggan

Fitur:

- Tambah pelanggan.
- Edit pelanggan.
- Nonaktifkan pelanggan.
- Search nama/no HP.
- Deteksi duplikasi nama dan no HP.
- Poin member.
- Riwayat transaksi pelanggan.

Requirement:

- Hindari hard delete.
- Nomor HP harus dinormalisasi.
- Nomor kosong boleh memakai placeholder internal, tetapi jangan mengganggu validasi duplikasi.

### 7.5 Paket Laundry

Fitur:

- Kategori layanan.
- Tipe layanan.
- Satuan.
- Nama paket.
- Harga.
- Durasi pengerjaan.
- Status aktif/nonaktif.

Requirement:

- Paket yang pernah dipakai transaksi tidak boleh hard delete.
- Perubahan harga tidak boleh mengubah transaksi lama.
- Transaksi harus menyimpan snapshot harga saat order dibuat.

### 7.6 Transaksi

Status laundry:

- Baru.
- Proses.
- Selesai.
- Diambil.
- Dibatalkan.

Status pembayaran:

- Belum Dibayar.
- Sudah Dibayar.

Alur utama:

1. Kasir memilih pelanggan.
2. Kasir menambah item laundry.
3. Sistem menghitung subtotal.
4. Promo engine mengevaluasi reward/promo.
5. Sistem menampilkan preview tagihan.
6. Kasir menyimpan transaksi.
7. Sistem membuat invoice unik.
8. Sistem menyimpan snapshot tagihan.
9. Kasir dapat mencetak atau mengirim nota WhatsApp.
10. Pembayaran dicatat saat customer bayar.
11. Status laundry diubah sesuai proses.
12. Setelah selesai dan lunas, transaksi dapat ditandai diambil.

Requirement:

- Invoice harus unik.
- Detail item tidak boleh hilang saat dibatalkan; gunakan status batal di detail.
- Transaksi batal tidak dihitung sebagai omset/kas aktif.
- Transaksi yang sudah dibayar tidak boleh diedit sembarangan.
- Pembayaran harus idempotent agar tidak dobel.
- Semua perubahan penting dicatat audit log.

### 7.7 Pembayaran

Fitur:

- Catat pembayaran.
- Metode bayar.
- Tanggal bayar.
- Status lunas.
- Diskon/reward/promo yang dipakai.

Requirement:

- Sistem harus menghitung total akhir dari snapshot.
- Jika reward dipakai, poin pelanggan dikunci/reset sesuai aturan.
- Jika promo dipakai, promo yang diterapkan disimpan sebagai applied promotion.
- Pembayaran tidak boleh bisa dicatat dua kali tanpa mekanisme koreksi resmi.

Fase lanjut:

- Partial payment.
- Refund.
- Koreksi pembayaran.
- Settlement harian.

### 7.8 Pengambilan

Fitur:

- Tandai sudah diambil.
- Simpan tanggal ambil.
- Simpan user yang menyerahkan.
- Cetak/kirim bukti pengambilan.

Requirement:

- Hanya transaksi lunas dan selesai yang boleh diambil.
- Jika status sudah diambil, perubahan status harus dibatasi.

### 7.9 Laporan

Jenis laporan:

- Omset.
- Kas masuk.
- Piutang.
- Pengambilan.
- Pengeluaran.
- Reward member.
- Promo.

Requirement:

- Omset dihitung berdasarkan tanggal masuk transaksi.
- Kas masuk dihitung berdasarkan tanggal bayar.
- Piutang dihitung dari transaksi belum lunas.
- Pengambilan dihitung berdasarkan tanggal diambil.
- Transaksi batal tidak masuk laporan aktif.
- Laporan harus memakai snapshot tagihan, bukan menghitung ulang aturan promo terbaru.

Export:

- Print view.
- PDF.
- Excel.

### 7.10 Keuangan

Fitur:

- Input pengeluaran.
- Edit pengeluaran.
- Nonaktif/hapus lunak pengeluaran.
- Filter tanggal.
- Export.
- Ringkasan kas masuk, pengeluaran, saldo operasional.

Fase lanjut:

- Ledger kas.
- Kas opname.
- Kategori pengeluaran.
- Upload bukti pengeluaran.

### 7.11 Karyawan/User

Fitur:

- Tambah user.
- Edit user.
- Reset password.
- Role dan permission.
- Status aktif/nonaktif.

Requirement:

- User tidak boleh hard delete bila sudah pernah membuat transaksi.
- Username harus unik.
- Password wajib hash modern.

### 7.12 Pengaturan Promo

Admin dapat mengatur:

- Promo aktif/nonaktif.
- Tanggal berlaku.
- Minimal qty.
- Gratis qty.
- Unit.
- Layanan/kategori yang eligible.
- Prioritas promo.
- Apakah promo bisa digabung.

## 8. Promo Engine Baru

### 8.1 Prinsip Promo

Promo engine harus modular dan terpisah dari controller.

Komponen:

- `PromotionRule`
- `PromotionEligibility`
- `PromotionEvaluator`
- `PromotionConflictResolver`
- `AppliedPromotion`
- `BillingSnapshot`

### 8.2 Prioritas Benefit

Urutan prioritas awal:

1. Reward member.
2. Promo opening.
3. Promo daily laundry kiloan.
4. Promo sepatu.

Requirement:

- Satu transaksi hanya boleh memakai satu benefit utama pada fase pertama.
- Jika di masa depan promo boleh digabung, aturan kombinasi harus eksplisit.
- Promo tidak boleh dihitung dari config terbaru untuk transaksi lama.

### 8.3 Reward Member

Aturan awal:

- Batas poin: 8.
- Reward: gratis 3 kg.
- Berlaku untuk layanan cuci komplit reguler/satu hari sesuai aturan bisnis.
- Reward diprioritaskan di atas promo.

Requirement:

- Jika reward dipakai, promo lain tidak dipakai.
- Poin reset/dikurangi saat pembayaran berhasil.
- Poin bertambah hanya jika transaksi selesai, lunas, eligible, dan belum pernah diberi poin.

### 8.4 Promo Opening

Aturan awal:

- Promo pembukaan cabang.
- Gratis qty tertentu.
- Diatur admin.
- Tidak boleh aktif bersamaan dengan promo daily kecuali ada policy khusus.

### 8.5 Promo Daily

Aturan awal:

- Minimal 7 kg.
- Gratis 1 kg.
- Berlaku kelipatan.
- Berlaku untuk laundry kiloan/cuci komplit.
- Tidak berlaku untuk sepatu.

### 8.6 Promo Sepatu

Aturan awal:

- Minimal 5 pasang.
- Gratis 1 pasang.
- Berlaku kelipatan.
- Berlaku untuk kategori satuan khusus, unit pasang, paket sepatu.
- Potongan dihitung dari item eligible termurah.

### 8.7 Snapshot Promo

Saat transaksi dibuat atau dibayar, sistem harus menyimpan:

- Subtotal normal.
- Diskon total.
- Total akhir.
- Benefit tipe.
- Benefit keterangan.
- Rule ID promo.
- Rule label.
- Minimal qty.
- Gratis qty.
- Unit.
- Applied promotion detail.

Tujuan:

- Laporan lama tetap stabil.
- Nota lama tidak berubah.
- Promo baru tidak mengubah transaksi lama.
- Audit promo lebih jelas.

### 8.8 Test Promo Wajib

Minimal test case:

- Transaksi di bawah 7 kg tidak kena promo daily.
- Transaksi 7 kg kena promo daily.
- Transaksi 14 kg kena kelipatan promo daily.
- Transaksi sepatu 5 pasang kena promo sepatu.
- Transaksi sepatu 10 pasang kena kelipatan promo sepatu.
- Reward member mengalahkan promo daily.
- Reward member mengalahkan promo sepatu.
- Promo opening dan promo daily tidak boleh aktif bersamaan.
- Transaksi lama tidak berubah setelah config promo diubah.
- Transaksi batal tidak masuk laporan.

## 9. PWA Dan Mode Aplikasi

### 9.1 PWA Laravel

Laravel harus mendukung PWA dengan:

- `manifest.webmanifest`.
- Service worker.
- Icon berbagai ukuran.
- Theme color.
- Display mode `standalone`.
- Cache asset statis.
- Tidak cache halaman transaksi dinamis secara agresif.

Tujuan:

- Aplikasi bisa di-install ke home screen.
- Saat dibuka dari icon, URL bar browser tersembunyi.
- Pengalaman terasa seperti aplikasi.

### 9.2 Strategi Cache

Cache yang boleh:

- CSS.
- JS.
- Font.
- Icon.
- Logo.
- Asset statis.

Cache yang tidak boleh agresif:

- Halaman transaksi.
- Form pembayaran.
- Dashboard realtime.
- Laporan.
- Endpoint POST/PUT/PATCH/DELETE.

### 9.3 Alternatif Lebih Lanjut

Jika PWA tidak cukup, opsi lanjutan:

- TWA untuk Android.
- Capacitor untuk Android/iOS wrapper.

Gunakan Capacitor bila butuh:

- Printer bluetooth.
- Kamera/scanner barcode lebih dalam.
- Push notification native.
- File/device storage.
- Distribusi Play Store/App Store.

Rekomendasi fase pertama:

- Gunakan PWA Laravel dulu.
- Siapkan struktur agar bisa dibungkus Capacitor nanti jika dibutuhkan.

## 10. Database Awal

Tabel utama yang disarankan:

- `users`
- `roles`
- `permissions`
- `customers`
- `service_categories`
- `service_types`
- `units`
- `laundry_packages`
- `payment_methods`
- `transactions`
- `transaction_items`
- `promotion_rules`
- `applied_promotions`
- `billing_snapshots`
- `member_point_ledger`
- `expenses`
- `audit_logs`
- `app_settings`
- `branches` jika multi-cabang diaktifkan.

Prinsip:

- Gunakan migration Laravel.
- Gunakan seeder Laravel.
- Hindari patch SQL manual tanpa migration.
- Simpan snapshot harga dan promo di transaksi.
- Gunakan soft delete untuk master data.

## 11. Security Requirement

Wajib:

- CSRF aktif.
- Semua aksi mutasi data menggunakan POST/PUT/PATCH/DELETE.
- Tidak ada delete via GET.
- Validasi request memakai Form Request.
- Authorization memakai policy/permission.
- Password hash modern.
- Rate limit login.
- Session secure.
- Escape output di Blade.
- Audit log untuk aksi penting.
- Backup database sebelum migrasi.

Opsional fase lanjut:

- Two-factor authentication untuk admin/owner.
- IP/device log.
- Export activity log.

## 12. Audit Log

Audit log wajib untuk:

- Login admin penting.
- Tambah/edit/hapus pelanggan.
- Tambah/edit/nonaktif paket.
- Buat transaksi.
- Edit item transaksi.
- Batal item transaksi.
- Batal transaksi.
- Catat pembayaran.
- Koreksi pembayaran.
- Tandai selesai.
- Tandai diambil.
- Ubah promo.
- Ubah user/role.
- Input/edit/hapus pengeluaran.

Data audit:

- User ID.
- Role.
- Action.
- Entity type.
- Entity ID.
- Old values.
- New values.
- IP address.
- User agent.
- Timestamp.

## 13. Migration Dari Sistem Lama

Tahapan:

1. Inventaris struktur database lama.
2. Buat ERD final.
3. Buat migration Laravel.
4. Buat data mapping dari tabel lama ke tabel baru.
5. Migrasikan users.
6. Migrasikan pelanggan.
7. Migrasikan master paket/kategori/tipe/satuan.
8. Migrasikan metode bayar.
9. Migrasikan transaksi dan detail.
10. Migrasikan reward/poin.
11. Migrasikan promo snapshot.
12. Migrasikan pengeluaran.
13. Validasi laporan lama vs laporan baru.

Validasi wajib:

- Jumlah transaksi sama.
- Total omset sama.
- Total kas masuk sama.
- Total piutang sama.
- Total transaksi batal sama.
- Total reward/promo sama atau selisihnya diketahui dan dijelaskan.

## 14. Acceptance Criteria Fase Pertama

Fase pertama dianggap selesai jika:

- User dapat login/logout.
- Admin dapat mengelola user, pelanggan, paket, metode bayar, promo.
- Kasir dapat membuat transaksi.
- Promo engine menghitung reward/promo tanpa bentrok.
- Pembayaran dapat dicatat.
- Nota dapat dicetak.
- Link WhatsApp nota dapat dibuat.
- Status laundry dapat diubah.
- Transaksi dapat dibatalkan dengan alasan.
- Dashboard menampilkan ringkasan utama.
- Laporan omset, kas masuk, piutang, pengambilan tersedia.
- Export laporan tersedia minimal Excel atau print.
- UI rapi dan responsive di HP, tablet, laptop.
- PWA dapat di-install dan berjalan mode standalone.
- Test promo dan transaksi utama tersedia.
- Tidak ada aksi delete via GET.
- CSRF aktif.

## 15. Urutan Implementasi Disarankan

1. Setup project Laravel.
2. Setup auth, role, permission.
3. Buat migration dan seeder master.
4. Buat layout UI responsive.
5. Buat modul pelanggan.
6. Buat modul paket laundry.
7. Buat promo engine dan test.
8. Buat transaksi dan item transaksi.
9. Buat billing snapshot.
10. Buat pembayaran.
11. Buat nota print dan WhatsApp link.
12. Buat status proses dan pengambilan.
13. Buat laporan.
14. Buat dashboard.
15. Buat keuangan/pengeluaran.
16. Buat audit log.
17. Setup PWA.
18. Buat script migrasi data lama.
19. Validasi data lama vs baru.
20. Hardening security dan responsive QA.

## 16. Catatan Keputusan Produk

- Sistem Laravel tidak boleh sekadar copy-paste struktur CodeIgniter lama.
- Logika promo harus menjadi service/domain layer tersendiri.
- Semua angka tagihan penting harus disimpan sebagai snapshot.
- UI harus dirancang ulang dengan prinsip mobile-first.
- PWA tetap digunakan untuk pengalaman seperti aplikasi.
- Jika nanti butuh printer bluetooth/scanner/push notification native, pertimbangkan Capacitor.

