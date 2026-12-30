<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { AppDataTable, AppBadge, AppButton } from '@/Components/UI';
import OrderStatusBadge from './OrderStatusBadge.vue';
import OrderActionMenu from './OrderActionMenu.vue';
import { formatPhone } from '@/utils/formatters';
import { MapPin, Flower2, Shirt, CreditCard, CheckCircle2, ReceiptText } from '@lucide/vue';

defineProps({
  orders: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['openDetail', 'openPay', 'completeOrder', 'openCancel', 'printReceipt']);
const page = usePage();
const isOwnerOrAdmin = computed(() => ['owner', 'admin_cabang'].includes(page.props.auth?.user?.role));
const canCancelOrder = (order) => {
  if (!order || order.status === 'batal') return false;
  if (order.status === 'selesai' || order.payment_status !== 'belum_lunas') return isOwnerOrAdmin.value;
  return true;
};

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
      variant: 'primary',
      onClick: () => emit('openPay', order),
    };
  }
  if (isInProgress(order) && order.payment_status === 'lunas') {
    return {
      label: 'Serahkan',
      title: 'Serahkan Cucian ke Pelanggan',
      icon: CheckCircle2,
      variant: 'success',
      onClick: () => emit('completeOrder', order),
    };
  }
  return {
    label: 'Lihat',
    title:
      order.status === 'selesai' && order.payment_status === 'lunas'
        ? 'Lihat Detail Pembayaran & Order'
        : 'Lihat Detail Order',
    icon: ReceiptText,
    variant: 'secondary',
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
        <div
          v-if="Number(order.discount_total) > 0"
          class="text-[10px] font-medium text-emerald-600 tabular-nums"
          :title="order.promo_name_snapshot || 'Diskon Promo'"
        >
          {{ order.promo_name_snapshot ? `${order.promo_name_snapshot} · ` : 'Diskon ' }}-Rp {{ Number(order.discount_total).toLocaleString('id-ID') }}
        </div>
        <AppBadge :variant="paymentBadge(order).variant" size="sm" class="tabular-nums">
          {{ paymentBadge(order).label }}
        </AppBadge>
      </div>
    </template>

    <template #cell-actions="{ row: order }">
      <div class="flex items-center justify-end gap-1.5">
        <AppButton
          :variant="getRowAction(order).variant"
          size="xs"
          :icon="getRowAction(order).icon"
          :title="getRowAction(order).title"
          class="w-[104px]"
          @click="getRowAction(order).onClick()"
        >
          {{ getRowAction(order).label }}
        </AppButton>
        <OrderActionMenu
          :order="order"
          :can-cancel="canCancelOrder(order)"
          compact
          show-view-detail
          lazy-fetch
          align="end"
          @open-detail="emit('openDetail', order)"
          @print-receipt="emit('printReceipt', order)"
          @open-cancel="emit('openCancel', order)"
        />
      </div>
    </template>
  </AppDataTable>
</template>
