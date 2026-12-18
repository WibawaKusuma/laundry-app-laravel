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

1. **Target Sentuh Kontekstual (Touch Target Hierarchy)**:
   - **Layar Kasir POS & Aksi Utama Tablet/Mobile**: Tombol utama, kartu layanan, numpad, dan input transaksi wajib memiliki area sentuh minimal **48×48 px** (`min-h-[48px]` / `AppButton` ukuran `md`/`lg`).
   - **Kontrol Sekunder & Footer Modal**: Tombol filter, CTA halaman, dan tombol modal sekunder minimal **44 px** (`h-11` / `.btn-touch`).
   - **Aksi Padat Baris Tabel**: Tombol ikon aksi pada tabel (`w-9 h-9` / `h-8 sm:h-9`) wajib diberi jarak minimal `gap-1.5` atau `gap-2` agar bebas *misclick* di tablet.
2. **Tata Letak & Safe Area**:
   - Tablet (Landscape): Layar terbagi 2 porsi (Katalog Layanan & Live Cart + Numpad Timbangan).
   - Mobile (< 768px): Katalog 1-kolom dengan tombol Floating Cart yang membuka Bottom-Sheet Drawer.
   - **Safe Area Bawah (iOS/Android)**: Floating cart, bottom-sheet drawer, dan sticky footer modal di mode mobile/tablet wajib menambahkan padding bawah aman (`pb-[max(0.75rem,env(safe-area-inset-bottom))]`) agar tidak tertutup *home indicator* perangkat.
3. **Pencegahan Reload**: Seluruh interaksi keranjang dan filter harus reaktif (Inertia + Vue). Jangan pernah memicu full-page browser reload.
4. **Keserasian Tipografi & Bobot Font (Clean Modern SaaS)**:
   - **Karakteristik Font Poppins**: Font Poppins memiliki bobot `font-bold` (700), `font-extrabold` (800), dan `font-black` (900) yang sangat tebal/pekat. **DILARANG KERAS** menggunakan `font-black` atau `font-extrabold` di modul operasional Tenant agar tampilan tidak terlihat kaku/bantet.
   - **Hierarki Ukuran & Bobot Standar (Modul Tenant)**:
     - *Judul Halaman (`h1`)*: `text-lg sm:text-xl font-semibold text-slate-800 tracking-tight`.
     - *Angka KPI Utama*: `text-lg sm:text-xl font-semibold tabular-nums` (harus lebih menonjol dari labelnya).
     - *Label KPI & Header Tabel*: `text-[10px]` / `text-[11px] font-semibold uppercase tracking-wider text-slate-400` (`text-slate-500` untuk header tabel).
     - *Judul Card / Modal (`h3`)*: `text-sm sm:text-base font-semibold text-slate-800`.
     - *Label Form (`<label>`), Tab, Filter Pill & Input Text*: `font-medium` (500), placeholder & metadata sekunder (`ID`, alamat, catatan, timestamp) memakai `font-normal` (400).
     - *Tombol CTA Halaman (`+ Tambah ...`)*: `h-11 px-4 sm:px-5 text-xs sm:text-sm font-semibold rounded-xl`.
   - **Keseimbangan Judul & Harga**: Judul layanan/kartu menggunakan `font-semibold text-slate-800` (600), dan nominal harga menggunakan `font-semibold text-slate-900` (600) agar keduanya seimbang dan tidak jomplang (menghindari judul terlalu hitam pekat sementara harga pudar).
   - **Harmoni Baris Tombol & Filter**: Baris tombol filter (kategori, durasi, dll.) yang berada pada level hierarki yang sama WAJIB menggunakan bobot font yang seragam (gunakan `font-medium text-xs` / 500).
   - **Badge & Label Status**: Badge kategori dan durasi menggunakan `font-medium text-[10px]` atau `font-normal text-[11px]` agar tidak beradu tebal dengan judul kartu.
   - **Tombol Aksi Utama (CTA)**: Tombol aksi utama (seperti *Proses Pembayaran*, *Tambah ke Keranjang*) menggunakan `font-bold text-sm sm:text-base` (700), bukan `font-black`, agar tampilan terlihat modern, proporsional, dan nyaman di mata kasir.
