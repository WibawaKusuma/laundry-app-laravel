# Database Review - ISLaundry Darmasaba

Source dump:

- `C:\Users\ngura\Downloads\islx3544_islaundry_darmasaba (2).sql`
- Generated: 2026-07-12 18:56
- Server: MariaDB 10.11.18 on cPanel
- Purpose: reference for Laravel rebuild and migration planning

This review intentionally avoids storing customer names, phone numbers, addresses, or password hashes.

## 1. Current Tables

| Table | Rows | Purpose |
| --- | ---: | --- |
| `config` | 16 | Company profile and promo settings |
| `m_kategori` | 4 | Service categories |
| `m_metode_bayar` | 3 | Payment methods |
| `m_paket_laundry` | 87 | Laundry packages/services |
| `m_pelanggan` | 101 | Customers |
| `m_satuan` | 6 | Units |
| `m_tipe` | 3 | Service types |
| `m_users` | 2 | Application users |
| `pengeluaran` | 13 | Expenses |
| `transaksi` | 283 | Transaction headers |
| `transaksi_detail` | 382 | Transaction line items |

Transaction date range:

- First transaction: 2026-04-20 08:35:44
- Latest transaction in dump: 2026-07-12 10:17:02

## 2. Current Transaction State

### Laundry Status

| Status | Count |
| --- | ---: |
| `Diambil` | 243 |
| `Baru` | 36 |
| `Selesai` | 4 |

No `Proses` or `Dibatalkan` rows exist in this dump.

### Payment Status

| Status | Count |
| --- | ---: |
| `Sudah Dibayar` | 264 |
| `Belum Dibayar` | 19 |

### Benefit Type

| Benefit | Count |
| --- | ---: |
| none | 256 |
| `promo_daily` | 24 |
| `reward_member` | 3 |

### Promo Rule Snapshot

| Rule | Count |
| --- | ---: |
| none | 237 |
| `promo_daily` | 46 |

There are no `promo_sepatu` applied/snapshotted transactions in the dump, even though `promo_sepatu_aktif = 1`.

## 3. Integrity Findings

Good findings:

- No orphan references found for transactions, customers, users, payment methods, packages, categories, types, or units.
- All transactions have at least one active detail row.
- All transactions have `snapshot_tagihan_at`.
- `total_akhir = subtotal_normal - diskon_total` is consistent for all rows.
- Paid transactions all have `tgl_bayar`.
- Unpaid transactions do not have `tgl_bayar`.
- `Diambil` transactions are all paid.
- Invoice values are unique.
- Package prices and durations are all positive.
- Package duplicate check by category/type/unit/name found no duplicate group.

Issues to handle during Laravel migration:

1. `transaksi.batal_by` has no foreign key constraint.
2. `m_paket_laundry.id_satuan` has no foreign key constraint.
3. `m_users.username` has redundant indexes: `username` and `username_2`.
4. `transaksi.status` and `transaksi.dibayar` are free-text `varchar`, so invalid states are possible.
5. `transaksi_detail.qty` uses `double`; Laravel should use decimal to avoid floating point drift.
6. 38 transactions with status `Selesai` or `Diambil` have no `tgl_selesai`.
7. 3 non-cancelled paid transactions have active detail rows but subtotal 0 because detail qty is 0.
8. 4 detail rows have qty <= 0.
9. 16 customer rows have invalid or placeholder phone numbers.
10. 1 duplicate phone group exists across 2 customer rows.

## 4. Financial Baseline

These numbers are useful for validating Laravel migration output.

| Metric | Amount |
| --- | ---: |
| Total clean transaction value, non-cancelled | 9,522,305 |
| Total paid value | 9,020,365 |
| Total unpaid value | 501,940 |
| Total expenses | 4,159,000 |
| Total discount | 229,290 |
| Reward discount | 49,290 |
| Promo discount | 174,000 |

Note: `total_discount` and the sum of reward/promo columns are not exactly identical. Laravel migration should preserve existing snapshot values and optionally audit the difference.

## 5. Promo Findings

Current active promo config:

- `promo_opening_aktif = 0`
- `promo_daily_aktif = 1`
- `promo_daily_min_kg = 7`
- `promo_daily_gratis_qty = 1`
- `promo_sepatu_aktif = 1`
- `promo_sepatu_min_pasang = 5`
- `promo_sepatu_gratis_qty = 1`

Observed data:

