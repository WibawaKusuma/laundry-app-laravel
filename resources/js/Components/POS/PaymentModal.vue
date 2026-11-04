<script setup>
import { ref, computed, watch } from 'vue';
import { X, Check, Banknote, QrCode, Clock, Loader2, Sparkles, Coins, Flower2 } from '@lucide/vue';
import PaymentCashForm from '@/Components/POS/PaymentCashForm.vue';

const props = defineProps({
  show: Boolean,
  subtotal: { type: Number, default: 0 },
  discount: { type: Number, default: 0 },
  grandTotal: { type: Number, default: 0 },
  benefitDescription: { type: String, default: null },
  customer: { type: Object, default: () => ({}) },
  transaction: { type: Object, default: null },
  paymentMethods: {
    type: Array,
    default: () => [
      { id: 1, name: 'Tunai (Cash)' },
      { id: 2, name: 'Transfer / QRIS' }
    ],
  },
  isSubmitting: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit', 'success']);

const selectedMethodId = ref(1);
const amountPaid = ref(0);
const paymentStatus = ref('belum_lunas'); // belum_lunas (default drop-off), lunas, dp
const perfumeName = ref('Lavender');
const isProcessingSettlement = ref(false);

const perfumes = ['Lavender', 'Akasia', 'Ocean Fresh', 'Sakura', 'Tanpa Parfum'];

const isExistingOrder = computed(() => !!props.transaction);
const effectiveGrandTotal = computed(() => props.transaction ? Number(props.transaction.remaining_balance ?? props.transaction.grand_total ?? 0) : props.grandTotal);
const effectiveCustomerName = computed(() => props.transaction ? (props.transaction.customer_name || 'Pelanggan Umum') : (props.customer?.name || 'Pelanggan Umum'));

watch(() => props.show, (val) => {
  if (val) {
    if (props.transaction) {
      amountPaid.value = effectiveGrandTotal.value;
      paymentStatus.value = 'lunas';
    } else {
      amountPaid.value = 0;
      paymentStatus.value = 'belum_lunas';
    }
    selectedMethodId.value = props.paymentMethods[0]?.id || 1;
    perfumeName.value = 'Lavender';
  }
});

const change = computed(() => (paymentStatus.value === 'belum_lunas' || paymentStatus.value === 'dp') ? 0 : Math.max(0, amountPaid.value - effectiveGrandTotal.value));
const remainingDue = computed(() => paymentStatus.value === 'dp' ? Math.max(0, effectiveGrandTotal.value - (amountPaid.value || 0)) : 0);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const submitButtonLabel = computed(() => {
  if (isExistingOrder.value) return 'Proses Pelunasan Tagihan';
  if (paymentStatus.value === 'belum_lunas') return 'Simpan Pesanan';
  if (paymentStatus.value === 'dp') return 'Simpan Pesanan & Bayar DP';
  return 'Simpan & Bayar Lunas';
});

const handleSubmit = async () => {
  if (isExistingOrder.value) {
    if (selectedMethodId.value === 1 && amountPaid.value < effectiveGrandTotal.value) {
      alert('Uang tunai kurang dari sisa tagihan!');
      return;
    }
    isProcessingSettlement.value = true;
    try {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const res = await fetch(`/pos/transactions/${props.transaction.id}/pay`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({ payment_method_id: selectedMethodId.value, amount_paid: amountPaid.value }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || 'Gagal memproses pelunasan');
      emit('success', data);
      emit('close');
    } catch (e) {
      alert(e.message);
    } finally {
      isProcessingSettlement.value = false;
    }
    return;
  }

  if (paymentStatus.value === 'lunas' && selectedMethodId.value === 1 && amountPaid.value < effectiveGrandTotal.value) {
    alert('Uang yang diterima kurang dari total tagihan!');
    return;
  }
  if (paymentStatus.value === 'dp' && amountPaid.value <= 0) {
    alert('Nominal DP harus lebih dari Rp 0!');
    return;
  }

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
    <form @submit.prevent="handleSubmit" class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col border border-slate-100 animate-in fade-in zoom-in-95 duration-150">
      <!-- Header -->
      <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div>
          <h3 class="font-bold text-slate-800 text-base">
            {{ isExistingOrder ? 'Pelunasan Tagihan' : (paymentStatus === 'belum_lunas' ? 'Konfirmasi Pesanan' : 'Pembayaran Pesanan') }}
          </h3>
          <div class="flex items-center gap-1.5 mt-0.5">
            <span v-if="transaction" class="font-mono font-bold text-indigo-600 text-xs">#{{ transaction.invoice_code }}</span>
            <span class="text-xs text-slate-400 font-medium">Pelanggan:</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white border border-slate-200/80 text-slate-700">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
              {{ effectiveCustomerName }}
            </span>
          </div>
        </div>
        <button type="button" @click="$emit('close')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[40px] min-w-[40px] flex items-center justify-center cursor-pointer transition-colors">
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Floating Billing Card -->
      <div class="mx-5 mt-4 p-4 rounded-2xl bg-gradient-to-b from-indigo-50/70 via-indigo-50/30 to-slate-50 border border-indigo-100/80 flex flex-col items-center justify-center text-center">
        <span class="text-[10px] sm:text-[11px] font-bold text-indigo-600/80 uppercase tracking-wider">
          {{ isExistingOrder ? 'Sisa Tagihan yang Harus Dibayar' : 'Total Tagihan Bersih' }}
        </span>
        <div class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-0.5">
          {{ formatCurrency(effectiveGrandTotal) }}
        </div>
        <div v-if="discount > 0 && !isExistingOrder" class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
          <Sparkles class="w-3 h-3 text-emerald-600" />
          <span>{{ benefitDescription }} (-{{ formatCurrency(discount) }})</span>
        </div>
      </div>

      <div class="p-5 space-y-3.5 overflow-y-auto flex-1">
        <!-- Status Pembayaran: Segmented Control iOS Style -->
        <div v-if="!isExistingOrder">
          <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">Opsi Pembayaran</label>
          <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-100 border border-slate-200/60 gap-1">
            <button
              v-for="opt in [
                { id: 'belum_lunas', label: 'Bayar Nanti', icon: Clock, active: 'bg-white text-indigo-700 font-bold shadow-xs border-slate-200/60', iconColor: 'text-indigo-600', click: () => { paymentStatus = 'belum_lunas'; amountPaid = 0; } },
                { id: 'lunas', label: 'Lunas', icon: Check, active: 'bg-white text-emerald-700 font-bold shadow-xs border-slate-200/60', iconColor: 'text-emerald-600', click: () => { paymentStatus = 'lunas'; amountPaid = effectiveGrandTotal; } },
                { id: 'dp', label: 'Bayar DP', icon: Coins, active: 'bg-white text-amber-700 font-bold shadow-xs border-slate-200/60', iconColor: 'text-amber-600', click: () => { paymentStatus = 'dp'; amountPaid = Math.round(effectiveGrandTotal * 0.5); } },
              ]"
              :key="opt.id"
              :id="'btn-option-' + opt.id"
              type="button"
              @click="opt.click()"
              class="py-2.5 px-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all duration-200 cursor-pointer min-h-[44px] border"
              :class="paymentStatus === opt.id ? opt.active : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
              <component :is="opt.icon" class="w-4 h-4" :class="paymentStatus === opt.id ? opt.iconColor : 'text-slate-400'" />
              <span>{{ opt.label }}</span>
            </button>
          </div>
        </div>

        <!-- Metode Pembayaran (Jika Lunas, DP, atau Pelunasan) -->
        <div v-if="paymentStatus !== 'belum_lunas'" class="space-y-1.5">
          <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Metode Pembayaran</label>
          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="m in paymentMethods"
              :key="m.id"
              type="button"
              @click="selectedMethodId = m.id"
              class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[44px] cursor-pointer transition-all"
              :class="selectedMethodId === m.id 
                ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' 
                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
            >
              <Banknote v-if="m.id === 1" class="w-4 h-4" />
              <QrCode v-else class="w-4 h-4" />
              <span>{{ m.name }}</span>
            </button>
          </div>
        </div>

        <!-- Uang Diterima & Kembalian (Jika Tunai) -->
        <PaymentCashForm
          v-if="paymentStatus !== 'belum_lunas' && selectedMethodId === 1"
          v-model="amountPaid"
          :payment-status="paymentStatus"
          :effective-grand-total="effectiveGrandTotal"
          :change="change"
          :remaining-due="remainingDue"
        />

        <!-- Pilihan Parfum (Only on checkout) -->
        <div v-if="!isExistingOrder" class="space-y-1.5">
          <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pilihan Aroma Parfum</label>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
            <button
              v-for="p in perfumes"
              :key="p"
              type="button"
              @click="perfumeName = p"
              class="px-3 py-2 rounded-xl border text-xs font-medium transition-all flex items-center justify-center gap-1.5 min-h-[40px] cursor-pointer"
              :class="perfumeName === p 
                ? 'bg-purple-50 border-purple-500 text-purple-700 font-bold shadow-2xs' 
                : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 hover:border-slate-300'"
            >
              <Flower2 class="w-3.5 h-3.5" :class="perfumeName === p ? 'text-purple-600' : 'text-slate-400'" />
              <span class="truncate">{{ p }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Action Footer -->
      <div class="px-5 py-3.5 border-t border-slate-100 bg-white">
        <button
          id="btn-submit-payment"
          type="button"
          @click="handleSubmit"
          :disabled="isSubmitting || isProcessingSettlement"
          class="w-full h-12 rounded-2xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-400 text-white font-bold text-sm shadow-md shadow-indigo-200/50 flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
        >
          <Loader2 v-if="isSubmitting || isProcessingSettlement" class="w-5 h-5 animate-spin" />
          <span v-else>{{ submitButtonLabel }}</span>
        </button>
      </div>
    </form>
  </div>
</template>