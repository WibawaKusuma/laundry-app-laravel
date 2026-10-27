<script setup>
import { ref, computed } from 'vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import { 
  Store, ShoppingBag, Layers, Users, UserCheck, Wallet, FileText, 
  Menu, X, CheckCircle2, AlertCircle, LogOut, Building2, 
  Coins, ChevronLeft, ChevronRight, Tag, Sliders 
} from '@lucide/vue';
import ToastNotification from '@/Components/Common/ToastNotification.vue';

const page = usePage();
const mobileOpen = ref(false);
const isCollapsed = ref(page.url.startsWith('/pos'));

const tenant = computed(() => page.props.tenant || { brand_name: 'Smart Laundry', package_plan: 'starter' });
const branch = computed(() => page.props.active_branch || { name: 'Cabang Utama' });
const availableBranches = computed(() => page.props.available_branches || []);
const user = computed(() => page.props.auth?.user || { name: 'Kasir', role: 'kasir' });
const can = computed(() => page.props.auth?.can || {});
const configs = computed(() => page.props.configs || {});
const flash = computed(() => page.props.flash || {});
const isOwner = computed(() => user.value.role === 'owner');

const navSections = computed(() => {
  const perms = user.value.permissions || [];
  const has = (code) => isOwner.value || perms.includes(code);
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
  if (has('expenses') && (configs.value.enable_expenses === '1' || configs.value.enable_expenses === 1)) {
    manajemen.push({ name: 'Pengeluaran', href: '/expenses', icon: Wallet, current: page.url.startsWith('/expenses') });
  }
  if (has('reports')) manajemen.push({ name: 'Laporan', href: '/reports', icon: FileText, current: page.url.startsWith('/reports') });
  if (has('branches')) manajemen.push({ name: 'Kelola Cabang', href: '/branches', icon: Building2, current: page.url.startsWith('/branches') });
  if (has('staff')) manajemen.push({ name: 'Karyawan', href: '/staff', icon: Users, current: page.url.startsWith('/staff') });
  if (manajemen.length) sections.push({ title: 'Manajemen', items: manajemen });

  return sections;
});

const handleSwitchBranch = (e) => {
  if (e.target.value) router.post('/branches/switch', { branch_id: e.target.value });
};

const handleLogout = () => {
  router.post('/logout');
};
</script>

