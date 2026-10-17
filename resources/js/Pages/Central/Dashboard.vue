<script setup>
import { Link } from '@inertiajs/vue3';
import CentralLayout from '@/Layouts/CentralLayout.vue';
import { 
  Building2, 
  TrendingUp, 
  Users, 
  Sparkles, 
  AlertTriangle, 
  CheckCircle2, 
  ArrowRight, 
  ExternalLink 
} from '@lucide/vue';

defineProps({
  metrics: Object,
  recent_tenants: Array,
});
</script>

<template>
  <CentralLayout>
    <div class="space-y-8">
      <!-- Welcome Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-3xl font-black text-white tracking-tight">Ringkasan Eksekutif SaaS</h1>
          <p class="text-sm text-slate-400 mt-1">Metrik pertumbuhan brand laundry, performa langganan & MRR</p>
        </div>
        <Link 
          href="/superadmin/tenants"
          class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold text-sm shadow-lg shadow-indigo-600/30 transition-all active:scale-95 min-h-[48px]"
        >
          <Building2 class="w-4 h-4" />
          <span>Kelola Semua Tenant</span>
        </Link>
      </div>

      <!-- KPI Metrics Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- MRR -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-lg space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Monthly Recurring Revenue</span>
            <div class="w-9 h-9 rounded-xl bg-indigo-950 text-indigo-400 flex items-center justify-center">
              <TrendingUp class="w-4 h-4" />
            </div>
          </div>
          <div class="text-2xl font-black text-white">
            Rp {{ Number(metrics.mrr || 0).toLocaleString('id-ID') }}
          </div>
          <span class="text-xs text-slate-400 block">Estimasi omzet SaaS bulanan</span>
        </div>

        <!-- Total Brands -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-lg space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Brand Laundry</span>
            <div class="w-9 h-9 rounded-xl bg-slate-800 text-slate-300 flex items-center justify-center">
              <Building2 class="w-4 h-4" />
            </div>
          </div>
          <div class="text-2xl font-black text-white">
            {{ metrics.total_tenants }}
          </div>
          <span class="text-xs text-emerald-400 block">{{ metrics.active_tenants }} Aktif / {{ metrics.suspended_tenants }} Ditangguhkan</span>
        </div>

        <!-- Paket Starter vs Bisnis -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-lg space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Distribusi Paket</span>
            <div class="w-9 h-9 rounded-xl bg-slate-800 text-slate-300 flex items-center justify-center">
              <Sparkles class="w-4 h-4" />
            </div>
          </div>
          <div class="text-sm font-bold text-slate-200 space-y-1">
            <div class="flex justify-between">
              <span class="text-slate-400">Starter:</span>
              <span class="text-white">{{ metrics.starter_count }} Brand</span>
            </div>
            <div class="flex justify-between">
              <span class="text-slate-400">Bisnis:</span>
              <span class="text-white">{{ metrics.bisnis_count }} Brand</span>
            </div>
          </div>
        </div>

        <!-- Enterprise -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-lg space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-purple-400">Paket Enterprise</span>
            <div class="w-9 h-9 rounded-xl bg-purple-950 text-purple-400 flex items-center justify-center">
              <Sparkles class="w-4 h-4" />
            </div>
          </div>
          <div class="text-2xl font-black text-purple-300">
            {{ metrics.enterprise_count }}
          </div>
          <span class="text-xs text-slate-400 block">Unlimited cabang outlet</span>
        </div>
      </div>

      <!-- Recent Tenants Table -->
      <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-black text-white">Brand Laundry Terbaru</h3>
          <Link href="/superadmin/tenants" class="text-xs font-bold text-indigo-400 hover:text-indigo-300 flex items-center gap-1">
            <span>Lihat Semua</span>
            <ArrowRight class="w-3.5 h-3.5" />
          </Link>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-800 text-slate-400 font-bold uppercase">
              <tr>
                <th class="p-3">Brand Laundry</th>
                <th class="p-3">Domain</th>
                <th class="p-3">Paket</th>
                <th class="p-3">Maks Cabang</th>
                <th class="p-3">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
              <tr v-for="t in recent_tenants" :key="t.id" class="hover:bg-slate-800/40">
                <td class="p-3 font-extrabold text-white text-sm">{{ t.name }}</td>
                <td class="p-3">
                  <a 
                    :href="'http://' + (t.domains[0]?.domain || t.id) + ':8000'" 
                    target="_blank"
                    class="font-mono text-indigo-400 hover:underline flex items-center gap-1"
                  >
                    <span>{{ t.domains[0]?.domain || '-' }}</span>
                    <ExternalLink class="w-3 h-3" />
                  </a>
                </td>
                <td class="p-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-950 text-indigo-300 border border-indigo-800">
                    {{ t.plan }}
                  </span>
                </td>
                <td class="p-3 text-slate-300 font-mono">{{ t.max_branches }} Cabang</td>
                <td class="p-3">
                  <span 
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                    :class="t.is_active ? 'bg-emerald-950 text-emerald-400 border border-emerald-800' : 'bg-rose-950 text-rose-400 border border-rose-800'"
                  >
                    {{ t.is_active ? 'Aktif' : 'Suspended' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </CentralLayout>
</template>