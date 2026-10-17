# 📋 Master Project Roadmap & Progress Tracker

**Project**: Modern Multi-Tenant Laundry SaaS Platform  
**Location**: `C:\Project\laundry-app`  
**Last Updated**: 2026-10-17  
**Status**: 🎉 ALL STEPS 0 - 11 COMPLETED (100% PRODUCTION READY)  

---

## 🚀 Project Overview & Vision
Transforming a legacy single-tenant CodeIgniter 3 laundry POS into a modern, multi-brand, multi-branch SaaS platform with **stancl/tenancy v3** database-per-brand architecture, PostgreSQL backend, Inertia.js + Vue 3 touch-first POS interface, direct Web Bluetooth thermal printing, WhatsApp automated billing, and Central Superadmin SaaS tenant provisioning.

### 🛠️ Technology Stack
- **Framework**: Laravel 12 (PHP 8.2+)
- **Multi-Tenancy**: `stancl/tenancy` v3.10+ (Database-per-Tenant + Multi-Branch scoping)
- **Database**: PostgreSQL 16+ (`laundry_central` + `tenant_<brand_slug>`)
- **Frontend**: Vue 3 (Composition API, `<script setup>`) + Inertia.js v2/v3 + TailwindCSS v4 + Lucide Icons
- **State & Hardware**: Direct Web Bluetooth ESC/POS + Direct WhatsApp Web (No 3rd-party paid API)
- **Security**: Strict Role Guards (`owner`, `admin_cabang`, `kasir`, `produksi`, `superadmin`), rate limiting, security headers, database isolation.
- **Dev Servers**:
  - Laravel: `php artisan serve --port=8000`
  - Vite: `npm run dev` (Build output: `npm run build`)

---

## 📊 High-Level Milestone Tracker

| Step | Milestone | Status | Completion |
| :--- | :--- | :---: | :---: |
| **Step 0** | Legacy Audit & Architecture Design | ✅ DONE | 100% |
| **Step 1** | Central DB & Multi-Tenant Setup (`stancl/tenancy`) | ✅ DONE | 100% |
| **Step 2** | Frontend Scaffolding (Inertia v3, Vue 3, Tailwind v4) | ✅ DONE | 100% |
| **Step 3** | Core Business Logic Services (Porting CI3 Invariants) | ✅ DONE | 100% |
| **Step 4** | POS Actions & Anti-Bloat Thin Controllers | ✅ DONE | 100% |
| **Step 5** | Touch-First POS UI Backend Integration & Live Cart | ✅ DONE | 100% |
| **Step 6** | WhatsApp Billing & Web Bluetooth ESC/POS Printing | ✅ DONE | 100% |
| **Step 7** | Laundry Status Flow (Order Tracking & Workflow) | ✅ DONE | 100% |
| **Step 8** | Multi-Branch Scoping & Role-Based Access Control (RBAC) | ✅ DONE | 100% |
| **Step 9** | Expense Ledger, Cash Shifts & Financial Reports | ✅ DONE | 100% |
| **Step 10** | Central Superadmin (SaaS Tenant & Plan Management) | ✅ DONE | 100% |
| **Step 11** | Security Hardening, Automated Tests & Deployment Runbook | ✅ DONE | 100% |

---

## 📝 Detailed Breakdown of Steps

### ✅ Step 0: Legacy Audit & Architecture Design (Completed)
- [x] Analyzed CI3 legacy source code (`Transaksi.php`, `Transaksi_model.php`, `Laundry_benefit_calculator.php`, `Laundry_service_rules.php`).
- [x] Formulated strict architectural standards in `AGENTS.md` (thin controllers <= 25 lines, Vue <= 250 lines, PostgreSQL-only).
- [x] Created `PRD.md` with complete 3-tier SaaS hierarchy (Superadmin -> Tenant Brand Owner -> Branch Cashier/Staff) and subscription tiers (Starter, Bisnis, Enterprise).
- [x] Documented database-per-tenant topology in `ARCHITECTURE_MULTI_DATABASE.md`.

