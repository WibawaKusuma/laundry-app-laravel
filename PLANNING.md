# 📋 MASTER PROJECT ROADMAP & PROGRESS TRACKER (PLANNING.md)
**Project**: SaaS Multi-Tenant Smart Laundry POS (Modernized from Legacy CI3)  
**Location**: `C:\Project\laundry-app`  
**Last Updated**: 2026-10-17  
**Status**: Step 9 Complete, Ready for Step 10  

---

## 🎯 Project Overview & Vision
Transforming a legacy single-tenant CodeIgniter 3 laundry POS into a modern, multi-brand, multi-branch SaaS platform with **stancl/tenancy v3** database-per-brand architecture, PostgreSQL backend, Inertia.js + Vue 3 touch-first POS interface, and offline-ready Bluetooth thermal printing.

### 🏛️ Technology Stack
- **Framework**: Laravel 12 (PHP 8.2+)
- **Multi-Tenancy**: `stancl/tenancy` v3.10+ (Database-per-Tenant + Multi-Branch scoping)
- **Database**: PostgreSQL 16+ (`laundry_central` + `tenant_<brand_slug>`)
- **Frontend**: Vue 3 (Composition API, `<script setup>`) + Inertia.js v2/v3 + TailwindCSS v4 + Lucide Icons
- **State & Hardware**: Direct Web Bluetooth ESC/POS + Direct WhatsApp Web (No 3rd-party paid API)
- **Dev Servers**:
  - Laravel: `php artisan serve --port=8000`
  - Vite: `npm run dev` (Build output: `npm run build`)
  - Domain mapping: `*.localhost` natively maps to `127.0.0.1`

---

## 📌 Implementation Milestones & Roadmap

| Milestone | Description | Status | Progress |
| :--- | :--- | :---: | :---: |
| **Step 0** | Legacy Audit, Architecture Design & Specification Docs | ✅ DONE | 100% |
| **Step 1** | Central DB, Stancl/Tenancy Setup, Tenant Migrations & Seeders | ✅ DONE | 100% |
| **Step 2** | Frontend Scaffolding (Inertia.js + Vue 3 + TailwindCSS + Lucide) | ✅ DONE | 100% |
| **Step 3** | Core Business Logic Services (Porting CI3 Invariants) | ✅ DONE | 100% |
| **Step 4** | POS Actions & Anti-Bloat Thin Controllers | ✅ DONE | 100% |
| **Step 5** | Touch-First POS UI Backend Integration & Live Cart | ✅ DONE | 100% |
| **Step 6** | WhatsApp Billing & Web Bluetooth ESC/POS Printing | ✅ DONE | 100% |
| **Step 7** | Laundry Status Flow (Order Tracking & Workflow) | ✅ DONE | 100% |
| **Step 8** | Multi-Branch Scoping & Role-Based Access Control (RBAC) | ✅ DONE | 100% |
| **Step 9** | Expense Ledger, Cash Shifts & Financial Reports | ✅ DONE | 100% |
| **Step 10** | Central Superadmin (SaaS Tenant & Plan Management) | 🚀 NEXT UP | 0% |
| **Step 11** | Security Hardening, Automated Tests & Deployment Runbook | ⏳ PENDING | 0% |

---

## 🔍 Detailed Breakdown of Steps

### ✅ Step 0: Legacy Audit & Architecture Design (Completed)
- [x] Analyzed CI3 legacy source code (`Transaksi.php`, `Transaksi_model.php`, `Laundry_benefit_calculator.php`, `Laundry_service_rules.php`).
- [x] Formulated strict architectural standards in `AGENTS.md` (thin controllers <= 25 lines, Vue <= 250 lines, PostgreSQL-only).
- [x] Created `PRD.md` with complete 3-tier SaaS hierarchy (Superadmin -> Tenant Brand Owner -> Branch Cashier/Staff) and subscription tiers (Starter, Bisnis, Enterprise).
- [x] Documented database-per-tenant topology in `ARCHITECTURE_MULTI_DATABASE.md`.

