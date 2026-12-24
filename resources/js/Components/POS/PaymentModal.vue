<script setup>
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import { X, Check, Banknote, QrCode, Clock, Loader2, Sparkles, Coins, Flower2 } from '@lucide/vue';
import PaymentCashForm from '@/Components/POS/PaymentCashForm.vue';
import { AppButton, AppSwitch } from '@/Components/UI';
import { useToast } from '@/composables/useToast';

const toast = useToast();

const props = defineProps({
  show: Boolean, subtotal: { type: Number, default: 0 }, discount: { type: Number, default: 0 },
  grandTotal: { type: Number, default: 0 }, benefitDescription: { type: String, default: null },
  customer: { type: Object, default: () => ({}) }, transaction: { type: Object, default: null },
  paymentMethods: { type: Array, default: () => [{ id: 1, name: 'Tunai (Cash)' }, { id: 2, name: 'Transfer / QRIS' }] },
  isSubmitting: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit', 'success', 'stale']);
const selectedMethodId = ref(1), amountPaid = ref(0), paymentStatus = ref('belum_lunas');
const perfumeName = ref('Lavender'), isProcessingSettlement = ref(false), settlementIdempotencyKey = ref(null);
const completeOrder = ref(true);
const perfumes = ['Lavender', 'Akasia', 'Ocean Fresh', 'Sakura', 'Tanpa Parfum'];

const isExistingOrder = computed(() => !!props.transaction);
const isSelectedMethodCash = computed(() => {
  const method = props.paymentMethods.find(m => m.id === selectedMethodId.value);
  return method && typeof method.is_cash === 'boolean' ? method.is_cash : selectedMethodId.value === 1;
});
const effectiveGrandTotal = computed(() => props.transaction ? Number(props.transaction.remaining_balance ?? props.transaction.grand_total ?? 0) : props.grandTotal);
const effectiveCustomerName = computed(() => props.transaction ? (props.transaction.customer_name || 'Pelanggan Umum') : (props.customer?.name || 'Pelanggan Umum'));
const isSplitLayout = computed(() => paymentStatus.value !== 'belum_lunas' || isExistingOrder.value);

watch([() => props.show, () => props.transaction], ([showVal, trxVal]) => {
  if (showVal) {
    amountPaid.value = trxVal ? effectiveGrandTotal.value : 0;
    paymentStatus.value = trxVal ? 'lunas' : 'belum_lunas';
    selectedMethodId.value = props.paymentMethods[0]?.id || 1;
    perfumeName.value = 'Lavender';
    completeOrder.value = trxVal ? trxVal.status !== 'selesai' : false;
    settlementIdempotencyKey.value = trxVal
      ? (typeof crypto !== 'undefined' && crypto.randomUUID ? crypto.randomUUID() : `pay-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`)
      : null;
  }
}, { immediate: true });

const change = computed(() => (paymentStatus.value === 'belum_lunas' || paymentStatus.value === 'dp') ? 0 : Math.max(0, amountPaid.value - effectiveGrandTotal.value));
const remainingDue = computed(() => paymentStatus.value === 'dp' ? Math.max(0, effectiveGrandTotal.value - (amountPaid.value || 0)) : 0);
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const selectStatus = (id) => {
  paymentStatus.value = id;
  amountPaid.value = id === 'belum_lunas' ? 0 : (id === 'lunas' ? effectiveGrandTotal.value : Math.round(effectiveGrandTotal.value * 0.5));
};

// Total berubah saat modal terbuka (promo/cabang): nominal lama tidak berlaku lagi.
watch(() => props.grandTotal, () => { if (props.show && !isExistingOrder.value) selectStatus(paymentStatus.value); });

const submitButtonLabel = computed(() => {
  if (isExistingOrder.value) return completeOrder.value ? 'Bayar & Tandai Sudah Diambil' : 'Proses Pelunasan Tagihan';
  if (paymentStatus.value === 'belum_lunas') return 'Simpan Pesanan';
  if (paymentStatus.value === 'dp') return 'Simpan Pesanan & Bayar DP';
  return 'Simpan & Bayar Lunas';
});

const handleSubmit = async () => {
  if (props.isSubmitting || isProcessingSettlement.value) return;
  if (isExistingOrder.value) {
    if (isSelectedMethodCash.value && amountPaid.value < effectiveGrandTotal.value) return toast.warning('Uang tunai kurang dari sisa tagihan!');
    isProcessingSettlement.value = true;
    try {
      const { data } = await axios.post(`/pos/transactions/${props.transaction.id}/pay`, {
        payment_method_id: selectedMethodId.value,
        amount_paid: amountPaid.value,
        idempotency_key: settlementIdempotencyKey.value,
        complete_order: completeOrder.value,
      });
      settlementIdempotencyKey.value = null;
      emit('success', data);
      emit('close');
    } catch (e) {
      const msg = e?.response?.status === 419
        ? 'Sesi keamanan kedaluwarsa, silakan muat ulang halaman.'
        : (e?.response?.data?.message || e.message || 'Gagal memproses pelunasan');
      toast.error(msg);
      if (/sudah berstatus lunas|sudah dibatalkan/i.test(msg)) {
        emit('stale');
        emit('close');
      }
    } finally {
      isProcessingSettlement.value = false;
    }
    return;
  }

  if (paymentStatus.value === 'lunas' && isSelectedMethodCash.value && amountPaid.value < effectiveGrandTotal.value) return toast.warning('Uang yang diterima kurang dari total tagihan!');
  if (paymentStatus.value === 'dp' && amountPaid.value <= 0) return toast.warning('Nominal DP harus lebih dari Rp 0!');

  emit('submit', {
    payment_method_id: selectedMethodId.value,
    payment_status: paymentStatus.value,
    amount_paid: paymentStatus.value === 'belum_lunas' ? 0 : amountPaid.value,
    perfume_name: perfumeName.value,
  });
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-xs">
    <div
      class="bg-white rounded-3xl shadow-2xl w-full max-h-[88vh] flex flex-col border border-slate-100 overflow-hidden animate-in fade-in zoom-in-95 duration-150 transition-all"
      :class="isSplitLayout ? 'max-w-2xl lg:max-w-3xl' : 'max-w-md'"
    >
      <!-- Header -->
      <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 shrink-0">
        <div>
          <h3 class="font-bold text-slate-800 text-base">{{ isExistingOrder ? 'Pelunasan Tagihan' : (paymentStatus === 'belum_lunas' ? 'Konfirmasi Pesanan' : 'Pembayaran Pesanan') }}</h3>
          <div class="flex items-center gap-1.5 mt-0.5">
            <span v-if="transaction" class="font-mono font-bold text-indigo-600 text-xs">#{{ transaction.invoice_code }}</span>
            <span class="text-xs text-slate-400 font-medium">Pelanggan:</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white border border-slate-200/80 text-slate-700">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>{{ effectiveCustomerName }}
            </span>
          </div>
        </div>
        <button type="button" :disabled="isSubmitting || isProcessingSettlement" @click="!(isSubmitting || isProcessingSettlement) && $emit('close')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 disabled:opacity-40 disabled:cursor-not-allowed min-h-[40px] min-w-[40px] flex items-center justify-center cursor-pointer transition-colors"><X class="w-5 h-5" /></button>
      </div>

      <!-- Body Content -->
      <div class="p-5 overflow-y-auto flex-1">
        <div :class="isSplitLayout ? 'grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5' : 'space-y-3.5'">
          <!-- Kolom Kiri: Ringkasan Tagihan & Atribut -->
          <div class="space-y-3.5 flex flex-col justify-between">
            <div class="space-y-3">
              <div class="py-3 px-4 rounded-2xl bg-gradient-to-b from-indigo-50/70 via-indigo-50/30 to-slate-50 border border-indigo-100/80 flex flex-col items-center justify-center text-center">
                <span class="text-[10px] sm:text-[11px] font-bold text-indigo-600/80 uppercase tracking-wider">{{ isExistingOrder ? 'Sisa Tagihan yang Harus Dibayar' : 'Total Tagihan Bersih' }}</span>
                <div class="text-2xl font-bold text-slate-900 tracking-tight tabular-nums mt-0.5">{{ formatCurrency(effectiveGrandTotal) }}</div>
                <div v-if="discount > 0 && !isExistingOrder" class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 tabular-nums">
                  <Sparkles class="w-3 h-3 text-emerald-600" /><span>{{ benefitDescription }} • -{{ formatCurrency(discount) }}</span>
                </div>
                <div v-else-if="isExistingOrder && Number(transaction?.discount_total) > 0" class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 tabular-nums">
                  <Sparkles class="w-3 h-3 text-emerald-600" /><span>{{ transaction.promo_name_snapshot || 'Diskon Promo' }} • -{{ formatCurrency(transaction.discount_total) }}</span>
                </div>
              </div>

              <!-- Rincian Finansial & Opsi Serah Terima untuk Pelunasan Order -->
              <div v-if="isExistingOrder && transaction" class="space-y-3">
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 text-xs space-y-2">
                  <template v-if="Number(transaction.discount_total) > 0">
                    <div class="flex justify-between text-slate-500 font-medium">
                      <span>Subtotal Normal:</span>
                      <span class="tabular-nums">{{ formatCurrency(transaction.subtotal_normal) }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-600 font-medium">
                      <span>{{ transaction.promo_name_snapshot ? `Diskon (${transaction.promo_name_snapshot}):` : 'Diskon:' }}</span>
                      <span class="tabular-nums">-{{ formatCurrency(transaction.discount_total) }}</span>
                    </div>
                  </template>
                  <div class="flex justify-between text-slate-500 font-medium">
                    <span>Total Tagihan:</span>
                    <span class="font-semibold text-slate-700 tabular-nums">{{ formatCurrency(transaction.grand_total) }}</span>
                  </div>
                  <div class="flex justify-between text-slate-500 font-medium">
                    <span>Sudah Terbayar:</span>
                    <span class="font-semibold text-emerald-600 tabular-nums">{{ formatCurrency(transaction.paid_amount ?? transaction.total_paid ?? 0) }}</span>
                  </div>
                  <div class="flex justify-between text-slate-700 font-bold border-t border-slate-200/70 pt-2">
                    <span>Sisa Pelunasan:</span>
                    <span class="text-indigo-600 tabular-nums">{{ formatCurrency(effectiveGrandTotal) }}</span>
                  </div>
                </div>
                <label v-if="transaction.status !== 'selesai'" class="p-3 rounded-2xl bg-emerald-50/70 border border-emerald-200/80 flex items-center justify-between gap-3 cursor-pointer">
                  <div class="min-w-0">
                    <span class="text-xs font-semibold text-slate-800 block">Sekaligus serahkan cucian</span>
                    <span class="text-[11px] text-slate-500 block">Otomatis tandai Sudah Diambil setelah lunas</span>
                  </div>
                  <AppSwitch v-model="completeOrder" />
                </label>
              </div>

              <div v-if="!isExistingOrder">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">Opsi Pembayaran</label>
                <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-100 border border-slate-200/60 gap-1">
                  <button
                    v-for="opt in [
                      { id: 'belum_lunas', label: 'Bayar Nanti', icon: Clock, active: 'bg-white text-indigo-700 font-bold shadow-xs border-slate-200/60', iconColor: 'text-indigo-600' },
                      { id: 'lunas', label: 'Lunas', icon: Check, active: 'bg-white text-emerald-700 font-bold shadow-xs border-slate-200/60', iconColor: 'text-emerald-600' },
                      { id: 'dp', label: 'Bayar DP', icon: Coins, active: 'bg-white text-amber-700 font-bold shadow-xs border-slate-200/60', iconColor: 'text-amber-600' },
                    ]"
                    :key="opt.id"
                    :id="'btn-option-' + opt.id"
                    type="button"
                    @click="selectStatus(opt.id)"
                    class="py-2.5 px-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all duration-200 cursor-pointer min-h-[44px] border"
                    :class="paymentStatus === opt.id ? opt.active : 'border-transparent text-slate-500 hover:text-slate-800'"
                  >
                    <component :is="opt.icon" class="w-4 h-4" :class="paymentStatus === opt.id ? opt.iconColor : 'text-slate-400'" />
                    <span>{{ opt.label }}</span>
                  </button>
                </div>
              </div>

              <div v-if="!isExistingOrder" class="space-y-1.5">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pilihan Aroma Parfum</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                  <button v-for="p in perfumes" :key="p" type="button" @click="perfumeName = p" class="px-2.5 py-2 rounded-xl border text-xs font-medium transition-all flex items-center justify-center gap-1.5 min-h-[40px] cursor-pointer" :class="perfumeName === p ? 'bg-purple-50 border-purple-500 text-purple-700 font-bold shadow-2xs' : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 hover:border-slate-300'">
                    <Flower2 class="w-3.5 h-3.5" :class="perfumeName === p ? 'text-purple-600' : 'text-slate-400'" /><span class="truncate">{{ p }}</span>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Kolom Kanan: Tender Finansial -->
          <div v-if="isSplitLayout" class="space-y-3 border-t md:border-t-0 md:border-l border-slate-100 pt-3 md:pt-0 md:pl-5 flex flex-col justify-between">
            <div class="space-y-3">
              <div class="space-y-1.5">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Metode Pembayaran</label>
                <div class="grid grid-cols-2 gap-2">
                  <button v-for="m in paymentMethods" :key="m.id" type="button" @click="selectedMethodId = m.id" class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[44px] cursor-pointer transition-all" :class="selectedMethodId === m.id ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'">
                    <Banknote v-if="m.id === 1" class="w-4 h-4" /><QrCode v-else class="w-4 h-4" /><span>{{ m.name }}</span>
                  </button>
                </div>
              </div>

              <!-- Container Konten Dinamis Terkalibrasi (Zero Layout Shift) -->
              <div class="min-h-[178px] flex flex-col justify-between">
                <PaymentCashForm v-if="selectedMethodId === 1" v-model="amountPaid" :payment-status="paymentStatus" :effective-grand-total="effectiveGrandTotal" :change="change" :remaining-due="remainingDue" />
                <div v-else class="h-full min-h-[178px] p-4 rounded-2xl bg-indigo-50/50 border border-indigo-100 flex flex-col items-center justify-center text-center space-y-2">
                  <div class="w-10 h-10 rounded-xl bg-white border border-indigo-100 flex items-center justify-center shadow-xs"><QrCode class="w-5 h-5 text-indigo-600" /></div>
                  <div>
                    <p class="text-xs font-bold text-slate-800">Pembayaran Non-Tunai / QRIS</p>
                    <p class="text-[11px] text-slate-500 mt-1 max-w-[220px] leading-relaxed">Tunjukkan kode QRIS toko kepada pelanggan atau konfirmasi mutasi transfer.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer (Sticky) -->
      <div class="px-5 py-3.5 pb-[max(0.875rem,env(safe-area-inset-bottom))] border-t border-slate-100 bg-white shrink-0 flex items-center gap-2.5">
        <AppButton variant="secondary" size="md" class="h-12" :disabled="isSubmitting || isProcessingSettlement" @click="!(isSubmitting || isProcessingSettlement) && $emit('close')">Batal</AppButton>
        <AppButton
          id="btn-submit-payment"
          variant="primary"
          size="md"
          :loading="isSubmitting || isProcessingSettlement"
          class="flex-1 h-12 shadow-md shadow-indigo-200/50"
          @click="handleSubmit"
        >
          {{ submitButtonLabel }}
        </AppButton>
      </div>
    </div>
  </div>
</template>
