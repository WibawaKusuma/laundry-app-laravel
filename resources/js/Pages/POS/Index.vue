<script setup>
import { ref, computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import CategoryTabs from '@/Components/POS/CategoryTabs.vue';
import PackageGrid from '@/Components/POS/PackageGrid.vue';
import WeightKeypad from '@/Components/POS/WeightKeypad.vue';
import CartDrawer from '@/Components/POS/CartDrawer.vue';
import PaymentModal from '@/Components/POS/PaymentModal.vue';
import { useCart } from '@/composables/useCart';
import { Search, ShoppingBag } from '@lucide/vue';

const props = defineProps({
  categories: {
    type: Array,
    default: () => [],
  },
  packages: {
    type: Array,
    default: () => [],
  },
  customers: {
    type: Array,
    default: () => [],
  },
});

const { items, customer, subtotal, totalQty, addItem, clearCart } = useCart();

const selectedCategoryId = ref(null);
const searchQuery = ref('');
const activePackageForInput = ref(null);
const showKeypadModal = ref(false);
const showPaymentModal = ref(false);
const showMobileCart = ref(false);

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

const onCheckout = () => {
  showPaymentModal.value = true;
};

const onSubmitPayment = (paymentData) => {
  console.log('Submit Payment:', paymentData, items.value);
  alert('Pesanan berhasil dibuat (Simulasi Step 2). Lanjut ke Step 3 untuk integrasi Action Service!');
  showPaymentModal.value = false;
  clearCart();
};

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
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
          @select-customer="() => {}"
          @checkout="onCheckout" 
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
          <div class="text-base font-black">
            {{ formatCurrency(subtotal) }}
          </div>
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
              @select-customer="() => {}"
              @checkout="() => { showMobileCart = false; onCheckout(); }" 
            />
          </div>
        </div>
      </div>

      <!-- Keypad Weight Input Modal -->
      <WeightKeypad 
        :show="showKeypadModal" 
        :pkg="activePackageForInput" 
        @close="showKeypadModal = false" 
        @confirm="onConfirmKeypad" 
      />

      <!-- Payment Checkout Modal -->
      <PaymentModal 
        :show="showPaymentModal" 
        :subtotal="subtotal" 
        :customer="customer" 
        @close="showPaymentModal = false" 
        @submit="onSubmitPayment" 
      />
    </div>
  </TenantLayout>
</template>