<script setup>
import { ref, computed } from 'vue';
import { X, Check, Banknote, QrCode, CreditCard, Clock } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  subtotal: {
    type: Number,
    default: 0,
  },
  customer: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(['close', 'submit']);

const paymentMethod = ref('cash');
const amountPaid = ref(0);
const paymentStatus = ref('lunas'); // lunas, belum_lunas
const estimatedDays = ref(2);

const grandTotal = computed(() => props.subtotal); // Real calculation with promo service in Step 3/4
const change = computed(() => Math.max(0, amountPaid.value - grandTotal.value));

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
};

const setExactPayment = () => {
  amountPaid.value = grandTotal.value;
};

const setPresetAmount = (amt) => {
  amountPaid.value = amt;
};

const handleSubmit = () => {
  emit('submit', {
    payment_method: paymentMethod.value,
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
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div>
          <h3 class="font-extrabold text-slate-800 text-lg sm:text-xl">Pembayaran Pesanan</h3>
          <p class="text-xs text-slate-500 font-medium mt-0.5">Atas nama: <strong class="text-slate-800">{{ customer.name }}</strong></p>
        </div>
        <button 
          @click="$emit('close')" 
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center"
        >
          <X class="w-6 h-6" />
        </button>
      </div>

      <!-- Total Billing Display -->
      <div class="p-5 bg-indigo-600 text-white flex flex-col items-center justify-center">
        <span class="text-xs uppercase font-bold tracking-wider text-indigo-200">Total Tagihan</span>
        <span class="text-3xl sm:text-4xl font-black mt-1">{{ formatCurrency(grandTotal) }}</span>
      </div>

      <div class="p-5 space-y-4 overflow-y-auto flex-1">
        <!-- Status Pembayaran: Lunas vs Belum Lunas -->
        <div>
          <label class="text-xs font-bold text-slate-600 uppercase tracking-wider block mb-2">Status Pembayaran</label>
          <div class="grid grid-cols-2 gap-2">
            <button
              @click="paymentStatus = 'lunas'; if(amountPaid === 0) setExactPayment();"
              class="py-2.5 px-3 rounded-xl border text-sm font-bold flex items-center justify-center gap-2 min-h-[44px]"
              :class="paymentStatus === 'lunas' ? 'bg-indigo-50 border-indigo-500 text-indigo-700' : 'border-slate-200 text-slate-600'"
            >
              <Check class="w-4 h-4" />
              <span>Bayar Sekarang (Lunas)</span>
            </button>
            <button
              @click="paymentStatus = 'belum_lunas'"
              class="py-2.5 px-3 rounded-xl border text-sm font-bold flex items-center justify-center gap-2 min-h-[44px]"
              :class="paymentStatus === 'belum_lunas' ? 'bg-amber-50 border-amber-500 text-amber-800' : 'border-slate-200 text-slate-600'"
            >
              <Clock class="w-4 h-4" />
              <span>Bayar Nanti (Ambil)</span>
            </button>
          </div>
        </div>

        <!-- Metode Pembayaran (Jika Lunas) -->
        <div v-if="paymentStatus === 'lunas'">
          <label class="text-xs font-bold text-slate-600 uppercase tracking-wider block mb-2">Metode Pembayaran</label>
          <div class="grid grid-cols-3 gap-2">
            <button
              v-for="m in [
                { id: 'cash', label: 'Tunai', icon: Banknote },
                { id: 'qris', label: 'QRIS', icon: QrCode },
                { id: 'transfer', label: 'Transfer', icon: CreditCard }
              ]"
              :key="m.id"
              @click="paymentMethod = m.id"
              class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-bold flex flex-col items-center gap-1 min-h-[50px] justify-center"
              :class="paymentMethod === m.id ? 'bg-indigo-600 text-white border-indigo-600' : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
            >
              <component :is="m.icon" class="w-4 h-4" />
              <span>{{ m.label }}</span>
            </button>
          </div>
        </div>

        <!-- Uang Diterima & Kembalian (Jika Tunai & Lunas) -->
        <div v-if="paymentStatus === 'lunas' && paymentMethod === 'cash'" class="space-y-3 pt-2">
          <div>
            <label class="text-xs font-bold text-slate-600 uppercase tracking-wider block mb-1">Uang Diterima (Rp)</label>
            <input 
              v-model.number="amountPaid" 
              type="number" 
              class="w-full text-xl font-bold px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-hidden focus:border-indigo-600"
            />
          </div>

          <!-- Quick Presets -->
          <div class="flex flex-wrap gap-2">
            <button 
              @click="setExactPayment" 
              class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-bold text-slate-700 min-h-[36px]"
            >
              Uang Pas
            </button>
            <button 
              v-for="amt in [20000, 50000, 100000]" 
              :key="amt"
              @click="setPresetAmount(amt)"
              class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-xs font-bold text-slate-700 min-h-[36px]"
            >
              {{ formatCurrency(amt) }}
            </button>
          </div>

          <!-- Kembalian Display -->
          <div class="p-3.5 rounded-xl bg-slate-100 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-600">Kembalian:</span>
            <span class="text-lg font-black text-emerald-600">{{ formatCurrency(change) }}</span>
          </div>
        </div>
      </div>

      <!-- Action Footer -->
      <div class="p-5 border-t border-slate-100 bg-white">
        <button 
          @click="handleSubmit"
          class="w-full h-12 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-base shadow-lg shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all"
        >
          <span>Simpan Pesanan & Cetak</span>
        </button>
      </div>
    </div>
  </div>
</template>