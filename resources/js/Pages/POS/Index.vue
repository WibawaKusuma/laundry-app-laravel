<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import CategoryTabs from '@/Components/POS/CategoryTabs.vue';
import PackageGrid from '@/Components/POS/PackageGrid.vue';
import WeightKeypad from '@/Components/POS/WeightKeypad.vue';
import CartDrawer from '@/Components/POS/CartDrawer.vue';
import PaymentModal from '@/Components/POS/PaymentModal.vue';
import CustomerModal from '@/Components/POS/CustomerModal.vue';
import ReceiptModal from '@/Components/POS/ReceiptModal.vue';
import PrinterModal from '@/Components/POS/PrinterModal.vue';
import { useCart } from '@/composables/useCart';
import { useBluetoothPrinter } from '@/utils/escpos';
import { useToast } from '@/composables/useToast';
import { Search, ShoppingBag, Printer, Bluetooth, AlertCircle } from '@lucide/vue';

const toast = useToast();

const props = defineProps({
  categories: { type: Array, default: () => [] },
  packages: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  payment_methods: { type: Array, default: () => [] },
  has_open_shift: { type: Boolean, default: true },
  is_stale_shift: { type: Boolean, default: false },
  stale_opened_date: { type: String, default: null },
  require_open_shift: { type: Boolean, default: false },
});

const pendingCheckoutAfterCustomer = ref(false);
const isShiftBlocked = computed(() => props.require_open_shift && (!props.has_open_shift || props.is_stale_shift));
const openCheckout = () => {
  if (isShiftBlocked.value) {
    toast.warning(props.is_stale_shift ? `Shift tanggal ${props.stale_opened_date} belum ditutup!` : 'Shift kasir belum dibuka! Buka shift terlebih dahulu.');
    return;
  }
  const cleanName = (customer.value?.name || '').trim();
  if (!cleanName || cleanName.toLowerCase() === 'pelanggan umum') {
    pendingCheckoutAfterCustomer.value = true;
    toast.info('Pilih atau daftarkan nama pelanggan terlebih dahulu.');
    showCustomerModal.value = true;
    return;
  }
  showPaymentModal.value = true;
};

const onSelectCustomer = (c) => {
  setCustomer(c);
  if (pendingCheckoutAfterCustomer.value) {
    pendingCheckoutAfterCustomer.value = false;
    showPaymentModal.value = true;
  }
};

const onCloseCustomerModal = () => {
  showCustomerModal.value = false;
  pendingCheckoutAfterCustomer.value = false;
};

const page = usePage();
const branch = computed(() => page.props.active_branch || { id: 1, name: 'Cabang Utama' });
const { isConnected, printerName } = useBluetoothPrinter();

const { 
  items, customer, useReward, subtotalNormal, discountTotal, grandTotal, 
  benefitDescription, totalQty, addItem, updateItem, setCustomer, clearCart 
} = useCart();

const selectedCategoryId = ref(null), selectedSpeed = ref('all'), searchQuery = ref('');
const activePackageForInput = ref(null), editingItemIndex = ref(null);
const initialInputQty = ref(0), initialInputNotes = ref(''), initialInputPieceCount = ref(0);
const speedFilters = [{ label: 'Semua Durasi', value: 'all' }, { label: 'Express', value: 'express' }, { label: '1 Hari', value: 'oneday' }, { label: 'Reguler', value: 'regular' }];
const showKeypadModal = ref(false), showPaymentModal = ref(false), showCustomerModal = ref(false), showReceiptModal = ref(false), showPrinterModal = ref(false), showMobileCart = ref(false), isSubmittingOrder = ref(false), lastOrderData = ref(null);
const checkoutIdempotencyKey = ref(null);
const generateUuid = () => (typeof crypto !== 'undefined' && crypto.randomUUID ? crypto.randomUUID() : `pos-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`);


const filteredPackages = computed(() => {
  return props.packages.filter(p => {
    const matchCat = selectedCategoryId.value === null || p.category_id === selectedCategoryId.value;
    const matchSearch = !searchQuery.value || p.name.toLowerCase().includes(searchQuery.value.toLowerCase());
    
    let matchSpeed = true;
    if (selectedSpeed.value !== 'all') {
      const dur = Number(p.duration_hours || 0);
      const name = (p.name || '').toLowerCase();
      if (selectedSpeed.value === 'express') matchSpeed = (dur > 0 && dur <= 6) || name.includes('express');
      else if (selectedSpeed.value === 'oneday') matchSpeed = dur === 24 || name.includes('satu hari');
      else if (selectedSpeed.value === 'regular') matchSpeed = dur > 24 || (!name.includes('express') && !name.includes('satu hari') && dur !== 24);
    }
    return matchCat && matchSearch && matchSpeed;
  });
});

const onSelectPackage = (pkg) => {
  editingItemIndex.value = null;
  activePackageForInput.value = pkg;
  initialInputQty.value = 0;
  initialInputNotes.value = '';
  initialInputPieceCount.value = 0;
  showKeypadModal.value = true;
};