- 217 transactions contain daily-promo-eligible items.
- 1 transaction contains sepatu-promo-eligible items.
- 1 transaction contains both daily-eligible and sepatu-eligible items.
- 46 transactions have `aturan_promo_tipe = promo_daily`.
- 24 transactions have `benefit_tipe = promo_daily`.
- 3 transactions have `benefit_tipe = reward_member`.
- 0 transactions have `promo_sepatu`.

Important implication:

- The old system can miss or suppress sepatu promo when a transaction contains both daily-eligible laundry and sepatu items, because daily promo is evaluated first.
- In Laravel, promo eligibility and conflict resolution must be explicit and tested.

Recommended Laravel approach:

- Keep one primary benefit in phase one.
- Use `PromotionRule`, `PromotionEvaluator`, `PromotionConflictResolver`, `AppliedPromotion`, and `BillingSnapshot`.
- Persist all applied rule parameters to the transaction snapshot.
- If daily and sepatu items are in the same order, Laravel must show a clear decision: split invoice, choose highest priority, or block mixed promo invoices based on business policy.

## 6. Recommended Laravel Schema Improvements

### Rename Tables

Suggested Laravel table names:

- `m_users` -> `users`
- `m_pelanggan` -> `customers`
- `m_kategori` -> `service_categories`
- `m_tipe` -> `service_types`
- `m_satuan` -> `units`
- `m_paket_laundry` -> `laundry_packages`
- `m_metode_bayar` -> `payment_methods`
- `pengeluaran` -> `expenses`
- `transaksi` -> `transactions`
- `transaksi_detail` -> `transaction_items`
- `config` -> `app_settings`

### Add New Tables

Recommended additions:

- `promotion_rules`
- `applied_promotions`
- `billing_snapshots`
- `member_point_ledger`
- `audit_logs`
- `branches` if multi-branch is required
- `expense_categories` if expense reporting needs grouping

### Column Type Improvements

Recommended changes:

- Use `decimal(10,3)` for quantities.
- Use integer cents/rupiah or `unsignedBigInteger` for money values.
- Use enums/constants at application layer for transaction status and payment status.
- Use `softDeletes()` for customers, packages, users, expenses, promo rules, and payment methods.
- Add `created_at` and `updated_at` to all main tables.
- Add `created_by`, `updated_by`, or audit log records for important changes.

### Foreign Key Improvements

Add constraints for:

- `laundry_packages.unit_id`
- `transactions.cancelled_by`
- `transaction_items.cancelled_by`
- `transactions.customer_id`
- `transactions.user_id`
- `transactions.payment_method_id`
- `expenses.user_id`

Use restrictive deletes or soft deletes for business data. Avoid deleting records referenced by transactions.

## 7. Data Cleaning Before/During Migration

Recommended migration rules:

1. Preserve all old transaction IDs in a legacy reference column.
2. Preserve all invoice codes exactly.
3. Preserve all billing snapshots exactly.
4. Set missing `tgl_selesai` for old `Diambil` rows using a migration policy, likely `tgl_diambil` when available.
5. Keep zero-qty historical rows but flag them as legacy anomalies.
6. Normalize phone numbers into a separate normalized phone column.
7. Keep invalid/placeholder phone values as nullable or marked invalid, not as unique real numbers.
8. Convert current `poin_member` to customer balance and initialize `member_point_ledger` from current state with a migration adjustment entry.
9. Preserve old promo fields in legacy columns or migration metadata until Laravel reports match the old system.
10. Validate migration totals against the financial baseline in this file.

## 8. Tests Required From This Database Review

Laravel must include tests for:

- Invoice uniqueness.
- Transaction status transitions.
- Payment idempotency.
- Daily promo threshold and multiples.
- Sepatu promo threshold and multiples.
- Reward member priority over promo.
- Mixed daily + sepatu invoice behavior.
- Snapshot stability after promo settings change.
- Report totals using snapshot values.
- Old data migration totals matching baseline.
- Customer phone normalization and duplicate handling.

## 9. Deployment Implications For Rumahweb cPanel

The current dump came from MariaDB on cPanel, so the Laravel target should remain compatible with:

- MariaDB.
- Shared hosting limits.
- No always-running queue worker.
- Database/file cache where appropriate.
- Scheduler via cPanel cron.
- Pre-built frontend assets uploaded to hosting.

Do not require Redis, Supervisor, Horizon, WebSockets, or long-running Node processes in phase one.

