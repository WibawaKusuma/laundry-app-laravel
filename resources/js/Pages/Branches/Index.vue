<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import { 
  Store, 
  Plus, 
  Phone, 
  MapPin, 
  Users, 
  CheckCircle2, 
  X, 
  ArrowRightLeft, 
  Sparkles, 
  AlertTriangle 
} from '@lucide/vue';

const props = defineProps({
  branches: Array,
  plan_info: Object,
});

const showModal = ref(false);
const editingBranch = ref(null);

const form = useForm({
  name: '',
  phone: '',
  address: '',
});

const openCreateModal = () => {
  editingBranch.value = null;
  form.reset();
  showModal.value = true;
};

const openEditModal = (b) => {
  editingBranch.value = b;
  form.name = b.name;
  form.phone = b.phone || '';
  form.address = b.address || '';
  showModal.value = true;
};

const submitForm = () => {
  if (editingBranch.value) {
    form.put(`/branches/${editingBranch.value.id}`, {
      onSuccess: () => { showModal.value = false; form.reset(); },
    });
  } else {
    form.post('/branches', {
      onSuccess: () => { showModal.value = false; form.reset(); },
    });
  }
};

const handleSwitchBranch = (branchId) => {
  router.post('/branches/switch', { branch_id: branchId });
};
</script>

<template>
  <TenantLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Manajemen Multi-Cabang</h1>
          <p class="text-sm text-slate-500 mt-1">Kelola outlet cabang, penugasan staf, dan kuota paket SaaS Anda</p>
        </div>
        <button 
          v-if="plan_info.can_add"
          @click="openCreateModal"
          class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow-md shadow-indigo-200 transition-all active:scale-95 min-h-[48px] cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>+ Tambah Cabang</span>
        </button>
      </div>

      <!-- Plan Quota Banner -->
      <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <Sparkles class="w-6 h-6" />
          </div>
          <div>
            <div class="flex items-center gap-2">
              <span class="text-xs uppercase font-extrabold text-slate-400">Paket Langganan</span>
              <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold uppercase">
                {{ plan_info.plan }}
              </span>
            </div>
            <div class="text-base font-extrabold text-slate-900 mt-0.5">
              {{ plan_info.active_count }} dari {{ plan_info.max_branches }} Cabang Digunakan
            </div>
          </div>
        </div>

        <div v-if="!plan_info.can_add" class="flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
          <AlertTriangle class="w-4 h-4 text-amber-600 shrink-0" />
          <span>Batas cabang tercapai. Hubungi admin untuk upgrade ke paket lebih tinggi.</span>
        </div>
      </div>

      <!-- Branches Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div 
          v-for="b in branches" 
          :key="b.id"
          class="bg-white rounded-3xl border border-slate-200 p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between"
        >
          <div class="space-y-3">
            <div class="flex items-start justify-between">
              <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                  <Store class="w-5 h-5 text-indigo-600" />
                </div>
                <div>
                  <h3 class="font-extrabold text-slate-900 text-base">{{ b.name }}</h3>
                  <span class="text-[11px] font-mono text-slate-400">/{{ b.slug }}</span>
                </div>
              </div>
              <span 
                class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase"
                :class="b.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500'"
              >
                {{ b.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>

            <div class="space-y-1.5 text-xs text-slate-600 pt-2 border-t border-slate-100">
              <div class="flex items-center gap-2">
                <Phone class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                <span>{{ b.phone || '-' }}</span>
              </div>
              <div class="flex items-start gap-2">
                <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" />
                <span class="line-clamp-2">{{ b.address || '-' }}</span>
              </div>
              <div class="flex items-center gap-2">
                <Users class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                <span>{{ b.staff_count || 0 }} Karyawan Terdaftar</span>
              </div>
            </div>
          </div>

          <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-2">
            <button 
              @click="handleSwitchBranch(b.id)" 
              class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-bold transition-all flex items-center gap-1.5 min-h-[40px] cursor-pointer"
            >
              <ArrowRightLeft class="w-3.5 h-3.5" />
              <span>Buka Cabang Ini</span>
            </button>
            <button 
              @click="openEditModal(b)" 
              class="px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-bold transition-all min-h-[40px]"
            >
              Edit
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Form Tambah / Edit Cabang -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
          <h3 class="font-extrabold text-slate-900 text-base">
            {{ editingBranch ? 'Edit Cabang' : 'Tambah Cabang Baru' }}
          </h3>
          <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <form @submit.prevent="submitForm" class="p-5 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Cabang / Outlet</label>
            <input 
              v-model="form.name" 
              type="text" 
              required 
              placeholder="Contoh: Cabang Dalung Permai"
              class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">No. Telp / WhatsApp Cabang</label>
            <input 
              v-model="form.phone" 
              type="text" 
              placeholder="0812-xxxx-xxxx"
              class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alamat Lengkap</label>
            <textarea 
              v-model="form.address" 
              rows="3" 
              placeholder="Jalan, kelurahan, kecamatan..."
              class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <div class="pt-2 flex justify-end gap-2">
            <button 
              type="button" 
              @click="showModal = false"
              class="px-4 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-bold min-h-[44px]"
            >
              Batal
            </button>
            <button 
              type="submit" 
              :disabled="form.processing"
              class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold min-h-[44px] shadow-sm shadow-indigo-200 cursor-pointer"
            >
              {{ form.processing ? 'Menyimpan...' : 'Simpan Cabang' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </TenantLayout>
</template>