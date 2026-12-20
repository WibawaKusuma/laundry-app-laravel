<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import AttributeModal from '@/Components/Settings/AttributeModal.vue';
import { AppAlertDialog, AppBadge, AppDataTable } from '@/Components/UI';
import {
  Sliders, Plus, Search, Tag, Settings2, Scale, Wallet,
  Edit3, Trash2,
} from '@lucide/vue';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  serviceTypes: { type: Array, default: () => [] },
  units: { type: Array, default: () => [] },
  expenseCategories: { type: Array, default: () => [] },
});

const activeTab = ref('category');
const searchQuery = ref('');
const showModal = ref(false);
const editingAttribute = ref(null);
const itemToDelete = ref(null);
const showDeleteConfirm = ref(false);

const tabs = computed(() => [
  { id: 'category', label: 'Kategori Layanan', icon: Tag, count: props.categories.length },
  { id: 'service-type', label: 'Proses Layanan', icon: Settings2, count: props.serviceTypes.length },
  { id: 'unit', label: 'Satuan Hitung', icon: Scale, count: props.units.length },
  { id: 'expense-category', label: 'Kategori Pengeluaran', icon: Wallet, count: props.expenseCategories.length },
]);

const currentTabConfig = computed(() => {
  switch (activeTab.value) {
    case 'category':
      return { label: 'Kategori Layanan', items: props.categories, deleteEndpoint: '/settings/categories' };
    case 'service-type':
      return { label: 'Jenis Proses', items: props.serviceTypes, deleteEndpoint: '/settings/service-types' };
    case 'unit':
      return { label: 'Satuan Hitung', items: props.units, deleteEndpoint: '/settings/units' };
    case 'expense-category':
      return { label: 'Kategori Pengeluaran', items: props.expenseCategories, deleteEndpoint: '/settings/expense-categories' };
    default:
      return { label: 'Atribut', items: [], deleteEndpoint: '' };
  }
});

const activeTabIcon = computed(() => tabs.value.find((t) => t.id === activeTab.value)?.icon || Tag);

const columns = computed(() => [
  { key: 'name', label: `Nama ${currentTabConfig.value.label}` },
  { key: 'usage', label: 'Penggunaan', align: 'center' },
  { key: 'actions', label: 'Aksi', align: 'right' },
]);

const filteredItems = computed(() => {
  const items = currentTabConfig.value.items || [];
  if (!searchQuery.value) return items;
  const q = searchQuery.value.toLowerCase();
  return items.filter((item) => item.name?.toLowerCase().includes(q));
});

const openAddModal = () => {
  editingAttribute.value = null;
  showModal.value = true;
};

const openEditModal = (item) => {
  editingAttribute.value = item;
  showModal.value = true;
};

const promptDelete = (item) => {
  if (item.packages_count > 0) return;
  itemToDelete.value = item;
  showDeleteConfirm.value = true;
};

const isDeleting = ref(false);

