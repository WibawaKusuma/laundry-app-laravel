<script setup>
import { computed } from 'vue';
import OrderStatusBadge from './OrderStatusBadge.vue';
import { 
  X, 
  MessageCircle, 
  Printer, 
  CreditCard, 
  Calendar, 
  Clock, 
  CheckCircle2, 
  AlertCircle, 
  User, 
  Phone 
} from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  order: Object,
  readyWaUrl: String,
  receiptWaUrl: String,
});

const emit = defineEmits(['close', 'updateStatus', 'openPay', 'printReceipt']);

const isPaid = computed(() => props.order?.payment_status === 'lunas');

const steps = [
  { key: 'antrian', label: 'Antrian' },
  { key: 'cuci', label: 'Cuci' },
  { key: 'kering', label: 'Kering' },
  { key: 'setrika', label: 'Setrika' },
  { key: 'siap_ambil', label: 'Siap Ambil' },
  { key: 'selesai', label: 'Selesai' },
];

const currentStepIdx = computed(() => {
  return steps.findIndex(s => s.key === props.order?.status);
});

const canChangeTo = (targetKey) => {
  if (!props.order) return false;
  if (props.order.status === 'batal') return false;
  if (props.order.status === 'selesai' && targetKey !== 'selesai') return false;
  if (targetKey === 'selesai' && !isPaid.value) return false;
  return true;
};

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  const d = new Date(dateStr);
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(d);
};
</script>

