<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { X, User, ShieldCheck, Store, KeyRound, Check, AlertCircle, Eye, EyeOff } from '@lucide/vue';
import ModulePermissionsChecklist from '@/Components/Staff/ModulePermissionsChecklist.vue';

const props = defineProps({
  show: Boolean,
  staffData: Object,
  branches: { type: Array, default: () => [] },
  roles: { type: Array, default: () => [] },
  modules: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = ref({
  id: null,
  name: '',
  username: '',
  password: '',
  role: 'kasir',
  branch_id: '',
  pin: '',
  is_active: true,
  permissions: [],
});

const showPassword = ref(false);
const errors = ref({});
const isSubmitting = ref(false);

const applyRolePreset = (role) => {
  const map = {
    owner: props.modules.map(m => m.code),
    admin_cabang: ['pos', 'orders', 'shifts', 'expenses', 'reports', 'customers', 'packages', 'staff'],
    kasir: ['pos', 'orders', 'shifts', 'customers'],
    produksi: ['orders'],
  };
  if (map[role]) form.value.permissions = [...map[role]];
};

watch(() => props.staffData, (val) => {
  if (val) {
    form.value = {
      id: val.id,
      name: val.name || '',
      username: val.username || '',
      password: '',
      role: val.role || 'kasir',
      branch_id: val.branch_id || props.branches[0]?.id || '',
      pin: val.pin || '',
      is_active: val.is_active ?? true,
      permissions: val.permissions ? [...val.permissions] : [],
    };
  } else {
    form.value = {
      id: null,
      name: '',
      username: '',
      password: '',
      role: 'kasir',
      branch_id: props.branches[0]?.id || '',
      pin: '',
      is_active: true,
      permissions: ['pos', 'orders', 'shifts', 'customers'],
    };
  }
  errors.value = {};
}, { immediate: true });

const handleRoleChange = () => {
  if (form.value.role !== 'custom') applyRolePreset(form.value.role);
};

const submit = () => {
  isSubmitting.value = true;
  errors.value = {};
  const url = form.value.id ? `/staff/${form.value.id}` : '/staff';
  const method = form.value.id ? 'put' : 'post';

  router[method](url, form.value, {
    preserveScroll: true,
    onSuccess: () => { isSubmitting.value = false; emit('close'); },
    onError: (err) => { isSubmitting.value = false; errors.value = err; },
  });
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl overflow-hidden border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Header -->
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
            <User class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">
              {{ form.id ? 'Edit Data Karyawan' : 'Tambah Karyawan Baru' }}
            </h3>
            <p class="text-xs text-slate-500">Kelola kredensial login, hak akses peran, dan izin modul</p>
          </div>
        </div>
        <button @click="$emit('close')" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-200/50 cursor-pointer">
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Form Body -->
      <form @submit.prevent="submit" class="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
        <!-- Nama Lengkap -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
          <div class="relative">
            <User class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
            <input 
              v-model="form.name" type="text" placeholder="Contoh: Ni Luh Putu Ayu..."
              class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border rounded-xl text-xs font-semibold text-slate-800 focus:bg-white min-h-[44px]"
              :class="errors.name ? 'border-rose-400' : 'border-slate-200 focus:border-indigo-500'"
            />
          </div>
          <span v-if="errors.name" class="text-[11px] font-semibold text-rose-500 mt-1 flex items-center gap-1">
            <AlertCircle class="w-3 h-3" /> {{ errors.name }}
          </span>
        </div>

        <!-- Username & Password -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Username <span class="text-rose-500">*</span></label>
            <input 
              v-model="form.username" type="text" placeholder="Contoh: kasir_darmasaba"
              class="w-full px-4 py-2.5 bg-slate-50 border rounded-xl text-xs font-semibold text-slate-800 focus:bg-white min-h-[44px]"
              :class="errors.username ? 'border-rose-400' : 'border-slate-200 focus:border-indigo-500'"
            />
            <span v-if="errors.username" class="text-[11px] font-semibold text-rose-500 mt-1 block">{{ errors.username }}</span>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Password {{ form.id ? '(Opsional)' : '*' }}</label>
            <div class="relative">
              <input 
                v-model="form.password" :type="showPassword ? 'text' : 'password'" :placeholder="form.id ? 'Kosongkan jika tetap' : 'Min. 6 karakter'"
                class="w-full pl-4 pr-10 py-2.5 bg-slate-50 border rounded-xl text-xs font-semibold text-slate-800 focus:bg-white min-h-[44px]"
                :class="errors.password ? 'border-rose-400' : 'border-slate-200 focus:border-indigo-500'"
              />
              <button type="button" @click="showPassword = !showPassword" class="absolute right-3 top-3 text-slate-400 hover:text-slate-600">
                <EyeOff v-if="showPassword" class="w-4 h-4" /><Eye v-else class="w-4 h-4" />
              </button>
            </div>
            <span v-if="errors.password" class="text-[11px] font-semibold text-rose-500 mt-1 block">{{ errors.password }}</span>
          </div>
        </div>

        <!-- Peran (Role Preset) & Cabang -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Peran / Template Hak Akses <span class="text-rose-500">*</span></label>
            <div class="relative">
              <ShieldCheck class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
              <select v-model="form.role" @change="handleRoleChange" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 min-h-[44px] cursor-pointer">
                <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
              </select>
            </div>
          </div>

          <div v-if="form.role !== 'owner'">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Cabang Penugasan <span class="text-rose-500">*</span></label>
            <div class="relative">
              <Store class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
              <select v-model="form.branch_id" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 min-h-[44px] cursor-pointer">
                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Hak Akses Modul Checklist Component -->
        <ModulePermissionsChecklist :modules="modules" v-model="form.permissions" :role="form.role" />

        <!-- PIN Tablet Kasir -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="text-xs font-bold text-slate-700">PIN Cepat Tablet Kasir (4-6 Angka)</label>
            <span class="text-[10px] text-slate-400">Untuk login cepat di layar sentuh</span>
          </div>
          <div class="relative">
            <KeyRound class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
            <input 
              v-model="form.pin" type="text" maxlength="6" placeholder="Contoh: 1234"
              class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 focus:bg-white focus:border-indigo-500 min-h-[44px]"
            />
          </div>
        </div>

        <!-- Status Akun (Hanya Edit) -->
        <div v-if="form.id" class="flex items-center justify-between p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80">
          <div>
            <span class="text-xs font-bold text-slate-800 block">Status Akun Karyawan</span>
            <span class="text-[11px] text-slate-500">Karyawan aktif dapat login ke POS dan aplikasi</span>
          </div>
          <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" v-model="form.is_active" class="sr-only peer">
            <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
          </label>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
          <button type="button" @click="$emit('close')" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors min-h-[44px] cursor-pointer">
            Batal
          </button>
          <button 
            type="submit" :disabled="isSubmitting"
            class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[44px] cursor-pointer disabled:opacity-50"
          >
            <Check class="w-4 h-4" />
            <span>{{ isSubmitting ? 'Menyimpan...' : (form.id ? 'Perbarui Karyawan' : 'Simpan Karyawan') }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
