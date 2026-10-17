<script setup>
import { ref, computed } from 'vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import { 
  Store, 
  ShoppingBag, 
  Layers, 
  Users, 
  Wallet, 
  FileText, 
  Settings, 
  Menu, 
  X, 
  CheckCircle2, 
  AlertCircle, 
  LogOut, 
  Building2, 
  ChevronDown, 
  Coins 
} from '@lucide/vue';

const page = usePage();
const mobileMenuOpen = ref(false);

const tenant = computed(() => page.props.tenant || { brand_name: 'Smart Laundry', package_plan: 'starter' });
const branch = computed(() => page.props.active_branch || { name: 'Cabang Utama' });
const availableBranches = computed(() => page.props.available_branches || []);
const user = computed(() => page.props.auth?.user || { name: 'Kasir', role: 'kasir' });
const can = computed(() => page.props.auth?.can || {});
const configs = computed(() => page.props.configs || {});
const flash = computed(() => page.props.flash || {});

const isOwner = computed(() => user.value.role === 'owner');

const navItems = computed(() => {
  const items = [];

  if (can.value.access_pos !== false) {
    items.push({ name: 'Kasir POS', href: '/pos', icon: ShoppingBag, current: page.url.startsWith('/pos') });
  }

  items.push({ name: 'Pelacakan Order', href: '/orders', icon: Layers, current: page.url.startsWith('/orders') });

  if (can.value.manage_branches) {
    items.push({ name: 'Cabang', href: '/branches', icon: Building2, current: page.url.startsWith('/branches') });
  }

  if (can.value.manage_staff) {
    items.push({ name: 'Karyawan', href: '/staff', icon: Users, current: page.url.startsWith('/staff') });
  }

  if ((configs.value.enable_expenses === '1' || configs.value.enable_expenses === 1) && can.value.access_expenses) {
    items.push({ name: 'Pengeluaran', href: '/expenses', icon: Wallet, current: page.url.startsWith('/expenses') });
  }

  if (can.value.access_pos !== false) {
    items.push({ name: 'Shift Kasir', href: '/shifts', icon: Coins, current: page.url.startsWith('/shifts') });
  }

  if (can.value.access_reports) {
    items.push({ name: 'Laporan', href: '/reports', icon: FileText, current: page.url.startsWith('/reports') });
  }

  return items;
});

const handleSwitchBranch = (e) => {
  const bId = e.target.value;
  if (bId) {
    router.post('/branches/switch', { branch_id: bId });
  }
};

const handleLogout = () => {
  router.post('/logout');
};
</script>

<template>
  <div class="min-h-screen bg-slate-100 flex flex-col font-sans">
    <!-- Top Bar Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
          <!-- Left: Brand & Mobile Toggle -->
          <div class="flex items-center gap-3">
            <button 
              @click="mobileMenuOpen = !mobileMenuOpen" 
              class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 min-h-[44px] min-w-[44px] flex items-center justify-center"
              aria-label="Toggle Navigation"
            >
              <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
              <X v-else class="w-6 h-6" />
            </button>
            <div class="flex items-center gap-2">
              <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-md shadow-indigo-200">
                {{ tenant.brand_name?.charAt(0) || 'L' }}
              </div>
              <div>
                <div class="flex items-center gap-2">
                  <span class="font-extrabold text-slate-900 tracking-tight text-base sm:text-lg">{{ tenant.brand_name }}</span>
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ tenant.package_plan }}
                  </span>
                </div>
                <!-- Branch Selector / Indicator -->
                <div class="flex items-center gap-1 text-xs text-slate-500 font-medium">
                  <Store class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                  <select 
                    v-if="isOwner && availableBranches.length > 1"
                    :value="branch.id"
                    @change="handleSwitchBranch"
                    class="bg-transparent border-none p-0 text-xs font-bold text-indigo-600 cursor-pointer focus:ring-0"
                  >
                    <option v-for="b in availableBranches" :key="b.id" :value="b.id">
                      {{ b.name }}
                    </option>
                  </select>
                  <span v-else class="truncate max-w-[140px]">{{ branch.name }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Desktop Navigation -->
          <nav class="hidden lg:flex items-center gap-1">
            <Link 
              v-for="item in navItems" 
              :key="item.name" 
              :href="item.href"
              class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-bold transition-all min-h-[40px]"
              :class="item.current ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'"
            >
              <component :is="item.icon" class="w-4 h-4" />
              <span>{{ item.name }}</span>
            </Link>
          </nav>

          <!-- Right: User Badge & Logout -->
          <div class="flex items-center gap-2 sm:gap-3">
            <div class="text-right hidden sm:block">
              <div class="text-xs font-bold text-slate-800">{{ user.name }}</div>
              <div class="text-[10px] uppercase font-bold text-indigo-600 tracking-wide">{{ user.role }}</div>
            </div>
            <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-sm border border-slate-200">
              {{ user.name?.charAt(0) || 'U' }}
            </div>
            <button 
              @click="handleLogout"
              class="p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all min-h-[40px] min-w-[40px] flex items-center justify-center"
              title="Keluar (Logout)"
            >
              <LogOut class="w-4 h-4" />
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Dropdown Navigation -->
      <div v-if="mobileMenuOpen" class="lg:hidden border-t border-slate-200 bg-white px-4 pt-2 pb-4 space-y-1">
        <Link 
          v-for="item in navItems" 
          :key="item.name" 
          :href="item.href"
          @click="mobileMenuOpen = false"
          class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all min-h-[44px]"
          :class="item.current ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-slate-100'"
        >
          <component :is="item.icon" class="w-4 h-4" />
          <span>{{ item.name }}</span>
        </Link>
      </div>
    </header>

    <!-- Flash Messages -->
    <div v-if="flash.success || flash.error" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
      <div v-if="flash.success" class="flex items-center gap-2 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold shadow-2xs">
        <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
        <span>{{ flash.success }}</span>
      </div>
      <div v-if="flash.error" class="flex items-center gap-2 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold shadow-2xs">
        <AlertCircle class="w-4 h-4 text-rose-600 shrink-0" />
        <span>{{ flash.error }}</span>
      </div>
    </div>

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8">
      <slot />
    </main>
  </div>
</template>