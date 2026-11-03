<script setup>
import { computed } from 'vue';
import { CreditCard, Banknote, QrCode, CheckCircle2, Clock, AlertCircle } from '@lucide/vue';

const props = defineProps({
  order: { type: Object, required: true },
  payments: { type: Array, default: () => [] },
});

const emit = defineEmits(['openPay']);

const isPaid = computed(() => props.order?.payment_status === 'lunas');
const remainingBalance = computed(() => Number(props.order?.remaining_balance || 0));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(dateStr));
};
</script>

<template>
  <div class="space-y-3">
    <!-- Settlement Status Banner -->
    <div 
      class="p-3.5 rounded-2xl flex items-center justify-between border"
      :class="isPaid ? 'bg-emerald-50/70 border-emerald-200' : 'bg-amber-50/70 border-amber-200'"
    >
      <div class="flex items-center gap-2.5">
        <CheckCircle2 v-if="isPaid" class="w-5 h-5 text-emerald-600 shrink-0" />
        <Clock v-else class="w-5 h-5 text-amber-600 shrink-0" />
        <div>
          <div class="text-xs font-semibold" :class="isPaid ? 'text-emerald-900' : 'text-amber-900'">
            {{ isPaid ? 'Tagihan Sudah Lunas' : 'Belum Lunas / Pembayaran Sebagian (DP)' }}
          </div>
          <div class="text-[11px] text-slate-500 mt-0.5">
            Total Tagihan: <strong class="text-slate-800 font-semibold">{{ formatCurrency(order.grand_total) }}</strong>
          </div>
        </div>
      </div>

      <div class="text-right">
        <div class="text-[10px] font-semibold uppercase text-slate-400">Sisa Tagihan</div>
        <div class="text-sm font-semibold" :class="remainingBalance > 0 ? 'text-rose-600' : 'text-emerald-700'">
          {{ formatCurrency(remainingBalance) }}
        </div>
      </div>
    </div>

    <!-- Payments List -->
    <div v-if="payments && payments.length > 0" class="space-y-2">
      <div 
        v-for="p in payments" 
        :key="p.id"
        class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs"
      >
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
            <Banknote v-if="p.payment_method_id === 1" class="w-4 h-4" />
            <QrCode v-else class="w-4 h-4" />
          </div>
          <div>
            <div class="flex items-center gap-1.5">
              <span class="font-semibold text-slate-800 uppercase text-[11px]">
                {{ p.payment_type === 'dp' ? 'Uang Muka (DP)' : (p.payment_type === 'pelunasan' ? 'Pelunasan Tagihan' : 'Pembayaran Lunas') }}
              </span>
              <span class="text-[10px] px-1.5 py-0.2 rounded bg-slate-200 text-slate-700 font-medium">
                {{ p.payment_method_name || 'Tunai' }}
              </span>
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">
              Kasir: <strong class="text-slate-600 font-medium">{{ p.cashier_name || '-' }}</strong> • {{ formatDate(p.paid_at || p.created_at) }}
            </div>
          </div>
        </div>

        <div class="text-right">
          <span class="font-semibold text-slate-900 text-xs sm:text-sm">{{ formatCurrency(p.amount) }}</span>
          <div v-if="Number(p.change_due) > 0" class="text-[10px] text-slate-400">
            Kembalian: {{ formatCurrency(p.change_due) }}
          </div>
        </div>
      </div>
    </div>

    <div v-else class="p-6 text-center text-slate-400 text-xs italic bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
      Belum ada riwayat pembayaran yang tercatat.
    </div>
  </div>
</template>