### ✅ Step 1: Central DB & Multi-Tenant Setup (Completed)
- [x] Configured PostgreSQL 16 on `localhost:5432` with central database `laundry_central`.
- [x] Configured `stancl/tenancy` v3.10.1 with DB prefix `tenant_`.
- [x] Built central migrations (`tenants`, `domains`).
- [x] Built tenant migrations (`branches`, `configs`, `users`, `services`, `customers`, `transactions`, `point_ledger`, `expenses`, `cash_shifts`).
- [x] Seeded demo tenant `islaundry` (`tenant_islaundry`) with master services, pricing, branch Dalung, and demo users.

### ✅ Step 2: Frontend Scaffolding (Inertia v3, Vue 3, Tailwind v4) (Completed)
- [x] Configured Inertia.js with Vue 3 Composition API & Lucide Icons.
- [x] Configured TailwindCSS v4 with touch-first utilities (min 48x48px touch targets).
- [x] Built `TenantLayout.vue` with responsive navigation, branch switcher, and user profile pill.

### ✅ Step 3: Core Business Logic Services (Completed)
- [x] Ported `BenefitCalculatorService.php`:
  - Strict footwear vs garment mixing prohibition.
  - Category-aware discounts (Promo Daily 7 Kg: Rp 1.000/kg discount on minimum 7 kg).
  - Reward Member allocation (free 3 kg to cheapest kiloan items first).
  - Customer tiering (`umum` vs `mitra` bypass).
- [x] Ported `PointLedgerService.php`:
  - Atomic point transactions (`earn`, `redeem`, `revert`).
  - Ledger sum reconciliation invariant.
- [x] Ported `ReceiptBuilderService.php`:
  - WhatsApp notification URL and formatting.
  - Web Bluetooth ESC/POS raw binary generator (58mm & 80mm).
- [x] 14 automated unit tests: 14 PASSED, 0 FAILED.

### ✅ Step 4: POS Actions & Anti-Bloat Thin Controllers (Completed)
- [x] `app/Actions/Tenant/CreateTransactionAction.php`: Atomic transaction creation with locked billing snapshot.
- [x] `app/Actions/Tenant/ProcessPaymentAction.php`: Payment processing, change calculation, and point awards.
- [x] `app/Actions/Tenant/CancelTransactionAction.php`: Order cancellation with audit reason and point rollback.
- [x] `app/Http/Controllers/Tenant/POSController.php`: Thin controller strictly <= 25 lines per method.
- [x] 15 automated feature tests: 15 PASSED, 0 FAILED.

### ✅ Step 5: Touch-First POS UI Backend Integration & Live Cart (Completed)
- [x] `useCart.js`: Debounced live calculation against `/pos/calculate` API and reward claim state.
- [x] Modals: `CustomerModal.vue`, `PaymentModal.vue`, `ReceiptModal.vue`.
- [x] `POS/Index.vue`: Touch-friendly catalog, quick filters, live cart drawer, and keyboard shortcuts.
- [x] Line limits verified: all Vue components strictly under 250 lines.

### ✅ Step 6: WhatsApp Billing & Web Bluetooth ESC/POS Printing (Completed)
- [x] `resources/js/utils/escpos.js`: Web Bluetooth thermal printer client with chunked BLE transmission and auto-reconnect.
- [x] `PrinterModal.vue`: Dedicated Bluetooth pairing modal, status indicator, and test print command.
- [x] Backend ESC/POS stream endpoint (`/pos/transactions/{id}/receipt`).

### ✅ Step 7: Laundry Status Flow (Order Tracking & Workflow) (Completed)
- [x] `UpdateOrderStatusAction.php`: Stage transitions (`antrian` -> `cuci` -> `kering` -> `setrika` -> `siap_ambil` -> `selesai`).
- [x] Instant customer WhatsApp notification on `siap_ambil`.
- [x] Enforcement: Unpaid pickup strictly blocked until fully paid.
- [x] Kanban & Table View: `OrderCard.vue`, `OrderTableView.vue`, `OrderDetailModal.vue`, `Pages/Orders/Index.vue`.
- [x] 18 automated backend tests passed cleanly.

