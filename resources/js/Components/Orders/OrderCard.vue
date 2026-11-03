<script setup>
import { computed } from 'vue';
import OrderStatusBadge from './OrderStatusBadge.vue';
import { 
  User, 
  Phone, 
  Calendar, 
  AlertTriangle, 
  Check, 
  ChevronRight, 
  MessageCircle, 
  CreditCard 
} from '@lucide/vue';

const props = defineProps({
  order: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['openDetail', 'updateStatus', 'openWhatsAppReady', 'openPayModal']);

const isPaid = computed(() => props.order.payment_status === 'lunas');
const grandTotalFormatted = computed(() => {
  return new Intl.NumberFormat('id-ID').format(props.order.grand_total || 0);
});

// Deadline urgency calculation
const deadlineStatus = computed(() => {
  if (!props.order.deadline || props.order.status === 'selesai' || props.order.status === 'batal') {
    return null;
  }
  const now = new Date();
  const deadline = new Date(props.order.deadline);
  const diffHours = (deadline - now) / (1000 * 60 * 60);

  if (diffHours < 0) {
    return { label: 'Terlewat', classes: 'bg-rose-100 text-rose-700 font-bold' };
  } else if (diffHours <= 12) {
    return { label: 'Hari Ini', classes: 'bg-amber-100 text-amber-800 font-semibold' };
  } else if (diffHours <= 24) {
    return { label: 'Besok', classes: 'bg-sky-100 text-sky-800' };
  }
  return { 
    label: new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' }).format(deadline), 
    classes: 'bg-slate-100 text-slate-600' 
  };
});

// Next status workflow progression
const nextAction = computed(() => {
  switch (props.order.status) {
    case 'antrian':
      return { status: 'cuci', label: 'Cuci', classes: 'bg-blue-600 hover:bg-blue-700 text-white' };
    case 'cuci':
      return { status: 'kering', label: 'Keringkan', classes: 'bg-cyan-600 hover:bg-cyan-700 text-white' };
    case 'kering':
      return { status: 'setrika', label: 'Setrika', classes: 'bg-purple-600 hover:bg-purple-700 text-white' };
    case 'setrika':
      return { status: 'siap_ambil', label: 'Siap Ambil', classes: 'bg-amber-600 hover:bg-amber-700 text-white' };
    case 'siap_ambil':
      return { 
        status: 'selesai', 
        label: isPaid.value ? 'Ambil (Selesai)' : 'Bayar & Ambil', 
        classes: isPaid.value ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white' 
      };
    default:
      return null;
  }
});

const handleNextAction = () => {
  if (!nextAction.value) return;
  if (nextAction.value.status === 'selesai' && !isPaid.value) {
    emit('openPayModal', props.order);
    return;
  }
  emit('updateStatus', props.order, nextAction.value.status);
};
</script>

<template>
  <div 
    class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between overflow-hidden cursor-pointer group"
    @click="emit('openDetail', order)"
  >
    <!-- Top Header: Invoice & Deadline -->
    <div class="px-3.5 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
      <div class="flex items-center gap-1.5 min-w-0">
        <span class="text-xs font-mono font-semibold text-slate-700 tracking-tight whitespace-nowrap">{{ order.invoice_code }}</span>
        <span 
          v-if="order.customer_type === 'mitra'"
          class="text-[10px] font-medium uppercase px-1.5 py-0.2 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100 shrink-0"
        >
          Mitra
        </span>
      </div>
      <div v-if="deadlineStatus" class="flex items-center gap-1 text-[11px] font-normal px-2 py-0.5 rounded-full shrink-0" :class="deadlineStatus.classes">
        <Calendar class="w-3 h-3" />
        <span>{{ deadlineStatus.label }}</span>
      </div>
    </div>

    <!-- Body: Customer & Items -->
    <div class="p-3.5 space-y-2.5 flex-1">
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0 flex-1">
          <h4 class="font-semibold text-slate-800 group-hover:text-indigo-600 transition-colors text-sm truncate">
            {{ order.customer_name || 'Pelanggan Umum' }}
          </h4>
          <p class="text-xs text-slate-400 flex items-center gap-1 mt-0.5 truncate">
            <Phone class="w-3 h-3 text-slate-400 shrink-0" />
            <span class="truncate">{{ order.customer_phone || '-' }}</span>
          </p>
        </div>
        <OrderStatusBadge :status="order.status" size="sm" class="shrink-0" />
      </div>

      <!-- Perfume, Pieces & Rack Location badges -->
      <div v-if="order.perfume_name || order.total_pieces > 0 || order.rack_location" class="flex items-center gap-1.5 flex-wrap">
        <span v-if="order.perfume_name" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-purple-50 text-purple-700 border border-purple-100/80 font-normal text-[11px]">
          🌸 {{ order.perfume_name }}
        </span>
        <span v-if="order.total_pieces > 0" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-100/80 font-normal text-[11px]">
          👕 {{ order.total_pieces }} Pcs
        </span>
        <span v-if="order.rack_location" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200/80 font-medium text-[11px]">
          📍 {{ order.rack_location }}
        </span>
      </div>

      <!-- Items Summary -->
      <div class="bg-slate-50/80 rounded-xl p-2.5 text-xs text-slate-600 space-y-1 border border-slate-100/80">
        <div v-for="(item, idx) in (order.items || []).slice(0, 2)" :key="idx" class="flex justify-between items-center gap-2">
          <span class="truncate font-medium text-slate-700">{{ item.qty }} {{ item.unit_name }} {{ item.package_name }}</span>
          <span class="text-slate-400 text-[11px] shrink-0">Rp {{ Number(item.subtotal).toLocaleString('id-ID') }}</span>
        </div>
        <div v-if="(order.items || []).length > 2" class="text-[11px] text-slate-400 italic">
          + {{ order.items.length - 2 }} layanan lainnya...
        </div>
      </div>
    </div>

    <!-- Footer: Price, Payment Status & Action Button -->
    <div class="px-3.5 py-2.5 border-t border-slate-100 bg-white flex items-center justify-between gap-2" @click.stop>
      <div class="min-w-0 flex-1">
        <div class="text-[10px] uppercase font-medium text-slate-400 tracking-wider">Total</div>
        <div class="text-sm font-semibold text-slate-900 truncate">Rp {{ grandTotalFormatted }}</div>
        <div class="mt-0.5">
          <span 
            v-if="isPaid" 
            class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-100 px-1.5 py-0.2 rounded-full whitespace-nowrap"
          >
            <Check class="w-2.5 h-2.5" /> Lunas
          </span>
          <span 
            v-else-if="Number(order.remaining_balance) < Number(order.grand_total) && Number(order.remaining_balance) > 0" 
            class="inline-flex items-center gap-1 text-[10px] font-medium text-amber-800 bg-amber-50 border border-amber-200/60 px-1.5 py-0.2 rounded-full whitespace-nowrap"
          >
            DP • Sisa Rp {{ Number(order.remaining_balance).toLocaleString('id-ID') }}
          </span>
          <span 
            v-else 
            class="inline-flex items-center gap-1 text-[10px] font-medium text-rose-700 bg-rose-50 border border-rose-200/60 px-1.5 py-0.2 rounded-full whitespace-nowrap"
          >
            Belum Lunas
          </span>
        </div>
      </div>

      <!-- Fast Action Progression -->
      <div class="flex items-center gap-1 shrink-0">
        <!-- Quick WhatsApp button if siap_ambil -->
        <button 
          v-if="order.status === 'siap_ambil'"
          @click.stop="emit('openWhatsAppReady', order)"
          class="h-9 w-9 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
          title="Kirim Notifikasi WA Siap Ambil"
        >
          <MessageCircle class="w-4 h-4" />
        </button>

        <button 
          v-if="nextAction"
          @click.stop="handleNextAction"
          class="h-9 px-3 rounded-xl text-xs font-bold transition-all flex items-center gap-1 shadow-2xs active:scale-95 cursor-pointer whitespace-nowrap"
          :class="nextAction.classes"
        >
          <span>{{ nextAction.label }}</span>
          <ChevronRight class="w-3.5 h-3.5" />
        </button>
      </div>
    </div>
  </div>
</template>