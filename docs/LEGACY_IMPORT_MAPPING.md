# Legacy Import Mapping

Dokumen ini menjadi pegangan command `legacy:import-laundry-data`. Import tidak meniru schema lama secara mentah; data lama dibaca sebagai sumber historis, lalu dipindahkan ke struktur Laravel yang lebih rapi.

## Cara Aman Import

1. Buat database sementara di XAMPP, contoh `laundry_legacy_import`.
2. Import file SQL lama ke database sementara itu lewat phpMyAdmin.
3. Pastikan database Laravel baru sudah `migrate --seed`.
4. Jalankan:

```bash
php artisan legacy:import-laundry-data --legacy-database=laundry_legacy_import
```

Command juga bisa membaca connection khusus:

```bash
php artisan legacy:import-laundry-data --legacy-connection=legacy
```

Import dibuat idempotent melalui kolom `legacy_id`, sehingga bisa dijalankan ulang untuk koreksi mapping tanpa menggandakan data utama.

## Mapping Tabel

| Lama | Baru | Catatan |
| --- | --- | --- |
| `config` | `app_settings`, `promotion_rules` | Company setting disimpan apa adanya. Setting promo dipakai untuk sinkronisasi aturan promo aktif/minimum/gratis. |
| `m_kategori` | `service_categories` | `id_kategori` menjadi `legacy_id`; slug dibuat dari nama. |
| `m_tipe` | `service_types` | `id_tipe` menjadi `legacy_id`; slug dibuat dari nama. |
| `m_satuan` | `units` | `id_satuan` menjadi `legacy_id`; `nama_satuan` menjadi `name` dan `code`. |
| `m_paket_laundry` | `laundry_packages` | Relasi kategori/tipe/satuan dipulihkan lewat `legacy_id`; durasi jam menjadi menit. |
| `m_metode_bayar` | `payment_methods` | `id` menjadi `legacy_id`; `nama` menjadi `name`; slug menjadi `code`. |
| `m_pelanggan` | `customers` | Nama dan nomor HP dinormalisasi. Nomor placeholder tetap disimpan di `phone`, tetapi `normalized_phone` dibuat `null`. |
| `m_users` | `users` | User baru dibuat dari legacy. Password user yang sudah ada tidak ditimpa kecuali memakai `--overwrite-user-passwords`. |
| `pengeluaran` | `expenses` | Kategori dipilih heuristik dari keterangan; default `Lainnya`. |
| `transaksi` | `transactions`, `billing_snapshots`, `applied_promotions` | Invoice, status, tanggal, pembayaran, pembatalan, dan snapshot tagihan dipertahankan. |
| `transaksi_detail` | `transaction_items` | Nama paket, kategori, tipe, satuan, harga, qty, subtotal, metadata, dan catatan pelanggan dipertahankan. |
| `m_pelanggan.poin_member` | `customers.points_balance`, `member_point_ledger` | Saldo poin lama dibuat sebagai entry penyesuaian `legacy_balance_adjustment`. |

## Kebijakan Data Lama

- `kode_invoice` dipertahankan persis.
- `subtotal_normal`, `diskon_total`, dan `total_akhir` dipertahankan dari snapshot lama, bukan dihitung ulang dari item.
- `transaksi_detail.qty` dikonversi ke decimal string 3 angka di belakang koma.
- Detail qty nol tetap diimport karena itu data historis yang mempengaruhi jejak nota lama.
- `Diambil` tanpa `tgl_selesai` diisi `completed_at` dari `tgl_diambil`, lalu `tgl_bayar`, lalu `tgl_masuk`. Ini hanya kebijakan migrasi historis.
- Promo lama `promo_daily` dipetakan ke enum baru `daily_laundry`, sedangkan `reward_member` tetap `reward_member`.
- Data promo lama yang tidak menghasilkan diskon tetap disimpan di `billing_snapshots.rule_snapshot`, tetapi tidak dianggap sebagai `applied_promotions`.

## Validasi Baseline

Setelah import dump 2026-07-12, angka yang harus dicek:

| Metric | Baseline |
| --- | ---: |
| Total transaksi non-batal | 9,522,305 |
| Total paid | 9,020,365 |
| Total unpaid | 501,940 |
| Total pengeluaran | 4,159,000 |
| Total diskon | 229,290 |
| Reward discount | 49,290 |
| Promo discount | 174,000 |

Jika ada selisih, prioritas koreksi adalah snapshot historis, bukan promo engine baru.
