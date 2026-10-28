<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import CustomerKPICards from '@/Components/Customers/CustomerKPICards.vue';
import CustomerModal from '@/Components/Customers/CustomerModal.vue';
import CustomerDetailModal from '@/Components/Customers/CustomerDetailModal.vue';
import WhatsAppIcon from '@/Components/Icons/WhatsAppIcon.vue';
import { Users, UserPlus, Search, Award, Edit3, Eye } from '@lucide/vue';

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

const openAddModal = () => { editingCustomer.value = null; showModal.value = true; };
const openEditModal = (customer) => { editingCustomer.value = customer; showModal.value = true; };
const openDetail = (id) => { activeDetailCustomerId.value = id; showDetailModal.value = true; };
const toggleStatus = (id) => router.post(`/customers/${id}/toggle-active`, {}, { preserveScroll: true });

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

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <Users class="w-5 h-5 text-indigo-600" />
            <span>Master Pelanggan</span>
          </h1>
          <p class="text-xs text-slate-500 mt-0.5 font-normal">Kelola direktori kontak pelanggan, saldo poin loyalty, dan tier kemitraan</p>
        </div>
        <button 
          @click="openAddModal"
          class="h-11 px-4 sm:px-5 bg-indigo-600 hover:bg-indigo-700 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs shadow-indigo-200 transition-all flex items-center justify-center gap-2 cursor-pointer self-start sm:self-auto shrink-0"
        >
          <UserPlus class="w-4 h-4" />
          <span>Tambah Pelanggan Baru</span>
        </button>
      </div>

      <!-- KPI Summary Cards Component -->
      <CustomerKPICards :summary="summary" />

      <!-- Search Bar -->
      <div class="bg-white p-3 sm:p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama atau no. telepon/WA pelanggan secara langsung..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden min-h-[42px] transition-colors"
          />
        </div>
      </div>

      <!-- Customer Data Table -->
      <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/80 text-slate-400 font-semibold border-b border-slate-100 uppercase tracking-wider text-[10px]">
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
                <!-- Name & ID -->
                <td class="p-4">
                  <div>
                    <span class="font-semibold text-slate-800 block text-xs sm:text-sm">{{ c.name }}</span>
                    <span class="text-[10px] text-slate-400 font-normal">ID: #{{ c.id }}</span>
                  </div>
                </td>

                <!-- WhatsApp Phone -->
                <td class="p-4">
                  <div class="flex items-center gap-2">
                    <span class="font-medium text-slate-700 text-xs sm:text-sm">{{ c.phone || '-' }}</span>
                    <a 
                      v-if="c.phone && c.phone !== '0' && !c.phone.startsWith('000')"
                      :href="getWaLink(c.phone)" 
                      target="_blank" 
                      class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:scale-105 transition-all inline-flex items-center justify-center shrink-0"
                      title="Chat via WhatsApp"
                    >
                      <WhatsAppIcon className="w-3.5 h-3.5 fill-emerald-600" />
                    </a>
                  </div>
                </td>

                <!-- Address -->
                <td class="p-4 text-slate-500 font-normal max-w-xs truncate">{{ c.address || '-' }}</td>

                <!-- Type -->
                <td class="p-4 text-center">
                  <span 
                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium uppercase tracking-wider"
                    :class="c.customer_type === 'mitra' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100/90 text-slate-600 border border-slate-200/80'"
                  >
                    {{ c.customer_type }}
                  </span>
                </td>

                <!-- Points -->
                <td class="p-4 text-center">
                  <span class="inline-flex items-center gap-1 font-medium text-amber-700 text-xs px-2 py-0.5 rounded-lg bg-amber-50 border border-amber-200/60">
                    <Award class="w-3.5 h-3.5" />
                    {{ c.member_points }}
                  </span>
                </td>

                <!-- Status Switch (Opsi 1: Toggle Switch) -->
                <td class="p-4 text-center">
                  <div class="inline-flex items-center justify-center gap-2">
                    <button 
                      @click="toggleStatus(c.id)"
                      class="relative inline-flex items-center cursor-pointer focus:outline-hidden"
                      :title="c.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'"
                    >
                      <div class="w-9 h-5 rounded-full transition-colors relative" :class="c.is_active ? 'bg-indigo-600' : 'bg-slate-200'">
                        <div class="w-3.5 h-3.5 bg-white rounded-full absolute top-[3px] transition-transform shadow-xs" :class="c.is_active ? 'left-[19px]' : 'left-[3px]'"></div>
                      </div>
                    </button>
                    <span 
                      class="text-[11px] font-medium hidden sm:inline-block w-14 text-left select-none"
                      :class="c.is_active ? 'text-slate-700' : 'text-slate-400'"
                    >
                      {{ c.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </div>
                </td>

                <!-- Actions (Detail & Edit only, NO power icon) -->
                <td class="p-4 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button 
                      @click="openDetail(c.id)"
                      class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 transition-all cursor-pointer inline-flex items-center justify-center"
                      title="Lihat Detail & Riwayat"
                    >
                      <Eye class="w-4 h-4" />
                    </button>
                    <button 
                      @click="openEditModal(c)"
                      class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400 hover:text-amber-600 hover:bg-amber-50 hover:border-amber-200 transition-all cursor-pointer inline-flex items-center justify-center"
                      title="Edit Data"
                    >
                      <Edit3 class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!customers.data?.length">
                <td colspan="7" class="p-8 text-center text-slate-400">
                  <Users class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                  <p class="font-semibold text-xs text-slate-600">Tidak ada data pelanggan yang cocok</p>
                  <p class="text-[11px] mt-0.5 font-normal">Coba sesuaikan kata kunci pencarian nomor telepon atau nama.</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="customers.links?.length > 3" class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
          <span class="text-[11px] text-slate-500 font-normal">
            Menampilkan {{ customers.from || 0 }} - {{ customers.to || 0 }} dari {{ customers.total }} pelanggan
          </span>
          <div class="flex items-center gap-1">
            <Link 
              v-for="(link, i) in customers.links" 
              :key="i"
              :href="link.url || '#'"
              v-html="link.label"
              class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all min-h-[32px] flex items-center justify-center"
              :class="[
                link.active ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-white',
                !link.url ? 'opacity-40 pointer-events-none' : ''
              ]"
              preserve-scroll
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
