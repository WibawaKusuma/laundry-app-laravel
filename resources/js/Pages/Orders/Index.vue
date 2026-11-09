<script setup>
import { ref } from 'vue';
import { router, Link, usePage } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import OrderCard from '@/Components/Orders/OrderCard.vue';
import OrderTableView from '@/Components/Orders/OrderTableView.vue';
import OrderDetailModal from '@/Components/Orders/OrderDetailModal.vue';
import PaymentModal from '@/Components/POS/PaymentModal.vue';
import { useBluetoothPrinter } from '@/utils/escpos.js';
import { printThermalReceipt } from '@/utils/thermalPrinter';
import { Search, ShoppingBag, Kanban, ListFilter } from '@lucide/vue';

const props = defineProps({
  orders: Object,
  counts: Object,
  filters: Object,
});

const searchQuery = ref(props.filters.search || ''), activeStatus = ref(props.filters.status || 'semua');
const activePaymentStatus = ref(props.filters.payment_status || ''), viewMode = ref('kanban');
const selectedOrder = ref(null), showDetailModal = ref(false), showPayModal = ref(false);
const modalReadyWaUrl = ref(null), modalReceiptWaUrl = ref(null), page = usePage();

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
    const { printBase64 } = useBluetoothPrinter();
    await printBase64(data.escpos_58, () => {
      printThermalReceipt(data, page.props.configs, page.props.active_branch, page.props.auth?.user?.name);
    });
  } catch (e) {
    alert(e.message || 'Gagal cetak struk');
  }
};

const kanbanColumns = [
  { key: 'antrian', label: 'Antrian', dot: 'bg-slate-400', filter: (o) => o.status === 'antrian' },
  { key: 'proses', label: 'Cuci & Kering', dot: 'bg-blue-500', filter: (o) => ['cuci', 'kering'].includes(o.status) },
  { key: 'setrika', label: 'Setrika & Packing', dot: 'bg-purple-500', filter: (o) => o.status === 'setrika' },
  { key: 'siap_ambil', label: 'Siap Ambil', dot: 'bg-amber-500', filter: (o) => o.status === 'siap_ambil' },
  { key: 'selesai', label: 'Selesai (Diambil)', dot: 'bg-emerald-500', filter: (o) => o.status === 'selesai' },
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
            { key: 'semua', label: 'Semua', count: counts.semua },
            { key: 'antrian', label: 'Antrian', count: counts.antrian },
            { key: 'proses', label: 'Proses', count: counts.proses },
            { key: 'siap_ambil', label: 'Siap Ambil', count: counts.siap_ambil },
            { key: 'selesai', label: 'Selesai', count: counts.selesai },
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
      <div class="bg-white p-3 sm:p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col md:flex-row gap-3 items-center justify-between">
        <div class="relative w-full md:max-w-md">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input 
            v-model="searchQuery" 
            @keyup.enter="applyFilters"
            type="text" 
            placeholder="Cari nota (INV...), pelanggan, atau No. HP..."
            class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[40px]"
          />
        </div>
        <div class="flex items-center gap-2 w-full md:w-auto justify-end">
          <select 
            v-model="activePaymentStatus" 
            @change="applyFilters" 
            class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 bg-white min-h-[40px]"
          >
            <option value="">Semua Tagihan</option>
            <option value="lunas">Lunas</option>
            <option value="belum_lunas">Belum Lunas</option>
          </select>

          <!-- View Toggle -->
          <div class="bg-slate-100 p-1 rounded-xl flex items-center gap-1 border border-slate-200/80">
            <button 
              @click="viewMode = 'kanban'" 
              class="p-2 rounded-lg text-xs font-medium transition-all min-h-[34px] min-w-[34px] flex items-center justify-center cursor-pointer"
              :class="viewMode === 'kanban' ? 'bg-white text-indigo-600 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800'"
              title="Kanban Board"
            >
              <Kanban class="w-4 h-4" />
            </button>
            <button 
              @click="viewMode = 'list'" 
              class="p-2 rounded-lg text-xs font-medium transition-all min-h-[34px] min-w-[34px] flex items-center justify-center cursor-pointer"
              :class="viewMode === 'list' ? 'bg-white text-indigo-600 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800'"
              title="Daftar Tabel"
            >
              <ListFilter class="w-4 h-4" />
            </button>
          </div>
        </div>
      </div>

      <!-- Kanban Board View (Scrollable horizontally on tablet/mobile, flex-1 on 2xl) -->
      <div v-if="viewMode === 'kanban'" class="flex gap-4 overflow-x-auto pb-6 items-start snap-x scroll-smooth">
        <div 
          v-for="col in kanbanColumns" 
          :key="col.key" 
          class="w-[280px] sm:w-[300px] xl:w-[320px] 2xl:flex-1 shrink-0 snap-start bg-slate-100/70 rounded-2xl p-3 border border-slate-200/80 flex flex-col min-h-[520px]"
        >
          <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200/80 px-1">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full" :class="col.dot"></span>
              <h3 class="font-semibold text-xs uppercase tracking-wider text-slate-600">{{ col.label }}</h3>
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
              @updateStatus="handleUpdateStatus"
              @openWhatsAppReady="openOrderDetail"
              @openPayModal="openPayModalForOrder"
            />
            <div v-if="getColumnOrders(col.filter).length === 0" class="py-14 px-4 text-center rounded-xl border border-dashed border-slate-200 bg-white/40 flex flex-col items-center justify-center">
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
  </TenantLayout>
</template>
