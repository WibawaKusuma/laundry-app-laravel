# 📋 MASTER PROJECT ROADMAP & PROGRESS TRACKER (PLANNING.md)
**Project**: SaaS Multi-Tenant Smart Laundry POS (Modernized from Legacy CI3)  
**Location**: C:\Project\laundry-app  
**Last Updated**: 2026-10-17  
**Status**: Active Development  

---

## 🎯 Project Overview & Vision
Transforming a legacy single-tenant CodeIgniter 3 laundry POS into a modern, multi-brand, multi-branch SaaS platform with **stancl/tenancy v3** database-per-brand architecture, PostgreSQL backend, Inertia.js + Vue 3 touch-first POS interface, and offline-ready Bluetooth thermal printing.

### 🏛️ Technology Stack
- **Framework**: Laravel 12 (PHP 8.2+)
- **Multi-Tenancy**: stancl/tenancy v3.10+ (Database-per-Tenant + Multi-Branch scoping)
- **Database**: PostgreSQL 16+ (laundry_central + 	enant_<brand_slug>)
- **Frontend**: Vue 3 (Composition API, <script setup>) + Inertia.js + TailwindCSS + Lucide Icons
- **State & Hardware**: Direct Web Bluetooth ESC/POS + Direct WhatsApp Web (No 3rd-party paid API)
- **Dev Servers**:
  - Laravel: php artisan serve --port=8000
  - Vite: 
pm run dev
  - Domain mapping: *.localhost natively maps to 127.0.0.1

---

## 📌 Implementation Milestones & Roadmap

| Milestone | Description | Status | Progress |
| :--- | :--- | :---: | :---: |
| **Step 0** | Legacy Audit, Architecture Design & Specification Docs | ✅ DONE | 100% |
| **Step 1** | Central DB, Stancl/Tenancy Setup, Tenant Migrations & Seeders | ✅ DONE | 100% |
| **Step 2** | Frontend Scaffolding (Inertia.js + Vue 3 + TailwindCSS + Lucide) | 🚀 IN PROGRESS | 15% |
| **Step 3** | Core Business Logic Services (Porting CI3 Invariants) | ⏳ PENDING | 0% |
| **Step 4** | POS Actions & Anti-Bloat Thin Controllers | ⏳ PENDING | 0% |
| **Step 5** | Touch-First POS Interface (Mobile/Tablet First) | ⏳ PENDING | 0% |
| **Step 6** | WhatsApp Billing & Web Bluetooth ESC/POS Printing | ⏳ PENDING | 0% |
| **Step 7** | Laundry Status Flow (Order Tracking & Workflow) | ⏳ PENDING | 0% |
| **Step 8** | Multi-Branch Scoping & Role-Based Access Control (RBAC) | ⏳ PENDING | 0% |
| **Step 9** | Expense Ledger, Cash Shifts & Financial Reports | ⏳ PENDING | 0% |
| **Step 10** | Central Superadmin (SaaS Tenant & Plan Management) | ⏳ PENDING | 0% |
| **Step 11** | Security Hardening, Automated Tests & Deployment Runbook | ⏳ PENDING | 0% |

---

## 🔍 Detailed Breakdown of Steps

### ✅ Step 0: Legacy Audit & Architecture Design (Completed)
- [x] Analyzed CI3 legacy source code (Transaksi.php, Transaksi_model.php, Laundry_benefit_calculator.php, Laundry_service_rules.php).
- [x] Formulated strict architectural standards in AGENTS.md (thin controllers <= 25 lines, Vue <= 250 lines, PostgreSQL-only).
- [x] Created PRD.md with complete 3-tier SaaS hierarchy (Superadmin -> Tenant Brand Owner -> Branch Cashier/Staff) and subscription tiers (Starter, Bisnis, Enterprise).
- [x] Documented database-per-tenant topology in ARCHITECTURE_MULTI_DATABASE.md.

### ✅ Step 1: Central DB & Multi-Tenant Setup (Completed)
- [x] Configured PostgreSQL 16 on localhost:5432 with central database laundry_central.
- [x] Configured stancl/tenancy v3.10.1 with DB prefix 	enant_.
- [x] Created Central migrations (	enants, domains, users, cache, jobs).
- [x] Created Tenant migrations in database/migrations/tenant/:
  - ranches, configs, users, master_services (categories, types, units, payment methods, packages), customers, 	ransactions, 	ransaction_details, point_ledger, expenses, sessions.
