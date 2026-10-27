<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import PackageModal from '@/Components/Packages/PackageModal.vue';
import PackageKPICards from '@/Components/Packages/PackageKPICards.vue';
import { Tag, Plus, Search, Clock, Zap, Edit3 } from '@lucide/vue';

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
  }, {
    preserveState: true,
    replace: true,
    preserveScroll: true,
  });
};

watch(searchQuery, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(applyFilter, 300);
});

const selectCategory = (catId) => {
  selectedCategory.value = catId;
  applyFilter();
};

const openAddModal = () => {
  editingPackage.value = null;
  showModal.value = true;
};

const openEditModal = (pkg) => {
  editingPackage.value = pkg;
  showModal.value = true;
};

const toggleStatus = (id) => {
  router.post(`/packages/${id}/toggle-active`, {}, { preserveScroll: true });
};

const formatRupiah = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
</script>

<template>
  <TenantLayout>
    <Head title="Master Paket Layanan Cucian" />

    <div class="space-y-6 max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
            <Tag class="w-5 h-5 text-indigo-600" />
            <span>Master Paket Layanan</span>
          </h1>
          <p class="text-xs text-slate-500 mt-1">Daftar katalog tarif kiloan, satuan khusus, dan durasi pengerjaan cucian</p>
        </div>
        <button 
          @click="openAddModal"
          class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[46px] cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Tambah Paket Baru</span>
        </button>
      </div>

      <!-- KPI Summary Cards Component -->
      <PackageKPICards :summary="summary" />

      <!-- Controls: Segmented Tabs & Search Bar -->
      <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
        <!-- Segmented Category Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
          <button 
            type="button"
            @click="selectCategory('all')"
            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer whitespace-nowrap shrink-0"
            :class="selectedCategory === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
          >
            Semua ({{ summary.total }})
          </button>
          <button 
            v-for="cat in categories" 
            :key="cat.id"
            type="button"
            @click="selectCategory(cat.id)"
            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer whitespace-nowrap shrink-0"
            :class="selectedCategory == cat.id ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
          >
            {{ cat.name }}
          </button>
        </div>

        <!-- Search Bar -->
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-2.5" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama paket, jenis layanan, atau kategori..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 min-h-[40px]"
          />
        </div>
      </div>

      <!-- Package Data Table -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider text-[10px]">
              <tr>
                <th class="p-4">Paket Layanan</th>
                <th class="p-4">Kategori</th>
                <th class="p-4">Tarif / Harga</th>
                <th class="p-4 text-center">Durasi Kerja</th>
                <th class="p-4 text-center">Status</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="pkg in packages.data" :key="pkg.id" class="hover:bg-slate-50/70 transition-colors">
                <!-- Package Name & Service Type -->
                <td class="p-4">
                  <div>
                    <span class="font-bold text-slate-900 block text-xs">{{ pkg.name }}</span>
                    <span v-if="pkg.service_type" class="text-[10px] text-indigo-600 font-semibold">
                      Proses: {{ pkg.service_type.name }}
                    </span>
                    <span v-else class="text-[10px] text-slate-400">ID: #{{ pkg.id }}</span>
                  </div>
                </td>

                <!-- Category -->
                <td class="p-4">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ pkg.category?.name || 'Umum' }}
                  </span>
                </td>

                <!-- Price & Unit -->
                <td class="p-4">
                  <div class="font-bold text-slate-900 text-xs">
                    {{ formatRupiah(pkg.price) }}
                    <span class="text-[10px] font-medium text-slate-400">/ {{ pkg.unit?.name || 'unit' }}</span>
                  </div>
                </td>

                <!-- Duration Badge -->
                <td class="p-4 text-center">
                  <span 
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold"
                    :class="pkg.duration_hours <= 4 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700 border border-slate-200'"
                  >
                    <Zap v-if="pkg.duration_hours <= 4" class="w-3 h-3 text-rose-500" />
                    <Clock v-else class="w-3 h-3 text-slate-400" />
                    {{ pkg.duration_hours }} Jam ({{ (pkg.duration_hours / 24).toFixed(pkg.duration_hours % 24 === 0 ? 0 : 1) }}h)
                  </span>
                </td>

                <!-- Status Switch -->
                <td class="p-4 text-center">
                  <button 
                    @click="toggleStatus(pkg.id)"
                    class="relative inline-flex items-center cursor-pointer focus:outline-none"
                    :title="pkg.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'"
                  >
                    <div class="w-9 h-5 rounded-full transition-colors relative" :class="pkg.is_active ? 'bg-indigo-600' : 'bg-slate-300'">
                      <div class="w-3.5 h-3.5 bg-white rounded-full absolute top-[3px] transition-transform shadow-xs" :class="pkg.is_active ? 'left-[19px]' : 'left-[3px]'"></div>
                    </div>
                  </button>
                </td>

                <!-- Edit Action -->
                <td class="p-4 text-right">
                  <button 
                    @click="openEditModal(pkg)"
                    class="p-2 rounded-xl text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors cursor-pointer inline-flex items-center justify-center min-h-[36px] min-w-[36px]"
                    title="Edit Paket"
                  >
                    <Edit3 class="w-4 h-4" />
                  </button>
                </td>
              </tr>

              <tr v-if="!packages.data || packages.data.length === 0">
                <td colspan="6" class="p-8 text-center text-slate-400">
                  <Tag class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                  <p class="font-bold text-xs text-slate-600">Tidak ada paket layanan ditemukan</p>
                  <p class="text-[11px] mt-0.5">Coba sesuaikan kata kunci pencarian atau kategori filter.</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="packages.links && packages.links.length > 3" class="px-6 py-4 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between">
          <div class="text-[11px] text-slate-500 font-medium">
            Menampilkan {{ packages.from || 0 }} - {{ packages.to || 0 }} dari {{ packages.total }} paket
          </div>
          <div class="flex items-center gap-1">
            <Link 
              v-for="(link, i) in packages.links" 
              :key="i"
              :href="link.url || '#'"
              class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all min-h-[32px] flex items-center justify-center"
              :class="[
                link.active ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-white',
                !link.url ? 'opacity-40 pointer-events-none' : ''
              ]"
              v-html="link.label"
              preserve-scroll
            />
          </div>
        </div>
      </div>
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
