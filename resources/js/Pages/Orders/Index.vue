<script setup>
import { ref } from 'vue';
import { router, Link, usePage } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import OrderCard from '@/Components/Orders/OrderCard.vue';
import OrderTableView from '@/Components/Orders/OrderTableView.vue';
import OrderDetailModal from '@/Components/Orders/OrderDetailModal.vue';
import OrderFilterToolbar from '@/Components/Orders/OrderFilterToolbar.vue';
import PaymentModal from '@/Components/POS/PaymentModal.vue';
import { AppAlertDialog } from '@/Components/UI';
import { useBluetoothPrinter } from '@/utils/escpos.js';
import { printThermalReceipt } from '@/utils/thermalPrinter';
import { useToast } from '@/composables/useToast';
import { ShoppingBag } from '@lucide/vue';

const props = defineProps({ orders: Object, counts: Object, filters: Object });
const toast = useToast();

const searchQuery = ref(props.filters.search || ''), activeStatus = ref(props.filters.status || 'semua');
const activePaymentStatus = ref(props.filters.payment_status || ''), startDate = ref(props.filters.start_date || ''), endDate = ref(props.filters.end_date || ''), viewMode = ref('table');
const selectedOrder = ref(null), showDetailModal = ref(false), showPayModal = ref(false);
const modalReadyWaUrl = ref(null), modalReceiptWaUrl = ref(null), page = usePage();
const pendingStatus = ref(null), isUpdatingStatus = ref(false);
const pendingWaReceipt = ref(null);

const applyFilters = () => {
  router.get('/orders', {
    search: searchQuery.value || undefined,
    status: activeStatus.value !== 'semua' ? activeStatus.value : undefined,
    payment_status: activePaymentStatus.value || undefined,
    start_date: startDate.value || undefined,
    end_date: endDate.value || undefined,
  }, { preserveState: true, replace: true });
};

const resetDateFilters = () => {
  startDate.value = '';
  endDate.value = '';
  applyFilters();
};

const handleStatusTab = (st) => {
  activeStatus.value = st;
  applyFilters();
};

const handleUpdateStatus = (order, newStatus, extraData = {}, onDone = null) => {
  router.post(`/orders/${order.id}/status`, { status: newStatus, ...extraData }, {
    preserveScroll: true,
    onSuccess: (page) => {
      if (selectedOrder.value && selectedOrder.value.id === order.id) {
        selectedOrder.value.status = newStatus;
        if (extraData.rack_location) selectedOrder.value.rack_location = extraData.rack_location;
        modalReadyWaUrl.value = page.props.flash?.ready_wa_url || null;
      }
    },
    onFinish: () => { if (onDone) onDone(); },
  });
};

const requestStatusChange = (order, newStatus, extraData = {}) => {
  if (newStatus === 'siap_ambil' || newStatus === 'selesai') {
    pendingStatus.value = { order, newStatus, extraData };
    return;
  }
  handleUpdateStatus(order, newStatus, extraData);
};

const confirmStatusChange = () => {
  if (!pendingStatus.value || isUpdatingStatus.value) return;
  isUpdatingStatus.value = true;
  const { order, newStatus, extraData } = pendingStatus.value;
  handleUpdateStatus(order, newStatus, extraData, () => {
    isUpdatingStatus.value = false;
    pendingStatus.value = null;
  });
};

const openOrderDetail = async (order) => {
  selectedOrder.value = order;
  modalReadyWaUrl.value = null;
  modalReceiptWaUrl.value = null;
  showDetailModal.value = true;
  try {
    const res = await fetch(`/orders/${order.id}`, { headers: { 'Accept': 'application/json' } });
    if (res.ok) {
      const data = await res.json();
      selectedOrder.value = { ...order, ...data.order, items: data.items || order.items || [], payments: data.payments || [], status_logs: data.status_logs || [] };
      modalReadyWaUrl.value = data.ready_wa_url;
      modalReceiptWaUrl.value = data.receipt_wa_url;
    }
  } catch (e) { console.error('Failed to load order links', e); }
};

const openPayModalForOrder = (order) => {
  selectedOrder.value = order;
  showPayModal.value = true;
};

