<script setup>
import { ref, computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import StaffKPICards from '@/Components/Staff/StaffKPICards.vue';
import StaffModal from '@/Components/Staff/StaffModal.vue';
import { useToast } from '@/composables/useToast';
import { 
  Users, UserPlus, Search, Store, ShieldCheck, 
  KeyRound, Edit3, CheckCircle2 
} from '@lucide/vue';

const toast = useToast();

const props = defineProps({
  staff: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({ total: 0, kasir: 0, admin: 0, produksi: 0 }) },
  branches: { type: Array, default: () => [] },
  roles: { type: Array, default: () => [] },
  modules: { type: Array, default: () => [] },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user || {});

const searchQuery = ref('');
const selectedRole = ref('all');
const showModal = ref(false);
const editingStaff = ref(null);

const roleTabs = [
  { id: 'all', label: 'Semua Staf' },
  { id: 'kasir', label: 'Kasir POS' },
  { id: 'admin_cabang', label: 'Admin Cabang' },
  { id: 'produksi', label: 'Produksi' },
  { id: 'owner', label: 'Owner' },
];

const filteredStaff = computed(() => {
  return props.staff.filter((u) => {
    const matchRole = selectedRole.value === 'all' || u.role === selectedRole.value;
    if (!matchRole) return false;
    if (!searchQuery.value) return true;
    const q = searchQuery.value.toLowerCase();
    return (
      u.name?.toLowerCase().includes(q) ||
      u.username?.toLowerCase().includes(q) ||
      u.branch?.name?.toLowerCase().includes(q)
    );
  });
});

const openAddModal = () => { editingStaff.value = null; showModal.value = true; };
const openEditModal = (u) => { editingStaff.value = u; showModal.value = true; };

const toggleActive = (id) => {
  if (currentUser.value.id === id) {
    toast.warning('Anda tidak dapat menonaktifkan akun yang sedang login.');
    return;
  }
  router.post(`/staff/${id}/toggle-active`, {}, { preserveScroll: true });
};

const roleBadgeMap = {
  owner: { label: 'Owner', classes: 'bg-purple-50 text-purple-700 border-purple-200' },
  admin_cabang: { label: 'Admin Cabang', classes: 'bg-sky-50 text-sky-700 border-sky-200' },
  kasir: { label: 'Kasir POS', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
  produksi: { label: 'Produksi', classes: 'bg-amber-50 text-amber-800 border-amber-200' },
};
const getRoleBadge = (role) => roleBadgeMap[role] || { label: role, classes: 'bg-slate-100 text-slate-700 border-slate-200' };
</script>

<template>
  <TenantLayout>
    <Head title="Karyawan & Hak Akses (RBAC)" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <Users class="w-5 h-5 text-indigo-600" />
            <span>Karyawan & Hak Akses (RBAC)</span>
          </h1>
          <p class="text-xs text-slate-500 mt-0.5 font-normal">Kelola akun staf kasir, manajer cabang outlet, dan hak akses operasional</p>
        </div>
        <button 
          @click="openAddModal"
          class="h-11 px-4 sm:px-5 bg-indigo-600 hover:bg-indigo-700 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs shadow-indigo-200 transition-all flex items-center justify-center gap-2 cursor-pointer self-start sm:self-auto shrink-0"
        >
          <UserPlus class="w-4 h-4" />
          <span>Tambah Karyawan Baru</span>
        </button>
      </div>

      <!-- KPI Summary Cards -->
      <StaffKPICards :summary="summary" />

      <!-- Controls: Segmented Role Tabs & Search Bar -->
      <div class="bg-white p-3 sm:p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-2.5">
        <!-- Segmented Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none no-scrollbar">
          <button 
            v-for="tab in roleTabs" 
            :key="tab.id"
            type="button"
            @click="selectedRole = tab.id"
            class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center justify-center"
            :class="selectedRole === tab.id ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/60 hover:text-slate-900'"
          >
            {{ tab.label }}
          </button>
        </div>

        <!-- Search Bar -->
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama karyawan, username, atau cabang penugasan..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden min-h-[42px] transition-colors"
          />
        </div>
      </div>

      <!-- Staff Data Table -->
      <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50/80 text-slate-400 font-semibold border-b border-slate-100 uppercase tracking-wider text-[10px]">
              <tr>
                <th class="p-4">Karyawan</th>
                <th class="p-4">Peran (Role)</th>
                <th class="p-4">Cabang Penugasan</th>
                <th class="p-4 text-center">PIN Kasir</th>
                <th class="p-4 text-center">Status</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="u in filteredStaff" :key="u.id" class="hover:bg-slate-50/70 transition-colors">
                <!-- Name & Username -->
                <td class="p-4">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 font-semibold flex items-center justify-center shrink-0 text-xs">
                      {{ u.name?.charAt(0) || 'U' }}
                    </div>
                    <div>
                      <div class="font-semibold text-slate-800 text-xs sm:text-sm flex items-center gap-1.5">
                        <span>{{ u.name }}</span>
                        <span v-if="currentUser.id === u.id" class="text-[9px] font-medium px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                          Anda
                        </span>
                      </div>
                      <div class="text-[10px] sm:text-[11px] font-mono text-slate-400 font-normal">@{{ u.username }}</div>
                    </div>
                  </div>
                </td>

                <!-- Role -->
                <td class="p-4">
                  <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-medium border" :class="getRoleBadge(u.role).classes">
                    {{ getRoleBadge(u.role).label }}
                  </span>
                  <div class="text-[10px] text-slate-400 mt-0.5 font-normal">
                    {{ u.role === 'owner' ? 'Akses Penuh (10 Modul)' : `${u.permissions?.length || 0} Modul Diizinkan` }}
                  </div>
                </td>

                <!-- Branch -->
                <td class="p-4 text-slate-700">
                  <div class="flex items-center gap-1.5">
                    <Store class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span class="font-medium text-xs sm:text-sm">{{ u.branch?.name || (u.role === 'owner' ? 'Semua Cabang' : '-') }}</span>
                  </div>
                </td>

                <!-- PIN Kasir -->
                <td class="p-4 text-center">
                  <span v-if="u.pin" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100/80 border border-slate-200/80 font-mono font-medium text-indigo-700 text-[11px]">
                    <KeyRound class="w-3 h-3 text-slate-400" />
                    <span>{{ u.pin }}</span>
                  </span>
                  <span v-else class="text-slate-400 text-[11px] italic font-normal">Belum diset</span>
                </td>

                <!-- Status Switch (Opsi 1: Toggle Switch) -->
                <td class="p-4 text-center">
                  <div class="inline-flex items-center justify-center gap-2">
                    <button 
                      @click="toggleActive(u.id)"
                      class="relative inline-flex items-center cursor-pointer focus:outline-hidden"
                      :disabled="currentUser.id === u.id"
                      :class="currentUser.id === u.id ? 'opacity-40 cursor-not-allowed' : ''"
                      :title="currentUser.id === u.id ? 'Tidak dapat menonaktifkan akun sendiri' : (u.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan')"
                    >
                      <div class="w-9 h-5 rounded-full transition-colors relative" :class="u.is_active ? 'bg-indigo-600' : 'bg-slate-200'">
                        <div class="w-3.5 h-3.5 bg-white rounded-full absolute top-[3px] transition-transform shadow-xs" :class="u.is_active ? 'left-[19px]' : 'left-[3px]'"></div>
                      </div>
                    </button>
                    <span 
                      class="text-[11px] font-medium hidden sm:inline-block w-14 text-left select-none"
                      :class="u.is_active ? 'text-slate-700' : 'text-slate-400'"
                    >
                      {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </div>
                </td>

                <!-- Actions -->
                <td class="p-4 text-right">
                  <button 
                    @click="openEditModal(u)" 
                    class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 transition-all cursor-pointer inline-flex items-center justify-center"
                    title="Edit Karyawan"
                  >
                    <Edit3 class="w-4 h-4" />
                  </button>
                </td>
              </tr>

              <tr v-if="filteredStaff.length === 0">
                <td colspan="6" class="p-8 text-center text-slate-400">
                  <Users class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                  <p class="font-semibold text-xs text-slate-600">Tidak ada data karyawan ditemukan</p>
                  <p class="text-[11px] mt-0.5 font-normal">Coba sesuaikan kata kunci pencarian atau filter peran.</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Form Tambah / Edit Karyawan -->
    <StaffModal 
      :show="showModal"
      :staff-data="editingStaff"
      :branches="branches"
      :roles="roles"
      :modules="modules"
      @close="showModal = false"
    />
  </TenantLayout>
</template>