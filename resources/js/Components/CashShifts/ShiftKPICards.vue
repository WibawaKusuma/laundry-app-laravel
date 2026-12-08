<script setup>
import { Coins, CheckCircle2, Wallet, Scale } from '@lucide/vue';

defineProps({
  summary: {
    type: Object,
    required: true,
  },
});

const formatRupiah = (val) => Number(val || 0).toLocaleString('id-ID');
</script>

<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
        <Coins class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Total Shift Selesai</span>
        <span class="text-lg font-semibold text-slate-800 leading-tight tabular-nums">{{ summary.total_closed }} Shift</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <CheckCircle2 class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Rekonsiliasi Pas</span>
        <span class="text-lg font-semibold text-emerald-600 leading-tight tabular-nums">{{ summary.perfect_count }} Sempurna</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <Wallet class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Rata-rata Modal Awal</span>
        <span class="text-lg font-semibold text-amber-600 leading-tight tabular-nums">Rp {{ formatRupiah(summary.avg_starting) }}</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
        <Scale class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Net Akumulasi Selisih</span>
        <span 
          class="text-lg font-semibold leading-tight tabular-nums"
          :class="summary.net_difference === 0 ? 'text-slate-800' : summary.net_difference > 0 ? 'text-sky-600' : 'text-rose-600'"
        >
          {{ summary.net_difference >= 0 ? '+' : '' }}Rp {{ formatRupiah(summary.net_difference) }}
        </span>
      </div>
    </div>
  </div>
</template>