const handlePaymentSuccess = async (paymentResult = null) => {
  showPayModal.value = false;
  const order = selectedOrder.value;
  if (!order) {
    toast.success('Pembayaran berhasil dicatat!');
    router.reload({ only: ['orders', 'counts'] });
    return;
  }

  const isNowPaid = paymentResult?.payment_status === 'lunas' || paymentResult?.transaction?.payment_status === 'lunas';
  toast.success(isNowPaid ? 'Tagihan berhasil dilunasi!' : 'Pembayaran DP berhasil dicatat!');

  const refreshAndPromptWa = async () => {
    await openOrderDetail(order);
    if (isNowPaid && modalReceiptWaUrl.value) {
      pendingWaReceipt.value = {
        invoiceCode: order.invoice_code,
        customerName: order.customer_name || 'Pelanggan',
        url: modalReceiptWaUrl.value,
      };
    }
  };

  if (isNowPaid && order.status !== 'selesai') {
    handleUpdateStatus(order, 'selesai', {}, () => {
      refreshAndPromptWa();
    });
  } else {
    await refreshAndPromptWa();
    router.reload({ only: ['orders', 'counts'] });
  }
};

const confirmSendWaReceipt = () => {
  if (pendingWaReceipt.value?.url) {
    window.open(pendingWaReceipt.value.url, '_blank', 'noopener');
  }
  pendingWaReceipt.value = null;
};

const handleThermalPrint = async (order) => {
  try {
    const res = await fetch(`/pos/transactions/${order.id}/receipt`);
    if (!res.ok) throw new Error('Gagal mengambil data nota');
    const data = await res.json();
    const { printBase64 } = useBluetoothPrinter();
    await printBase64(data.escpos_58, () => {
      printThermalReceipt(data, page.props.configs, page.props.active_branch, page.props.auth?.user?.name);
    });
  } catch (e) {
    toast.error(e.message || 'Gagal cetak struk');
  }
};

const kanbanColumns = [
  { key: 'proses', label: 'Proses Pengerjaan', dot: 'bg-amber-500', sublabel: 'Sedang dicuci & disetrika', filter: (o) => ['antrian', 'cuci', 'kering', 'setrika'].includes(o.status) },
  { key: 'siap_ambil', label: 'Siap Diambil', dot: 'bg-indigo-500', sublabel: 'Sudah wangi di rak', filter: (o) => o.status === 'siap_ambil' },
  { key: 'selesai', label: 'Sudah Diambil', dot: 'bg-emerald-500', sublabel: 'Diserahkan ke pelanggan', filter: (o) => o.status === 'selesai' },
];

const getColumnOrders = (filterFn) => (props.orders?.data || []).filter(filterFn);
</script>