5. **Standar Kontrol Status Biner & Tombol Aksi (Tabel & Katalog Data)**:
   - **Pemisahan Kolom Status dan Aksi**: Kolom `STATUS` dan kolom `AKSI` WAJIB dipisahkan. DILARANG menggabungkan tombol toggle status (seperti tombol power `⏻`) ke dalam deretan tombol aksi (edit/hapus) karena memicu ambiguitas status (*state ambiguity*) dan risiko fatal salah pencet (*misclick*) pada layar sentuh tablet kasir.
   - **Standar Kontrol Status (Toggle Switch)**: Gunakan komponen **Toggle Switch** (saklar modern iOS/Material style) di kolom `STATUS`. Status aktif ditandai saklar berwarna brand (`bg-indigo-600`), sedangkan status nonaktif berwarna abu-abu netral (`bg-slate-200`). Lengkapi dengan label teks pendamping halus (`Aktif` / `Nonaktif`) agar status biner terbaca jelas dalam 1 detik (*visual state clarity*).
   - **Standar Tombol Aksi Row Data (Tabel)**: Tombol aksi wajib menggunakan kontainer berbingkai rounded dengan jarak antar-tombol (`gap-1.5` / `gap-2`). DILARANG menumpuk ikon kecil telanjang tanpa kontainer/padding:
     - *Aksi Edit / Detail / Non-destruktif*: `w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200`.
     - *Aksi Destruktif (Hapus / Batalkan / Void)*: `w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-500 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200` agar kasir langsung membedakan aksi berisiko.
6. **Standar Lebar Kontainer Halaman (Container Width & Full-Width Stretching)**:
   - Pembungkus konten halaman di dalam layout utama (`TenantLayout.vue`) WAJIB menyertakan `w-full`, yaitu `w-full max-w-7xl mx-auto`.
   - **Alasan Teknis**: Layout `<main>` di `TenantLayout.vue` menggunakan `flex flex-col`. Di dalam CSS Flexbox, elemen anak dengan `mx-auto` (horizontal auto margin) tanpa `w-full` akan kehilangan kemampuan `stretch` default dan menyusut (*width collapse*) mengikuti lebar minimum konten terlebar di dalamnya (*intrinsic content width*). Hal ini menyebabkan halaman dengan tabel sedikit kolom (seperti Paket Layanan) menciut sempit dan tidak serasi dengan halaman yang memiliki banyak kolom (seperti Data Pelanggan). Dengan menambahkan `w-full`, seluruh halaman terbentang penuh 100% secara seragam pada mode tablet dan desktop.
7. **Standar Stabilitas Modal & Anti-Pergeseran Tata Letak (Zero Layout Shift & Dynamic Height Anchoring)**:
   - **Prinsip Kelas Dunia (World-Class / Big-Tech Standard: Stripe, Apple HIG, Google Material)**: Dalam antarmuka kasir (POS) dan modal transaksi finansial, pergantian tab atau opsi (seperti dari *Tunai* ke *QRIS/Transfer*) DILARANG menyebabkan modal melompat, menyusut, atau membesar secara mendadak (*Cumulative Layout Shift / Visual Blink*). Perubahan tinggi modal yang mendadak membuat mata lelah, menurunkan rasa aman saat bertransaksi finansial, dan memicu salah klik (*misclick*) pada tombol konfirmasi di bawahnya.
   - **Height Anchoring (Penguncian Tinggi Dinamis)**: Kontainer konten dinamis (tab switch / toggle method) WAJIB memiliki dimensi tinggi terkalibrasi (`min-h-[...]` atau `h-[...]` yang identik antar-state). Tombol aksi di bagian footer modal (*Batal*, *Proses Pelunasan*) WAJIB tetap diam di posisinya (*anchored/pinned*), tidak boleh bergeser bahkan 1 pixel pun saat kasir berganti-ganti metode pembayaran.
   - **Pemberian Bobot Visual Berimbang (Balanced Split Columns)**: Pada modal split (2 kolom), kolom kiri (ringkasan tagihan & rincian finansial) dan kolom kanan (tender & metode pembayaran) harus seimbang secara visual. Jangan biarkan satu sisi kosong melompong sementara sisi lain penuh, agar modal terlihat kokoh, proporsional, dan berkelas enterprise.
   - **Pencegahan Re-render Glitch pada Modal**: Watcher state modal yang menggunakan `v-if` wajib menyertakan `{ immediate: true }` atau inisialisasi state awal yang sinkron agar tidak ada jeda perhitungan angka atau nilai default yang tertinggal saat modal baru saja terbuka.
