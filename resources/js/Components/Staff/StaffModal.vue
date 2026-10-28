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
      <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-semibold">
            <User class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-semibold text-slate-800 text-base">
              {{ form.id ? 'Edit Data Karyawan' : 'Tambah Karyawan Baru' }}
            </h3>
            <p class="text-xs text-slate-500 font-normal mt-0.5">Kelola kredensial login, hak akses peran, dan izin modul</p>
          </div>
        </div>
        <button 
          type="button"
          @click="$emit('close')" 
          class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Form Body -->
      <form @submit.prevent="submit" class="p-5 sm:p-6 space-y-4 max-h-[82vh] overflow-y-auto">
        <!-- Nama Lengkap -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
          <div class="relative">
            <User class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="form.name" type="text" placeholder="Contoh: Ni Luh Putu Ayu..."
              class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden min-h-[44px] transition-colors"
              :class="errors.name ? 'border-rose-400' : 'border-slate-200 focus:border-indigo-500'"
            />
          </div>
          <span v-if="errors.name" class="text-xs text-rose-500 mt-1 flex items-center gap-1 font-medium">
            <AlertCircle class="w-3.5 h-3.5" /> {{ errors.name }}
          </span>
        </div>

        <!-- Username & Password -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username <span class="text-rose-500">*</span></label>
            <input 
              v-model="form.username" type="text" placeholder="Contoh: kasir_darmasaba"
              class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden min-h-[44px] transition-colors"
              :class="errors.username ? 'border-rose-400' : 'border-slate-200 focus:border-indigo-500'"
            />
            <span v-if="errors.username" class="text-xs text-rose-500 mt-1 block font-medium">{{ errors.username }}</span>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password {{ form.id ? '(Opsional)' : '*' }}</label>
            <div class="relative">
              <input 
                v-model="form.password" :type="showPassword ? 'text' : 'password'" :placeholder="form.id ? 'Kosongkan jika tetap' : 'Min. 6 karakter'"
                class="w-full pl-3.5 pr-10 py-2.5 bg-slate-50 border rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden min-h-[44px] transition-colors"
                :class="errors.password ? 'border-rose-400' : 'border-slate-200 focus:border-indigo-500'"
              />
              <button type="button" @click="showPassword = !showPassword" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <EyeOff v-if="showPassword" class="w-4 h-4" /><Eye v-else class="w-4 h-4" />
              </button>
            </div>
            <span v-if="errors.password" class="text-xs text-rose-500 mt-1 block font-medium">{{ errors.password }}</span>
          </div>
        </div>

        <!-- Peran (Role Preset) & Cabang -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Peran / Template Hak Akses <span class="text-rose-500">*</span></label>
            <div class="relative">
              <ShieldCheck class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <select v-model="form.role" @change="handleRoleChange" class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px] cursor-pointer">
                <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
              </select>
            </div>
          </div>

          <div v-if="form.role !== 'owner'">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Cabang Penugasan <span class="text-rose-500">*</span></label>
            <div class="relative">
              <Store class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <select v-model="form.branch_id" class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px] cursor-pointer">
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
            <label class="text-xs font-semibold text-slate-700">PIN Cepat Tablet Kasir (4-6 Angka)</label>
            <span class="text-[10px] text-slate-400 font-normal">Untuk login cepat di layar sentuh</span>
          </div>
          <div class="relative">
            <KeyRound class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="form.pin" type="text" maxlength="6" placeholder="Contoh: 1234"
              class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-mono font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px]"
            />
          </div>
        </div>

        <!-- Status Akun (Hanya Edit) -->
        <div v-if="form.id" class="flex items-center justify-between p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80">
          <div>
            <span class="text-xs font-semibold text-slate-800 block">Status Akun Karyawan</span>
            <span class="text-[11px] text-slate-500 font-normal">Karyawan aktif dapat login ke POS dan aplikasi</span>
          </div>
          <button 
            type="button"
            @click="form.is_active = !form.is_active"
            class="relative inline-flex items-center cursor-pointer focus:outline-hidden"
          >
            <div class="w-9 h-5 rounded-full transition-colors relative" :class="form.is_active ? 'bg-indigo-600' : 'bg-slate-200'">
              <div class="w-3.5 h-3.5 bg-white rounded-full absolute top-[3px] transition-transform shadow-xs" :class="form.is_active ? 'left-[19px]' : 'left-[3px]'"></div>
            </div>
          </button>
        </div>

        <!-- Action Buttons -->
        <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
          <button 
            type="button" 
            @click="$emit('close')" 
            class="h-11 px-4 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
          >
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="isSubmitting"
            class="h-11 px-5 bg-indigo-600 hover:bg-indigo-700 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs shadow-indigo-200 transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
          >
            <Check class="w-4 h-4" />
            <span>{{ isSubmitting ? 'Menyimpan...' : (form.id ? 'Perbarui Karyawan' : 'Simpan Karyawan') }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
