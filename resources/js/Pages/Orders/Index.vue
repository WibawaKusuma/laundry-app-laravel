<script setup>
import { ref } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import OrderCard from '@/Components/Orders/OrderCard.vue';
import OrderTableView from '@/Components/Orders/OrderTableView.vue';
import OrderDetailModal from '@/Components/Orders/OrderDetailModal.vue';
import PaymentModal from '@/Components/POS/PaymentModal.vue';
import { useBluetoothPrinter } from '@/utils/escpos.js';
import { Search, ShoppingBag, Kanban, ListFilter } from '@lucide/vue';

const props = defineProps({
  orders: Object,
  counts: Object,
  filters: Object,
});

const searchQuery = ref(props.filters.search || '');
const activeStatus = ref(props.filters.status || 'semua');
const activePaymentStatus = ref(props.filters.payment_status || '');
const viewMode = ref('kanban');

const selectedOrder = ref(null);
const showDetailModal = ref(false);
const showPayModal = ref(false);
const modalReadyWaUrl = ref(null);
const modalReceiptWaUrl = ref(null);

const applyFilters = () => {
  router.get('/orders', {
    search: searchQuery.value || undefined,
    status: activeStatus.value !== 'semua' ? activeStatus.value : undefined,
    payment_status: activePaymentStatus.value || undefined,
  }, { preserveState: true, replace: true });
};

const handleStatusTab = (st) => {
  activeStatus.value = st;
  applyFilters();
};

const handleUpdateStatus = (order, newStatus, extraData = {}) => {
  router.post(`/orders/${order.id}/status`, { status: newStatus, ...extraData }, {
    preserveScroll: true,
    onSuccess: (page) => {
      if (selectedOrder.value && selectedOrder.value.id === order.id) {
        selectedOrder.value.status = newStatus;
        if (extraData.rack_location) selectedOrder.value.rack_location = extraData.rack_location;
        modalReadyWaUrl.value = page.props.flash?.ready_wa_url || null;
      }
    },
  });
};

