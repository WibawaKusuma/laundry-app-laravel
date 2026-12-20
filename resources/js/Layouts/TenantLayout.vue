<script setup>
import { ref, computed } from 'vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import { 
  Store, ShoppingBag, Layers, Users, UserCheck, Wallet, FileText, 
  Menu, X, CheckCircle2, AlertCircle, LogOut, Building2, 
  Coins, ChevronLeft, ChevronRight, Tag, Sliders, History, Percent 
} from '@lucide/vue';
import { AppToaster } from '@/Components/UI';
import TenantLogo from '@/Components/Icons/TenantLogo.vue';
import UserMenuPopover from '@/Components/Common/UserMenuPopover.vue';

import { useSidebar } from '@/composables/useSidebar';

const page = usePage();
const { isCollapsed, mobileOpen, toggleCollapsed, setCollapsed, openMobile, closeMobile } = useSidebar();

const tenant = computed(() => page.props.tenant || { brand_name: 'Smart Laundry', package_plan: 'starter' });
const branch = computed(() => page.props.active_branch || { name: 'Cabang Utama' });
const cleanBranchName = (name) => (name || '').replace(/^(cabang|outlet)\s+/i, '').trim() || 'Utama';
const availableBranches = computed(() => page.props.available_branches || []);
const user = computed(() => page.props.auth?.user || { name: 'Kasir', role: 'kasir' });
const can = computed(() => page.props.auth?.can || {});
const configs = computed(() => page.props.configs || {});
const flash = computed(() => page.props.flash || {});
const isOwner = computed(() => user.value.role === 'owner');

const subscription = computed(() => page.props.subscription || null);
const allowedPlanModules = computed(() => page.props.plan?.allowed_modules || null);

const navSections = computed(() => {
  const perms = user.value.permissions || [];
  const planModules = allowedPlanModules.value;
  const has = (code) => {
    const allowedByPlan = !planModules || planModules.includes(code);
    return allowedByPlan && (isOwner.value || perms.includes(code));
  };
  const sections = [];

  const operasional = [];
  if (has('pos')) operasional.push({ name: 'Kasir POS', href: '/pos', icon: ShoppingBag, current: page.url.startsWith('/pos') });
  if (has('orders')) operasional.push({ name: 'Pelacakan Order', href: '/orders', icon: Layers, current: page.url.startsWith('/orders') });
  if (operasional.length) sections.push({ title: 'Operasional', items: operasional });

  const master = [];
  if (has('packages')) master.push({ name: 'Paket Layanan', href: '/packages', icon: Tag, current: page.url.startsWith('/packages') });
  if (has('customers')) master.push({ name: 'Data Pelanggan', href: '/customers', icon: UserCheck, current: page.url.startsWith('/customers') });
  if (has('settings')) master.push({ name: 'Pengaturan Layanan', href: '/settings/services', icon: Sliders, current: page.url.startsWith('/settings/services') });
  if (master.length) sections.push({ title: 'Katalog', items: master });

  const manajemen = [];
  if (has('shifts')) manajemen.push({ name: 'Shift Kasir', href: '/shifts', icon: Coins, current: page.url.startsWith('/shifts') });
  if (has('expenses') && (page.props.features?.expenses ?? (configs.value.enable_expenses === '1' || configs.value.enable_expenses === 1))) {
    manajemen.push({ name: 'Pengeluaran', href: '/expenses', icon: Wallet, current: page.url.startsWith('/expenses') });
  }
  if (has('reports')) manajemen.push({ name: 'Laporan', href: '/reports', icon: FileText, current: page.url.startsWith('/reports') });
  if (has('branches')) manajemen.push({ name: 'Kelola Cabang', href: '/branches', icon: Building2, current: page.url.startsWith('/branches') });
  if (has('staff')) manajemen.push({ name: 'Karyawan', href: '/staff', icon: Users, current: page.url.startsWith('/staff') });
  if (isOwner.value && has('settings')) manajemen.push({ name: 'Promo Event', href: '/promos', icon: Percent, current: page.url.startsWith('/promos') });
  if (isOwner.value && has('settings')) manajemen.push({ name: 'Profil Brand', href: '/settings/brand', icon: Store, current: page.url.startsWith('/settings/brand') });
  if (isOwner.value && has('settings')) manajemen.push({ name: 'Log Aktivitas', href: '/settings/audit-logs', icon: History, current: page.url.startsWith('/settings/audit-logs') });
  if (manajemen.length) sections.push({ title: 'Manajemen', items: manajemen });

  return sections;
});

