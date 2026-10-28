<script setup>
import { ref, computed, watch } from 'vue';
import { X, Check, Banknote, QrCode, Clock, Loader2, Sparkles, Coins, Flower2 } from '@lucide/vue';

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
const paymentStatus = ref('lunas'); // lunas, dp, belum_lunas
const perfumeName = ref('Lavender');
const estimatedDays = ref(2);
const isProcessingSettlement = ref(false);

const perfumes = ['Lavender', 'Akasia', 'Ocean Fresh', 'Sakura', 'Tanpa Parfum'];

const isExistingOrder = computed(() => !!props.transaction);

const effectiveGrandTotal = computed(() => {
  if (props.transaction) {
    return Number(props.transaction.remaining_balance ?? props.transaction.grand_total ?? 0);
  }
  return props.grandTotal;
});

const effectiveCustomerName = computed(() => {
  if (props.transaction) return props.transaction.customer_name || 'Pelanggan Umum';
  return props.customer?.name || 'Pelanggan Umum';
});

watch(() => props.show, (val) => {
  if (val) {
    amountPaid.value = effectiveGrandTotal.value;
    paymentStatus.value = 'lunas';
    selectedMethodId.value = props.paymentMethods[0]?.id || 1;
    perfumeName.value = 'Lavender';
  }
});

const change = computed(() => {
  if (paymentStatus.value === 'belum_lunas') return 0;
  if (paymentStatus.value === 'dp') return 0;
  return Math.max(0, amountPaid.value - effectiveGrandTotal.value);
});

