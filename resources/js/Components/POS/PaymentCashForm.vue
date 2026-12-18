<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: Number, default: 0 },
  paymentStatus: { type: String, default: 'lunas' },
  effectiveGrandTotal: { type: Number, default: 0 },
  change: { type: Number, default: 0 },
  remainingDue: { type: Number, default: 0 },
});

const emit = defineEmits(['update:modelValue']);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const setAmount = (amt) => { emit('update:modelValue', amt); };

const smartPresets = computed(() => {
  const total = props.effectiveGrandTotal;
  if (!total || total <= 0) return [50000, 100000];

  if (props.paymentStatus === 'dp') {
    const half = Math.round(total * 0.5);
    const presets = [];
    if (half > 0 && half < total) presets.push(half);
    [20000, 50000, 100000].forEach(amt => {
      if (amt < total && !presets.includes(amt)) presets.push(amt);
    });
    return presets.slice(0, 3);
  }

  // Mode Lunas:
  const set = new Set();
  const next10k = Math.ceil(total / 10000) * 10000;
  if (next10k > total) set.add(next10k);

  const next50k = Math.ceil(total / 50000) * 50000;
  if (next50k > total) set.add(next50k);

  const next100k = Math.ceil(total / 100000) * 100000;
  if (next100k > total) set.add(next100k);

  if (set.size < 2) {
    set.add(next100k + 50000);
  }

  return Array.from(set).sort((a, b) => a - b).slice(0, 3);
});
</script>

<template>
  <div class="space-y-3 min-h-[178px] flex flex-col justify-between">
    <div class="space-y-2.5">
      <div>
        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">
          {{ paymentStatus === 'dp' ? 'Nominal Uang Muka (DP)' : 'Uang Tunai Diterima' }}
        </label>
        <div class="relative">
          <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">Rp</span>
          <input
            :value="modelValue"
            @input="$emit('update:modelValue', Number($event.target.value))"
            type="number"
            inputmode="decimal"
            class="w-full pl-11 pr-4 py-2 text-lg sm:text-xl font-bold tabular-nums rounded-xl border border-slate-300 bg-white focus:outline-hidden focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100"
            placeholder="0"
          />
        </div>
      </div>

      <!-- Quick Presets -->
      <div class="flex flex-wrap gap-1.5">
        <button
          type="button"
          @click="setAmount(effectiveGrandTotal)"
          class="px-2.5 py-1.5 rounded-lg bg-indigo-50 border border-indigo-200/80 hover:bg-indigo-100 text-xs font-bold text-indigo-700 min-h-[34px] transition-colors cursor-pointer"
        >
          Uang Pas
        </button>
        <button
          v-for="amt in smartPresets"
          :key="amt"
          type="button"
          @click="setAmount(amt)"
          class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200/70 text-xs font-semibold text-slate-700 min-h-[34px] transition-colors cursor-pointer"
        >
          {{ formatCurrency(amt) }}
        </button>
      </div>
    </div>

    <!-- Feedback Kembalian / Sisa DP -->
    <div v-if="paymentStatus === 'lunas'" class="p-2.5 sm:p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-between">
      <span class="text-xs font-medium text-emerald-800">Kembalian:</span>
      <span class="text-base font-bold text-emerald-600 tabular-nums">{{ formatCurrency(change) }}</span>
    </div>
    <div v-if="paymentStatus === 'dp'" class="p-2.5 sm:p-3 rounded-xl bg-amber-50 border border-amber-200/80 flex items-center justify-between">
      <span class="text-xs font-semibold text-amber-800">Sisa Saat Ambil:</span>
      <span class="text-base font-bold text-amber-900 tabular-nums">{{ formatCurrency(remainingDue) }}</span>
    </div>
  </div>
</template>
