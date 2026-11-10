<script setup>
import { computed } from 'vue';
import { 
  User, 
  Calendar, 
  AlertTriangle, 
  Check, 
  ChevronRight, 
  MessageCircle, 
  CreditCard,
  MapPin,
  Flower2,
  Shirt
} from '@lucide/vue';
import { formatPhone, formatCurrency } from '@/utils/formatters';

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

// Next status workflow progression (3-stage simplified flow)
const nextAction = computed(() => {
  if (['antrian', 'cuci', 'kering', 'setrika'].includes(props.order.status)) {
    return { 
      status: 'siap_ambil', 
      label: 'Siap Diambil', 
      classes: 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs' 
    };
  }
  if (props.order.status === 'siap_ambil') {
    return { 
      status: 'selesai', 
      label: isPaid.value ? 'Serahkan' : 'Bayar & Serahkan', 
      classes: isPaid.value 
        ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs' 
        : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs' 
    };
  }
  return null;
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
    <div class="p-3.5 space-y-2 flex-1">
      <!-- Customer Info (Clean & Balanced) -->
      <div class="flex items-center justify-between gap-2">
        <h4 class="font-semibold text-slate-800 group-hover:text-indigo-600 transition-colors text-xs sm:text-[13px] truncate">
          {{ order.customer_name || 'Pelanggan Umum' }}
        </h4>
        <span 
          v-if="order.customer_phone && order.customer_phone !== '-'" 
          class="text-[11px] text-slate-500 font-mono tracking-tight shrink-0"
        >
          {{ formatPhone(order.customer_phone) }}
        </span>
      </div>

      <!-- Badges: Rack Location, Perfume & Pieces (Clean SVG Icons) -->
      <div v-if="order.rack_location || order.perfume_name || order.total_pieces > 0" class="flex items-center gap-1.5 flex-wrap">
        <span v-if="order.rack_location" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold text-[10px]">
          <MapPin class="w-3 h-3 text-amber-600" />
          <span>{{ order.rack_location }}</span>
        </span>
        <span v-if="order.perfume_name" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-purple-50 text-purple-700 border border-purple-100/80 font-medium text-[10px]">
          <Flower2 class="w-3 h-3 text-purple-600" />
          <span>{{ order.perfume_name }}</span>
        </span>
        <span v-if="order.total_pieces > 0" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-100/80 font-medium text-[10px]">
          <Shirt class="w-3 h-3 text-sky-600" />
          <span>{{ order.total_pieces }} Pcs</span>
        </span>
      </div>

      <!-- Items Summary (Compact) -->
      <div class="bg-slate-50/80 rounded-xl p-2.5 text-xs text-slate-600 space-y-1 border border-slate-100/80">
        <div v-for="(item, idx) in (order.items || []).slice(0, 2)" :key="idx" class="flex justify-between items-center gap-2">
          <span class="truncate font-medium text-slate-700 text-[11px]">{{ item.qty }} {{ item.unit_name }} {{ item.package_name }}</span>
          <span class="text-slate-400 text-[10px] shrink-0">Rp {{ Number(item.subtotal).toLocaleString('id-ID') }}</span>
        </div>
        <div v-if="(order.items || []).length > 2" class="text-[10px] text-slate-400 italic">
          + {{ order.items.length - 2 }} layanan lainnya...
        </div>
      </div>
    </div>

    <!-- Footer: Price, Payment Status & Action Buttons -->
    <div class="px-3.5 py-2.5 border-t border-slate-100 bg-white space-y-2" @click.stop>
      <!-- Row 1: Total & Payment Status (Uncramped, Never Truncated) -->
      <div class="flex items-center justify-between gap-2">
        <div class="flex items-baseline gap-1.5 min-w-0">
          <span class="text-[10px] uppercase font-medium text-slate-400">Total:</span>
          <span class="text-xs sm:text-sm font-semibold text-slate-900 tabular-nums truncate">Rp {{ grandTotalFormatted }}</span>
        </div>
        <span 
          v-if="isPaid" 
          class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200/80 px-2 py-0.5 rounded-full shrink-0"
        >
          <Check class="w-2.5 h-2.5" /> Lunas
        </span>
        <span 
          v-else-if="Number(order.remaining_balance) < Number(order.grand_total) && Number(order.remaining_balance) > 0" 
          class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200/80 px-2 py-0.5 rounded-full tabular-nums shrink-0"
        >
          DP • Sisa Rp {{ Number(order.remaining_balance).toLocaleString('id-ID') }}
        </span>
        <span 
          v-else 
          class="inline-flex items-center gap-1 text-[10px] font-semibold text-rose-700 bg-rose-50 border border-rose-200/80 px-2 py-0.5 rounded-full shrink-0"
        >
          Belum Lunas
        </span>
      </div>

      <!-- Row 2: Action Buttons (Comfortable & Balanced) -->
      <div v-if="order.status !== 'selesai'" class="flex items-center gap-2 pt-0.5">
        <!-- Quick WhatsApp button if siap_ambil -->
        <button 
          v-if="order.status === 'siap_ambil'"
          @click.stop="emit('openWhatsAppReady', order)"
          class="h-8 px-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 flex items-center justify-center gap-1 text-xs font-semibold transition-all shadow-2xs active:scale-95 cursor-pointer shrink-0"
          title="Kirim Notifikasi WA Siap Ambil"
        >
          <MessageCircle class="w-3.5 h-3.5 text-emerald-600" />
          <span>WA</span>
        </button>

        <!-- Main Progression Button -->
        <button 
          v-if="nextAction"
          @click.stop="handleNextAction"
          class="h-8 px-3 rounded-xl text-xs font-semibold transition-all flex items-center justify-center gap-1 shadow-2xs active:scale-95 cursor-pointer flex-1"
          :class="nextAction.classes"
        >
          <span>{{ nextAction.label }}</span>
          <ChevronRight class="w-3.5 h-3.5" />
        </button>
      </div>

      <!-- Selesai Archive State -->
      <div v-else class="flex items-center justify-between text-[11px] text-slate-400 pt-0.5">
        <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold bg-emerald-50 border border-emerald-200/80 px-2 py-0.5 rounded-lg text-[10px]">
          <Check class="w-3 h-3" /> Sudah Diambil
        </span>
        <span class="text-[10px] text-slate-400 font-normal">Selesai</span>
      </div>
    </div>
  </div>
</template>