8. **Standar Angka Finansial Tabular & Formatter Terpusat (Stripe Standard: Anti-Jitter)**:
   - Seluruh nominal rupiah, sisa tagihan, timbangan kg, pcs, dan nomor nota WAJIB menyertakan kelas CSS `tabular-nums` atau `font-mono`.
   - **Tujuan**: Mencegah angka bergoyang (*number jitter*) saat keranjang kasir bertambah atau saat mengetik nominal tender pelunasan.
   - **Input Desimal & Numerik Perangkat Sentuh**: Input timbangan berat (`kg`) dan nominal pecahan wajib menyertakan `inputmode="decimal"` (dan `inputmode="numeric"` untuk jumlah `pcs` atau nomor telepon) agar keyboard numerik perangkat tablet/mobile muncul otomatis tanpa mengubah tampilan input.
   - **Format Nomor Telepon Kasir**: Nomor telepon/WhatsApp wajib diformat menggunakan `formatPhone()` dari `@/utils/formatters.js` (contoh: `0857-9244-3445`) agar mudah dicocokkan kasir dalam 1 detik.
9. **Larangan Mutlak Dialog Browser Native (Zero alert & confirm)**:
   - DILARANG KERAS menggunakan `window.alert()` atau `window.confirm()` bawaan browser. Native dialog membekukan thread JavaScript, merusak estetika SaaS, dan berisiko diblokir oleh browser tablet kasir.
   - Seluruh notifikasi sukses, peringatan, atau error WAJIB menggunakan composable `useToast()` (`toast.success()`, `toast.error()`, `toast.warning()`).
   - Aksi destruktif (hapus/batalkan/serahkan) WAJIB menggunakan komponen `AppAlertDialog` dari `@/Components/UI`.
10. **Standar Ikonografi & Strategi Penempatan Ikon (Big-Tech Iconography Pattern & Anti-Visual Noise)**:
   - **Hierarki 4-Skala Ukuran Mutlak**:
     - *Micro (14–16px / `w-3.5 h-3.5` - `w-4 h-4`)*: Khusus metadata chip, label status, inline indicator (parfum, rak, timbangan).
     - *Base (20px / `w-5 h-5`)*: Tombol aksi utama, menu navigasi sidebar, prefix input.
     - *Header (24px / `w-6 h-6`)*: Header modal, KPI cards ringkasan.
     - *Hero (40–48px / `w-10 h-10` - `w-12 h-12`)*: Empty state tengah layar, QRIS icon box.
   - **Harmonisasi Ketebalan Garis (Stroke-Width)**:
     - Gunakan stroke konsisten `1.75px` atau `2px` (standar Lucide). Dilarang mencampur outline tipis lidi dengan solid blok tebal di layar yang sama.
   - **Strategi Penempatan Ikon (Kapan Harus & Kapan DILARANG Menggunakan Ikon)**:
     - **WAJIB Menggunakan Ikon**:
       1. *Navigasi & Menu*: Mempercepat pemindaian visual instan (`ShoppingBag`, `Layers`, `Users`).
       2. *Metadata Chip*: Membedakan atribut barang laundry secara instan (`Flower2` untuk Parfum, `MapPin` untuk Rak, `Shirt` untuk Pcs pakaian, `Phone` untuk kontak).
       3. *Aksi Kritis & Tombol Cepat*: (`MessageCircle` untuk WA, `Printer` untuk Cetak, `CreditCard` untuk Bayar).
       4. *State Kosong (Empty State)*: Ikon representatif di tengah area kosong (`UserX`, `PackageOpen`).
     - **DILARANG Menggunakan Ikon (Anti-Clutter / Anti-Visual Noise)**:
       1. *Nama Pelanggan & Judul Tabel*: DILARANG menaruh ikon orang (`User`) di depan setiap baris nama di tabel/kartu jika nama pelanggan sudah memiliki hierarki font yang jelas. Menumpuk ikon nama menimbulkan polusi visual (*icon soup*).
       2. *Nominal Finansial & Harga*: DILARANG menaruh ikon koin/dompet di samping nominal rupiah (`Rp 45.000` sudah sangat jelas teksnya). Nominal finansial harus bersih dengan tipografi tabular.
       3. *Tombol Panjang*: Dilarang memasang ikon dekoratif yang tidak menambah makna jika teks tombol sudah sangat padat.
   - **Larangan Mutlak Emoji Sistem Operasi**:
     - DILARANG KERAS menggunakan emoji bawaan OS (seperti 🌸, 📍, 👕) untuk indikator data. Gunakan selalu komponen SVG vektor `@lucide/vue` yang tajam, terstandar, dan konsisten di semua sistem operasi (iOS, Android, Windows, Mac).