### ✅ Step 8: Multi-Branch Scoping & Role-Based Access Control (RBAC) (Completed)
- [x] Scoping: Multi-branch automatic resolution via session (`owner`) or user locking (`kasir`/`admin_cabang`).
- [x] Subscription Quota Guard: Starter (1 branch), Bisnis (3 branches), Enterprise (unlimited).
- [x] RBAC Engine (`CheckTenantRole.php`): Role guards for `owner`, `admin_cabang`, `kasir`, `produksi`.
- [x] PIN Keypad Login for quick cashier shift access.
- [x] 14 automated tests passed cleanly.

### ✅ Step 9: Expense Ledger, Cash Shifts & Financial Reports (Completed)
- [x] Operational Expense Ledger: `expenses` table, category tagging, daily/monthly summaries.
- [x] Cashier Shifts & Cash Reconciliation: `cash_shifts` table, opening cash drawer, expected cash vs physical cash variance audit.
- [x] Financial Analytics & Reporting: `ReportController` with gross revenue, cash vs non-cash split, expenses, net profit, and category contribution.
- [x] 15 automated tests passed cleanly.

### ✅ Step 10: Central Superadmin (SaaS Tenant & Plan Management) (Completed)
- [x] Dual Authentication Guard: `superadmin` guard in `config/auth.php` mapped to `CentralUser` on `pgsql.users`.
- [x] SaaS Metrics Dashboard: `DashboardController.php` with real-time KPI aggregates (MRR, tenant count, plan distribution).
- [x] Dynamic Multi-Database Provisioning: `ProvisionTenantAction.php` creates tenant, auto-provisions `tenant_<slug>` DB, runs migrations, seeds initial brand config & Owner user.
- [x] Subscription Tiering & Suspension Guard: `updatePlan`, `toggleActive`, and `EnsureTenantIsActive` middleware returning 403 suspension notice.
- [x] Superadmin Frontend: `CentralLayout.vue`, `Pages/Central/Auth/Login.vue`, `Pages/Central/Dashboard.vue`, `Pages/Central/Tenants/Index.vue`.
- [x] 21 automated tests passed cleanly.

### ✅ Step 11: Security Hardening, Automated Tests & Deployment Runbook (Completed)
- [x] Security Headers Middleware: `SecurityHeadersMiddleware.php` with `nosniff`, `SAMEORIGIN`, `X-XSS-Protection`, and `strict-origin-when-cross-origin`.
- [x] Brute-Force Rate Limiting: `RateLimiter` configured for `auth-throttle`, `pin-throttle`, `pos-calculate`, and `pos-checkout`.
- [x] Database Isolation & Guard Separation: Verified superadmin cannot log into tenant web guard and vice versa; verified cross-tenant database isolation.
- [x] Comprehensive End-to-End Test Suite: `test_step11_security_and_e2e.php` validating full POS checkout -> payment -> ready notification -> pickup -> points -> expense -> shift reconciliation.
- [x] Master Test Runner: `tests/run_all.php` running all 123 automated test cases with 100% PASS rate.
- [x] Production Deployment Runbook: `DEPLOYMENT.md` detailing Ubuntu server setup, PostgreSQL `CREATEDB` permissions, Nginx wildcard reverse proxy, Let's Encrypt Wildcard SSL, Supervisor workers, and automated backup scripts.

---

## 💻 Running Tests & Dev Servers

### Execute All Automated Regression Tests (123 Tests):
```bash
php tests/run_all.php
```

### Start Local Development Servers:
```bash
# Terminal 1: Laravel Backend
php artisan serve --port=8000

# Terminal 2: Vite Dev Server
npm run dev

# Or build production assets:
npm run build
```

### Access Portals:
- **Central Superadmin Portal**: `http://localhost:8000/superadmin/login`
  - User: `superadmin@smartlaundry.id` | Pass: `superadmin123`
- **Tenant Demo POS (`islaundry`)**: `http://islaundry.localhost:8000/pos`
  - Owner: `owner` / `owner123` (PIN: `9999`)
  - Admin: `admin` / `admin123` (PIN: `1234`)
  - Kasir: `kasir` / `kasir123` (PIN: `1234`)
  - Produksi: `produksi` / `produksi123` (PIN: `5555`)