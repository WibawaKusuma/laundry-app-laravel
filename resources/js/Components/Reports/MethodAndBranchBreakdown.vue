<script setup>
import { computed } from 'vue';
import { CreditCard, Building2 } from '@lucide/vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
  paymentMethods: { type: Array, default: () => [] },
  branches: { type: Array, default: () => [] },
});

const totalMethodAmount = computed(() =>
  props.paymentMethods.reduce((acc, m) => acc + Math.max(0, Number(m.net_amount || 0)), 0)
);

const totalBranchOmset = computed(() =>
  props.branches.reduce((acc, b) => acc + Math.max(0, Number(b.total_omset || 0)), 0)
);

const percent = (val, total) => {
  if (!total || total <= 0) return 0;
  return Math.min(100, Math.round((Math.max(0, Number(val || 0)) / total) * 100));
};
</script>

<template>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Payment Method Breakdown -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
            <CreditCard class="w-4 h-4 text-indigo-600" />
            <span>Rincian Metode Pembayaran</span>
          </h3>
          <p class="text-xs text-slate-500 mt-0.5">Arus kas masuk bersih per kanal pembayaran</p>
        </div>
      </div>

      <div v-if="paymentMethods.length > 0" class="space-y-3">
        <div v-for="m in paymentMethods" :key="m.method_name" class="space-y-1.5">
          <div class="flex items-center justify-between text-xs">
            <span class="font-medium text-slate-700">
              {{ m.method_name }}
              <span class="text-slate-400 font-normal ml-1">({{ m.payment_count }}x)</span>
            </span>
            <span class="font-semibold text-slate-900 tabular-nums">{{ formatCurrency(m.net_amount) }}</span>
          </div>
          <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
            <div
              class="h-full rounded-full bg-indigo-500 transition-all"
              :style="{ width: `${percent(m.net_amount, totalMethodAmount)}%` }"
            ></div>
          </div>
        </div>
      </div>
      <div v-else class="py-8 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
        Belum ada pembayaran tercatat pada periode ini.
      </div>
    </div>

    <!-- Branch Performance Breakdown -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
            <Building2 class="w-4 h-4 text-emerald-600" />
            <span>Kontribusi Per Cabang</span>
          </h3>
          <p class="text-xs text-slate-500 mt-0.5">Perbandingan omzet tagihan antar cabang aktif</p>
        </div>
      </div>

      <div v-if="branches.length > 0" class="space-y-3">
        <div v-for="b in branches" :key="b.branch_id" class="space-y-1.5">
          <div class="flex items-center justify-between text-xs">
            <span class="font-medium text-slate-700">
              {{ b.branch_name }}
              <span class="text-slate-400 font-normal ml-1">({{ b.total_orders }} order)</span>
            </span>
            <span class="font-semibold text-slate-900 tabular-nums">{{ formatCurrency(b.total_omset) }}</span>
          </div>
          <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
            <div
              class="h-full rounded-full bg-emerald-500 transition-all"
              :style="{ width: `${percent(b.total_omset, totalBranchOmset)}%` }"
            ></div>
          </div>
        </div>
      </div>
      <div v-else class="py-8 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
        Belum ada data cabang.
      </div>
    </div>
  </div>
</template>
