<script setup>
import { TrendingDown, Receipt, Calendar, CreditCard } from '@lucide/vue';

defineProps({
  summary: {
    type: Object,
    default: () => ({}),
  },
});
</script>

<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <!-- Card 1: Total Bulan Ini -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
        <TrendingDown class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Biaya Bulan Ini</span>
        <span class="text-lg font-semibold text-rose-600 leading-tight tabular-nums">
          Rp {{ Number(summary.total_month || 0).toLocaleString('id-ID') }}
        </span>
      </div>
    </div>

    <!-- Card 2: Pengeluaran Hari Ini -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <Calendar class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Biaya Hari Ini</span>
        <span class="text-lg font-semibold text-slate-800 leading-tight tabular-nums">
          Rp {{ Number(summary.total_today || 0).toLocaleString('id-ID') }}
        </span>
      </div>
    </div>

    <!-- Card 3: Total Transaksi -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
        <Receipt class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Total Transaksi</span>
        <span class="text-lg font-semibold text-slate-800 leading-tight tabular-nums">
          {{ summary.count_month || 0 }} Entri
        </span>
      </div>
    </div>

    <!-- Card 4: Rata-rata per Nota -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
        <CreditCard class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Rata-Rata per Nota</span>
        <span class="text-lg font-semibold text-sky-600 leading-tight tabular-nums">
          Rp {{ Number(summary.avg_month || 0).toLocaleString('id-ID') }}
        </span>
      </div>
    </div>
  </div>
</template>
