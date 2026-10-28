<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import AttributeModal from '@/Components/Settings/AttributeModal.vue';
import { 
  Sliders, Plus, Search, Tag, Settings2, Scale, 
  Edit3, Trash2, AlertTriangle, AlertCircle, X, Check 
} from '@lucide/vue';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  serviceTypes: { type: Array, default: () => [] },
  units: { type: Array, default: () => [] },
});

const activeTab = ref('category');
const searchQuery = ref('');
const showModal = ref(false);
const editingAttribute = ref(null);
const itemToDelete = ref(null);
const showDeleteConfirm = ref(false);

const tabs = [
  { id: 'category', label: 'Kategori Layanan', icon: Tag },
  { id: 'service-type', label: 'Proses Layanan', icon: Settings2 },
  { id: 'unit', label: 'Satuan Hitung', icon: Scale },
];

const currentTabConfig = computed(() => {
  switch (activeTab.value) {
    case 'category':
      return { label: 'Kategori Layanan', items: props.categories, deleteEndpoint: '/settings/categories' };
    case 'service-type':
      return { label: 'Jenis Proses', items: props.serviceTypes, deleteEndpoint: '/settings/service-types' };
    case 'unit':
      return { label: 'Satuan Hitung', items: props.units, deleteEndpoint: '/settings/units' };
    default:
      return { label: 'Atribut', items: [], deleteEndpoint: '' };
  }
});

const filteredItems = computed(() => {
  const items = currentTabConfig.value.items || [];
  if (!searchQuery.value) return items;
  const q = searchQuery.value.toLowerCase();
  return items.filter(item => item.name?.toLowerCase().includes(q));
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

const confirmDelete = () => {
  if (!itemToDelete.value) return;
  router.delete(`${currentTabConfig.value.deleteEndpoint}/${itemToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteConfirm.value = false;
      itemToDelete.value = null;
    },
  });
};
</script>

<template>
  <TenantLayout>
    <Head title="Pengaturan Atribut Layanan" />

    <div class="space-y-6 w-full max-w-5xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
            <Sliders class="w-5 h-5 text-indigo-600" />
            <span>Pengaturan Atribut Layanan</span>
          </h1>
          <p class="text-xs text-slate-500 mt-1">Konfigurasi master kategori, alur proses cuci, dan satuan hitung</p>
        </div>
        <button 
          @click="openAddModal"
          class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[46px] cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Tambah {{ currentTabConfig.label }}</span>
        </button>
      </div>

      <!-- Segmented Navigation Tabs -->
      <div class="flex items-center gap-2 p-1.5 bg-slate-200/70 rounded-2xl border border-slate-200">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          @click="activeTab = tab.id; searchQuery = ''"
          class="flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-xs font-bold transition-all cursor-pointer min-h-[42px]"
          :class="activeTab === tab.id ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/50'"
        >
          <component :is="tab.icon" class="w-4 h-4" />
          <span>{{ tab.label }}</span>
          <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold" :class="activeTab === tab.id ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-300/60 text-slate-700'">
            {{ tab.id === 'category' ? categories.length : (tab.id === 'service-type' ? serviceTypes.length : units.length) }}
          </span>
        </button>
      </div>

      <!-- Search Bar -->
      <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-2.5" />
          <input 
            v-model="searchQuery"
            type="text" 
            :placeholder="`Cari nama ${currentTabConfig.label.toLowerCase()}...`"
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 min-h-[40px]"
          />
        </div>
      </div>

      <!-- Attribute Data Table -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider text-[10px]">
              <tr>
                <th class="p-4">Nama {{ currentTabConfig.label }}</th>
                <th class="p-4 text-center">Penggunaan di Paket</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="item in filteredItems" :key="item.id" class="hover:bg-slate-50/70 transition-colors">
                <td class="p-4">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                      <component :is="tabs.find(t => t.id === activeTab)?.icon" class="w-4 h-4" />
                    </div>
                    <div>
                      <span class="font-bold text-slate-900 block text-xs">{{ item.name }}</span>
                      <span class="text-[10px] text-slate-400">ID: #{{ item.id }}</span>
                    </div>
                  </div>
                </td>

                <td class="p-4 text-center">
                  <span 
                    class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold"
                    :class="item.packages_count > 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-500 border border-slate-200'"
                  >
                    {{ item.packages_count > 0 ? `${item.packages_count} Paket Terkait` : 'Belum Digunakan' }}
                  </span>
                </td>

                <td class="p-4 text-right">
                  <div class="inline-flex items-center gap-1">
                    <button 
                      @click="openEditModal(item)"
                      class="p-2 rounded-xl text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors cursor-pointer"
                      title="Edit"
                    >
                      <Edit3 class="w-4 h-4" />
                    </button>
                    <button 
                      @click="promptDelete(item)"
                      class="p-2 rounded-xl transition-colors cursor-pointer"
                      :class="item.packages_count > 0 ? 'text-slate-200 cursor-not-allowed' : 'text-slate-400 hover:text-rose-600 hover:bg-rose-50'"
                      :disabled="item.packages_count > 0"
                      :title="item.packages_count > 0 ? 'Tidak dapat dihapus karena digunakan paket' : 'Hapus'"
                    >
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="filteredItems.length === 0">
                <td colspan="3" class="p-8 text-center text-slate-400">
                  <Sliders class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                  <p class="font-bold text-xs text-slate-600">Tidak ada data ditemukan</p>
                  <p class="text-[11px] mt-0.5">Silakan tambahkan data baru atau sesuaikan pencarian.</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Form (Tambah/Edit) -->
    <AttributeModal 
      :show="showModal"
      :attribute-data="editingAttribute"
      :type="activeTab"
      :type-label="currentTabConfig.label"
      @close="showModal = false"
    />

    <!-- In-App Delete Confirmation Modal -->
    <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden border border-slate-100 p-6 space-y-4 animate-in fade-in zoom-in-95 duration-200">
        <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto">
          <Trash2 class="w-6 h-6" />
        </div>
        <div class="text-center">
          <h3 class="font-bold text-slate-900 text-base">Hapus {{ currentTabConfig.label }}?</h3>
          <p class="text-xs text-slate-500 mt-1">
            Apakah Anda yakin ingin menghapus <strong class="text-slate-800">'{{ itemToDelete?.name }}'</strong>? Tindakan ini tidak dapat dibatalkan.
          </p>
        </div>
        <div class="flex items-center gap-2 pt-2">
          <button @click="showDeleteConfirm = false" class="flex-1 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer min-h-[44px]">
            Batal
          </button>
          <button @click="confirmDelete" class="flex-1 py-2.5 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-md shadow-rose-200 transition-all cursor-pointer min-h-[44px]">
            Ya, Hapus
          </button>
        </div>
      </div>
    </div>
  </TenantLayout>
</template>
