<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { X, Store, Phone, MapPin } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  branch: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['close']);

const form = useForm({
  name: '',
  phone: '',
  address: '',
  is_active: true,
});

watch(
  () => props.branch,
  (val) => {
    if (val) {
      form.name = val.name || '';
      form.phone = val.phone || '';
      form.address = val.address || '';
      form.is_active = Boolean(val.is_active);
    } else {
      form.reset();
      form.is_active = true;
    }
  },
  { immediate: true }
);

const closeModal = () => {
  form.reset();
  form.clearErrors();
  emit('close');
};

const submit = () => {
  if (props.branch) {
    form.put(`/branches/${props.branch.id}`, {
      preserveScroll: true,
      onSuccess: () => closeModal(),
    });
  } else {
    form.post('/branches', {
      preserveScroll: true,
      onSuccess: () => closeModal(),
    });
  }
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
      <!-- Header -->
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <Store class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-800 text-base">
              {{ branch ? 'Edit Outlet Cabang' : 'Tambah Cabang Baru' }}
            </h3>
            <p class="text-[11px] text-slate-400">Informasi lokasi dan operasional outlet</p>
          </div>
        </div>
        <button 
          type="button" 
          @click="closeModal" 
          class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition-colors"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Form Body -->
      <form @submit.prevent="submit" class="p-6 space-y-4">
        <!-- Nama Cabang -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
            <Store class="w-3.5 h-3.5 text-slate-400" />
            <span>Nama Cabang / Outlet</span>
          </label>
          <input 
            v-model="form.name" 
            type="text" 
            required 
            placeholder="Contoh: Cabang Dalung Permai"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
          />
          <div v-if="form.errors.name" class="text-rose-500 text-[11px] mt-1">{{ form.errors.name }}</div>
        </div>

        <!-- No Telp / WhatsApp -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
            <Phone class="w-3.5 h-3.5 text-slate-400" />
            <span>No. Telp / WhatsApp Cabang</span>
          </label>
          <input 
            v-model="form.phone" 
            type="text" 
            placeholder="0812-xxxx-xxxx"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
          />
          <div v-if="form.errors.phone" class="text-rose-500 text-[11px] mt-1">{{ form.errors.phone }}</div>
        </div>

        <!-- Alamat Lengkap -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
            <MapPin class="w-3.5 h-3.5 text-slate-400" />
            <span>Alamat Lengkap</span>
          </label>
          <textarea 
            v-model="form.address" 
            rows="3" 
            placeholder="Jalan, kelurahan, kecamatan, patokan lokasi..."
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden"
          />
          <div v-if="form.errors.address" class="text-rose-500 text-[11px] mt-1">{{ form.errors.address }}</div>
        </div>

        <!-- Status Toggle (Only on Edit) -->
        <div v-if="branch" class="pt-2 flex items-center justify-between border-t border-slate-100">
          <div>
            <div class="text-xs font-bold text-slate-700">Status Operasional Cabang</div>
            <div class="text-[11px] text-slate-400">Cabang nonaktif tidak bisa menerima transaksi baru</div>
          </div>
          <button 
            type="button" 
            @click="form.is_active = !form.is_active"
            class="relative inline-flex items-center cursor-pointer focus:outline-hidden"
          >
            <div class="w-10 h-6 rounded-full transition-colors relative" :class="form.is_active ? 'bg-indigo-600' : 'bg-slate-300'">
              <div class="w-4 h-4 bg-white rounded-full absolute top-1 transition-transform shadow-xs" :class="form.is_active ? 'left-[22px]' : 'left-1'"></div>
            </div>
          </button>
        </div>

        <!-- Buttons -->
        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
          <button 
            type="button" 
            @click="closeModal" 
            class="px-5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-bold min-h-[44px] transition-colors cursor-pointer"
          >
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="form.processing" 
            class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold min-h-[44px] shadow-xs shadow-indigo-200 transition-all active:scale-95 disabled:opacity-50 cursor-pointer"
          >
            <span v-if="form.processing">Menyimpan...</span>
            <span v-else>{{ branch ? 'Simpan Perubahan' : 'Tambah Cabang' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
