<script setup>
import { ref, computed, watch } from 'vue';
import { CheckCircle2, MessageCircle, Printer, X, ArrowRight, Bluetooth, Loader2, Phone, Flower2 } from '@lucide/vue';
import { useBluetoothPrinter } from '@/utils/escpos';
import { printThermalReceipt } from '@/utils/thermalPrinter';
import { usePage } from '@inertiajs/vue3';
import { useToast } from '@/composables/useToast';

const toast = useToast();

const props = defineProps({
  show: Boolean,
  orderData: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const page = usePage();
const { isConnected, isPrinting, printerName, printBase64 } = useBluetoothPrinter();
const customPhone = ref('');
const showPhonePrompt = ref(false);

const customerPhone = computed(() => {
  const p = props.orderData?.customer?.phone || props.orderData?.transaction?.customer_phone;
  if (!p || p === '-' || p.trim().length < 8) return null;
  return p.trim();
});

watch(() => [props.show, props.orderData], () => {
  showPhonePrompt.value = false;
  customPhone.value = '';
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const formatDate = (val) => {
  if (!val) return '-';
  return new Date(val).toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const openWhatsApp = () => {
  if (props.orderData?.whatsapp_url) {
    window.open(props.orderData.whatsapp_url, '_blank');
    return;
  }

  // Fallback: check if customer phone exists in orderData
  if (customerPhone.value) {
    const clean = customerPhone.value.replace(/[^0-9]/g, '');
    const cleanPhone = clean.startsWith('0') ? '62' + clean.slice(1) : (clean.startsWith('8') ? '62' + clean : clean);
    const invoiceCode = props.orderData?.transaction?.invoice_code || 'Nota';
    const total = formatCurrency(props.orderData?.transaction?.grand_total);
    const status = (props.orderData?.transaction?.payment_status || 'BELUM LUNAS').toUpperCase();
    const text = encodeURIComponent(
      `*=== NOTA TRANSAKSI ===*\nNo. Nota: *${invoiceCode}*\nPelanggan: *${props.orderData?.customer?.name || props.orderData?.transaction?.customer_name || 'Pelanggan'}*\nTotal: *${total}*\nStatus: *${status}*\nTerima kasih!`
    );
    window.open(`https://wa.me/${cleanPhone}?text=${text}`, '_blank');
    return;
  }

  // Only prompt for guest customers without a registered phone number
  showPhonePrompt.value = true;
};

const sendCustomWhatsApp = () => {
  const phone = customPhone.value.replace(/[^0-9]/g, '');
  if (!phone) {
    toast.warning('Masukkan nomor WhatsApp yang valid!');
    return;
  }
  const cleanPhone = phone.startsWith('0') ? '62' + phone.slice(1) : (phone.startsWith('8') ? '62' + phone : phone);
  const text = encodeURIComponent(
    `=== NOTA TRANSAKSI ===\nNo. Nota: ${props.orderData?.transaction?.invoice_code}\nTotal: ${formatCurrency(props.orderData?.transaction?.grand_total)}\nStatus: ${props.orderData?.transaction?.payment_status?.toUpperCase()}\nTerima kasih!`
  );
  window.open(`https://wa.me/${cleanPhone}?text=${text}`, '_blank');
  showPhonePrompt.value = false;
};

const handleThermalPrint = async () => {
  const base64 = props.orderData?.escpos_58;
  await printBase64(base64, () => {
    printThermalReceipt(
      props.orderData,
      page.props.configs,
      page.props.active_branch,
      page.props.auth?.user?.name
    );
  });
};
</script>

<template>
  <div v-if="show && orderData" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Success Banner -->
      <div class="p-6 bg-emerald-600 text-white text-center relative">
        <button 
          @click="$emit('close')"
          class="absolute right-4 top-4 p-1.5 rounded-full text-emerald-200 hover:text-white hover:bg-emerald-700/50 min-h-[44px] min-w-[44px] flex items-center justify-center"
        >
          <X class="w-5 h-5" />
        </button>
        <div class="w-14 h-14 rounded-full bg-emerald-500 text-white flex items-center justify-center mx-auto mb-3 shadow-lg shadow-emerald-700/50">
          <CheckCircle2 class="w-8 h-8" />
        </div>
        <h3 class="text-lg sm:text-xl font-bold">Pesanan Berhasil Disimpan!</h3>
        <p class="text-xs text-emerald-100 mt-1 font-normal">Nota transaksi telah terkunci dan tersimpan ke sistem.</p>
      </div>

      <!-- Order Summary Card -->
      <div class="p-5 space-y-3 bg-white">
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
          <div class="flex items-center justify-between">
            <span class="text-slate-500 font-medium">No. Nota:</span>
            <span class="font-semibold text-slate-800 text-sm">{{ orderData.transaction?.invoice_code }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-500 font-medium">Pelanggan:</span>
            <span class="font-semibold text-slate-800">{{ orderData.customer?.name || orderData.transaction?.customer_name || 'Pelanggan Umum' }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-500 font-medium">Total Tagihan:</span>
            <span class="font-bold text-indigo-600 text-base">{{ formatCurrency(orderData.transaction?.grand_total) }}</span>
          </div>
          <div v-if="orderData.transaction?.deadline" class="flex items-center justify-between">
            <span class="text-slate-500 font-medium">Estimasi Selesai:</span>
            <span class="font-semibold text-slate-800">{{ formatDate(orderData.transaction.deadline) }}</span>
          </div>
          <div v-if="orderData.transaction?.perfume_name || orderData.transaction?.total_pieces > 0" class="flex items-center justify-between text-slate-500 font-medium">
            <span>Parfum & Potong:</span>
            <span class="font-semibold text-slate-700 flex items-center gap-1">
              <span v-if="orderData.transaction?.perfume_name" class="inline-flex items-center gap-1">
                <Flower2 class="w-3.5 h-3.5 text-purple-600" />
                <span>{{ orderData.transaction.perfume_name }}</span>
              </span>
              <span v-if="orderData.transaction?.total_pieces > 0">({{ orderData.transaction.total_pieces }} Pcs)</span>
            </span>
          </div>
          <div v-if="orderData.transaction?.payment_status === 'lunas'" class="flex items-center justify-between pt-1 border-t border-slate-200">
            <span class="text-slate-500 font-medium">Uang Diterima:</span>
            <span class="font-semibold text-slate-700">{{ formatCurrency(orderData.amount_paid) }}</span>
          </div>
          <div v-if="orderData.transaction?.payment_status === 'lunas' && orderData.change > 0" class="flex items-center justify-between">
            <span class="text-slate-500 font-medium">Kembalian:</span>
            <span class="font-semibold text-emerald-600 text-sm">{{ formatCurrency(orderData.change) }}</span>
          </div>
          <div v-if="orderData.transaction?.payment_status === 'dp' || (Number(orderData.transaction?.remaining_balance) > 0 && Number(orderData.transaction?.remaining_balance) < Number(orderData.transaction?.grand_total))" class="space-y-1 pt-1 border-t border-slate-200">
            <div class="flex items-center justify-between">
              <span class="text-slate-500 font-medium">DP Dibayar:</span>
              <span class="font-semibold text-slate-800">{{ formatCurrency(orderData.amount_paid) }}</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-rose-600 font-bold">Sisa Tagihan:</span>
              <span class="font-semibold text-rose-600 text-sm tabular-nums">{{ formatCurrency(orderData.transaction?.remaining_balance) }}</span>
            </div>
          </div>
          <div class="flex items-center justify-between pt-1">
            <span class="text-slate-500 font-medium">Status Pembayaran:</span>
            <span 
              class="font-semibold px-2.5 py-0.5 rounded-full text-[10px] uppercase tracking-wider"
              :class="orderData.transaction?.payment_status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
            >
              {{ orderData.transaction?.payment_status === 'lunas' ? 'LUNAS' : (orderData.transaction?.payment_status === 'dp' ? 'SEBAGIAN (DP)' : 'BAYAR SAAT AMBIL') }}
            </span>
          </div>
        </div>

        <!-- Phone input fallback ONLY for guest customer without registered phone -->
        <div v-if="!customerPhone && showPhonePrompt" class="p-3.5 bg-emerald-50 rounded-2xl border border-emerald-200 space-y-2">
          <div class="flex items-center justify-between text-emerald-900">
            <label class="text-[11px] font-semibold flex items-center gap-1.5">
              <Phone class="w-3.5 h-3.5 text-emerald-600" />
              Kirim Nota ke WhatsApp:
            </label>
            <button 
              @click="showPhonePrompt = false" 
              class="text-emerald-600 hover:text-emerald-800 p-0.5 rounded cursor-pointer"
              title="Tutup"
            >
              <X class="w-4 h-4" />
            </button>
          </div>
          <div class="flex items-center gap-2">
            <input 
              v-model="customPhone" 
              type="tel" 
              placeholder="08xxxxxxxxxx" 
              class="flex-1 px-3 py-2 bg-white rounded-xl border border-emerald-300 text-xs font-medium focus:outline-hidden"
              @keyup.enter="sendCustomWhatsApp"
              autofocus
            />
            <button 
              @click="sendCustomWhatsApp"
              class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-semibold text-xs shadow-xs cursor-pointer"
            >
              Kirim
            </button>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-2 pt-2">
          <!-- WhatsApp Button -->
          <button
            @click="openWhatsApp"
            class="w-full h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm shadow-xs shadow-emerald-200 flex items-center justify-center gap-2 transition-all active:scale-98 cursor-pointer"
          >
            <MessageCircle class="w-4 h-4 sm:w-5 sm:h-5" />
            <span>Kirim Nota WhatsApp</span>
            <span v-if="customerPhone" class="text-xs font-normal opacity-90">({{ customerPhone }})</span>
          </button>

          <!-- Thermal Print Button -->
          <button
            @click="handleThermalPrint"
            :disabled="isPrinting"
            class="w-full h-11 rounded-xl bg-slate-800 hover:bg-slate-900 disabled:bg-slate-100 disabled:text-slate-400 text-white font-semibold text-sm shadow-xs flex items-center justify-center gap-2 transition-all active:scale-98 cursor-pointer"
          >
            <Loader2 v-if="isPrinting" class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" />
            <template v-else>
              <Printer class="w-4 h-4 sm:w-5 sm:h-5" />
              <span>{{ isConnected ? `Cetak ke ${printerName}` : 'Cetak Struk Thermal' }}</span>
              <Bluetooth v-if="isConnected" class="w-4 h-4 text-sky-400" />
            </template>
          </button>

          <!-- Done / Next Order Button -->
          <button
            @click="$emit('close')"
            class="w-full h-11 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
          >
            <span>Transaksi Baru</span>
            <ArrowRight class="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>