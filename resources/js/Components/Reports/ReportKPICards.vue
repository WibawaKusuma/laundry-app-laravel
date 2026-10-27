<script setup>
import { TrendingUp, TrendingDown, Sparkles, AlertCircle } from '@lucide/vue';

defineProps({
  metrics: {
    type: Object,
    default: () => ({}),
  },
});
</script>

<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <!-- Card 1: Total Omzet Kotor -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
        <TrendingUp class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Omzet (Kotor)</span>
        <span class="text-base font-bold text-slate-800 leading-tight">
          Rp {{ Number(metrics.total_omset || 0).toLocaleString('id-ID') }}
        </span>
      </div>
    </div>

    <!-- Card 2: Biaya Operasional -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
        <TrendingDown class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Biaya Operasional</span>
        <span class="text-base font-bold text-rose-600 leading-tight">
          Rp {{ Number(metrics.total_expenses || 0).toLocaleString('id-ID') }}
        </span>
      </div>
    </div>

    <!-- Card 3: Laba Bersih Operasional -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div 
        class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0"
        :class="(metrics.net_profit || 0) >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'"
      >
        <Sparkles class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Laba Bersih</span>
        <span 
          class="text-base font-bold leading-tight"
          :class="(metrics.net_profit || 0) >= 0 ? 'text-emerald-600' : 'text-rose-600'"
        >
          Rp {{ Number(metrics.net_profit || 0).toLocaleString('id-ID') }}
        </span>
      </div>
    </div>

    <!-- Card 4: Piutang / Belum Lunas -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <AlertCircle class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Piutang / Belum Lunas</span>
        <span class="text-base font-bold text-amber-600 leading-tight">
          Rp {{ Number(metrics.unpaid_omset || 0).toLocaleString('id-ID') }}
        </span>
      </div>
    </div>
  </div>
</template>
