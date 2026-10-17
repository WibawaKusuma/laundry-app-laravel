<script setup>
import { CheckCircle2, MessageCircle, Printer, X, ArrowRight } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  orderData: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['close']);

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
};

const openWhatsApp = () => {
  if (props.orderData?.whatsapp_url) {
    window.open(props.orderData.whatsapp_url, '_blank');
  } else {
    alert('Nomor WhatsApp pelanggan tidak tersedia.');
  }
};

const printReceipt = () => {
  // Triggers browser print or Web Bluetooth ESC/POS printer
  window.print();
};
</script>

<template>
  <div v-if="show && orderData" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Success Banner -->
      <div class="p-6 bg-emerald-600 text-white text-center relative">
        <button 
          @click="$emit('close')"
          class="absolute right-4 top-4 p-1.5 rounded-full text-emerald-200 hover:text-white hover:bg-emerald-700/50"
        >
          <X class="w-5 h-5" />
        </button>
        <div class="w-14 h-14 rounded-full bg-emerald-500 text-white flex items-center justify-center mx-auto mb-3 shadow-lg shadow-emerald-700/50">
          <CheckCircle2 class="w-8 h-8" />
        </div>
        <h3 class="text-xl font-black">Pesanan Berhasil Disimpan!</h3>
        <p class="text-xs text-emerald-100 mt-1 font-medium">Nota transaksi telah terkunci dan tersimpan ke sistem.</p>
      </div>

      <!-- Order Summary Card -->
      <div class="p-5 space-y-3 bg-white">
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
          <div class="flex items-center justify-between">
            <span class="text-slate-500">No. Nota:</span>
            <span class="font-extrabold text-slate-800 text-sm">{{ orderData.transaction?.invoice_code }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-500">Pelanggan:</span>
            <span class="font-bold text-slate-800">{{ orderData.customer?.name || orderData.transaction?.customer_name || 'Pelanggan Umum' }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-500">Total Tagihan:</span>
            <span class="font-black text-indigo-600 text-base">{{ formatCurrency(orderData.transaction?.grand_total) }}</span>
          </div>
          <div v-if="orderData.transaction?.payment_status === 'lunas'" class="flex items-center justify-between pt-1 border-t border-slate-200">
            <span class="text-slate-500">Uang Diterima:</span>
            <span class="font-bold text-slate-700">{{ formatCurrency(orderData.amount_paid) }}</span>
          </div>
          <div v-if="orderData.transaction?.payment_status === 'lunas' && orderData.change > 0" class="flex items-center justify-between">
            <span class="text-slate-500">Kembalian:</span>
            <span class="font-extrabold text-emerald-600 text-sm">{{ formatCurrency(orderData.change) }}</span>
          </div>
          <div class="flex items-center justify-between pt-1">
            <span class="text-slate-500">Status Pembayaran:</span>
            <span 
              class="font-extrabold px-2 py-0.5 rounded-full text-[10px] uppercase tracking-wider"
              :class="orderData.transaction?.payment_status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
            >
              {{ orderData.transaction?.payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS' }}
            </span>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-2 pt-2">
          <!-- WhatsApp Button -->
          <button
            @click="openWhatsApp"
            class="w-full h-12 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm shadow-lg shadow-emerald-200 flex items-center justify-center gap-2 transition-all active:scale-98"
          >
            <MessageCircle class="w-5 h-5" />
            <span>Kirim Nota WhatsApp</span>
          </button>

          <!-- Thermal Print Button -->
          <button
            @click="printReceipt"
            class="w-full h-12 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm shadow-md flex items-center justify-center gap-2 transition-all active:scale-98"
          >
            <Printer class="w-5 h-5" />
            <span>Cetak Struk Nota</span>
          </button>

          <!-- Done / Next Order Button -->
          <button
            @click="$emit('close')"
            class="w-full h-11 rounded-2xl border border-slate-200 hover:bg-slate-50 text-slate-600 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors"
          >
            <span>Transaksi Baru</span>
            <ArrowRight class="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>