<template>
  <div v-if="show && order" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
      <!-- Modal Header -->
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
        <div class="flex items-center gap-3">
          <div>
            <div class="flex items-center gap-2">
              <h3 class="font-extrabold text-slate-900 text-lg font-mono">{{ order.invoice_code }}</h3>
              <OrderStatusBadge :status="order.status" size="sm" />
            </div>
            <p class="text-xs text-slate-500 mt-0.5">{{ order.branch_name }}</p>
          </div>
        </div>
        <button 
          @click="emit('close')" 
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center transition-all"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Modal Body (Scrollable) -->
      <div class="p-6 overflow-y-auto space-y-6 flex-1">
        <!-- Customer Card -->
        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold">
              {{ order.customer_name?.charAt(0) || 'U' }}
            </div>
            <div>
              <div class="flex items-center gap-2">
                <span class="font-bold text-slate-900 text-sm">{{ order.customer_name || 'Pelanggan Umum' }}</span>
                <span class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded-sm bg-slate-200 text-slate-700">
                  {{ order.customer_type || 'umum' }}
                </span>
              </div>
              <div class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                <Phone class="w-3.5 h-3.5" />
                <span>{{ order.customer_phone || '-' }}</span>
              </div>
            </div>
          </div>
          <div class="text-right">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Status Tagihan</div>
            <span 
              class="inline-block px-2.5 py-1 rounded-full text-xs font-bold mt-1"
              :class="isPaid ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
            >
              {{ isPaid ? 'LUNAS' : 'BELUM LUNAS' }}
            </span>
          </div>
        </div>

        <!-- Workflow Stepper Progression -->
        <div>
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Progres Pengerjaan</h4>
          <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
            <button 
              v-for="step in steps" 
              :key="step.key"
              @click="canChangeTo(step.key) && emit('updateStatus', order, step.key)"
              :disabled="!canChangeTo(step.key) || order.status === step.key"
              class="p-2.5 rounded-xl border text-center transition-all flex flex-col items-center justify-center min-h-[56px]"
              :class="[
                order.status === step.key 
                  ? 'bg-indigo-600 text-white border-indigo-600 shadow-md font-bold' 
                  : canChangeTo(step.key)
                    ? 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 cursor-pointer font-medium'
                    : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-60'
              ]"
            >
              <span class="text-xs">{{ step.label }}</span>
            </button>
          </div>
          <p v-if="!isPaid" class="text-xs text-rose-600 mt-2 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5" />
            <span>Nota harus berstatus <strong>Lunas</strong> sebelum dapat diserahkan ke pelanggan (Selesai).</span>
          </p>
        </div>

        <!-- Itemized Breakdown -->
        <div>
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Rincian Layanan</h4>
          <div class="border border-slate-200 rounded-2xl overflow-hidden divide-y divide-slate-100">
            <div v-for="(item, idx) in order.items || []" :key="idx" class="p-3 flex items-center justify-between text-xs">
              <div>
                <span class="font-bold text-slate-800">{{ item.qty }} {{ item.unit_name }} - {{ item.package_name }}</span>
                <p v-if="item.customer_notes" class="text-slate-400 italic text-[11px] mt-0.5">Catatan: {{ item.customer_notes }}</p>
              </div>
              <span class="font-bold text-slate-900">Rp {{ Number(item.subtotal).toLocaleString('id-ID') }}</span>
            </div>
          </div>
        </div>

        <!-- Timeline & Dates -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80">
          <div>
            <div class="text-slate-400 font-medium">Tgl Masuk</div>
            <div class="font-bold text-slate-800 mt-0.5">{{ formatDate(order.entry_date) }}</div>
          </div>
          <div>
            <div class="text-slate-400 font-medium">Est. Selesai</div>
            <div class="font-bold text-slate-800 mt-0.5">{{ formatDate(order.deadline) }}</div>
          </div>
          <div>
            <div class="text-slate-400 font-medium">Tgl Selesai</div>
            <div class="font-bold text-slate-800 mt-0.5">{{ formatDate(order.completion_date) }}</div>
          </div>
          <div>
            <div class="text-slate-400 font-medium">Tgl Diambil</div>
            <div class="font-bold text-slate-800 mt-0.5">{{ formatDate(order.pickup_date) }}</div>
          </div>
        </div>

        <!-- Total Breakdown -->
        <div class="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
          <div class="flex justify-between text-slate-600">
            <span>Subtotal Normal</span>
            <span>Rp {{ Number(order.subtotal_normal || 0).toLocaleString('id-ID') }}</span>
          </div>
          <div v-if="Number(order.discount_total) > 0" class="flex justify-between text-emerald-600 font-medium">
            <span>Diskon Promo / Reward</span>
            <span>- Rp {{ Number(order.discount_total).toLocaleString('id-ID') }}</span>
          </div>
          <div class="flex justify-between text-base font-extrabold text-slate-900 pt-1 border-t border-slate-200">
            <span>Total Tagihan</span>
            <span>Rp {{ Number(order.grand_total || 0).toLocaleString('id-ID') }}</span>
          </div>
        </div>
      </div>

      <!-- Modal Footer Action Bar -->
      <div class="p-4 border-t border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <!-- WhatsApp Invoice Button -->
          <a 
            v-if="receiptWaUrl" 
            :href="receiptWaUrl" 
            target="_blank"
            class="px-3 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center gap-1.5 transition-all min-h-[44px] shadow-sm"
          >
            <MessageCircle class="w-4 h-4" />
            <span>WA Nota</span>
          </a>

          <!-- WhatsApp Ready Button -->
          <a 
            v-if="readyWaUrl && order.status === 'siap_ambil'" 
            :href="readyWaUrl" 
            target="_blank"
            class="px-3 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold flex items-center gap-1.5 transition-all min-h-[44px] shadow-sm animate-pulse"
          >
            <MessageCircle class="w-4 h-4" />
            <span>WA Siap Ambil</span>
          </a>

          <!-- Thermal Print Button -->
          <button 
            @click="emit('printReceipt', order)" 
            class="px-3 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold flex items-center gap-1.5 transition-all min-h-[44px]"
          >
            <Printer class="w-4 h-4" />
            <span>Cetak Thermal</span>
          </button>
        </div>

        <!-- Selesaikan Pembayaran button if unpaid -->
        <button 
          v-if="!isPaid && order.status !== 'batal'"
          @click="emit('openPay', order)"
          class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold flex items-center gap-2 transition-all min-h-[44px] shadow-md shadow-indigo-200"
        >
          <CreditCard class="w-4 h-4" />
          <span>Bayar Tagihan</span>
        </button>
      </div>
    </div>
  </div>
</template>