const handleLogout = () => {
  router.post('/logout');
};
</script>

<template>
  <div 
    class="min-h-dvh lg:h-dvh lg:overflow-hidden bg-slate-100 flex font-sans text-slate-800"
  >
    <!-- Mobile Backdrop -->
    <div 
      v-if="mobileOpen" 
      @click="closeMobile" 
      class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
    ></div>

    <!-- Left Sidebar (Desktop Static Flex + Mobile Slide-out Drawer) -->
    <aside 
      class="fixed inset-y-0 left-0 lg:static lg:h-full z-50 flex flex-col bg-white border-r border-slate-200 transition-[width,transform] duration-300 shadow-sm shrink-0"
      :class="[
        mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        isCollapsed ? 'lg:w-16' : 'lg:w-56',
        'w-64'
      ]"
    >
      <!-- Brand & Collapse Header -->
      <div 
        class="border-b border-slate-100 transition-all duration-300 shrink-0"
        :class="isCollapsed ? 'py-3.5 px-2 flex flex-col items-center justify-center gap-2' : 'h-16 flex items-center justify-between px-3.5'"
      >
        <template v-if="!isCollapsed">
          <div class="flex items-center gap-2.5 min-w-0 flex-1 pr-1">
            <TenantLogo class-name="w-8.5 h-8.5 rounded-xl bg-slate-50 p-0.5 border border-slate-100/80 shadow-2xs shrink-0" />
            <div class="min-w-0 flex-1 truncate">
              <div class="font-semibold text-slate-800 tracking-tight text-sm truncate leading-tight">
                {{ tenant.brand_name }}
              </div>
              <div class="text-[11px] text-slate-400 font-medium truncate flex items-center gap-1.5 mt-0.5">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                <span class="truncate">{{ cleanBranchName(branch.name) }}</span>
              </div>
            </div>
          </div>

          <!-- Toggle Collapse Button (Desktop) -->
          <button 
            @click="setCollapsed(true)" 
            class="hidden lg:flex w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 items-center justify-center transition-colors cursor-pointer shrink-0"
            title="Ciutkan Sidebar"
          >
            <ChevronLeft class="w-4 h-4" />
          </button>
          <!-- Close Drawer Button (Mobile) -->
          <button 
            @click="closeMobile" 
            class="lg:hidden w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer shrink-0"
          >
            <X class="w-5 h-5" />
          </button>
        </template>

        <!-- Collapsed Header (Symmetric Vertical Stack) -->
        <template v-else>
          <TenantLogo class-name="w-8.5 h-8.5 rounded-xl bg-slate-50 p-0.5 border border-slate-100/80 shadow-2xs shrink-0" />
          <button 
            @click="setCollapsed(false)" 
            class="w-7 h-5 rounded-md text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center transition-colors cursor-pointer"
            title="Perluas Sidebar"
          >
            <ChevronRight class="w-3.5 h-3.5" />
          </button>
        </template>
      </div>

      <!-- Navigation Links (Grouped with Dividers) -->
      <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-3">
        <div v-for="(section, sIdx) in navSections" :key="section.title">
          <div v-if="sIdx > 0 && isCollapsed" class="my-2 border-t border-slate-100 mx-2"></div>
          <div 
            v-if="!isCollapsed" 
            class="px-3 pt-1 pb-1.5 text-[10px] font-medium uppercase tracking-wider text-slate-400"
          >
            {{ section.title }}
          </div>

          <div class="space-y-1">
            <Link 
              v-for="item in section.items" 
              :key="item.name" 
              :href="item.href"
              @click="closeMobile"
              class="relative rounded-xl font-normal text-xs transition-all flex items-center group"
              :class="[
                isCollapsed ? 'w-11 h-11 mx-auto justify-center' : 'px-3 py-2.5 gap-3 min-h-[44px]',
                item.current ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              ]"
              :title="item.name"
            >
              <component :is="item.icon" class="w-5 h-5 shrink-0" :class="item.current ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'" />
              <span v-if="!isCollapsed" class="truncate">{{ item.name }}</span>

              <!-- Floating Tooltip on Hover when Collapsed (Desktop) -->
              <div 
                v-if="isCollapsed" 
                class="hidden lg:group-hover:flex absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-[11px] font-medium rounded-lg whitespace-nowrap shadow-lg z-50 pointer-events-none items-center gap-1.5 animate-in fade-in duration-100"
              >
                <span>{{ item.name }}</span>
                <span v-if="item.current" class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
              </div>
            </Link>
          </div>
        </div>
      </nav>

      <!-- User Profile & Logout Footer with Interactive Plan Popover -->
      <div class="p-2 border-t border-slate-100 bg-slate-50/50">
        <UserMenuPopover 
          :user="user" 
          :tenant="tenant" 
          :branch="branch" 
          :available-branches="availableBranches"
          :is-collapsed="isCollapsed" 
          :is-owner="isOwner" 
          @logout="handleLogout" 
        />
      </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div 
      class="flex-1 flex flex-col min-w-0 lg:h-full"
      :class="page.url.startsWith('/pos') ? 'lg:overflow-hidden' : 'lg:overflow-y-auto'"
    >
      <!-- Mobile Top Bar Header -->
      <header class="lg:hidden h-14 bg-white border-b border-slate-200 px-4 flex items-center justify-between sticky top-0 z-30 shrink-0">
        <div class="flex items-center gap-3">
          <button @click="openMobile" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer">
            <Menu class="w-6 h-6" />
          </button>
          <span class="font-black text-slate-900 text-sm truncate">{{ tenant.brand_name }}</span>
        </div>
        <div class="text-xs font-bold text-slate-500">{{ cleanBranchName(branch.name) }}</div>
      </header>

      <!-- Floating Toast Notifications (shadcn-vue Sonner) -->
      <AppToaster />

      <!-- Main Content Slot -->
      <main 
        class="flex flex-col transition-all duration-200 min-h-0"
        :class="page.url.startsWith('/pos') ? 'flex-1 p-2 sm:p-3 lg:p-3.5 xl:p-4 lg:h-full lg:overflow-hidden' : 'flex-1 lg:flex-none p-4 sm:p-6 lg:p-8'"
      >
        <!-- Subscription Expiry / Grace Warning Banner -->
        <div
          v-if="subscription?.is_expired"
          class="mb-4 px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-center gap-2.5 shrink-0"
        >
          <AlertCircle class="w-4 h-4 text-rose-600 shrink-0" />
          <span>
            <strong class="font-semibold">Langganan berakhir ({{ subscription.expires_at }}).</strong>
            Modul Kasir POS dan transaksi baru dikunci sementara. Hubungi CS/Admin untuk perpanjangan paket.
          </span>
        </div>
        <div
          v-else-if="subscription?.is_expiring_soon"
          class="mb-4 px-4 py-2.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs sm:text-sm flex items-center gap-2.5 shrink-0"
        >
          <AlertCircle class="w-4 h-4 text-amber-600 shrink-0" />
          <span>
            <strong class="font-semibold">Pengingat Langganan:</strong>
            Masa aktif paket berakhir dalam <strong class="tabular-nums">{{ subscription.days_remaining }} hari</strong> ({{ subscription.expires_at }}). Segera perpanjang agar operasional kasir tidak terhenti.
          </span>
        </div>
        <slot />
      </main>
    </div>
  </div>
</template>