### ✅ Step 1: Central DB & Multi-Tenant Setup (Completed)
- [x] Configured PostgreSQL 16 on `localhost:5432` with central database `laundry_central`.
- [x] Configured `stancl/tenancy` v3.10.1 with DB prefix `tenant_`.
- [x] Created Central migrations (`tenants`, `domains`, `users`, `cache`, `jobs`).
- [x] Created Tenant migrations in `database/migrations/tenant/`:
  - `branches`, `configs`, `users`, `categories`, `units`, `service_types`, `payment_methods`, `packages`, `customers`, `transactions`, `transaction_details`, `point_ledger`, `expenses`, `sessions`.
- [x] Created `TenantDatabaseSeeder.php` with initial branch (Darmasaba), standard IS Laundry packages, feature toggles, and staff logins.
- [x] Seeded first brand tenant `islaundry` (`tenant_islaundry` in Postgres) with domain `islaundry.localhost`.
- [x] Verified tenant identification and routing via HTTP test (`http://islaundry.localhost/` -> HTTP 200).

### ✅ Step 2: Frontend Scaffolding (Completed)
- [x] Installed Inertia.js server adapter: `inertiajs/inertia-laravel` v3.5+.
- [x] Configured Inertia middleware `HandleInertiaRequests.php` sharing `tenant`, `active_branch`, `configs`, `auth`, and `flash`.
- [x] Installed Vue 3, `@inertiajs/vue3`, `@vitejs/plugin-vue`, `@lucide/vue`, TailwindCSS v4.
- [x] Configured `vite.config.js` with Vue plugin and `@` path alias.
- [x] Created base layout `resources/views/app.blade.php` with Plus Jakarta Sans & touch-friendly viewport.
- [x] Created responsive `TenantLayout.vue` with brand badge, branch selector, navigation items, flash toasts.
- [x] Created `useCart.js` composable with **Footwear Invariant Protection** (no mixing footwear & garments).
- [x] Built modular touch components:
  - `CategoryTabs.vue` (scrollable category filter pills).
  - `PackageGrid.vue` (clean touch cards with price & unit tags).
  - `WeightKeypad.vue` (scale/weight keypad with quick increment presets).
  - `CartDrawer.vue` (order summary, quantity steppers, validation banners).
  - `PaymentModal.vue` (cash, QRIS, transfer, exact change presets).
  - `POS/Index.vue` (master responsive POS screen for tablet and mobile).
- [x] Verified Vite build (`npm run build` completed in ~2.8s).
- [x] Verified end-to-end HTTP request (`http://islaundry.localhost/pos` -> 200 OK with full Inertia data-page).

### ✅ Step 3: Domain Services & Business Logic (Completed)
- [x] `app/Services/BenefitCalculatorService.php`:
  - Enforced 1 Nota = Max 1 Benefit (Hierarchy: Member Reward > Promo Opening > Promo Daily > Promo Sepatu).
  - Enforced discount allocation to cheapest eligible items first (`allocateToCheapest`).
  - Enforced footwear separation invariant (throws `DomainException` if mixing footwear and garments).
  - Enforced customer type isolation (`umum` vs `mitra` where `mitra` gets 0 promos, 0 rewards, 0 points).
- [x] `app/Services/PointLedgerService.php`:
  - Enforced atomic point mutations inside DB transactions (`earnPointForOrder`, `redeemPointsForReward`).
  - Implemented rollback on cancellation (`revertTransactionPoints`).
  - Implemented double-entry balance audit (`auditCustomerBalance`) and reconciliation (`reconcileCustomerBalance`).
- [x] `app/Services/ReceiptBuilderService.php`:
  - Enforced "Nota WhatsApp adalah Kontrak" (formats text from locked billing snapshot).
  - Implemented WhatsApp direct click-to-chat URL generator (`wa.me`) with phone normalization (628xxx).
  - Implemented raw ESC/POS binary buffer generator for 58mm / 80mm Bluetooth thermal printers.
- [x] Validated with 14 automated unit/feature tests: 14 PASSED, 0 FAILED.

### ✅ Step 4: POS Actions & Anti-Bloat Thin Controllers (Completed)
- [x] `app/Actions/Tenant/CreateTransactionAction.php`:
  - Validates cart input & resolves customer.
  - Generates daily sequential invoice code (`INV-YYYYMMDD-XXXX`).
  - Calculates locked billing snapshot with promo/reward deduction.
  - Inserts transaction & details atomically with points ledger integration.
