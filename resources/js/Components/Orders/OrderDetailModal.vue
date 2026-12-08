<script setup>
import { ref, computed } from 'vue';
import OrderStatusBadge from './OrderStatusBadge.vue';
import OrderPaymentHistory from './OrderPaymentHistory.vue';
import OrderStatusTimeline from './OrderStatusTimeline.vue';
import { AppBadge } from '@/Components/UI';
import { 
  X, MessageCircle, Printer, CreditCard, Calendar, Clock, 
  AlertCircle, Phone, MapPin, Sparkles, Layers, ListFilter, History,
  Flower2, Shirt
} from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  order: Object,
  readyWaUrl: String,
  receiptWaUrl: String,
});

const emit = defineEmits(['close', 'updateStatus', 'openPay', 'printReceipt']);

const activeTab = ref('items'); // items, payments, timeline
const newRackLocation = ref('');
const isEditingRack = ref(false);

const isPaid = computed(() => props.order?.payment_status === 'lunas');

const steps = [
  { key: 'antrian', label: '1. Proses Pengerjaan', activeMatches: ['antrian', 'cuci', 'kering', 'setrika'] },
  { key: 'siap_ambil', label: '2. Siap Diambil', activeMatches: ['siap_ambil'] },
  { key: 'selesai', label: '3. Sudah Diambil', activeMatches: ['selesai'] },
];

const isStepActive = (step) => step.activeMatches.includes(props.order?.status);

const canChangeTo = (targetKey) => {
  if (!props.order) return false;
  if (props.order.status === 'batal') return false;
  if (props.order.status === 'selesai' && targetKey !== 'selesai') return false;
  return true;
};

const handleStepClick = (targetKey) => {
  if (targetKey === 'selesai' && !isPaid.value) {
    emit('openPay', props.order);
    return;
  }
  const rack = targetKey === 'siap_ambil' ? (newRackLocation.value || props.order.rack_location) : undefined;
  emit('updateStatus', props.order, targetKey, { rack_location: rack });
};

const handleSaveRack = () => {
  if (!newRackLocation.value) return;
  emit('updateStatus', props.order, props.order.status, { rack_location: newRackLocation.value });
  isEditingRack.value = false;
};

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
  }).format(new Date(dateStr));
};
</script>

