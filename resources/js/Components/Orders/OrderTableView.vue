<script setup>
import { AppDataTable, AppBadge } from '@/Components/UI';
import OrderStatusBadge from './OrderStatusBadge.vue';
import { formatPhone } from '@/utils/formatters';
import { MapPin, Flower2, Shirt, CreditCard, CheckCircle2, ReceiptText } from '@lucide/vue';

defineProps({
  orders: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['openDetail', 'openPay', 'completeOrder']);

const columns = [
  { key: 'order', label: 'Order & Pelanggan' },
  { key: 'service', label: 'Layanan' },
  { key: 'deadline', label: 'Deadline' },
  { key: 'status', label: 'Status' },
  { key: 'billing', label: 'Tagihan', align: 'right' },
  { key: 'actions', label: 'Aksi', align: 'right' },
];

const formatShortDate = (dateStr) => {
  if (!dateStr) return '-';
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(new Date(dateStr));
};

const isOverdue = (order) => {
  if (!order.deadline || order.status === 'selesai' || order.status === 'batal') return false;
  return new Date(order.deadline) < new Date();
};

const isInProgress = (order) => !['selesai', 'batal'].includes(order.status);

const formatItemsSummary = (items = []) => {
  if (!items.length) return '-';
  const first = `${items[0].qty} ${items[0].unit_name} ${items[0].package_name}`;
  return items.length > 1 ? `${first} (+${items.length - 1} lainnya)` : first;
};

const paymentBadge = (order) => {
  if (order.payment_status === 'lunas') {
    return { variant: 'emerald', label: 'Lunas' };
  }
  if (Number(order.remaining_balance) < Number(order.grand_total) && Number(order.remaining_balance) > 0) {
    return { variant: 'amber', label: `DP · Sisa Rp ${Number(order.remaining_balance).toLocaleString('id-ID')}` };
  }
  return { variant: 'rose', label: 'Belum Lunas' };
};

const getRowAction = (order) => {
  if (isInProgress(order) && order.payment_status !== 'lunas') {
    return {
      label: 'Bayar',
      title: 'Bayar & Tandai Sudah Diambil',
      icon: CreditCard,
      classes: 'bg-indigo-600 hover:bg-indigo-700 text-white',
      onClick: () => emit('openPay', order),
    };
  }
  if (isInProgress(order) && order.payment_status === 'lunas') {
    return {
      label: 'Serahkan',
      title: 'Serahkan Cucian ke Pelanggan',
      icon: CheckCircle2,
      classes: 'bg-emerald-600 hover:bg-emerald-700 text-white',
      onClick: () => emit('completeOrder', order),
    };
  }
  if (order.status === 'selesai' && order.payment_status === 'lunas') {
    return {
      label: 'Lihat',
      title: 'Lihat Detail Pembayaran & Order',
      icon: ReceiptText,
      classes: 'bg-emerald-600 hover:bg-emerald-700 text-white',
      onClick: () => emit('openDetail', order),
    };
  }
  return {
    label: 'Lihat',
    title: 'Lihat Detail Order',
    icon: ReceiptText,
    classes: 'border border-slate-200/90 bg-white text-slate-600 hover:text-indigo-700 hover:bg-indigo-50/70 hover:border-indigo-200',
    onClick: () => emit('openDetail', order),
  };
};
</script>

<template>
  <AppDataTable
    :columns="columns"
    :rows="orders"
    empty-title="Tidak ada data order sesuai filter"
    empty-description="Coba ubah rentang tanggal, status tagihan, atau kata kunci pencarian."
  >
    <template #cell-order="{ row: order }">
      <div class="min-w-[160px] space-y-0.5">
        <div class="font-semibold text-slate-800 text-xs sm:text-sm leading-snug">
          {{ order.customer_name || 'Umum' }}
        </div>
        <div
          v-if="order.customer_phone && order.customer_phone !== '-'"
          class="text-[11px] text-slate-500 font-normal tabular-nums"
        >
          {{ formatPhone(order.customer_phone) }}
        </div>
        <div class="text-[11px] font-mono text-slate-400 tabular-nums">{{ order.invoice_code }}</div>
      </div>
    </template>

    <template #cell-service="{ row: order }">
      <div class="max-w-[230px]">
        <div class="text-slate-700 font-medium truncate" :title="formatItemsSummary(order.items)">
          {{ formatItemsSummary(order.items) }}
        </div>
        <div
          v-if="order.total_pieces > 0 || order.perfume_name || order.rack_location"
          class="flex items-center flex-wrap gap-x-2.5 gap-y-0.5 mt-1 text-[10px]"
        >
          <span v-if="order.total_pieces > 0" class="inline-flex items-center gap-1 text-indigo-600 font-medium tabular-nums">
            <Shirt class="w-3 h-3" /> {{ order.total_pieces }} Pcs
          </span>
          <span v-if="order.perfume_name" class="inline-flex items-center gap-1 text-purple-700">
            <Flower2 class="w-3 h-3" /> {{ order.perfume_name }}
          </span>
          <span v-if="order.rack_location" class="inline-flex items-center gap-1 text-amber-700 font-medium">
            <MapPin class="w-3 h-3" /> {{ order.rack_location }}
          </span>
        </div>
      </div>
    </template>

    <template #cell-deadline="{ row: order }">
      <span
        class="whitespace-nowrap tabular-nums text-xs"
        :class="isOverdue(order) ? 'text-rose-600 font-semibold' : 'text-slate-600 font-normal'"
      >
        {{ formatShortDate(order.deadline) }}
      </span>
    </template>

    <template #cell-status="{ row: order }">
      <OrderStatusBadge :status="order.status" size="sm" />
    </template>

    <template #cell-billing="{ row: order }">
      <div class="whitespace-nowrap text-right space-y-1">
        <div class="font-semibold text-slate-900 text-xs sm:text-sm tabular-nums">
          Rp {{ Number(order.grand_total).toLocaleString('id-ID') }}
        </div>
        <AppBadge :variant="paymentBadge(order).variant" size="sm" class="tabular-nums">
          {{ paymentBadge(order).label }}
        </AppBadge>
      </div>
    </template>

    <template #cell-actions="{ row: order }">
      <div class="inline-flex items-center justify-end">
        <button
          type="button"
          @click="getRowAction(order).onClick()"
          class="h-8 sm:h-9 px-3 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition-all active:scale-95 cursor-pointer whitespace-nowrap"
          :class="getRowAction(order).classes"
          :title="getRowAction(order).title"
        >
          <component :is="getRowAction(order).icon" class="w-3.5 h-3.5" />
          <span>{{ getRowAction(order).label }}</span>
        </button>
      </div>
    </template>
  </AppDataTable>
</template>
