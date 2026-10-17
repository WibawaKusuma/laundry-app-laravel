<script setup>
import { ref, computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import CategoryTabs from '@/Components/POS/CategoryTabs.vue';
import PackageGrid from '@/Components/POS/PackageGrid.vue';
import WeightKeypad from '@/Components/POS/WeightKeypad.vue';
import CartDrawer from '@/Components/POS/CartDrawer.vue';
import PaymentModal from '@/Components/POS/PaymentModal.vue';
import CustomerModal from '@/Components/POS/CustomerModal.vue';
import ReceiptModal from '@/Components/POS/ReceiptModal.vue';
import { useCart } from '@/composables/useCart';
import { Search, ShoppingBag } from '@lucide/vue';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  packages: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  payment_methods: { type: Array, default: () => [] },
});

const page = usePage();
const branch = computed(() => page.props.active_branch || { id: 1, name: 'Cabang Utama' });

const { 
  items, 
  customer, 
  useReward,
  subtotalNormal, 
  discountTotal,
  grandTotal, 
  benefitDescription,
  totalQty, 
  addItem, 
  setCustomer,
  clearCart 
} = useCart();

const selectedCategoryId = ref(null);
const searchQuery = ref('');
const activePackageForInput = ref(null);

const showKeypadModal = ref(false);
const showPaymentModal = ref(false);
const showCustomerModal = ref(false);
const showReceiptModal = ref(false);
const showMobileCart = ref(false);

const isSubmittingOrder = ref(false);
const lastOrderData = ref(null);

const filteredPackages = computed(() => {
  return props.packages.filter(p => {
    const matchCategory = selectedCategoryId.value === null || p.category_id === selectedCategoryId.value;
    const matchSearch = !searchQuery.value || p.name.toLowerCase().includes(searchQuery.value.toLowerCase());
    return matchCategory && matchSearch;
  });
});

const onSelectPackage = (pkg) => {
  activePackageForInput.value = pkg;
  showKeypadModal.value = true;
};

const onConfirmKeypad = ({ package: pkg, qty, notes }) => {
  try {
    addItem(pkg, qty, notes);
  } catch (err) {
    alert(err.message);
  }
};

const onSubmitPayment = async (paymentData) => {
  isSubmittingOrder.value = true;
  try {
    const payload = {
      branch_id: branch.value?.id || 1,
      customer_id: customer.value.id,
      customer_name: customer.value.name,
      customer_phone: customer.value.phone,
      items: items.value.map(i => ({
        package_id: i.package.id,
        qty: i.qty,
        notes: i.notes || '',
      })),
      use_reward: useReward.value,
      payment_method_id: paymentData.payment_method_id,
      payment_status: paymentData.payment_status,
      amount_paid: paymentData.amount_paid,
      estimated_days: paymentData.estimated_days,
    };

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const response = await fetch('/pos/transactions', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify(payload),
    });

    const result = await response.json();
    if (!response.ok) {
      throw new Error(result.message || 'Gagal menyimpan transaksi');
    }

    lastOrderData.value = result;
    showPaymentModal.value = false;
    showReceiptModal.value = true;
    clearCart();
  } catch (err) {
    alert(err.message);
  } finally {
    isSubmittingOrder.value = false;
  }
};

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};
</script>

<template>
  <TenantLayout>
    <Head title="Kasir POS" />

    <div class="flex-1 flex flex-col lg:flex-row gap-6 relative">
      <!-- Left Column: Catalog & Service Cards -->
      <div class="flex-1 flex flex-col space-y-4">
        <!-- Top Toolbar: Search & Categories -->
        <div class="space-y-3">
          <div class="relative">
            <Search class="w-5 h-5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input 
              v-model="searchQuery"
              type="text" 
              placeholder="Cari layanan laundry..." 
              class="w-full pl-11 pr-4 py-3 bg-white rounded-2xl border border-slate-200 text-sm font-medium focus:outline-hidden focus:border-indigo-500 shadow-xs"
            />
          </div>

          <CategoryTabs 
            :categories="categories" 
            :selected-category-id="selectedCategoryId" 
            @select="(id) => selectedCategoryId = id" 
          />
        </div>

        <!-- Package Grid Display -->
        <div class="flex-1 overflow-y-auto">
          <div v-if="filteredPackages.length === 0" class="py-12 text-center text-slate-400">
            <p class="font-bold text-slate-600">Tidak ada layanan ditemukan</p>
            <p class="text-xs mt-1">Coba pilih kategori lain atau kata kunci pencarian yang berbeda.</p>
          </div>
          <PackageGrid 
            v-else
            :packages="filteredPackages" 
            @select-package="onSelectPackage" 
          />
        </div>
      </div>

      <!-- Right Column: Cart Drawer (Desktop / Tablet) -->
      <div class="hidden lg:block w-96 shrink-0 h-[calc(100vh-8rem)] sticky top-20">
        <CartDrawer 
          @select-customer="showCustomerModal = true"
          @checkout="showPaymentModal = true" 
        />
      </div>

      <!-- Mobile Floating Bottom Bar for Cart -->
      <div class="lg:hidden fixed bottom-4 left-4 right-4 z-40">
        <button 
          @click="showMobileCart = true"
          :disabled="items.length === 0"
          class="w-full h-14 rounded-2xl bg-indigo-600 disabled:bg-slate-300 text-white font-extrabold px-5 flex items-center justify-between shadow-xl shadow-indigo-300 active:scale-98 transition-all"
        >
          <div class="flex items-center gap-3">
            <ShoppingBag class="w-5 h-5" />
            <span class="text-sm">{{ totalQty }} Item</span>
          </div>
          <div class="text-base font-black">{{ formatCurrency(grandTotal) }}</div>
        </button>
      </div>

      <!-- Mobile Drawer Modal -->
      <div v-if="showMobileCart" class="lg:hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex flex-col justify-end">
        <div class="bg-white rounded-t-3xl max-h-[85vh] h-full flex flex-col shadow-2xl">
          <div class="p-3 flex justify-center border-b border-slate-100">
            <button @click="showMobileCart = false" class="w-12 h-1.5 rounded-full bg-slate-300"></button>
          </div>
          <div class="flex-1 overflow-hidden">
            <CartDrawer 
              @select-customer="() => { showMobileCart = false; showCustomerModal = true; }"
              @checkout="() => { showMobileCart = false; showPaymentModal = true; }" 
            />
          </div>
        </div>
      </div>

      <!-- Modals -->
      <WeightKeypad 
        :show="showKeypadModal" 
        :pkg="activePackageForInput" 
        @close="showKeypadModal = false" 
        @confirm="onConfirmKeypad" 
      />

      <CustomerModal
        :show="showCustomerModal"
        :customers="customers"
        :selected-customer-id="customer.id"
        @close="showCustomerModal = false"
        @select="(c) => setCustomer(c)"
      />

      <PaymentModal 
        :show="showPaymentModal" 
        :subtotal="subtotalNormal"
        :discount="discountTotal"
        :grand-total="grandTotal"
        :benefit-description="benefitDescription"
        :customer="customer" 
        :payment-methods="payment_methods"
        :is-submitting="isSubmittingOrder"
        @close="showPaymentModal = false" 
        @submit="onSubmitPayment" 
      />

      <ReceiptModal
        :show="showReceiptModal"
        :order-data="lastOrderData"
        @close="showReceiptModal = false"
      />
    </div>
  </TenantLayout>
</template>