const confirmDelete = () => {
  if (!itemToDelete.value || isDeleting.value) return;
  isDeleting.value = true;
  router.delete(`${currentTabConfig.value.deleteEndpoint}/${itemToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteConfirm.value = false;
      itemToDelete.value = null;
    },
    onFinish: () => { isDeleting.value = false; },
  });
};
</script>

<template>
  <TenantLayout>
    <Head title="Pengaturan Atribut Layanan" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <Sliders class="w-5 h-5 text-indigo-600" />
            <span>Pengaturan Atribut Layanan</span>
          </h1>
          <p class="text-xs text-slate-500 mt-0.5 font-normal">Konfigurasi master kategori, alur proses cuci, satuan hitung, dan kategori pengeluaran</p>
        </div>
        <button
          @click="openAddModal"
          class="h-11 px-4 sm:px-5 bg-indigo-600 hover:bg-indigo-700 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs shadow-indigo-200 transition-all flex items-center justify-center gap-2 cursor-pointer self-start sm:self-auto shrink-0"
        >
          <Plus class="w-4 h-4" />
          <span>Tambah {{ currentTabConfig.label }}</span>
        </button>
      </div>

      <!-- Pill Navigation Tabs (Consistent with Orders & Staff) -->
      <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          @click="activeTab = tab.id; searchQuery = ''"
          class="px-4 py-2.5 rounded-xl font-medium text-xs transition-all flex items-center gap-2 cursor-pointer shrink-0 min-h-[42px]"
          :class="activeTab === tab.id ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-200' : 'bg-white border border-slate-200/80 text-slate-600 hover:bg-slate-50'"
        >
          <component :is="tab.icon" class="w-3.5 h-3.5 shrink-0" />
          <span>{{ tab.label }}</span>
          <span
            class="px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums"
            :class="activeTab === tab.id ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
          >
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- Search Bar -->
      <div class="bg-white p-3 sm:p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="`Cari nama ${currentTabConfig.label.toLowerCase()}...`"
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden min-h-[42px] transition-colors"
          />
        </div>
      </div>

      <!-- Standardized Data Table -->
      <AppDataTable
        :columns="columns"
        :rows="filteredItems"
        empty-title="Tidak ada data ditemukan"
        empty-description="Silakan tambahkan data baru atau sesuaikan kata kunci pencarian."
      >
        <template #cell-name="{ row: item }">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
              <component :is="activeTabIcon" class="w-4 h-4" />
            </div>
            <div>
              <span class="font-semibold text-slate-800 block text-xs sm:text-sm">{{ item.name }}</span>
              <span class="text-[10px] text-slate-400 font-normal tabular-nums">ID: #{{ item.id }}</span>
            </div>
          </div>
        </template>

        <template #cell-usage="{ row: item }">
          <AppBadge :variant="item.packages_count > 0 ? 'indigo' : 'slate'" size="sm">
            {{ item.packages_count > 0 ? `${item.packages_count} Paket Terkait` : 'Belum Digunakan' }}
          </AppBadge>
        </template>

        <template #cell-actions="{ row: item }">
          <div class="inline-flex items-center gap-1.5">
            <button
              @click="openEditModal(item)"
              class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 transition-all cursor-pointer inline-flex items-center justify-center"
              title="Edit"
            >
              <Edit3 class="w-4 h-4" />
            </button>
            <button
              @click="promptDelete(item)"
              class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border transition-all inline-flex items-center justify-center"
              :class="item.packages_count > 0
                ? 'border-slate-100 bg-slate-50/50 text-slate-200 cursor-not-allowed'
                : 'border-slate-200/80 bg-slate-50 text-slate-400 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200 cursor-pointer'"
              :disabled="item.packages_count > 0"
              :title="item.packages_count > 0 ? 'Tidak dapat dihapus karena digunakan paket' : 'Hapus'"
            >
              <Trash2 class="w-4 h-4" />
            </button>
          </div>
        </template>
      </AppDataTable>
    </div>

    <!-- Modal Form (Tambah/Edit) -->
    <AttributeModal
      :show="showModal"
      :attribute-data="editingAttribute"
      :type="activeTab"
      :type-label="currentTabConfig.label"
      @close="showModal = false"
    />

    <!-- Standardized Alert Dialog for Deleting Attribute -->
    <AppAlertDialog
      :open="showDeleteConfirm"
      :title="`Hapus ${currentTabConfig.label}?`"
      confirm-text="Ya, Hapus"
      variant="danger"
      :loading="isDeleting"
      @close="!isDeleting && (showDeleteConfirm = false)"
      @confirm="confirmDelete"
    >
      <template #description>
        Apakah Anda yakin ingin menghapus <strong class="text-slate-800">'{{ itemToDelete?.name }}'</strong>? Tindakan ini tidak dapat dibatalkan.
      </template>
    </AppAlertDialog>
  </TenantLayout>
</template>