11. **Standar Komponen UI Library (`@/Components/UI`) — Date Picker, Range Picker, Month Picker, Alert Dialog & DataTable**:
   - Seluruh komponen input tanggal, rentang tanggal, bulan, alert dialog, popover, tombol standar, badge, dan tabel data WAJIB menggunakan library internal di `resources/js/Components/UI/` (berbasis `reka-ui` / `shadcn-vue` + Tailwind CSS):
     - **Alert / Konfirmasi Aksi (Hapus, Batalkan, Serahkan, Suspend)**: WAJIB gunakan `AppAlertDialog` (`import { AppAlertDialog } from '@/Components/UI'`). DILARANG membuat modal konfirmasi manual (`div fixed inset-0`) per halaman atau memakai `window.confirm()`.
     - **Tanggal Tunggal (`YYYY-MM-DD`)**: WAJIB gunakan `AppDatePicker` (`import { AppDatePicker } from '@/Components/UI'`).
     - **Rentang Tanggal (`startDate` – `endDate`)**: WAJIB gunakan `AppDateRangePicker` (`import { AppDateRangePicker } from '@/Components/UI'`), bukan dua `AppDatePicker` terpisah atau popover custom dengan listener `click-outside` manual.
     - **Pemilih Bulan (`YYYY-MM`)**: WAJIB gunakan `AppMonthPicker` (`import { AppMonthPicker } from '@/Components/UI'`).
     - **Popover / Dropdown Mengambang**: WAJIB gunakan `AppPopover` (`reka-ui`) agar posisi & *click-outside* ditangani otomatis tanpa konflik portal.
     - **Dropdown / Select (`<select>`)**: WAJIB gunakan `AppSelect` (`import { AppSelect } from '@/Components/UI'`) agar dropdown seragam di Windows, Mac, Android, dan iOS. DILARANG memakai `<select>` native pada halaman operasional Tenant.
     - **Toggle Switch Biner**: WAJIB gunakan `AppSwitch` (`import { AppSwitch } from '@/Components/UI'`).
     - **Badge Status / Kategori / Peran**: WAJIB gunakan `AppBadge` (`import { AppBadge } from '@/Components/UI'`) agar bentuk, ukuran, border, dan warna semantik konsisten di seluruh modul.
     - **Tabel Data Baru / Refactor**: Gunakan `AppDataTable` dan `AppButton` dari `@/Components/UI`.
   - **Larangan Mutlak Input Tanggal & Select Native Browser**: DILARANG KERAS memakai `<input type="date">`, `<input type="month">`, `<input type="datetime-local">`, `<input type="week">`, atau `<select>` native di modul Tenant maupun Central agar tampilan konsisten di Windows, Mac, Android, dan iOS.
12. **Loading State, Skeleton & Anti Double-Submit**:
    - **Anti Double-Submit Transaksi**: Setiap tombol submit pembayaran, pelunasan, pembuatan order, atau aksi destruktif wajib mengikat state loading (`isSubmitting` / `form.processing` pada `AppButton :loading="..."`) dan menonaktifkan tombol hingga respons selesai, disertai *idempotency key* untuk endpoint pembayaran/transaksi.
    - **Loading & Skeleton State**: Pengambilan data asinkron atau filter Inertia yang memakan waktu wajib menampilkan indikator loading atau *skeleton placeholder* berdimensi tetap agar tata letak tidak berkedip (*no layout shift*).