- [x] Created TenantDatabaseSeeder.php with initial branch (Darmasaba), standard IS Laundry packages, feature toggles, and staff logins.
- [x] Seeded first brand tenant islaundry (	enant_islaundry in Postgres) with domain islaundry.localhost.
- [x] Verified tenant identification and routing via HTTP test (http://islaundry.localhost/ -> HTTP 200).

### 🚀 Step 2: Frontend Scaffolding (In Progress)
- [ ] Install Inertia.js server adapter: composer require inertiajs/inertia-laravel.
- [ ] Publish & configure Inertia middleware (HandleInertiaRequests.php), sharing 	enant, ranch, and active eatures.
- [ ] Install Vue 3, Inertia Vue client, TailwindCSS, and Lucide Icons (
pm i vue @inertiajs/vue3 lucide-vue-next, 
pm i -D tailwindcss @tailwindcss/vite).
- [ ] Setup ite.config.js with Vue plugin and TailwindCSS.
- [ ] Setup main layout template esources/views/app.blade.php.
- [ ] Create base App Layout with responsive sidebar/navigation (esources/js/Layouts/TenantLayout.vue).
- [ ] Verify Inertia test page rendering under http://islaundry.localhost/.

### ⏳ Step 3: Domain Services & Business Logic (Next Up)
- [ ] BenefitCalculatorService.php:
  - Enforce: 1 Nota = Max 1 Benefit (Hierarchy: Member Reward > Promo Opening > Promo Daily > Promo Sepatu).
  - Discount allocation to cheapest eligible items first.
  - Footwear separation: strictly no mixing footwear & garments in one order.
  - Customer type isolation (umum vs mitra).
- [ ] PointLedgerService.php:
  - Atomic point mutations with strict ledger record (SUM(delta) == member_points).
  - Reserve points during transaction draft, release on cancellation, commit on payment.
- [ ] ReceiptBuilderService.php:
  - Generate WhatsApp Web URL text with locked snapshot data.
  - Generate raw ESC/POS binary buffers for thermal printers (58mm / 80mm).

### ⏳ Step 4: POS Action Classes & Thin Controllers
- [ ] pp/Actions/Tenant/CreateTransactionAction.php (Validates cart, calculates billing snapshot, creates locked order).
- [ ] pp/Actions/Tenant/ProcessPaymentAction.php (Handles cash, QRIS, transfer, and points balance).
- [ ] pp/Actions/Tenant/CancelTransactionAction.php (Rollback points, marks cancelled, logs reason).
- [ ] pp/Http/Controllers/Tenant/POSController.php (Strictly under 25 lines per method, delegating to Actions).

### ⏳ Step 5: Touch-First POS UI Components
- [ ] useCart.js composable for local reactive cart state.
- [ ] CategoryTabs.vue (Touch-friendly horizontal scroll / grid).
- [ ] PackageGrid.vue (Big touch tiles >= 48x48px for quick selection).
- [ ] WeightKeypad.vue (On-screen large numpad for rapid scale input).
- [ ] CartDrawer.vue (Order summary with quick quantity toggles).
- [ ] PaymentModal.vue (Tender calculation, exact change shortcuts, QRIS view).
- [ ] POS/Index.vue (Master POS screen, responsive on iPad/Tablet and mobile).

### ⏳ Step 6: Hardware & WhatsApp Integration
- [ ] Web Bluetooth Thermal Printer client (esources/js/utils/escpos.js).
- [ ] Fallback browser printing dialog (window.print()).
- [ ] Direct WhatsApp click-to-chat generator with pre-formatted invoice template.

### ⏳ Step 7: Order Management & Laundry Tracking
- [ ] Kanban / List view of orders by status: ntrian, cuci, kering, setrika, siap_ambil, selesai.
- [ ] Quick status stepper with automated WA notification prompt.
- [ ] Search & filter by customer name, phone number, or invoice code.

### ⏳ Step 8: Multi-Branch & RBAC
- [ ] Branch switcher dropdown for authorized users.
- [ ] Automatic ranch_id scoping in Eloquent queries.
- [ ] PIN-based quick staff authorization for cashier overrides.

### ⏳ Step 9: Expense Ledger & Cash Shifts
- [ ] Kas Masuk / Kas Keluar quick entry modal.
- [ ] Cashier shift open/close with cash drawer counting and reconciliation printout.
- [ ] Daily/Monthly summary reports.

### ⏳ Step 10: Central Superadmin
- [ ] Tenant registration & automatic PostgreSQL database provisioning.
- [ ] Subscription package tier assignment (Starter, Bisnis, Enterprise).
- [ ] Feature toggle toggler per tenant.

### ⏳ Step 11: Testing & Security
- [ ] Feature tests for multi-tenant database isolation.
- [ ] Test cases for benefit calculation edge-cases (free item, promo priority, footwear block).
- [ ] Production hardening (rate limiting, HTTPS headers, backup scripts).

---

## 🔑 Development Environment Quick Reference

### Credentials & Connections
- **PostgreSQL**: 127.0.0.1:5432 | User: postgres | Password: qwerty678
- **Central DB**: laundry_central
- **Demo Tenant DB**: 	enant_islaundry (Domain: islaundry.localhost:8000)
- **Default Staff Logins (islaundry.localhost)**:
  - Admin: dmin / dmin123 (PIN: 1234)
  - Kasir: kasir / kasir123 (PIN: 1234)

### Helpful Artisan Commands
`ash
# Run Central Migrations
php artisan migrate

# Run Tenant Migrations (all tenant DBs)
php artisan tenants:migrate

# Seed Tenant DBs
php artisan tenants:seed --class=TenantDatabaseSeeder

# Create a New Tenant via Tinker
php artisan tinker --execute=\ = \App\Models\Tenant::create(['id' => 'rahpo', 'brand_name' => 'Rahpo Laundry', 'package_plan' => 'bisnis', 'max_branches' => 3]); \->domains()->create(['domain' => 'rahpo.localhost']);
`

---

## 📌 Rules to Prevent Progress Loss
1. **Always update this file (PLANNING.md)** whenever a Step or major sub-task is completed or altered.
2. **Commit to Git at the end of each step** with clear descriptive commit messages.
3. **No file bloating**: adhere strictly to maximum line limits specified in AGENTS.md.