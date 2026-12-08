<script setup>
import { AppDataTable, AppBadge } from '@/Components/UI';
import OrderStatusBadge from './OrderStatusBadge.vue';
import { formatPhone } from '@/utils/formatters';
import { MapPin, Flower2, Shirt, Eye } from '@lucide/vue';

defineProps({
  orders: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['openDetail']);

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
</script>

<template>
  <AppDataTable
    :columns="columns"
    :rows="orders"
    row-class="cursor-pointer"
    empty-title="Tidak ada data order sesuai filter"
    empty-description="Coba ubah rentang tanggal, status tagihan, atau kata kunci pencarian."
    @row-click="emit('openDetail', $event)"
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
      <button
        type="button"
        @click.stop="emit('openDetail', order)"
        class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 transition-all cursor-pointer inline-flex items-center justify-center"
        title="Lihat Detail Order"
      >
        <Eye class="w-4 h-4" />
      </button>
    </template>
  </AppDataTable>
</template>