<template>
  <div 
    class="min-h-screen bg-slate-100 flex font-sans text-slate-800"
    :class="{ 'lg:h-screen lg:overflow-hidden': page.url.startsWith('/pos') }"
  >
    <!-- Mobile Backdrop -->
    <div 
      v-if="mobileOpen" 
      @click="mobileOpen = false" 
      class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
    ></div>

    <!-- Left Sidebar (Desktop Fixed + Mobile Slide-out Drawer) -->
    <aside 
      class="fixed inset-y-0 left-0 z-50 flex flex-col bg-white border-r border-slate-200 transition-all duration-300 shadow-sm"
      :class="[
        mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        isCollapsed ? 'lg:w-20' : 'lg:w-64',
        'w-72'
      ]"
    >
      <!-- Brand & Collapse Header -->
      <div 
        class="border-b border-slate-100 transition-all duration-300"
        :class="isCollapsed ? 'py-3.5 px-2 flex flex-col items-center justify-center gap-2' : 'h-16 flex items-center justify-between px-4'"
      >
        <template v-if="!isCollapsed">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-black text-lg shrink-0 shadow-md shadow-indigo-100">
              {{ tenant.brand_name?.charAt(0) || 'L' }}
            </div>
            <div class="min-w-0 truncate">
              <div class="flex items-center gap-1.5">
                <span class="font-black text-slate-900 tracking-tight text-sm truncate">{{ tenant.brand_name }}</span>
                <span class="text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0">
                  {{ tenant.package_plan }}
                </span>
              </div>
              <!-- Branch Selector -->
              <div class="flex items-center gap-1 text-[11px] text-slate-500 font-medium truncate mt-0.5">
                <Store class="w-3 h-3 text-slate-400 shrink-0" />
                <select 
                  v-if="isOwner && availableBranches.length > 1"
                  :value="branch.id"
                  @change="handleSwitchBranch"
                  class="bg-transparent border-none p-0 text-[11px] font-bold text-indigo-600 cursor-pointer focus:ring-0 truncate"
                >
                  <option v-for="b in availableBranches" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
                <span v-else class="truncate">{{ branch.name }}</span>
              </div>
            </div>
          </div>

          <!-- Toggle Collapse Button (Desktop) -->
          <button 
            @click="isCollapsed = true" 
            class="hidden lg:flex p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
            title="Ciutkan Sidebar"
          >
            <ChevronLeft class="w-4 h-4" />
          </button>
          <!-- Close Drawer Button (Mobile) -->
          <button @click="mobileOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700">
            <X class="w-5 h-5" />
          </button>
        </template>

        <!-- Collapsed Header (Symmetric Vertical Stack) -->
        <template v-else>
          <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-black text-lg shadow-md shadow-indigo-100">
            {{ tenant.brand_name?.charAt(0) || 'L' }}
          </div>
          <button 
            @click="isCollapsed = false" 
            class="w-8 h-6 rounded-md text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center transition-colors cursor-pointer"
            title="Perluas Sidebar"
          >
            <ChevronRight class="w-4 h-4" />
          </button>
        </template>
      </div>

      <!-- Navigation Links (Grouped with Dividers) -->
      <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-3">
        <div v-for="(section, sIdx) in navSections" :key="section.title">
          <div v-if="sIdx > 0 && isCollapsed" class="my-2 border-t border-slate-100 mx-2"></div>
          <div 
            v-if="!isCollapsed" 
            class="px-3 pt-1 pb-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400"
          >
            {{ section.title }}
          </div>

          <div class="space-y-1">
            <Link 
              v-for="item in section.items" 
              :key="item.name" 
              :href="item.href"
              @click="mobileOpen = false"
              class="relative rounded-xl font-bold text-xs transition-all flex items-center"
              :class="[
                isCollapsed ? 'w-11 h-11 mx-auto justify-center' : 'px-3 py-2.5 gap-3 min-h-[44px]',
                item.current ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
              ]"
              :title="item.name"
            >
              <component :is="item.icon" class="w-5 h-5 shrink-0" :class="item.current ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'" />
              <span v-if="!isCollapsed" class="truncate">{{ item.name }}</span>
            </Link>
          </div>
        </div>
      </nav>

      <!-- User Profile & Logout Footer -->
      <div class="border-t border-slate-100 bg-slate-50/50 transition-all duration-300">
        <!-- Expanded Footer -->
        <div v-if="!isCollapsed" class="p-3.5 flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center shrink-0 text-xs">
            {{ user.name?.charAt(0) || 'U' }}
          </div>
          <div class="min-w-0 flex-1 truncate">
            <div class="text-xs font-bold text-slate-900 truncate">{{ user.name }}</div>
            <div class="text-[10px] uppercase font-bold text-indigo-600 tracking-wider truncate">{{ user.role }}</div>
          </div>
          <button 
            @click="handleLogout"
            class="p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors shrink-0 cursor-pointer min-h-[36px] min-w-[36px] flex items-center justify-center"
            title="Keluar"
          >
            <LogOut class="w-4 h-4" />
          </button>
        </div>

        <!-- Collapsed Footer (Symmetric Vertical Stack) -->
        <div v-else class="py-3 px-2 flex flex-col items-center gap-2">
          <div 
            class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs shadow-2xs"
            :title="`${user.name} (${user.role})`"
          >
            {{ user.name?.charAt(0) || 'U' }}
          </div>
          <button 
            @click="handleLogout"
            class="w-10 h-10 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 active:scale-95 transition-all flex items-center justify-center cursor-pointer"
            title="Keluar dari Sistem"
          >
            <LogOut class="w-4 h-4" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div 
      class="flex-1 flex flex-col min-w-0 transition-all duration-300"
      :class="[
        isCollapsed ? 'lg:pl-20' : 'lg:pl-64',
        page.url.startsWith('/pos') ? 'lg:h-screen lg:overflow-hidden' : ''
      ]"
    >
      <!-- Mobile Top Bar Header -->
      <header class="lg:hidden h-14 bg-white border-b border-slate-200 px-4 flex items-center justify-between sticky top-0 z-30 shrink-0">
        <div class="flex items-center gap-3">
          <button @click="mobileOpen = true" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer">
            <Menu class="w-6 h-6" />
          </button>
          <span class="font-black text-slate-900 text-sm truncate">{{ tenant.brand_name }}</span>
        </div>
        <div class="text-xs font-bold text-slate-500">{{ branch.name }}</div>
      </header>

      <!-- Floating Toast Notifications -->
      <ToastNotification />

      <!-- Main Content Slot -->
      <main 
        class="flex-1 flex flex-col transition-all duration-200 min-h-0"
        :class="page.url.startsWith('/pos') ? 'p-2 sm:p-3 lg:p-3.5 xl:p-4 lg:h-full lg:overflow-hidden' : 'p-4 sm:p-6 lg:p-8'"
      >
        <slot />
      </main>
    </div>
  </div>
</template>