<template>
  <TenantLayout>
    <div class="w-full max-w-7xl mx-auto space-y-5">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <ShoppingBag class="w-5 h-5 text-indigo-600" />
            <h1 class="text-xl font-semibold text-slate-800 tracking-tight">Pelacakan & Antrian Order</h1>
          </div>
          <p class="text-xs text-slate-500 mt-0.5">Kelola alur pengerjaan cucian dari antrian hingga diambil pelanggan</p>
        </div>
        <Link 
          href="/pos" 
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition-all active:scale-98 min-h-[44px]"
        >
          <ShoppingBag class="w-4 h-4" />
          <span>+ Order Baru (POS)</span>
        </Link>
      </div>

      <!-- Stage Counters Toolbar -->
      <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar">
        <button 
          v-for="tab in [
            { key: 'semua', label: 'Semua Order', count: counts.semua },
            { key: 'proses', label: 'Proses Pengerjaan', count: counts.proses },
            { key: 'siap_ambil', label: 'Siap Diambil', count: counts.siap_ambil },
            { key: 'selesai', label: 'Sudah Diambil', count: counts.selesai },
          ]"
          :key="tab.key"
          @click="handleStatusTab(tab.key)"
          class="px-3.5 py-2 rounded-xl text-xs font-medium transition-all shrink-0 flex items-center gap-2 min-h-[40px] cursor-pointer"
          :class="activeStatus === tab.key ? 'bg-indigo-600 text-white shadow-xs font-semibold' : 'bg-white text-slate-600 border border-slate-200/90 hover:bg-slate-50'"
        >
          <span>{{ tab.label }}</span>
          <span class="px-2 py-0.5 rounded-full text-[11px]" :class="activeStatus === tab.key ? 'bg-white/20 text-white font-semibold' : 'bg-slate-100 text-slate-600 font-semibold'">
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- Filter & Search Bar -->
      <OrderFilterToolbar
        v-model:searchQuery="searchQuery"
        v-model:paymentStatus="activePaymentStatus"
        v-model:startDate="startDate"
        v-model:endDate="endDate"
        v-model:viewMode="viewMode"
        @apply="applyFilters"
        @resetDates="resetDateFilters"
      />

      <!-- Kanban Board View: 3 Columns Grid -->
      <div v-if="viewMode === 'kanban'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-start pb-6">
        <div 
          v-for="col in kanbanColumns" 
          :key="col.key" 
          class="w-full bg-slate-200/45 rounded-2xl p-3 sm:p-3.5 border border-slate-200/90 flex flex-col min-h-[520px]"
        >
          <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200/80 px-1">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full" :class="col.dot"></span>
              <div>
                <h3 class="font-semibold text-xs uppercase tracking-wider text-slate-700">{{ col.label }}</h3>
                <p class="text-[10px] text-slate-400 font-normal leading-none mt-0.5">{{ col.sublabel }}</p>
              </div>
            </div>
            <span class="text-xs font-semibold bg-white text-slate-700 border border-slate-200/80 px-2.5 py-0.5 rounded-full shadow-2xs">
              {{ getColumnOrders(col.filter).length }}
            </span>
          </div>

          <div class="space-y-3 overflow-y-auto flex-1 max-h-[70vh] pr-0.5">
            <OrderCard 
              v-for="order in getColumnOrders(col.filter)" 
              :key="order.id" 
              :order="order"
              @openDetail="openOrderDetail"
              @updateStatus="requestStatusChange"
              @openWhatsAppReady="openOrderDetail"
              @openPayModal="openPayModalForOrder"
            />
            <div v-if="getColumnOrders(col.filter).length === 0" class="py-14 px-4 text-center rounded-xl border border-dashed border-slate-300/80 bg-white/60 flex flex-col items-center justify-center">
              <p class="text-xs font-normal text-slate-400">Tidak ada order</p>
            </div>
          </div>
        </div>
      </div>

      <!-- List / Table View -->
      <OrderTableView 
        v-else 
        :orders="orders?.data || []" 
        @openDetail="openOrderDetail" 
      />
    </div>

    <!-- Modals -->
    <OrderDetailModal 
      :show="showDetailModal"
      :order="selectedOrder"
      :readyWaUrl="modalReadyWaUrl"
      :receiptWaUrl="modalReceiptWaUrl"
      @close="showDetailModal = false"
      @updateStatus="handleUpdateStatus"
      @openPay="openPayModalForOrder"
      @printReceipt="handleThermalPrint"
    />

    <PaymentModal 
      v-if="showPayModal && selectedOrder"
      :show="showPayModal"
      :transaction="selectedOrder"
      @close="showPayModal = false"
      @success="handlePaymentSuccess"
    />

    <AppAlertDialog
      :open="!!pendingStatus"
      :variant="pendingStatus?.newStatus === 'selesai' ? 'warning' : 'primary'"
      :title="pendingStatus?.newStatus === 'selesai' ? 'Konfirmasi Penyerahan Cucian' : 'Tandai Cucian Siap Diambil?'"
      :description="pendingStatus?.newStatus === 'selesai'
        ? `Pastikan pakaian pada nota ${pendingStatus?.order?.invoice_code} (${pendingStatus?.order?.customer_name || 'Pelanggan Umum'}) sudah diserahkan ke pelanggan. Status akan dikunci menjadi Selesai.`
        : `Pastikan cucian pada nota ${pendingStatus?.order?.invoice_code} (${pendingStatus?.order?.customer_name || 'Pelanggan Umum'}) sudah selesai diproses dan siap diambil.`"
      :confirm-text="pendingStatus?.newStatus === 'selesai' ? 'Ya, Serahkan' : 'Ya, Siap Diambil'"
      :loading="isUpdatingStatus"
      @close="pendingStatus = null"
      @confirm="confirmStatusChange"
    />

    <AppAlertDialog
      :open="!!pendingWaReceipt"
      variant="primary"
      title="Kirim Nota Pengambilan ke WhatsApp?"
      :description="`Pelunasan nota ${pendingWaReceipt?.invoiceCode} (${pendingWaReceipt?.customerName}) berhasil! Ingin mengirim nota pengambilan ke WhatsApp pelanggan sekarang?`"
      confirm-text="Ya, Kirim WA"
      cancel-text="Nanti Saja"
      @close="pendingWaReceipt = null"
      @confirm="confirmSendWaReceipt"
    />
  </TenantLayout>
</template>