<template>
  <div v-if="show && order" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div>
          <div class="flex items-center gap-2">
            <h3 class="font-semibold text-slate-800 text-base sm:text-lg font-mono tracking-tight">{{ order.invoice_code }}</h3>
            <OrderStatusBadge :status="order.status" size="sm" />
          </div>
          <p class="text-xs text-slate-500 mt-0.5">{{ order.branch_name }}</p>
        </div>
        <button @click="emit('close')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer">
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Scrollable Body -->
      <div class="p-4 sm:p-6 overflow-y-auto space-y-4 flex-1">
        <!-- Customer & Attributes Card -->
        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-3.5 space-y-3">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold">
                {{ order.customer_name?.charAt(0) || 'U' }}
              </div>
              <div>
                <div class="flex items-center gap-2">
                  <span class="font-semibold text-slate-800 text-sm">{{ order.customer_name || 'Pelanggan Umum' }}</span>
                  <span class="text-[10px] uppercase font-medium px-1.5 py-0.5 rounded-sm bg-slate-200 text-slate-700">
                    {{ order.customer_type || 'umum' }}
                  </span>
                </div>
                <div class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                  <Phone class="w-3.5 h-3.5" />
                  <span>{{ order.customer_phone || '-' }}</span>
                </div>
              </div>
            </div>
            <AppBadge :variant="isPaid ? 'emerald' : 'rose'" size="lg" dot>
              {{ isPaid ? 'LUNAS' : (Number(order.remaining_balance) < Number(order.grand_total) ? 'SEBAGIAN (DP)' : 'BELUM LUNAS') }}
            </AppBadge>
          </div>

          <!-- Badges Bar: Perfume, Pieces, Rack Location -->
          <div class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 flex-wrap">
              <span v-if="order.perfume_name" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 font-medium">
                <Flower2 class="w-3.5 h-3.5 text-purple-600" />
                <span>{{ order.perfume_name }}</span>
              </span>
              <span v-if="order.total_pieces > 0" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 font-medium">
                <Shirt class="w-3.5 h-3.5 text-sky-600" />
                <span>{{ order.total_pieces }} Pcs</span>
              </span>
            </div>

            <!-- Rack Location with Quick Edit -->
            <div class="flex items-center gap-1.5 text-xs">
              <MapPin class="w-3.5 h-3.5 text-amber-600" />
              <div v-if="!isEditingRack" class="flex items-center gap-1">
                <span class="font-semibold text-slate-800">{{ order.rack_location || 'Belum di rak' }}</span>
                <button @click="isEditingRack = true; newRackLocation = order.rack_location || '';" class="text-indigo-600 hover:underline text-[11px] font-semibold ml-1 cursor-pointer">
                  Ubah
                </button>
              </div>
              <div v-else class="flex items-center gap-1">
                <input v-model="newRackLocation" placeholder="Rak A-1..." class="px-2 py-0.5 text-xs rounded-md border border-slate-300 w-24" />
                <button @click="handleSaveRack" class="px-2 py-0.5 bg-indigo-600 text-white rounded-md text-xs font-semibold cursor-pointer">Simpan</button>
                <button @click="isEditingRack = false" class="text-slate-400 text-xs cursor-pointer">Batal</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Workflow Stepper Progression -->
        <div>
          <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Progres Pengerjaan</h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <button 
              v-for="step in steps" 
              :key="step.key"
              @click="handleStepClick(step.key)"
              :disabled="!canChangeTo(step.key) || isStepActive(step)"
              class="p-3 rounded-xl border text-center transition-all flex flex-col items-center justify-center min-h-[48px] cursor-pointer"
              :class="[
                isStepActive(step) 
                  ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs font-semibold' 
                  : canChangeTo(step.key)
                    ? 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 font-medium'
                    : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-60'
              ]"
            >
              <span class="text-xs font-semibold">{{ step.label }}</span>
            </button>
          </div>
          <p v-if="!isPaid" class="text-xs text-rose-600 mt-2 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5" />
            <span>Nota harus <strong>Lunas</strong> sebelum diserahkan ke pelanggan (Selesai). Sisa: Rp {{ Number(order.remaining_balance || order.grand_total).toLocaleString('id-ID') }}</span>
          </p>
        </div>

        <!-- Tab Navigation: Layanan, Pembayaran, Timeline -->
        <div class="flex items-center gap-1 border-b border-slate-200 pb-1">
          <button @click="activeTab = 'items'" class="px-3 py-1.5 rounded-lg text-xs transition-colors flex items-center gap-1.5 cursor-pointer" :class="activeTab === 'items' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 font-medium'">
            <ListFilter class="w-3.5 h-3.5" />
            <span>Rincian Layanan</span>
          </button>
          <button @click="activeTab = 'payments'" class="px-3 py-1.5 rounded-lg text-xs transition-colors flex items-center gap-1.5 cursor-pointer" :class="activeTab === 'payments' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 font-medium'">
            <CreditCard class="w-3.5 h-3.5" />
            <span>Riwayat Bayar ({{ (order.payments || []).length }})</span>
          </button>
          <button @click="activeTab = 'timeline'" class="px-3 py-1.5 rounded-lg text-xs transition-colors flex items-center gap-1.5 cursor-pointer" :class="activeTab === 'timeline' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 font-medium'">
            <History class="w-3.5 h-3.5" />
            <span>Log Operator ({{ (order.status_logs || []).length }})</span>
          </button>
        </div>

        <!-- Tab 1: Itemized Breakdown -->
        <div v-if="activeTab === 'items'" class="space-y-3">
          <div class="border border-slate-200 rounded-2xl overflow-hidden divide-y divide-slate-100">
            <div v-for="(item, idx) in order.items || []" :key="idx" class="p-3 flex items-center justify-between text-xs">
              <div>
                <div class="flex items-center gap-1.5">
                  <span class="font-semibold text-slate-800">{{ item.qty }} {{ item.unit_name }} - {{ item.package_name }}</span>
                  <span v-if="item.piece_count > 0" class="text-[10px] font-medium px-1.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100">
                    {{ item.piece_count }} pcs
                  </span>
                </div>
                <p v-if="item.customer_notes" class="text-slate-400 italic text-[11px] mt-0.5">Catatan: {{ item.customer_notes }}</p>
              </div>
              <span class="font-semibold text-slate-900">Rp {{ Number(item.subtotal).toLocaleString('id-ID') }}</span>
            </div>
          </div>

          <!-- Total Breakdown Snapshot -->
          <div class="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
            <div class="flex justify-between text-slate-600">
              <span>Subtotal Normal</span>
              <span>Rp {{ Number(order.subtotal_normal || 0).toLocaleString('id-ID') }}</span>
            </div>
            <div v-if="Number(order.discount_total) > 0" class="flex justify-between text-emerald-600 font-medium">
              <span>Diskon</span>
              <span>- Rp {{ Number(order.discount_total).toLocaleString('id-ID') }}</span>
            </div>
            <div class="flex justify-between text-base font-semibold text-slate-900 pt-1 border-t border-slate-200">
              <span>Total Tagihan</span>
              <span>Rp {{ Number(order.grand_total || 0).toLocaleString('id-ID') }}</span>
            </div>
          </div>
        </div>

        <!-- Tab 2: Payments History -->
        <OrderPaymentHistory v-else-if="activeTab === 'payments'" :order="order" :payments="order.payments || []" @openPay="emit('openPay', order)" />

        <!-- Tab 3: Status Logs Timeline -->
        <OrderStatusTimeline v-else-if="activeTab === 'timeline'" :logs="order.status_logs || []" />
      </div>

      <!-- Modal Footer -->
      <div class="p-4 border-t border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <a v-if="receiptWaUrl" :href="receiptWaUrl" target="_blank" class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 min-h-[44px] transition-colors">
            <MessageCircle class="w-4 h-4" />
            <span>WA Nota</span>
          </a>
          <span
            v-else-if="order.customer_phone && order.customer_phone !== '-' && order.customer_phone !== '0'"
            class="px-3 py-2 rounded-xl bg-emerald-600/50 text-white text-xs font-semibold flex items-center gap-1.5 min-h-[44px] cursor-wait select-none"
          >
            <MessageCircle class="w-4 h-4" />
            <span>WA Nota</span>
          </span>
          <a v-if="readyWaUrl && order.status === 'siap_ambil'" :href="readyWaUrl" target="_blank" class="px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold flex items-center gap-1.5 min-h-[44px] animate-pulse">
            <MessageCircle class="w-4 h-4" />
            <span>WA Siap Ambil</span>
          </a>
          <button @click="emit('printReceipt', order)" class="px-3 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold flex items-center gap-1.5 min-h-[44px] cursor-pointer">
            <Printer class="w-4 h-4" />
            <span>Cetak Thermal</span>
          </button>
        </div>

        <button v-if="!isPaid && order.status !== 'batal'" @click="emit('openPay', order)" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center gap-2 min-h-[44px] shadow-sm cursor-pointer">
          <CreditCard class="w-4 h-4" />
          <span>{{ Number(order.remaining_balance) < Number(order.grand_total) ? 'Pelunasan Tagihan' : 'Bayar Tagihan' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>