- [x] `app/Actions/Tenant/ProcessPaymentAction.php`:
  - Handles payment updates (`lunas`, `payment_date`, `payment_method_id`).
  - Awards member points if transaction completed.
- [x] `app/Actions/Tenant/CancelTransactionAction.php`:
  - Cancels transaction, stores reason, and rolls back points.
- [x] `app/Http/Controllers/Tenant/POSController.php`:
  - Thin controller strictly $\le 25$ lines per method.
  - Endpoints: `index()`, `calculate()`, `store()`, `pay()`, `cancel()`.
- [x] Excluded `/pos/calculate` from CSRF verification in `bootstrap/app.php` for live cart calculations.
- [x] Validated with 15 automated feature tests: 15 PASSED, 0 FAILED.

### ✅ Step 5: Touch-First POS UI Backend Integration & Live Cart (Completed)
- [x] `useCart.js`: Debounced live calculation against `/pos/calculate` API and reward claim state.
- [x] `CartDrawer.vue`: Live normal subtotal, active promo/reward badge (-Rp X.XXX), and reward claim toggle.
- [x] `CustomerModal.vue`: Fast customer search by name/phone, guest shortcut, customer type badges (`Umum` vs `Mitra`), and quick registration form.
- [x] `PaymentModal.vue`: Real-time billing summary, cash tender change calculation, quick amount presets, and submitting loader.
- [x] `ReceiptModal.vue`: Post-checkout success modal with direct WhatsApp button (`wa.me`), thermal printer button, and new transaction reset.
- [x] `POS/Index.vue`: Fully integrated with all modals, touch controls, and async order submission.
- [x] Line limits verified: all Vue components strictly under 250 lines (max 239 lines).
- [x] Production build verified (`npm run build` completed in 5.37s).

### ✅ Step 6: WhatsApp Billing & Web Bluetooth ESC/POS Printing (Completed)
- [x] `resources/js/utils/escpos.js`: Web Bluetooth thermal printer client with chunked BLE transmission, error handling, auto-reconnect, and browser print fallback.
- [x] `PrinterModal.vue`: Dedicated Bluetooth printer pairing, status indicator, paper width selector (58mm / 80mm), and test print command.
- [x] `ReceiptModal.vue`: Enhanced with direct WhatsApp click-to-chat and instant Bluetooth thermal print.
- [x] Backend `ReceiptBuilderService.php`: Robust formatting, 58mm & 80mm ESC/POS binary buffers.
- [x] `GET /pos/transactions/{id}/receipt`: Endpoint returning WhatsApp URL and Base64 ESC/POS stream.
- [x] Verified compilation (`npm run build` in 3.34s) and automated test passed.

### ✅ Step 7: Laundry Status Flow (Order Tracking & Workflow) (Completed)
- [x] `UpdateOrderStatusAction.php`: Enforces state transitions (`antrian` -> `cuci` -> `kering` -> `setrika` -> `siap_ambil` -> `selesai`), blocks unpaid pickup (`selesai`), manages timestamps (`completion_date`, `pickup_date`), and awards member point on completion.
- [x] `OrderController.php`: Thin controller (<= 25 lines per method) with `index`, `show`, `updateStatus`.
- [x] `ReceiptBuilderService.php`: Added `buildOrderReadyWhatsAppText` and `buildOrderReadyWhatsAppUrl` for instant customer notification when laundry is ready.
- [x] Vue Components strictly <= 250 lines:
  - `OrderStatusBadge.vue` (101 lines): Status badges with Lucide icons.
  - `OrderCard.vue` (164 lines): Kanban card with deadline badges, item summary, and 1-tap progression.
  - `OrderTableView.vue` (66 lines): High-density tabular view with status pills and actions.
  - `OrderDetailModal.vue` (224 lines): Full order inspector, workflow stepper, timeline, bill summary, and WhatsApp ready links.
  - `Pages/Orders/Index.vue` (225 lines): Order management hub with stage counter tabs, search, and Kanban / List switcher.
- [x] 18 automated backend tests passed cleanly; production asset compilation verified (`npm run build` in 2.67s).