const onEditItem = (index) => {
  const item = items.value[index];
  if (!item) return;
  editingItemIndex.value = index;
  activePackageForInput.value = item.package;
  initialInputQty.value = item.qty;
  initialInputNotes.value = item.notes || '';
  initialInputPieceCount.value = item.piece_count || 0;
  showKeypadModal.value = true;
};

const onConfirmKeypad = ({ package: pkg, qty, piece_count, notes }) => {
  try {
    if (editingItemIndex.value !== null) {
      updateItem(editingItemIndex.value, { qty, piece_count, notes });
      editingItemIndex.value = null;
    } else {
      addItem(pkg, qty, notes, piece_count);
    }
  } catch (err) { toast.error(err.message); }
};

const onSubmitPayment = async (paymentData) => {
  if (!checkoutIdempotencyKey.value) {
    checkoutIdempotencyKey.value = generateUuid();
  }
  isSubmittingOrder.value = true;
  try {
    const payload = {
      branch_id: branch.value?.id || 1,
      customer_id: customer.value.id,
      customer_name: customer.value.name,
      customer_phone: customer.value.phone,
      items: items.value.map(i => ({ package_id: i.package.id, qty: i.qty, piece_count: i.piece_count || 0, notes: i.notes || '' })),
      use_reward: useReward.value,
      perfume_name: paymentData.perfume_name || 'Lavender',
      payment_method_id: paymentData.payment_method_id,
      payment_status: paymentData.payment_status,
      amount_paid: paymentData.amount_paid,
      estimated_days: paymentData.estimated_days,
      idempotency_key: checkoutIdempotencyKey.value,
    };

    const { data: result } = await axios.post('/pos/transactions', payload);

    lastOrderData.value = result;
    showPaymentModal.value = false;
    showReceiptModal.value = true;
    checkoutIdempotencyKey.value = null;
    clearCart();
    toast.success('Pesanan berhasil disimpan!');
  } catch (err) {
    console.error('Submit order error:', err);
    const message = err?.response?.status === 419
      ? 'Sesi keamanan kedaluwarsa, silakan muat ulang halaman.'
      : (err?.response?.data?.message || err.message || 'Gagal menyimpan transaksi');
    toast.error(message);
  } finally { isSubmittingOrder.value = false; }
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
</script>

<template>
  <TenantLayout>
    <Head title="Kasir POS" />

    <div class="flex-1 flex flex-col lg:flex-row gap-3 sm:gap-4 lg:h-full lg:overflow-hidden relative min-h-0">
      <!-- Left Column: Catalog & Service Cards -->
      <div class="flex-1 flex flex-col min-w-0 lg:h-full lg:overflow-hidden space-y-2.5">
        <!-- Shift Kasir Reminder Banner (only when shift enforcement is enabled) -->
        <template v-if="require_open_shift">
          <div v-if="!has_open_shift" class="shrink-0 px-3.5 py-2.5 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-amber-800 text-xs font-medium min-w-0">
              <AlertCircle class="w-4 h-4 text-amber-600 shrink-0" />
              <span class="truncate">Shift kasir belum dibuka. Buka shift agar uang masuk tercatat di laci kasir.</span>
            </div>
            <Link href="/shifts" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shrink-0 transition-colors">
              Buka Shift
            </Link>
          </div>
          <div v-else-if="is_stale_shift" class="shrink-0 px-3.5 py-2.5 rounded-2xl bg-rose-50 border border-rose-200 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-rose-800 text-xs font-medium min-w-0">
              <AlertCircle class="w-4 h-4 text-rose-600 shrink-0" />
              <span class="truncate">Shift tanggal {{ stale_opened_date }} belum ditutup. Tutup shift kemarin sebelum memulai transaksi hari ini.</span>
            </div>
            <Link href="/shifts" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shrink-0 transition-colors">
              Tutup Shift
            </Link>
          </div>
        </template>

        <!-- Top Fixed Toolbar: Search, Printer status, Categories & Quick Speed Filter -->
        <div class="shrink-0 space-y-2 bg-slate-100/60 pb-1">
          <div class="flex items-center gap-2">
            <div class="relative flex-1">
              <Search class="w-5 h-5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
              <input 
                v-model="searchQuery" 
                type="text" 
                placeholder="Cari layanan laundry..." 
                class="w-full pl-11 pr-4 py-2.5 sm:py-3 bg-white rounded-2xl border border-slate-200 text-sm font-medium focus:border-indigo-500 shadow-xs"
              />
            </div>

            <!-- Printer Pairing Button -->
            <button
              @click="showPrinterModal = true"
              class="h-11 sm:h-12 px-3 sm:px-4 rounded-2xl border bg-white hover:bg-slate-50 flex items-center gap-2 transition-colors shrink-0 shadow-xs cursor-pointer"
              :class="isConnected ? 'border-emerald-300 text-emerald-800' : 'border-slate-200 text-slate-600'"
              title="Pengaturan Printer Thermal"
            >
              <Printer class="w-4 h-4" />
              <span class="hidden sm:inline text-xs font-medium">{{ isConnected ? printerName : 'Printer' }}</span>
              <span class="w-2 h-2 rounded-full shrink-0" :class="isConnected ? 'bg-emerald-500' : 'bg-slate-300'"></span>
            </button>
          </div>

          <!-- Category Tabs -->
          <CategoryTabs :categories="categories" :selected-category-id="selectedCategoryId" @select="(id) => selectedCategoryId = id" />

          <!-- Quick Speed Filters -->
          <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 scrollbar-none no-scrollbar touch-pan-x">
            <button
              v-for="filter in speedFilters"
              :key="filter.value"
              type="button"
              @click="selectedSpeed = filter.value"
              class="h-8 px-2 w-[112px] sm:w-[120px] rounded-lg text-[11px] sm:text-xs font-medium whitespace-nowrap transition-all flex items-center justify-center text-center gap-1 border shrink-0 cursor-pointer select-none"
              :class="selectedSpeed === filter.value 
                ? 'bg-indigo-50 text-indigo-700 border-indigo-200 shadow-2xs' 
                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 hover:border-slate-300'"
            >
              <span class="truncate">{{ filter.label }}</span>
            </button>
          </div>
        </div>

        <!-- Package Grid Display (independently scrollable) -->
        <div class="flex-1 overflow-y-auto pr-1 min-h-0 touch-pan-y">
          <div v-if="filteredPackages.length === 0" class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-dashed border-slate-200">
            <p class="font-bold text-slate-600">Tidak ada layanan ditemukan</p>
            <p class="text-xs mt-1">Coba kata kunci pencarian atau filter durasi yang berbeda.</p>
          </div>
          <PackageGrid v-else :packages="filteredPackages" @select-package="onSelectPackage" />
        </div>
      </div>

      <!-- Right Column: Cart Drawer (Desktop / Tablet) -->
      <div class="hidden lg:flex flex-col w-[310px] xl:w-[350px] 2xl:w-[380px] shrink-0 lg:h-full min-h-0">
        <CartDrawer :shift-blocked="isShiftBlocked" @select-customer="showCustomerModal = true" @checkout="openCheckout" @edit-item="onEditItem" />
      </div>

      <!-- Mobile Floating Bottom Bar for Cart -->
      <div class="lg:hidden fixed bottom-4 left-4 right-4 z-40">
        <button 
          @click="showMobileCart = true"
          :disabled="items.length === 0"
          class="w-full h-13 rounded-2xl bg-indigo-600 disabled:bg-slate-300 text-white font-bold px-5 flex items-center justify-between shadow-lg shadow-indigo-200 active:scale-98 transition-all cursor-pointer"
        >
          <div class="flex items-center gap-3">
            <ShoppingBag class="w-5 h-5" />
            <span class="text-sm font-semibold">{{ totalQty }} Item</span>
          </div>
          <div class="text-base font-bold">{{ formatCurrency(grandTotal) }}</div>
        </button>
      </div>

      <!-- Mobile Drawer Modal -->
      <div v-if="showMobileCart" class="lg:hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex flex-col justify-end">
        <div class="bg-white rounded-t-3xl max-h-[85vh] h-full flex flex-col shadow-2xl">
          <div class="p-3 flex justify-center border-b border-slate-100">
            <button @click="showMobileCart = false" class="w-12 h-1.5 rounded-full bg-slate-300"></button>
          </div>
          <div class="flex-1 overflow-hidden">
            <CartDrawer :shift-blocked="isShiftBlocked" @select-customer="() => { showMobileCart = false; showCustomerModal = true; }" @checkout="() => { showMobileCart = false; openCheckout(); }" @edit-item="(idx) => { showMobileCart = false; onEditItem(idx); }" />
          </div>
        </div>
      </div>

      <!-- Modals -->
      <WeightKeypad :show="showKeypadModal" :pkg="activePackageForInput" :initial-qty="initialInputQty" :initial-notes="initialInputNotes" :initial-piece-count="initialInputPieceCount" :is-editing="editingItemIndex !== null" @close="showKeypadModal = false" @confirm="onConfirmKeypad" />
      <CustomerModal :show="showCustomerModal" :customers="customers" :selected-customer-id="customer.id" @close="onCloseCustomerModal" @select="onSelectCustomer" />
      <PaymentModal :show="showPaymentModal" :subtotal="subtotalNormal" :discount="discountTotal" :grand-total="grandTotal" :benefit-description="benefitDescription" :customer="customer" :payment-methods="payment_methods" :is-submitting="isSubmittingOrder" @close="showPaymentModal = false" @submit="onSubmitPayment" />
      <ReceiptModal :show="showReceiptModal" :order-data="lastOrderData" @close="showReceiptModal = false" />
      <PrinterModal :show="showPrinterModal" @close="showPrinterModal = false" />
    </div>
  </TenantLayout>
</template>