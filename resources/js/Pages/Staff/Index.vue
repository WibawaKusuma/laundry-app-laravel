<script setup>
import { ref, computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import StaffKPICards from '@/Components/Staff/StaffKPICards.vue';
import StaffModal from '@/Components/Staff/StaffModal.vue';
import { 
  Users, UserPlus, Search, Store, ShieldCheck, 
  KeyRound, Edit3, CheckCircle2 
} from '@lucide/vue';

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

const openAddModal = () => {
  editingStaff.value = null;
  showModal.value = true;
};

const openEditModal = (u) => {
  editingStaff.value = u;
  showModal.value = true;
};

const toggleActive = (id) => {
  if (currentUser.value.id === id) {
    alert('Anda tidak dapat menonaktifkan akun yang sedang login.');
    return;
  }
  router.post(`/staff/${id}/toggle-active`, {}, { preserveScroll: true });
};

const getRoleBadge = (role) => {
  switch (role) {
    case 'owner': return { label: 'Owner', classes: 'bg-purple-50 text-purple-700 border-purple-200' };
    case 'admin_cabang': return { label: 'Admin Cabang', classes: 'bg-sky-50 text-sky-700 border-sky-200' };
    case 'kasir': return { label: 'Kasir POS', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    case 'produksi': return { label: 'Produksi', classes: 'bg-amber-50 text-amber-800 border-amber-200' };
    default: return { label: role, classes: 'bg-slate-100 text-slate-700 border-slate-200' };
  }
};
</script>

<template>
  <TenantLayout>
    <Head title="Karyawan & Hak Akses (RBAC)" />

    <div class="space-y-6 max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
            <Users class="w-5 h-5 text-indigo-600" />
            <span>Karyawan & Hak Akses (RBAC)</span>
          </h1>
          <p class="text-xs text-slate-500 mt-1">Kelola akun staf kasir, manajer cabang outlet, dan hak akses operasional</p>
        </div>
        <button 
          @click="openAddModal"
          class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[46px] cursor-pointer"
        >
          <UserPlus class="w-4 h-4" />
          <span>Tambah Karyawan Baru</span>
        </button>
      </div>

      <!-- KPI Summary Cards -->
      <StaffKPICards :summary="summary" />

      <!-- Controls: Segmented Role Tabs & Search Bar -->
      <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
        <!-- Segmented Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
          <button 
            v-for="tab in roleTabs" 
            :key="tab.id"
            type="button"
            @click="selectedRole = tab.id"
            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer whitespace-nowrap shrink-0"
            :class="selectedRole === tab.id ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
          >
            {{ tab.label }}
          </button>
        </div>

        <!-- Search Bar -->
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-2.5" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama karyawan, username, atau cabang penugasan..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 min-h-[40px]"
          />
        </div>
      </div>

      <!-- Staff Data Table -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider text-[10px]">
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
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center shrink-0 text-xs">
                      {{ u.name?.charAt(0) || 'U' }}
                    </div>
                    <div>
                      <div class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                        <span>{{ u.name }}</span>
                        <span v-if="currentUser.id === u.id" class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                          Anda
                        </span>
                      </div>
                      <div class="text-[11px] font-mono text-slate-400">@{{ u.username }}</div>
                    </div>
                  </div>
                </td>

                <!-- Role -->
                <td class="p-4">
                  <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold border" :class="getRoleBadge(u.role).classes">
                    {{ getRoleBadge(u.role).label }}
                  </span>
                  <div class="text-[10px] text-slate-400 mt-0.5">
                    {{ u.role === 'owner' ? 'Akses Penuh (10 Modul)' : `${u.permissions?.length || 0} Modul Diizinkan` }}
                  </div>
                </td>

                <!-- Branch -->
                <td class="p-4 text-slate-700">
                  <div class="flex items-center gap-1.5">
                    <Store class="w-3.5 h-3.5 text-slate-400" />
                    <span class="font-semibold">{{ u.branch?.name || (u.role === 'owner' ? 'Semua Cabang' : '-') }}</span>
                  </div>
                </td>

                <!-- PIN Kasir -->
                <td class="p-4 text-center">
                  <span v-if="u.pin" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-mono font-bold text-indigo-600 text-[11px]">
                    <KeyRound class="w-3 h-3 text-slate-400" />
                    <span>{{ u.pin }}</span>
                  </span>
                  <span v-else class="text-slate-400 text-[11px] italic">Belum diset</span>
                </td>

                <!-- Status Switch -->
                <td class="p-4 text-center">
                  <button 
                    @click="toggleActive(u.id)"
                    class="relative inline-flex items-center cursor-pointer focus:outline-none"
                    :disabled="currentUser.id === u.id"
                    :class="currentUser.id === u.id ? 'opacity-50 cursor-not-allowed' : ''"
                    :title="currentUser.id === u.id ? 'Tidak dapat menonaktifkan akun sendiri' : (u.is_active ? 'Nonaktifkan' : 'Aktifkan')"
                  >
                    <div class="w-9 h-5 rounded-full transition-colors relative" :class="u.is_active ? 'bg-indigo-600' : 'bg-slate-300'">
                      <div class="w-3.5 h-3.5 bg-white rounded-full absolute top-[3px] transition-transform shadow-xs" :class="u.is_active ? 'left-[19px]' : 'left-[3px]'"></div>
                    </div>
                  </button>
                </td>

                <!-- Actions -->
                <td class="p-4 text-right">
                  <button 
                    @click="openEditModal(u)" 
                    class="p-2 rounded-xl text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors cursor-pointer inline-flex items-center justify-center min-h-[36px] min-w-[36px]"
                    title="Edit Karyawan"
                  >
                    <Edit3 class="w-4 h-4" />
                  </button>
                </td>
              </tr>

              <tr v-if="filteredStaff.length === 0">
                <td colspan="6" class="p-8 text-center text-slate-400">
                  <Users class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                  <p class="font-bold text-xs text-slate-600">Tidak ada data karyawan ditemukan</p>
                  <p class="text-[11px] mt-0.5">Coba sesuaikan kata kunci pencarian atau filter peran.</p>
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