### ✅ Step 8: Multi-Branch Scoping & Role-Based Access Control (RBAC) (Completed)
- [x] Multi-Branch Scoping: `HandleInertiaRequests` automatically determines active branch based on user locking (`kasir`/`admin_cabang`) and session switching (`owner`).
- [x] Subscription Plan Guard: `BranchController::store` strictly enforces plan limits (Starter = 1 cabang, Bisnis = 3 cabang, Enterprise = unlimited) with clear upgrade messaging.
- [x] RBAC Engine (`CheckTenantRole.php`): Role guards for `owner`, `admin_cabang`, `kasir`, and `produksi` with granular access control.
- [x] Controllers: `AuthController.php`, `BranchController.php`, `StaffController.php` (all thin, <= 25 lines per method).
- [x] Vue Components (strictly <= 250 lines):
  - `Pages/Auth/Login.vue` (206 lines): Modern login with standard credentials & quick 1-tap Cashier PIN keypad.
  - `Pages/Branches/Index.vue` (214 lines): Branch quota meter, branch cards, active switch, and add/edit modal.
  - `Pages/Staff/Index.vue` (209 lines): Staff table, role badges, branch assignment, and user management.
  - `Layouts/TenantLayout.vue` (165 lines): Branch switcher dropdown in navbar for owner, dynamic navigation based on RBAC permissions, and logout button.
- [x] 14 automated Step 8 tests passed, total 61 automated tests passing 100% without failure.

### ✅ Step 9: Expense Ledger, Cash Shifts & Financial Reports (Completed)
- [x] Operational Expense Ledger: `expenses` table integration, category tagging (detergent, packaging, utilities, payroll), summary metrics (today & monthly).
- [x] Cashier Shifts & Cash Reconciliation: `cash_shifts` table migration, starting drawer cash (*opening cash*), live expected cash calculation (`starting_cash + cash_in - cash_out`), physical cash count reconciliation with variance tracking (surplus / shortage).
- [x] Financial Analytics & Reporting: `ReportController` with gross revenue, cash vs non-cash payment breakdown, operational expenses, net profit/loss, and service category revenue contributions.
- [x] Controllers: `ExpenseController.php`, `CashShiftController.php`, `ReportController.php` (all thin, <= 25 lines per method).
- [x] Vue Components (strictly <= 250 lines):
  - `Pages/Expenses/Index.vue` (209 lines): Expense management with month/category filters and add expense modal.
  - `Pages/CashShifts/Index.vue` (208 lines): Live cash shift dashboard, open shift modal, close shift reconciliation modal, and past shift audit table.
  - `Pages/Reports/Index.vue` (164 lines): Financial analytics dashboard with KPI cards, revenue breakdown by service, and print/PDF support.
- [x] 15 automated Step 9 tests passed, total 76 automated tests passing 100% across the repository.

### ⏳ Step 10: Central Superadmin (SaaS Tenant & Plan Management) (Next Up)
- [ ] Central Superadmin Authentication (`superadmin` guard & dashboard).
- [ ] Brand Tenant Provisioning Engine: Create new laundry brand, auto-provision PostgreSQL database (`tenant_<slug>`), run migrations & seed initial branch.
- [ ] Domain Mapping & Subscription Management (Starter, Bisnis, Enterprise, plan upgrade/downgrade, tenant suspension toggle).

---

## 🔑 Development Environment Quick Reference

### Credentials & Connections
- **PostgreSQL**: `127.0.0.1:5432` | User: `postgres` | Password: `qwerty678`
- **Central DB**: `laundry_central`
- **Demo Tenant DB**: `tenant_islaundry` (Domain: `http://islaundry.localhost:8000/pos`)
- **Default Staff Logins (`islaundry.localhost`)**:
  - Admin: `admin` / `admin123` (PIN: `1234`)
  - Kasir: `kasir` / `kasir123` (PIN: `1234`)

### Helpful Artisan Commands
```bash
# Run Central Migrations
php artisan migrate

# Run Tenant Migrations (all tenant DBs)
php artisan tenants:migrate

# Seed Tenant DBs
php artisan tenants:seed --class=TenantDatabaseSeeder

# Build Frontend Assets
npm run build

# Start Dev Servers
php artisan serve --port=8000
npm run dev
```

---

## 📌 Rules to Prevent Progress Loss
1. **Always update this file (`PLANNING.md`)** whenever a Step or major sub-task is completed or altered.
2. **Commit to Git at the end of each step** with clear descriptive commit messages.
3. **No file bloating**: adhere strictly to maximum line limits specified in `AGENTS.md`.