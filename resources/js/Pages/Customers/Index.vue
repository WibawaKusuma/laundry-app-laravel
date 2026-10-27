<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import CustomerModal from '@/Components/Customers/CustomerModal.vue';
import CustomerDetailModal from '@/Components/Customers/CustomerDetailModal.vue';
import WhatsAppIcon from '@/Components/Icons/WhatsAppIcon.vue';
import { 
  Users, UserPlus, Search, Phone, MapPin, Award, 
  MessageSquare, Edit3, Power, Eye, Building2 
} from '@lucide/vue';

const props = defineProps({
  customers: Object,
  filters: Object,
  summary: Object,
  branches: Array,
});

const searchQuery = ref(props.filters.q || '');
const showModal = ref(false);
const showDetailModal = ref(false);
const editingCustomer = ref(null);
const activeDetailCustomerId = ref(null);

// Realtime search with debounce
let searchTimer = null;
watch(searchQuery, (newVal) => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    router.get('/customers', { q: newVal }, {
      preserveState: true,
      replace: true,
      preserveScroll: true,
    });
  }, 300);
});

const openAddModal = () => {
  editingCustomer.value = null;
  showModal.value = true;
};

const openEditModal = (customer) => {
  editingCustomer.value = customer;
  showModal.value = true;
};

const openDetail = (id) => {
  activeDetailCustomerId.value = id;
  showDetailModal.value = true;
};

const toggleStatus = (id) => {
  router.post(`/customers/${id}/toggle-active`, {}, { preserveScroll: true });
};

const getWaLink = (phone) => {
  if (!phone) return '#';
  const clean = phone.replace(/[^0-9]/g, '');
  const normalized = clean.startsWith('0') ? '62' + clean.slice(1) : (clean.startsWith('8') ? '62' + clean : clean);
  return `https://wa.me/${normalized}`;
};
</script>

