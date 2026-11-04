<script setup>
const props = defineProps({
  modelValue: { type: Number, default: 0 },
  paymentStatus: { type: String, default: 'lunas' },
  effectiveGrandTotal: { type: Number, default: 0 },
  change: { type: Number, default: 0 },
  remainingDue: { type: Number, default: 0 },
});

const emit = defineEmits(['update:modelValue']);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const setExactPayment = () => { emit('update:modelValue', props.effectiveGrandTotal); };
const setPresetAmount = (amt) => { emit('update:modelValue', amt); };
</script>

<template>
  <div class="space-y-2.5 pt-0.5">
    <div>
      <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">
        {{ paymentStatus === 'dp' ? 'Nominal Uang Muka (DP)' : 'Uang Diterima (Rp)' }}
      </label>
      <div class="relative">
        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">Rp</span>
        <input
          :value="modelValue"
          @input="$emit('update:modelValue', Number($event.target.value))"
          type="number"
          class="w-full pl-10 pr-4 py-2 text-lg sm:text-xl font-bold rounded-xl border border-slate-300 bg-white focus:outline-hidden focus:border-indigo-600"
        />
      </div>
    </div>
    <div class="flex flex-wrap gap-1.5">
      <button type="button" @click="setExactPayment" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-semibold text-slate-700 min-h-[34px] transition-colors cursor-pointer">
        Uang Pas
      </button>
      <button
        v-for="amt in [20000, 50000, 100000]"
        :key="amt"
        type="button"
        @click="setPresetAmount(amt)"
        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-semibold text-slate-700 min-h-[34px] transition-colors cursor-pointer"
      >
        {{ formatCurrency(amt) }}
      </button>
    </div>
    <div v-if="paymentStatus === 'lunas'" class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-100 flex items-center justify-between">
      <span class="text-xs font-medium text-emerald-800">Kembalian:</span>
      <span class="text-base font-extrabold text-emerald-600">{{ formatCurrency(change) }}</span>
    </div>
    <div v-if="paymentStatus === 'dp'" class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/80 flex items-center justify-between">
      <span class="text-xs font-semibold text-amber-800">Sisa Saat Ambil:</span>
      <span class="text-base font-bold text-amber-900">{{ formatCurrency(remainingDue) }}</span>
    </div>
  </div>
</template>