const openOrderDetail = async (order) => {
  selectedOrder.value = order;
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

const handlePaymentSuccess = () => {
  showPayModal.value = false;
  if (selectedOrder.value) handleUpdateStatus(selectedOrder.value, 'selesai');
  router.reload();
};

const handleThermalPrint = async (order) => {
  try {
    const res = await fetch(`/pos/transactions/${order.id}/receipt`);
    if (!res.ok) throw new Error('Gagal mengambil data nota');
    const data = await res.json();
    const { printBase64 } = useBluetoothPrinter(); await printBase64(data.escpos_58);
  } catch (e) {
    alert(e.message || 'Gagal cetak struk');
  }
};

const kanbanColumns = [
  { key: 'antrian', label: 'Antrian', filter: (o) => o.status === 'antrian' },
  { key: 'proses', label: 'Cuci & Kering', filter: (o) => ['cuci', 'kering'].includes(o.status) },
  { key: 'setrika', label: 'Setrika & Packing', filter: (o) => o.status === 'setrika' },
  { key: 'siap_ambil', label: 'Siap Ambil', filter: (o) => o.status === 'siap_ambil' },
  { key: 'selesai', label: 'Selesai (Diambil)', filter: (o) => o.status === 'selesai' },
];

const getColumnOrders = (filterFn) => (props.orders?.data || []).filter(filterFn);
</script>

<template>
  <TenantLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <ShoppingBag class="w-5 h-5 text-indigo-600" />
            <h1 class="text-xl font-bold text-slate-800">Pelacakan & Antrian Order</h1>
          </div>
          <p class="text-xs text-slate-500 mt-1">Kelola alur pengerjaan cucian dari antrian hingga diambil pelanggan</p>
        </div>
        <Link 
          href="/pos" 
          class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow-md shadow-indigo-200 transition-all active:scale-95 min-h-[46px]"
        >
          <ShoppingBag class="w-4 h-4" />
          <span>+ Order Baru (POS)</span>
        </Link>
      </div>

      <!-- Stage Counters Toolbar -->
      <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar">
        <button 
          v-for="tab in [
            { key: 'semua', label: 'Semua', count: counts.semua },
            { key: 'antrian', label: 'Antrian', count: counts.antrian },
            { key: 'proses', label: 'Proses', count: counts.proses },
            { key: 'siap_ambil', label: 'Siap Ambil', count: counts.siap_ambil },
            { key: 'selesai', label: 'Selesai', count: counts.selesai },
          ]"
          :key="tab.key"
          @click="handleStatusTab(tab.key)"
          class="px-4 py-2.5 rounded-2xl text-xs font-bold transition-all shrink-0 flex items-center gap-2 min-h-[44px]"
          :class="activeStatus === tab.key ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
        >
          <span>{{ tab.label }}</span>
          <span class="px-2 py-0.5 rounded-full text-[11px]" :class="activeStatus === tab.key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- Filter & Search Bar -->
      <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col md:flex-row gap-3 items-center justify-between">
        <div class="relative w-full md:max-w-md">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input 
            v-model="searchQuery" 
            @keyup.enter="applyFilters"
            type="text" 
            placeholder="Cari nota (INV...), pelanggan, atau No. HP..."
            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
          />
        </div>
        <div class="flex items-center gap-2 w-full md:w-auto justify-end">
          <select 
            v-model="activePaymentStatus" 
            @change="applyFilters" 
            class="px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-white min-h-[44px]"
          >
            <option value="">Semua Tagihan</option>
            <option value="lunas">Lunas</option>
            <option value="belum_lunas">Belum Lunas</option>
          </select>

          <!-- View Toggle -->
          <div class="bg-slate-100 p-1 rounded-xl flex items-center gap-1 border border-slate-200">
            <button 
              @click="viewMode = 'kanban'" 
              class="p-2 rounded-lg text-xs font-bold transition-all min-h-[36px] min-w-[36px] flex items-center justify-center"
              :class="viewMode === 'kanban' ? 'bg-white text-indigo-600 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
              title="Kanban Board"
            >
              <Kanban class="w-4 h-4" />
            </button>
            <button 
              @click="viewMode = 'list'" 
              class="p-2 rounded-lg text-xs font-bold transition-all min-h-[36px] min-w-[36px] flex items-center justify-center"
              :class="viewMode === 'list' ? 'bg-white text-indigo-600 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
              title="Daftar Tabel"
            >
              <ListFilter class="w-4 h-4" />
            </button>
          </div>
        </div>
      </div>

      <!-- Kanban Board View -->
      <div v-if="viewMode === 'kanban'" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 items-start">
        <div 
          v-for="col in kanbanColumns" 
          :key="col.key" 
          class="bg-slate-100/80 rounded-2xl p-3 border border-slate-200/80 flex flex-col min-h-[500px]"
        >
          <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200 px-1">
            <h3 class="font-extrabold text-xs uppercase tracking-wider text-slate-700">{{ col.label }}</h3>
            <span class="text-xs font-bold bg-white text-slate-700 border border-slate-200 px-2 py-0.5 rounded-full shadow-2xs">
              {{ getColumnOrders(col.filter).length }}
            </span>
          </div>

          <div class="space-y-3 overflow-y-auto flex-1 max-h-[70vh]">
            <OrderCard 
              v-for="order in getColumnOrders(col.filter)" 
              :key="order.id" 
              :order="order"
              @openDetail="openOrderDetail"
              @updateStatus="handleUpdateStatus"
              @openWhatsAppReady="openOrderDetail"
              @openPayModal="openPayModalForOrder"
            />
            <div v-if="getColumnOrders(col.filter).length === 0" class="text-center py-12 text-slate-400 text-xs italic">
              Tidak ada order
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
  </TenantLayout>
</template>