<template>
  <TenantLayout>
    <Head title="Data Master Pelanggan" />

    <div class="space-y-6 max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
            <Users class="w-5 h-5 text-indigo-600" />
            <span>Master Pelanggan</span>
          </h1>
          <p class="text-xs text-slate-500 mt-1">Kelola direktori kontak pelanggan, saldo poin loyalty, dan tier kemitraan</p>
        </div>
        <button 
          @click="openAddModal"
          class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[46px] cursor-pointer"
        >
          <UserPlus class="w-4 h-4" />
          <span>Tambah Pelanggan Baru</span>
        </button>
      </div>

      <!-- KPI Summary Cards (Compact & Elegant) -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
          <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
            <Users class="w-4.5 h-4.5" />
          </div>
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Pelanggan</span>
            <span class="text-base font-bold text-slate-800 leading-tight">{{ summary.total }}</span>
          </div>
        </div>

        <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
          <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
            <Users class="w-4.5 h-4.5" />
          </div>
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pelanggan Umum</span>
            <span class="text-base font-bold text-emerald-600 leading-tight">{{ summary.umum }}</span>
          </div>
        </div>

        <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
          <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
            <Building2 class="w-4.5 h-4.5" />
          </div>
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Mitra B2B / Villa</span>
            <span class="text-base font-bold text-amber-600 leading-tight">{{ summary.mitra }}</span>
          </div>
        </div>

        <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
          <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
            <Award class="w-4.5 h-4.5" />
          </div>
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Poin Loyalty</span>
            <span class="text-base font-bold text-rose-600 leading-tight">{{ summary.total_points }}</span>
          </div>
        </div>
      </div>

      <!-- Realtime Search Bar (No Category Buttons) -->
      <div class="bg-white p-3 rounded-xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-2.5" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama atau no. telepon/WA pelanggan secara langsung..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 min-h-[40px]"
          />
        </div>
      </div>

      <!-- Customer Data Table -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider text-[10px]">
              <tr>
                <th class="p-4">Pelanggan</th>
                <th class="p-4">No. WhatsApp</th>
                <th class="p-4">Alamat</th>
                <th class="p-4 text-center">Tipe</th>
                <th class="p-4 text-center">Poin</th>
                <th class="p-4 text-center">Status</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="c in customers.data" :key="c.id" class="hover:bg-slate-50/70 transition-colors">
                <!-- Name (No Logo/Avatar) -->
                <td class="p-4">
                  <div>
                    <span class="font-bold text-slate-900 block text-xs">{{ c.name }}</span>
                    <span class="text-[10px] text-slate-400">ID: #{{ c.id }}</span>
                  </div>
                </td>

                <!-- Phone -->
                <td class="p-4">
                  <div class="flex items-center gap-2">
                    <span class="font-semibold text-slate-700">{{ c.phone }}</span>
                    <a 
                      v-if="c.phone && c.phone !== '0' && !c.phone.startsWith('000')"
                      :href="getWaLink(c.phone)" 
                      target="_blank" 
                      class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:scale-105 transition-all inline-flex items-center justify-center"
                      title="Chat via WhatsApp"
                    >
                      <WhatsAppIcon className="w-3.5 h-3.5 fill-emerald-600" />
                    </a>
                  </div>
                </td>

                <!-- Address -->
                <td class="p-4 text-slate-500 max-w-xs truncate">{{ c.address || '-' }}</td>

                <!-- Type -->
                <td class="p-4 text-center">
                  <span 
                    class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider"
                    :class="c.customer_type === 'mitra' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200'"
                  >
                    {{ c.customer_type }}
                  </span>
                </td>

                <!-- Points -->
                <td class="p-4 text-center">
                  <span class="inline-flex items-center gap-1 font-bold text-amber-600 text-xs px-2 py-0.5 rounded-lg bg-amber-50/60">
                    <Award class="w-3.5 h-3.5" />
                    {{ c.member_points }}
                  </span>
                </td>

                <!-- Status Active -->
                <td class="p-4 text-center">
                  <span 
                    class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                    :class="c.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                  >
                    {{ c.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>

                <!-- Actions -->
                <td class="p-4 text-right">
                  <div class="inline-flex items-center gap-1">
                    <button 
                      @click="openDetail(c.id)"
                      class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-colors cursor-pointer"
                      title="Lihat Detail & Riwayat"
                    >
                      <Eye class="w-4 h-4" />
                    </button>
                    <button 
                      @click="openEditModal(c)"
                      class="p-2 text-slate-400 hover:text-amber-600 hover:bg-amber-50 rounded-xl transition-colors cursor-pointer"
                      title="Edit Data"
                    >
                      <Edit3 class="w-4 h-4" />
                    </button>
                    <button 
                      @click="toggleStatus(c.id)"
                      class="p-2 rounded-xl transition-colors cursor-pointer"
                      :class="c.is_active ? 'text-slate-400 hover:text-rose-600 hover:bg-rose-50' : 'text-slate-400 hover:text-emerald-600 hover:bg-emerald-50'"
                      :title="c.is_active ? 'Nonaktifkan Pelanggan' : 'Aktifkan Pelanggan'"
                    >
                      <Power class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!customers.data?.length">
                <td colspan="7" class="p-8 text-center text-slate-400">Tidak ada data pelanggan yang cocok</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="customers.links?.length > 3" class="px-6 py-4 bg-slate-50/60 border-t border-slate-100 flex items-center justify-between">
          <span class="text-xs text-slate-500">
            Menampilkan {{ customers.from || 0 }} - {{ customers.to || 0 }} dari {{ customers.total }} pelanggan
          </span>
          <div class="flex items-center gap-1">
            <Link 
              v-for="(link, i) in customers.links" 
              :key="i"
              :href="link.url || '#'"
              v-html="link.label"
              class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all"
              :class="link.active ? 'bg-indigo-600 text-white' : (link.url ? 'text-slate-600 hover:bg-slate-200' : 'text-slate-300 pointer-events-none')"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Modals -->
    <CustomerModal :show="showModal" :customer="editingCustomer" :branches="branches" @close="showModal = false" />
    <CustomerDetailModal :show="showDetailModal" :customer-id="activeDetailCustomerId" @close="showDetailModal = false" />
  </TenantLayout>
</template>
