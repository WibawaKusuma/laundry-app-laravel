<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import PackageModal from '@/Components/Packages/PackageModal.vue';
import PackageKPICards from '@/Components/Packages/PackageKPICards.vue';
import { AppBadge, AppButton, AppDataTable, AppSwitch } from '@/Components/UI';
import { Tag, Plus, Search, Clock, Zap, Edit3 } from '@lucide/vue';

const packageColumns = [
  { key: 'name', label: 'Paket Layanan' },
  { key: 'category', label: 'Kategori' },
  { key: 'price', label: 'Tarif / Harga' },
  { key: 'duration', label: 'Durasi Kerja', align: 'center' },
  { key: 'status', label: 'Status', align: 'center' },
  { key: 'actions', label: 'Aksi', align: 'right' },
];

const props = defineProps({
  packages: Object,
  filters: Object,
  summary: Object,
  categories: Array,
  serviceTypes: Array,
  units: Array,
});

const searchQuery = ref(props.filters.q || '');
const selectedCategory = ref(props.filters.category_id || 'all');
const showModal = ref(false);
const editingPackage = ref(null);

let searchTimer = null;
const applyFilter = () => {
  router.get('/packages', {
    q: searchQuery.value || undefined,
    category_id: selectedCategory.value !== 'all' ? selectedCategory.value : undefined,
  }, { preserveState: true, replace: true, preserveScroll: true });
};

watch(searchQuery, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(applyFilter, 300);
});

const selectCategory = (catId) => {
  selectedCategory.value = catId;
  applyFilter();
};

const openAddModal = () => { editingPackage.value = null; showModal.value = true; };
const openEditModal = (pkg) => { editingPackage.value = pkg; showModal.value = true; };
const togglingId = ref(null);
const toggleStatus = (id) => {
  if (togglingId.value === id) return;
  togglingId.value = id;
  router.post(`/packages/${id}/toggle-active`, {}, {
    preserveScroll: true,
    onFinish: () => { togglingId.value = null; },
  });
};
const formatRupiah = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
</script>

<template>
  <TenantLayout>
    <Head title="Master Paket Layanan Cucian" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <Tag class="w-5 h-5 text-indigo-600" />
            <span>Master Paket Layanan</span>
          </h1>
          <p class="text-xs text-slate-500 mt-0.5 font-normal">Daftar katalog tarif kiloan, satuan khusus, dan durasi pengerjaan cucian</p>
        </div>
        <AppButton
          variant="primary"
          size="md"
          :icon="Plus"
          class="h-11 rounded-xl self-start sm:self-auto shrink-0"
          @click="openAddModal"
        >
          Tambah Paket Baru
        </AppButton>
      </div>

      <!-- KPI Summary Cards Component -->
      <PackageKPICards :summary="summary" />

      <!-- Controls: Segmented Tabs & Search Bar -->
      <div class="bg-white p-3 sm:p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-2.5">
        <!-- Segmented Category Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none no-scrollbar">
          <button 
            type="button"
            @click="selectCategory('all')"
            class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center justify-center"
            :class="selectedCategory === 'all' ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/60 hover:text-slate-900'"
          >
            Semua ({{ summary.total }})
          </button>
          <button 
            v-for="cat in categories" 
            :key="cat.id"
            type="button"
            @click="selectCategory(cat.id)"
            class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center justify-center"
            :class="selectedCategory == cat.id ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/60 hover:text-slate-900'"
          >
            {{ cat.name }}
          </button>
        </div>

        <!-- Search Bar -->
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama paket, jenis layanan, atau kategori..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden min-h-[42px] transition-colors"
          />
        </div>
      </div>

      <!-- Package Data Table -->
      <AppDataTable
        :columns="packageColumns"
        :rows="packages.data || []"
        wrapper-class="rounded-2xl sm:rounded-3xl shadow-2xs"
        empty-title="Tidak ada paket layanan ditemukan"
        empty-description="Coba sesuaikan kata kunci pencarian atau kategori filter."
      >
        <template #cell-name="{ row: pkg }">
          <div>
            <span class="font-semibold text-slate-800 block text-xs sm:text-sm">{{ pkg.name }}</span>
            <span v-if="pkg.service_type" class="text-[11px] text-indigo-600 font-normal">
              Proses: {{ pkg.service_type.name }}
            </span>
            <span v-else class="text-[10px] text-slate-400 font-normal">ID: #{{ pkg.id }}</span>
          </div>
        </template>

        <template #cell-category="{ row: pkg }">
          <AppBadge variant="slate" size="sm">
            {{ pkg.category?.name || 'Umum' }}
          </AppBadge>
        </template>

        <template #cell-price="{ row: pkg }">
          <div class="font-semibold text-slate-900 text-xs sm:text-sm tabular-nums">
            {{ formatRupiah(pkg.price) }}
            <span class="text-[10px] font-normal text-slate-400 ml-0.5">/ {{ pkg.unit?.name || 'unit' }}</span>
          </div>
        </template>

        <template #cell-duration="{ row: pkg }">
          <AppBadge :variant="pkg.duration_hours <= 4 ? 'rose' : 'slate'" size="sm">
            <Zap v-if="pkg.duration_hours <= 4" class="w-3 h-3 text-rose-500" />
            <Clock v-else class="w-3 h-3 text-slate-400" />
            {{ pkg.duration_hours }} Jam ({{ (pkg.duration_hours / 24).toFixed(pkg.duration_hours % 24 === 0 ? 0 : 1) }}h)
          </AppBadge>
        </template>

        <template #cell-status="{ row: pkg }">
          <div class="inline-flex items-center justify-center gap-2">
            <AppSwitch
              :model-value="Boolean(pkg.is_active)"
              :disabled="togglingId === pkg.id"
              :title="pkg.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'"
              @update:model-value="toggleStatus(pkg.id)"
            />
            <span
              class="text-[11px] font-medium hidden sm:inline-block w-14 text-left select-none"
              :class="pkg.is_active ? 'text-slate-700' : 'text-slate-400'"
            >
              {{ pkg.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>
        </template>

        <template #cell-actions="{ row: pkg }">
          <button
            type="button"
            @click="openEditModal(pkg)"
            class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 transition-all cursor-pointer inline-flex items-center justify-center"
            title="Edit Paket"
          >
            <Edit3 class="w-4 h-4" />
          </button>
        </template>

        <template #footer v-if="packages.links && packages.links.length > 3">
          <div class="flex items-center justify-between gap-3">
            <div class="text-[11px] text-slate-500 font-normal">
              Menampilkan {{ packages.from || 0 }} - {{ packages.to || 0 }} dari {{ packages.total }} paket
            </div>
            <div class="flex items-center gap-1">
              <Link
                v-for="(link, i) in packages.links"
                :key="i"
                :href="link.url || '#'"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all min-h-[32px] flex items-center justify-center"
                :class="[
                  link.active ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-white',
                  !link.url ? 'opacity-40 pointer-events-none' : ''
                ]"
                v-html="link.label"
                preserve-scroll
              />
            </div>
          </div>
        </template>
      </AppDataTable>
    </div>

    <!-- Modal Form -->
    <PackageModal 
      :show="showModal"
      :package-data="editingPackage"
      :categories="categories"
      :service-types="serviceTypes"
      :units="units"
      @close="showModal = false"
    />
  </TenantLayout>
</template>
