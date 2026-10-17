<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import { 
  FileText, 
  Calendar, 
  Printer, 
  TrendingUp, 
  TrendingDown, 
  Wallet, 
  CreditCard, 
  Sparkles, 
  CheckCircle2, 
  PieChart 
} from '@lucide/vue';

const props = defineProps({
  metrics: Object,
  service_breakdown: Array,
  filters: Object,
});

const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');

const applyFilters = () => {
  router.get('/reports', {
    start_date: startDate.value || undefined,
    end_date: endDate.value || undefined,
  }, { preserveState: true, replace: true });
};

const handlePrint = () => {
  window.print();
};
</script>

<template>
  <TenantLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Laporan Keuangan & Laba/Rugi</h1>
          <p class="text-sm text-slate-500 mt-1">Analisis omzet penjualan, biaya operasional, dan performa layanan cabang</p>
        </div>
        <div class="flex items-center gap-2">
          <button 
            @click="handlePrint"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs shadow-2xs transition-all min-h-[44px] cursor-pointer"
          >
            <Printer class="w-4 h-4" />
            <span>Cetak / PDF</span>
          </button>
        </div>
      </div>

      <!-- Date Range Filter -->
      <div class="bg-white p-4 rounded-3xl border border-slate-200 shadow-2xs flex flex-wrap gap-3 items-center justify-between">
        <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-700">
          <span>Periode:</span>
          <input v-model="startDate" type="date" class="px-3 py-2 rounded-xl border border-slate-200 text-xs min-h-[40px]" />
          <span>s/d</span>
          <input v-model="endDate" type="date" class="px-3 py-2 rounded-xl border border-slate-200 text-xs min-h-[40px]" />
          <button 
            @click="applyFilters"
            class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs shadow-xs min-h-[40px] cursor-pointer"
          >
            Terapkan Filter
          </button>
        </div>
      </div>

      <!-- Core Financial KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Omzet Kotor -->
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-2xs space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs uppercase font-extrabold text-slate-400">Total Omzet (Kotor)</span>
            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
              <TrendingUp class="w-4 h-4" />
            </div>
          </div>
          <div class="text-2xl font-black text-slate-900">
            Rp {{ Number(metrics.total_omset || 0).toLocaleString('id-ID') }}
          </div>
          <span class="text-xs text-slate-500 block">{{ metrics.total_orders }} Transaksi Terdaftar</span>
        </div>

        <!-- Biaya Operasional -->
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-2xs space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs uppercase font-extrabold text-slate-400">Biaya Operasional</span>
            <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
              <TrendingDown class="w-4 h-4" />
            </div>
          </div>
          <div class="text-2xl font-black text-rose-600">
            Rp {{ Number(metrics.total_expenses || 0).toLocaleString('id-ID') }}
          </div>
          <span class="text-xs text-slate-500 block">Deterjen, listrik & operasional</span>
        </div>

        <!-- Laba Bersih -->
        <div 
          class="p-5 rounded-3xl border shadow-2xs space-y-2"
          :class="metrics.net_profit >= 0 ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/70 border-rose-200'"
        >
          <div class="flex items-center justify-between">
            <span class="text-xs uppercase font-extrabold" :class="metrics.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-700'">
              Laba Bersih Operasional
            </span>
            <div class="w-9 h-9 rounded-xl bg-white text-emerald-600 flex items-center justify-center shadow-2xs">
              <Sparkles class="w-4 h-4" />
            </div>
          </div>
          <div class="text-2xl font-black" :class="metrics.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-700'">
            Rp {{ Number(metrics.net_profit || 0).toLocaleString('id-ID') }}
          </div>
          <span class="text-xs text-slate-600 block">Omzet dikurangi pengeluaran</span>
        </div>

        <!-- Komposisi Pembayaran -->
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-2xs space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs uppercase font-extrabold text-slate-400">Metode Pembayaran</span>
            <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
              <Wallet class="w-4 h-4" />
            </div>
          </div>
          <div class="space-y-1 text-xs pt-1">
            <div class="flex justify-between">
              <span class="text-slate-500">Tunai:</span>
              <span class="font-extrabold text-slate-900">Rp {{ Number(metrics.cash_omset || 0).toLocaleString('id-ID') }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-slate-500">Non-Tunai:</span>
              <span class="font-extrabold text-indigo-600">Rp {{ Number(metrics.non_cash_omset || 0).toLocaleString('id-ID') }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Service Categories Breakdown -->
      <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-2xs space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
            <PieChart class="w-5 h-5 text-indigo-600" />
            <span>Kontribusi Omzet Berdasarkan Kategori Layanan</span>
          </h3>
        </div>

        <div class="divide-y divide-slate-100">
          <div v-for="cat in service_breakdown" :key="cat.category_name" class="py-3.5 flex items-center justify-between">
            <div>
              <div class="font-extrabold text-slate-900 text-sm">{{ cat.category_name }}</div>
              <span class="text-xs text-slate-400">{{ cat.item_count }} order terselesaikan</span>
            </div>
            <div class="text-right">
              <div class="font-black text-slate-900 text-base">
                Rp {{ Number(cat.total_revenue).toLocaleString('id-ID') }}
              </div>
              <span class="text-[11px] text-indigo-600 font-bold">
                {{ metrics.total_omset > 0 ? Math.round((Number(cat.total_revenue) / Number(metrics.total_omset)) * 100) : 0 }}% dari Total Omzet
              </span>
            </div>
          </div>
          <div v-if="service_breakdown.length === 0" class="py-8 text-center text-slate-400 text-xs italic">
            Belum ada transaksi tercatat pada periode ini
          </div>
        </div>
      </div>
    </div>
  </TenantLayout>
</template>