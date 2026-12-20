<script setup>
import { ref, watch } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import CustomerKPICards from '@/Components/Customers/CustomerKPICards.vue';
import CustomerModal from '@/Components/Customers/CustomerModal.vue';
import CustomerDetailModal from '@/Components/Customers/CustomerDetailModal.vue';
import WhatsAppIcon from '@/Components/Icons/WhatsAppIcon.vue';
import { AppDataTable, AppBadge, AppSwitch } from '@/Components/UI';
import { formatPhone } from '@/utils/formatters';
import { Users, UserPlus, Search, Edit3, Eye } from '@lucide/vue';

const columns = [
  { key: 'name', label: 'Pelanggan' },
  { key: 'phone', label: 'No. WhatsApp' },
  { key: 'address', label: 'Alamat' },
  { key: 'customer_type', label: 'Tipe', align: 'center' },
  { key: 'status', label: 'Status', align: 'center' },
  { key: 'actions', label: 'Aksi', align: 'right' },
];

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
const togglingId = ref(null);
const toggleStatus = (id) => {
  if (togglingId.value === id) return;
  togglingId.value = id;
  router.post(`/customers/${id}/toggle-active`, {}, {
    preserveScroll: true,
    onFinish: () => { togglingId.value = null; },
  });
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

      <!-- Customer Data Table (Standardized AppDataTable + AppBadge + AppSwitch) -->
      <AppDataTable
        :columns="columns"
        :rows="customers.data || []"
        empty-title="Tidak ada data pelanggan yang cocok"
        empty-description="Coba sesuaikan kata kunci pencarian nomor telepon atau nama."
      >
        <template #cell-name="{ row: c }">
          <span class="font-semibold text-slate-800 block text-xs sm:text-sm">{{ c.name }}</span>
          <span class="text-[10px] text-slate-400 font-normal">ID: #{{ c.id }}</span>
        </template>

        <template #cell-phone="{ row: c }">
          <div class="flex items-center gap-2">
            <span class="font-medium text-slate-700 text-xs sm:text-sm tabular-nums">
              {{ c.phone ? formatPhone(c.phone) : '-' }}
            </span>
            <a
              v-if="c.phone && c.phone !== '-' && c.phone !== '0' && !c.phone.startsWith('000')"
              :href="getWaLink(c.phone)"
              target="_blank"
              class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:scale-105 transition-all inline-flex items-center justify-center shrink-0"
              title="Chat via WhatsApp"
            >
              <WhatsAppIcon className="w-3.5 h-3.5 fill-emerald-600" />
            </a>
          </div>
        </template>

        <template #cell-address="{ row: c }">
          <span class="text-slate-500 font-normal max-w-xs truncate block">{{ c.address || '-' }}</span>
        </template>

        <template #cell-customer_type="{ row: c }">
          <AppBadge :variant="c.customer_type === 'mitra' ? 'amber' : 'slate'" size="sm" class="uppercase tracking-wider">
            {{ c.customer_type }}
          </AppBadge>
        </template>

        <template #cell-status="{ row: c }">
          <div class="inline-flex items-center justify-center gap-2">
            <AppSwitch
              :model-value="Boolean(c.is_active)"
              :disabled="togglingId === c.id"
              :title="c.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'"
              @update:model-value="toggleStatus(c.id)"
            />
            <span
              class="text-[11px] font-medium hidden sm:inline-block w-14 text-left select-none"
              :class="c.is_active ? 'text-slate-700' : 'text-slate-400'"
            >
              {{ c.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>
        </template>

        <template #cell-actions="{ row: c }">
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
        </template>

        <template v-if="customers.links?.length > 3" #footer>
          <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
            <span class="text-[11px] text-slate-500 font-normal">
              Menampilkan {{ customers.from || 0 }} - {{ customers.to || 0 }} dari {{ customers.total }} pelanggan
            </span>
            <div class="flex items-center gap-1 flex-wrap">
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
        </template>
      </AppDataTable>
    </div>

    <!-- Modals -->
    <CustomerModal :show="showModal" :customer="editingCustomer" :branches="branches" @close="showModal = false" />
    <CustomerDetailModal :show="showDetailModal" :customer-id="activeDetailCustomerId" @close="showDetailModal = false" />
  </TenantLayout>
</template>
