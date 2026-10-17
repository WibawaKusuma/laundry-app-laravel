<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import { 
  Users, 
  Plus, 
  Store, 
  ShieldCheck, 
  KeyRound, 
  X, 
  UserCheck, 
  UserX, 
  Edit 
} from '@lucide/vue';

const props = defineProps({
  staff: Array,
  branches: Array,
  roles: Array,
});

const showModal = ref(false);
const editingStaff = ref(null);

const form = useForm({
  name: '',
  username: '',
  password: '',
  role: 'kasir',
  branch_id: props.branches[0]?.id || '',
  pin: '',
});

const openCreateModal = () => {
  editingStaff.value = null;
  form.reset();
  form.role = 'kasir';
  form.branch_id = props.branches[0]?.id || '';
  showModal.value = true;
};

const openEditModal = (u) => {
  editingStaff.value = u;
  form.name = u.name;
  form.username = u.username;
  form.password = '';
  form.role = u.role;
  form.branch_id = u.branch_id || '';
  form.pin = u.pin || '';
  showModal.value = true;
};

const submitForm = () => {
  if (editingStaff.value) {
    form.put(`/staff/${editingStaff.value.id}`, {
      onSuccess: () => { showModal.value = false; form.reset(); },
    });
  } else {
    form.post('/staff', {
      onSuccess: () => { showModal.value = false; form.reset(); },
    });
  }
};

const handleToggleActive = (staffId) => {
  router.post(`/staff/${staffId}/toggle-active`);
};

const getRoleBadge = (role) => {
  switch (role) {
    case 'owner': return { label: 'Owner', classes: 'bg-purple-100 text-purple-700 border-purple-200' };
    case 'admin_cabang': return { label: 'Admin Cabang', classes: 'bg-indigo-100 text-indigo-700 border-indigo-200' };
    case 'kasir': return { label: 'Kasir POS', classes: 'bg-emerald-100 text-emerald-700 border-emerald-200' };
    case 'produksi': return { label: 'Produksi', classes: 'bg-amber-100 text-amber-800 border-amber-200' };
    default: return { label: role, classes: 'bg-slate-100 text-slate-700 border-slate-200' };
  }
};
</script>

<template>
  <TenantLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Karyawan & Hak Akses (RBAC)</h1>
          <p class="text-sm text-slate-500 mt-1">Kelola staf kasir, manajer outlet, dan akses operasional cabang</p>
        </div>
        <button 
          @click="openCreateModal"
          class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow-md shadow-indigo-200 transition-all active:scale-95 min-h-[48px] cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>+ Tambah Karyawan</span>
        </button>
      </div>

      <!-- Staff Table Card -->
      <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
              <tr>
                <th class="p-4">Karyawan</th>
                <th class="p-4">Peran (Role)</th>
                <th class="p-4">Cabang Penugasan</th>
                <th class="p-4">PIN Kasir</th>
                <th class="p-4">Status</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="u in staff" :key="u.id" class="hover:bg-slate-50/70 transition-colors">
                <td class="p-4">
                  <div class="font-extrabold text-slate-900 text-sm">{{ u.name }}</div>
                  <div class="text-[11px] font-mono text-slate-400">@{{ u.username }}</div>
                </td>
                <td class="p-4">
                  <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-extrabold border" :class="getRoleBadge(u.role).classes">
                    {{ getRoleBadge(u.role).label }}
                  </span>
                </td>
                <td class="p-4 text-slate-700 font-medium">
                  <div class="flex items-center gap-1.5">
                    <Store class="w-3.5 h-3.5 text-slate-400" />
                    <span>{{ u.branch?.name || (u.role === 'owner' ? 'Semua Cabang' : '-') }}</span>
                  </div>
                </td>
                <td class="p-4 font-mono font-bold text-slate-700">
                  <span v-if="u.pin" class="flex items-center gap-1 text-indigo-600">
                    <KeyRound class="w-3.5 h-3.5" />
                    <span>{{ u.pin }}</span>
                  </span>
                  <span v-else class="text-slate-400 italic">Belum diset</span>
                </td>
                <td class="p-4">
                  <span 
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                    :class="u.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                  >
                    {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td class="p-4 text-right space-x-1">
                  <button 
                    @click="handleToggleActive(u.id)"
                    class="p-2 rounded-xl text-slate-500 hover:bg-slate-100 transition-all"
                    :title="u.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                  >
                    <UserX v-if="u.is_active" class="w-4 h-4 text-rose-500" />
                    <UserCheck v-else class="w-4 h-4 text-emerald-600" />
                  </button>
                  <button 
                    @click="openEditModal(u)" 
                    class="p-2 rounded-xl text-slate-600 hover:bg-slate-100 font-bold transition-all"
                  >
                    <Edit class="w-4 h-4" />
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Form Tambah / Edit Karyawan -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
          <h3 class="font-extrabold text-slate-900 text-base">
            {{ editingStaff ? 'Edit Data Karyawan' : 'Tambah Karyawan Baru' }}
          </h3>
          <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <form @submit.prevent="submitForm" class="p-5 space-y-3.5">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap</label>
            <input v-model="form.name" type="text" required placeholder="Contoh: Ni Luh Putu Ayu" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]" />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Username</label>
              <input v-model="form.username" type="text" required placeholder="kasir_putu" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password</label>
              <input v-model="form.password" type="password" :required="!editingStaff" :placeholder="editingStaff ? 'Kosongkan jika tetap' : 'Min. 6 karakter'" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]" />
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Peran (Role Akses)</label>
            <select v-model="form.role" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 bg-white min-h-[44px]">
              <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
            </select>
          </div>

          <div v-if="form.role !== 'owner'">
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Cabang Penugasan</label>
            <select v-model="form.branch_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 bg-white min-h-[44px]">
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">PIN Tablet Kasir (4-6 Angka)</label>
            <input v-model="form.pin" type="text" maxlength="6" placeholder="Contoh: 1234" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]" />
          </div>

          <div class="pt-2 flex justify-end gap-2">
            <button type="button" @click="showModal = false" class="px-4 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-bold min-h-[44px]">Batal</button>
            <button type="submit" :disabled="form.processing" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold min-h-[44px] shadow-sm shadow-indigo-200 cursor-pointer">
              {{ form.processing ? 'Menyimpan...' : 'Simpan Karyawan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </TenantLayout>
</template>