const remainingDue = computed(() => {
  if (paymentStatus.value === 'dp') {
    return Math.max(0, effectiveGrandTotal.value - (amountPaid.value || 0));
  }
  return 0;
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const setExactPayment = () => { amountPaid.value = effectiveGrandTotal.value; };
const setPresetAmount = (amt) => { amountPaid.value = amt; };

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
    estimated_days: estimatedDays.value,
  });
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-xs">
    <form @submit.prevent="handleSubmit" class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden flex flex-col max-h-[88vh] border border-slate-100">
      <!-- Header -->
      <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div>
          <h3 class="font-bold text-slate-800 text-base">
            {{ isExistingOrder ? 'Pelunasan Tagihan' : 'Pembayaran Pesanan' }}
          </h3>
          <p class="text-xs text-slate-500 font-medium">
            <span v-if="transaction" class="font-mono font-bold text-indigo-600 mr-1">#{{ transaction.invoice_code }}</span>
            Atas nama: <strong class="text-slate-800">{{ effectiveCustomerName }}</strong>
          </p>
        </div>
        <button type="button" @click="$emit('close')" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[38px] min-w-[38px] flex items-center justify-center cursor-pointer">
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Banner Billing Display -->
      <div class="py-2.5 px-4 bg-indigo-600 text-white flex flex-col items-center justify-center relative">
        <span class="text-[10px] uppercase font-semibold tracking-wider text-indigo-200">
          {{ isExistingOrder ? 'Sisa Tagihan yang Harus Dibayar' : 'Total Tagihan Bersih' }}
        </span>
        <span class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ formatCurrency(effectiveGrandTotal) }}</span>
        <div v-if="discount > 0 && !isExistingOrder" class="mt-1 text-[11px] bg-indigo-700/80 px-2.5 py-0.5 rounded-full text-indigo-100 flex items-center gap-1 font-medium">
          <Sparkles class="w-3 h-3 text-amber-300" />
          <span>{{ benefitDescription }} (-{{ formatCurrency(discount) }})</span>
        </div>
      </div>

      <div class="p-3.5 sm:p-4 space-y-3 overflow-y-auto flex-1">
        <!-- Status Pembayaran: Lunas, DP, Belum Lunas (Only on checkout) -->
        <div v-if="!isExistingOrder">
          <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">Opsi Pembayaran</label>
          <div class="grid grid-cols-3 gap-2">
            <button id="btn-option-lunas" type="button" @click="paymentStatus = 'lunas'; setExactPayment();" class="py-2.5 px-2 rounded-xl border text-xs font-bold flex flex-col items-center justify-center gap-1 min-h-[44px] cursor-pointer transition-all" :class="paymentStatus === 'lunas' ? 'bg-indigo-50 border-indigo-500 text-indigo-700 shadow-2xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
              <Check class="w-4 h-4" />
              <span>Lunas</span>
            </button>
            <button id="btn-option-dp" type="button" @click="paymentStatus = 'dp'; amountPaid = Math.round(effectiveGrandTotal * 0.5);" class="py-2.5 px-2 rounded-xl border text-xs font-bold flex flex-col items-center justify-center gap-1 min-h-[44px] cursor-pointer transition-all" :class="paymentStatus === 'dp' ? 'bg-amber-50 border-amber-500 text-amber-800 shadow-2xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
              <Coins class="w-4 h-4" />
              <span>Bayar DP</span>
            </button>
            <button id="btn-option-nanti" type="button" @click="paymentStatus = 'belum_lunas'; amountPaid = 0;" class="py-2.5 px-2 rounded-xl border text-xs font-bold flex flex-col items-center justify-center gap-1 min-h-[44px] cursor-pointer transition-all" :class="paymentStatus === 'belum_lunas' ? 'bg-slate-100 border-slate-300 text-slate-700 shadow-2xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
              <Clock class="w-4 h-4" />
              <span>Bayar Nanti</span>
            </button>
          </div>
        </div>

        <!-- Metode Pembayaran (Jika Lunas, DP, atau Pelunasan) -->
        <div v-if="paymentStatus !== 'belum_lunas'">
          <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">Metode Pembayaran</label>
          <div class="grid grid-cols-2 gap-2">
            <button v-for="m in paymentMethods" :key="m.id" type="button" @click="selectedMethodId = m.id" class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[44px] cursor-pointer" :class="selectedMethodId === m.id ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'border-slate-200 text-slate-700 hover:bg-slate-50'">
              <Banknote v-if="m.id === 1" class="w-4 h-4" />
              <QrCode v-else class="w-4 h-4" />
              <span>{{ m.name }}</span>
            </button>
          </div>
        </div>

        <!-- Uang Diterima & Kembalian (Jika Tunai) -->
        <div v-if="paymentStatus !== 'belum_lunas' && selectedMethodId === 1" class="space-y-2.5 pt-1">
          <div>
            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">
              {{ paymentStatus === 'dp' ? 'Nominal Uang Muka (DP)' : 'Uang Diterima (Rp)' }}
            </label>
            <input v-model.number="amountPaid" type="number" class="w-full text-lg sm:text-xl font-bold px-4 py-2 rounded-xl border border-slate-300 focus:outline-hidden focus:border-indigo-600" />
          </div>
          <div class="flex flex-wrap gap-1.5">
            <button type="button" @click="setExactPayment" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-semibold text-slate-700 min-h-[34px]">Uang Pas</button>
            <button v-for="amt in [20000, 50000, 100000]" :key="amt" type="button" @click="setPresetAmount(amt)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-semibold text-slate-700 min-h-[34px]">
              {{ formatCurrency(amt) }}
            </button>
          </div>
          <div v-if="paymentStatus === 'lunas'" class="p-3 rounded-xl bg-slate-100 flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Kembalian:</span>
            <span class="text-base font-bold text-emerald-600">{{ formatCurrency(change) }}</span>
          </div>
          <div v-if="paymentStatus === 'dp'" class="p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between">
            <span class="text-xs font-semibold text-amber-800">Sisa Saat Ambil:</span>
            <span class="text-base font-bold text-amber-900">{{ formatCurrency(remainingDue) }}</span>
          </div>
        </div>

        <!-- Pilihan Parfum (Only on checkout) -->
        <div v-if="!isExistingOrder">
          <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">Pilihan Parfum</label>
          <div class="flex flex-wrap gap-1.5">
            <button v-for="p in perfumes" :key="p" type="button" @click="perfumeName = p" class="px-3 py-1.5 rounded-xl border text-xs font-medium transition-all" :class="perfumeName === p ? 'bg-purple-50 border-purple-500 text-purple-700 font-bold shadow-2xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
              🌸 {{ p }}
            </button>
          </div>
        </div>

        <!-- Estimasi Pengerjaan (Only on checkout) -->
        <div v-if="!isExistingOrder">
          <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Estimasi Selesai (Hari)</label>
          <select v-model.number="estimatedDays" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 font-medium">
            <option :value="1">1 Hari (Besok Selesai)</option>
            <option :value="2">2 Hari (Standar)</option>
            <option :value="3">3 Hari</option>
          </select>
        </div>
      </div>

      <!-- Action Footer -->
      <div class="px-4 py-3 border-t border-slate-100 bg-white">
        <button id="btn-submit-payment" type="button" @click="handleSubmit" :disabled="isSubmitting || isProcessingSettlement" class="w-full h-11 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-400 text-white font-bold text-sm shadow-xs flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer">
          <Loader2 v-if="isSubmitting || isProcessingSettlement" class="w-5 h-5 animate-spin" />
          <span v-else>{{ isExistingOrder ? 'Proses Pelunasan Tagihan' : 'Simpan Transaksi & Cetak Nota' }}</span>
        </button>
      </div>
    </form>
  </div>
</template>