13. **Panduan Semantic Color Tokens & Kesiapan Dark Mode**:
    - Komponen UI baru atau refactor pada `resources/css/app.css` dan `resources/js/Components/UI/` diarahkan menuju *semantic color tokens* berbasis CSS variables (`--surface`, `--surface-muted`, `--text-primary`, `--text-muted`, `--border-subtle`, `--accent`, `--success`, `--warning`, `--destructive`) sebagai pengganti bertahap warna *hardcoded* `slate-*` / `indigo-*` light mode.
    - Selama masa transisi light mode, variasi warna semantik (sukses, peringatan, destruktif, brand) wajib tetap melewati komponen standar (`AppBadge`, `AppButton`, `AppAlertDialog`) agar perubahan token global dapat diterapkan terpusat.
14. **Keyboard Shortcut Opsional (Desktop Kasir)**:
    - Untuk mempercepat kasir desktop tanpa mengganggu input form atau numpad: `/` atau `Ctrl+K` dapat memfokuskan kolom pencarian layanan, `Esc` menutup modal/drawer aktif yang tidak sedang memproses submit, dan `Enter` hanya memicu konfirmasi di dalam modal jika fokus bukan pada `<textarea>` atau tombol batal.

---

## 7. Checklist Kualitas Sebelum Menyelesaikan Task (Quality Gate)

Setiap AI Agent sebelum menganggap sebuah task selesai, wajib memvalidasi hal berikut:

- [ ] **Migrasi Berjalan Mulus**: `php artisan tenants:migrate` sukses tanpa error pada PostgreSQL.
- [ ] **Tidak Ada Raw SQL**: Tidak ada query khusus MySQL; kompatibel murni PostgreSQL.
- [ ] **Thin Controller Dipatuhi**: Tidak ada controller method yang membengkak melebihi 25 baris.
- [ ] **Feature Toggle Diuji**: Fitur opsional (poin, pengeluaran) dapat dimatikan dengan aman tanpa memicu crash.
- [ ] **Branch Scoping Teruji**: Kasir cabang A tidak bisa melihat transaksi cabang B.
- [ ] **Billing Snapshot Teruji**: Angka tagihan terkunci dengan benar pada nota baru.
- [ ] **Responsif, Touch Target & Safe Area**: Kontrol kasir POS minimal 48×48 px, kontrol sekunder minimal 44 px, dan drawer/footer mobile aman dari *home indicator* (`safe-area-inset-bottom`).
- [ ] **Tipografi Seimbang & Bersih**: Tidak ada font yang terlalu jomplang, font-black dihindari untuk teks biasa, hierarki judul dan harga seimbang.
- [ ] **Standar Status & Aksi Teruji**: Kolom status menggunakan `AppSwitch` terpisah dari kolom aksi; hover aksi destruktif (`rose-*`) dibedakan dari aksi edit/detail (`indigo-*`).
- [ ] **Lebar Kontainer Seragam**: Seluruh halaman menggunakan `w-full max-w-7xl mx-auto` agar tidak terjadi penyusutan lebar (*width collapse*).
- [ ] **Stabilitas Modal Teruji (Zero Layout Shift)**: Pergantian opsi/tab di modal (seperti Tunai vs QRIS) tidak menyebabkan pergeseran tinggi modal (*zero layout jump/blink*), posisi tombol footer tetap terkunci (*anchored*).
- [ ] **Loading & Anti Double-Submit**: Tombol submit transaksi memakai `:loading` / disable guard dan aman dari klik ganda saat proses bayar.
- [ ] **Bebas Native Dialog**: Seluruh notifikasi menggunakan `useToast()`, tidak ada sisa `alert()`, `confirm()`, atau dialog konfirmasi manual.
- [ ] **Angka Finansial Tabular & Input Desimal**: Nominal uang dan timbangan memakai `tabular-nums`, dan input berat/desimal memakai `inputmode="decimal"`.
- [ ] **Standar Ikonografi & Bebas Emoji OS**: Semua indikator menggunakan SVG vektor Lucide terstandar, tidak ada emoji mentah OS.
- [ ] **Standar UI Library & Token Semantik**: Tidak ada `<input type="date">`, `<input type="month">`, `<select>` native, atau tabel/modal konfirmasi manual; seluruh UI memakai `@/Components/UI` (`AppDatePicker`, `AppDateRangePicker`, `AppMonthPicker`, `AppSelect`, `AppSwitch`, `AppAlertDialog`, `AppBadge`, `AppButton`, `AppDataTable`) dan siap memakai *semantic color tokens*.
