<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import ExpenseKPICards from '@/Components/Expenses/ExpenseKPICards.vue';
import ExpenseTable from '@/Components/Expenses/ExpenseTable.vue';
import ExpenseModal from '@/Components/Expenses/ExpenseModal.vue';
import { AppAlertDialog, AppMonthPicker, AppSelect } from '@/Components/UI';
import { Receipt, Plus, Search, Tag, RotateCcw } from '@lucide/vue';

const props = defineProps({
  expenses: { type: Object, default: () => ({ data: [], links: [] }) },
  categories: { type: Array, default: () => [] },
  payment_methods: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) },
});

const showCreateModal = ref(false);
const showDeleteModal = ref(false);
const expenseToDelete = ref(null);

const searchQuery = ref(props.filters.q || '');
const activeMonth = ref(props.filters.month || new Date().toISOString().slice(0, 7));
const activeCategory = ref(props.filters.expense_category_id ? String(props.filters.expense_category_id) : '');

let searchTimer = null;
const applyFilters = () => {
  router.get('/expenses', {
    q: searchQuery.value || undefined,
    month: activeMonth.value || undefined,
    expense_category_id: activeCategory.value || undefined,
  }, { 
    preserveState: true, 
    replace: true, 
    preserveScroll: true 
  });
};

watch(searchQuery, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(applyFilters, 300);
});

const resetFilters = () => {
  searchQuery.value = '';
  activeMonth.value = new Date().toISOString().slice(0, 7);
  activeCategory.value = '';
  applyFilters();
};

const confirmDelete = (exp) => {
  expenseToDelete.value = exp;
  showDeleteModal.value = true;
};

const isDeleting = ref(false);

const executeDelete = () => {
  if (!expenseToDelete.value || isDeleting.value) return;
  isDeleting.value = true;
  router.delete(`/expenses/${expenseToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false;
      expenseToDelete.value = null;
    },
    onFinish: () => { isDeleting.value = false; },
  });
};
</script>

<template>
  <TenantLayout>
    <Head title="Pengeluaran Operasional" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <Receipt class="w-5 h-5 text-indigo-600" />
            <span>Pengeluaran Operasional</span>
          </h1>
          <p class="text-xs text-slate-500 mt-0.5 font-normal">Pencatatan biaya harian cabang (deterjen, plastik, utilitas & operasional)</p>
        </div>
        <button 
          @click="showCreateModal = true"
          class="h-11 px-4 sm:px-5 bg-indigo-600 hover:bg-indigo-700 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs shadow-indigo-200 transition-all flex items-center justify-center gap-2 cursor-pointer self-start sm:self-auto shrink-0"
        >
          <Plus class="w-4 h-4" />
          <span>Catat Pengeluaran Baru</span>
        </button>
      </div>

      <!-- KPI Summary Cards (Identical Compact Rhythm) -->
      <ExpenseKPICards :summary="summary" />

      <!-- Controls: Search Bar & Filters -->
      <div class="bg-white p-3 sm:p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col md:flex-row gap-2.5 items-stretch md:items-center justify-between">
          <!-- Search Bar -->
          <div class="relative flex-1">
            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="searchQuery"
              type="text" 
              placeholder="Cari keperluan biaya, nama staf pencatat, atau catatan..."
              class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden min-h-[42px] transition-colors"
            />
          </div>

          <!-- Month & Category Filters -->
          <div class="flex flex-wrap items-center gap-2">
            <!-- Month Picker (shadcn-vue style) -->
            <AppMonthPicker v-model="activeMonth" trigger-class="rounded-xl min-h-[42px]" @change="applyFilters" />

            <!-- Category Dropdown -->
            <AppSelect
              v-model="activeCategory"
              :options="[{ value: '', label: 'Semua Kategori' }, ...categories.map(c => ({ value: String(c.id), label: c.name }))]"
              size="sm"
              trigger-class="rounded-xl bg-slate-50 min-h-[42px] min-w-[155px]"
              @change="applyFilters"
            >
              <template #icon>
                <Tag class="w-3.5 h-3.5 text-slate-400 shrink-0" />
              </template>
            </AppSelect>

            <!-- Reset Filter -->
            <button 
              v-if="activeCategory || searchQuery"
              @click="resetFilters" 
              class="inline-flex items-center gap-1 text-xs text-slate-500 hover:text-indigo-600 font-medium px-2.5 py-2 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer min-h-[42px]"
              title="Reset Filter"
            >
              <RotateCcw class="w-3 h-3" />
              <span>Reset</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Expenses Table Component -->
      <ExpenseTable 
        :expenses="expenses" 
        @delete="confirmDelete" 
      />
    </div>

    <!-- Modals -->
    <ExpenseModal 
      :show="showCreateModal" 
      :categories="categories" 
      :payment-methods="payment_methods"
      @close="showCreateModal = false" 
    />

    <AppAlertDialog
      :open="showDeleteModal"
      title="Hapus Catatan Pengeluaran?"
      confirm-text="Ya, Hapus"
      variant="danger"
      :loading="isDeleting"
      @close="!isDeleting && (showDeleteModal = false)"
      @confirm="executeDelete"
    >
      <template #description>
        Pengeluaran <span class="font-semibold text-slate-700">"{{ expenseToDelete?.description }}"</span> senilai
        <span class="font-semibold text-rose-600 tabular-nums">Rp {{ Number(expenseToDelete?.amount || 0).toLocaleString('id-ID') }}</span>
        akan dihapus permanen.
      </template>
    </AppAlertDialog>
  </TenantLayout>
</template>