<script setup>
import { computed } from 'vue';
import { Wallet, Banknote, CreditCard } from '@lucide/vue';

const props = defineProps({
  metrics: {
    type: Object,
    default: () => ({}),
  },
});

const cash = computed(() => Number(props.metrics.cash_omset || 0));
const nonCash = computed(() => Number(props.metrics.non_cash_omset || 0));
const total = computed(() => cash.value + nonCash.value);

const cashPercent = computed(() => total.value > 0 ? Math.round((cash.value / total.value) * 100) : 0);
const nonCashPercent = computed(() => total.value > 0 ? Math.round((nonCash.value / total.value) * 100) : 0);
</script>

<template>
  <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-sm space-y-4">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
          <Wallet class="w-4.5 h-4.5" />
        </div>
        <div>
          <h3 class="font-semibold text-slate-800 text-sm">Komposisi Metode Pembayaran</h3>
          <p class="text-[11px] text-slate-400">Distribusi kas masuk tunai vs transfer/QRIS</p>
        </div>
      </div>
      <div class="text-right">
        <span class="text-xs sm:text-sm font-semibold text-slate-800 tabular-nums">
          Rp {{ total.toLocaleString('id-ID') }}
        </span>
        <span class="text-[10px] text-slate-400 block font-medium">Total Kas Diterima</span>
      </div>
    </div>

    <!-- Progress Bar -->
    <div class="h-2.5 w-full bg-slate-100 rounded-full overflow-hidden flex">
      <div 
        class="bg-indigo-600 h-full transition-all duration-300" 
        :style="{ width: `${cashPercent}%` }"
        :title="`Tunai: ${cashPercent}%`"
      ></div>
      <div 
        class="bg-sky-400 h-full transition-all duration-300" 
        :style="{ width: `${nonCashPercent}%` }"
        :title="`Non-Tunai: ${nonCashPercent}%`"
      ></div>
    </div>

    <!-- Legend & Amounts -->
    <div class="grid grid-cols-2 gap-3 pt-1">
      <div class="p-3 rounded-xl bg-indigo-50/50 border border-indigo-100/80 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <Banknote class="w-4 h-4 text-indigo-600 shrink-0" />
          <div>
            <div class="text-[10px] font-semibold text-indigo-900 uppercase tracking-wider">Uang Tunai (Cash)</div>
            <div class="text-xs sm:text-sm font-semibold text-indigo-700 tabular-nums">Rp {{ cash.toLocaleString('id-ID') }}</div>
          </div>
        </div>
        <span class="text-xs font-semibold text-indigo-600 bg-white px-2 py-0.5 rounded-lg border border-indigo-100 tabular-nums">
          {{ cashPercent }}%
        </span>
      </div>

      <div class="p-3 rounded-xl bg-sky-50/50 border border-sky-100/80 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <CreditCard class="w-4 h-4 text-sky-600 shrink-0" />
          <div>
            <div class="text-[10px] font-semibold text-sky-900 uppercase tracking-wider">Transfer & QRIS</div>
            <div class="text-xs sm:text-sm font-semibold text-sky-700 tabular-nums">Rp {{ nonCash.toLocaleString('id-ID') }}</div>
          </div>
        </div>
        <span class="text-xs font-semibold text-sky-600 bg-white px-2 py-0.5 rounded-lg border border-sky-100 tabular-nums">
          {{ nonCashPercent }}%
        </span>
      </div>
    </div>
  </div>
</template>
