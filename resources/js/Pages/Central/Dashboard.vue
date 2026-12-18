<script setup>
import { Link } from '@inertiajs/vue3';
import CentralLayout from '@/Layouts/CentralLayout.vue';
import { AppDataTable } from '@/Components/UI';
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

const recentColumns = [
  { key: 'name', label: 'Brand Laundry', class: 'text-slate-400' },
  { key: 'domain', label: 'Domain', class: 'text-slate-400' },
  { key: 'plan', label: 'Paket', class: 'text-slate-400' },
  { key: 'max_branches', label: 'Maks Cabang', class: 'text-slate-400' },
  { key: 'status', label: 'Status', class: 'text-slate-400' },
];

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
      <AppDataTable
        :columns="recentColumns"
        :rows="recent_tenants || []"
        wrapper-class="bg-slate-900 border-slate-800 rounded-3xl shadow-xl"
        header-class="bg-slate-950/60 border-b border-slate-800"
        body-class="divide-slate-800/60"
        row-class="hover:bg-slate-800/40"
        empty-title="Belum ada brand terdaftar"
        empty-description="Brand laundry terbaru akan muncul di sini."
      >
        <template #toolbar>
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-white">Brand Laundry Terbaru</h3>
            <Link href="/superadmin/tenants" class="text-xs font-semibold text-indigo-400 hover:text-indigo-300 flex items-center gap-1">
              <span>Lihat Semua</span>
              <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>
        </template>

        <template #cell-name="{ row: t }">
          <span class="font-semibold text-white text-sm">{{ t.name }}</span>
        </template>

        <template #cell-domain="{ row: t }">
          <a
            :href="'http://' + (t.domains[0]?.domain || t.id) + ':8000'"
            target="_blank"
            class="font-mono text-indigo-400 hover:underline flex items-center gap-1"
          >
            <span>{{ t.domains[0]?.domain || '-' }}</span>
            <ExternalLink class="w-3 h-3" />
          </a>
        </template>

        <template #cell-plan="{ row: t }">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-indigo-950 text-indigo-300 border border-indigo-800">
            {{ t.plan }}
          </span>
        </template>

        <template #cell-max_branches="{ row: t }">
          <span class="text-slate-300 font-mono tabular-nums">{{ t.max_branches }} Cabang</span>
        </template>

        <template #cell-status="{ row: t }">
          <span
            class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
            :class="t.is_active ? 'bg-emerald-950 text-emerald-400 border border-emerald-800' : 'bg-rose-950 text-rose-400 border border-rose-800'"
          >
            {{ t.is_active ? 'Aktif' : 'Suspended' }}
          </span>
        </template>
      </AppDataTable>
    </div>
  </CentralLayout>
</template>