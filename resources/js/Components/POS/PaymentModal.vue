<script setup>
import { ref, computed, watch } from 'vue';
import { X, Check, Banknote, QrCode, Clock, Loader2, Sparkles } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  subtotal: {
    type: Number,
    default: 0,
  },
  discount: {
    type: Number,
    default: 0,
  },
  grandTotal: {
    type: Number,
    default: 0,
  },
  benefitDescription: {
    type: String,
    default: null,
  },
  customer: {
    type: Object,
    default: () => ({}),
  },
  paymentMethods: {
    type: Array,
    default: () => [
      { id: 1, name: 'Cash' },
      { id: 2, name: 'Transfer / QRIS' }
    ],
  },
  isSubmitting: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close', 'submit']);

const selectedMethodId = ref(1);
const amountPaid = ref(0);
const paymentStatus = ref('lunas'); // lunas, belum_lunas
const estimatedDays = ref(2);

watch(() => props.show, (val) => {
  if (val) {
    amountPaid.value = props.grandTotal;
    paymentStatus.value = 'lunas';
    selectedMethodId.value = props.paymentMethods[0]?.id || 1;
  }
});

const change = computed(() => {
  if (paymentStatus.value !== 'lunas') return 0;
  return Math.max(0, amountPaid.value - props.grandTotal);
});

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
};

const setExactPayment = () => {
  amountPaid.value = props.grandTotal;
};

const setPresetAmount = (amt) => {
  amountPaid.value = amt;
};

const handleSubmit = () => {
  if (paymentStatus.value === 'lunas' && selectedMethodId.value === 1 && amountPaid.value < props.grandTotal) {
    alert('Uang yang diterima kurang dari total tagihan!');
    return;
  }

  emit('submit', {
    payment_method_id: selectedMethodId.value,
    payment_status: paymentStatus.value,
    amount_paid: paymentStatus.value === 'belum_lunas' ? 0 : amountPaid.value,
    estimated_days: estimatedDays.value,
  });
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden flex flex-col max-h-[95vh] border border-slate-100">
      <!-- Header -->
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div>
          <h3 class="font-semibold text-slate-800 text-base sm:text-lg">Pembayaran Pesanan</h3>
          <p class="text-xs text-slate-500 font-medium mt-0.5">Atas nama: <strong class="text-slate-800 font-semibold">{{ customer.name }}</strong></p>
        </div>
        <button 
          @click="$emit('close')" 
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
        >
          <X class="w-5 h-5 sm:w-6 sm:h-6" />
        </button>
      </div>

      <!-- Total Billing Display with Discount Breakdown -->
      <div class="p-5 bg-indigo-600 text-white flex flex-col items-center justify-center relative">
        <span class="text-[11px] uppercase font-medium tracking-wider text-indigo-200">Total Tagihan Bersih</span>
        <span class="text-3xl sm:text-4xl font-bold mt-1 tracking-tight">{{ formatCurrency(grandTotal) }}</span>
        
        <div v-if="discount > 0" class="mt-2 text-xs bg-indigo-700/80 px-3 py-1 rounded-full text-indigo-100 flex items-center gap-1.5 font-medium">
          <Sparkles class="w-3.5 h-3.5 text-amber-300" />
          <span>{{ benefitDescription }} (-{{ formatCurrency(discount) }})</span>
        </div>
      </div>

      <div class="p-5 space-y-4 overflow-y-auto flex-1">
        <!-- Status Pembayaran: Lunas vs Belum Lunas -->
        <div>
          <label class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block mb-2">Status Pembayaran</label>
          <div class="grid grid-cols-2 gap-2">
            <button
              @click="paymentStatus = 'lunas'; if(amountPaid === 0) setExactPayment();"
              class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[44px] cursor-pointer"
              :class="paymentStatus === 'lunas' ? 'bg-indigo-50 border-indigo-500 text-indigo-700 shadow-xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
            >
              <Check class="w-4 h-4" />
              <span>Bayar Sekarang (Lunas)</span>
            </button>
            <button
              @click="paymentStatus = 'belum_lunas'"
              class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[44px] cursor-pointer"
              :class="paymentStatus === 'belum_lunas' ? 'bg-amber-50 border-amber-500 text-amber-800 shadow-xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
            >
              <Clock class="w-4 h-4" />
              <span>Bayar Nanti (Ambil)</span>
            </button>
          </div>
        </div>

        <!-- Metode Pembayaran (Jika Lunas) -->
        <div v-if="paymentStatus === 'lunas'">
          <label class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block mb-2">Metode Pembayaran</label>
          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="m in paymentMethods"
              :key="m.id"
              @click="selectedMethodId = m.id"
              class="py-3 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[48px] cursor-pointer"
              :class="selectedMethodId === m.id ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs shadow-indigo-200' : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
            >
              <Banknote v-if="m.id === 1" class="w-4 h-4" />
              <QrCode v-else class="w-4 h-4" />
              <span>{{ m.name }}</span>
            </button>
          </div>
        </div>

        <!-- Uang Diterima & Kembalian (Jika Tunai & Lunas) -->
        <div v-if="paymentStatus === 'lunas' && selectedMethodId === 1" class="space-y-3 pt-1">
          <div>
            <label class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block mb-1">Uang Diterima (Rp)</label>
            <input 
              v-model.number="amountPaid" 
              type="number" 
              class="w-full text-lg sm:text-xl font-semibold px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-hidden focus:border-indigo-600"
            />
          </div>

          <!-- Quick Presets -->
          <div class="flex flex-wrap gap-2">
            <button 
              @click="setExactPayment" 
              class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-medium text-slate-700 min-h-[36px] cursor-pointer"
            >
              Uang Pas
            </button>
            <button 
              v-for="amt in [20000, 50000, 100000]" 
              :key="amt"
              @click="setPresetAmount(amt)"
              class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-medium text-slate-700 min-h-[36px] cursor-pointer"
            >
              {{ formatCurrency(amt) }}
            </button>
          </div>

          <!-- Kembalian Display -->
          <div class="p-3.5 rounded-xl bg-slate-100 flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Kembalian:</span>
            <span class="text-base sm:text-lg font-bold text-emerald-600">{{ formatCurrency(change) }}</span>
          </div>
        </div>

        <!-- Estimasi Pengerjaan -->
        <div>
          <label class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block mb-1">Estimasi Selesai (Hari)</label>
          <select 
            v-model.number="estimatedDays"
            class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:outline-hidden focus:border-indigo-500 font-medium"
          >
            <option :value="1">1 Hari (Besok)</option>
            <option :value="2">2 Hari (Standar)</option>
            <option :value="3">3 Hari</option>
          </select>
        </div>
      </div>

      <!-- Action Footer -->
      <div class="p-5 border-t border-slate-100 bg-white">
        <button 
          @click="handleSubmit"
          :disabled="isSubmitting"
          class="w-full h-11 sm:h-12 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-400 disabled:border disabled:border-slate-200 text-white font-semibold text-sm shadow-xs shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
        >
          <Loader2 v-if="isSubmitting" class="w-5 h-5 animate-spin" />
          <span v-else>Simpan Transaksi & Cetak Nota</span>
        </button>
      </div>
    </div>
  </div>
</template>