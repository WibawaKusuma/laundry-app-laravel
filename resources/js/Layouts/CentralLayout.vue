<script setup>
import { computed } from 'vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import { 
  Building2, 
  LayoutDashboard, 
  Layers,
  ShieldCheck, 
  LogOut, 
  CheckCircle2, 
  AlertCircle 
} from '@lucide/vue';

const page = usePage();
const flash = computed(() => page.props.flash || {});

const navItems = [
  { name: 'Dashboard SaaS', href: '/superadmin/dashboard', icon: LayoutDashboard },
  { name: 'Kelola Tenant & Brand', href: '/superadmin/tenants', icon: Building2 },
  { name: 'Paket & Modul SaaS', href: '/superadmin/plans', icon: Layers },
];

const handleLogout = () => {
  router.post('/superadmin/logout');
};
</script>

<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans">
    <!-- Superadmin Header -->
    <header class="bg-slate-900 border-b border-slate-800 sticky top-0 z-30 shadow-lg">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
          <div class="flex items-center gap-4">
            <div class="flex items-center gap-2.5">
              <div class="w-10 h-10 rounded-2xl bg-linear-to-tr from-indigo-500 to-purple-600 text-white flex items-center justify-center font-black text-xl shadow-md shadow-indigo-500/20">
                S
              </div>
              <div>
                <span class="font-black text-white tracking-tight text-base sm:text-lg block">Smart Laundry Central</span>
                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-400">SaaS Multi-Tenant Portal</span>
              </div>
            </div>

            <!-- Nav -->
            <nav class="hidden md:flex items-center gap-1 ml-6">
              <Link 
                v-for="item in navItems" 
                :key="item.name" 
                :href="item.href"
                class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all min-h-[40px]"
                :class="page.url.startsWith(item.href) ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
              >
                <component :is="item.icon" class="w-4 h-4" />
                <span>{{ item.name }}</span>
              </Link>
            </nav>
          </div>

          <div class="flex items-center gap-3">
            <div class="text-right hidden sm:block">
              <div class="text-xs font-bold text-white">Superadmin</div>
              <div class="text-[10px] text-indigo-400 uppercase font-semibold">Master Admin</div>
            </div>
            <button 
              @click="handleLogout"
              class="p-2 rounded-xl text-slate-400 hover:text-rose-400 hover:bg-slate-800 transition-all min-h-[40px] min-w-[40px] flex items-center justify-center cursor-pointer"
              title="Keluar"
            >
              <LogOut class="w-4 h-4" />
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Flash Messages -->
    <div v-if="flash.success || flash.error" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
      <div v-if="flash.success" class="flex items-center gap-2 p-3.5 rounded-2xl bg-emerald-950/80 border border-emerald-800 text-emerald-300 text-xs font-semibold shadow-2xs">
        <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" />
        <span>{{ flash.success }}</span>
      </div>
      <div v-if="flash.error" class="flex items-center gap-2 p-3.5 rounded-2xl bg-rose-950/80 border border-rose-800 text-rose-300 text-xs font-semibold shadow-2xs">
        <AlertCircle class="w-4 h-4 text-rose-400 shrink-0" />
        <span>{{ flash.error }}</span>
      </div>
    </div>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8">
      <slot />
    </main>
  </div>
</template>