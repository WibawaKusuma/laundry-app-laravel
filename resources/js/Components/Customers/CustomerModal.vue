<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { X, User, Phone, MapPin, Tag, Building2, Check, AlertCircle } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  customer: Object,
  branches: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = ref({
  id: null,
  name: '',
  phone: '',
  address: '',
  customer_type: 'umum',
  branch_id: '',
});

const errors = ref({});
const isSubmitting = ref(false);

watch(() => props.customer, (newVal) => {
  if (newVal) {
    form.value = {
      id: newVal.id,
      name: newVal.name || '',
      phone: newVal.phone || '',
      address: newVal.address || '',
      customer_type: newVal.customer_type || 'umum',
      branch_id: newVal.branch_id || '',
    };
  } else {
    form.value = {
      id: null,
      name: '',
      phone: '',
      address: '',
      customer_type: 'umum',
      branch_id: props.branches[0]?.id || '',
    };
  }
  errors.value = {};
}, { immediate: true });

const submit = () => {
  isSubmitting.value = true;
  errors.value = {};

  const url = form.value.id ? `/customers/${form.value.id}` : '/customers';
  const method = form.value.id ? 'put' : 'post';

  router[method](url, form.value, {
    preserveScroll: true,
    onSuccess: () => {
      isSubmitting.value = false;
      emit('close');
    },
    onError: (err) => {
      isSubmitting.value = false;
      errors.value = err;
    },
  });
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Header -->
      <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <User class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-semibold text-slate-800 text-base">
              {{ form.id ? 'Edit Data Pelanggan' : 'Daftar Pelanggan Baru' }}
            </h3>
            <p class="text-xs text-slate-500 font-normal mt-0.5">Kelola informasi kontak dan kategori loyalty pelanggan</p>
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
      <form @submit.prevent="submit" class="p-5 sm:p-6 space-y-4">
        <!-- Nama -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
          <div class="relative">
            <User class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="form.name"
              type="text" 
              placeholder="Contoh: Pak Made Oka"
              class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px] transition-colors"
              required
            />
          </div>
          <span v-if="errors.name" class="text-xs text-rose-500 mt-1 block">{{ errors.name }}</span>
        </div>

        <!-- Telepon / WhatsApp -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. WhatsApp / HP <span class="text-slate-400 font-normal text-[11px]">(Opsional)</span></label>
          <div class="relative">
            <Phone class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="form.phone"
              type="tel" 
              placeholder="Contoh: 081805327525 (kosongkan jika tidak ada)"
              class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px] transition-colors"
            />
          </div>
          <span v-if="errors.phone" class="text-xs text-rose-500 mt-1 block">{{ errors.phone }}</span>
        </div>

        <!-- Tipe Pelanggan (Umum vs Mitra) -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori Pelanggan <span class="text-rose-500">*</span></label>
          <div class="grid grid-cols-2 gap-3">
            <label 
              class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition-all"
              :class="form.customer_type === 'umum' ? 'bg-indigo-50/60 border-indigo-500 text-indigo-900 shadow-2xs' : 'border-slate-200 hover:bg-slate-50 text-slate-700'"
            >
              <input type="radio" v-model="form.customer_type" value="umum" class="hidden" />
              <div class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0" :class="form.customer_type === 'umum' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300'">
                <Check v-if="form.customer_type === 'umum'" class="w-3 h-3 stroke-[3]" />
              </div>
              <div>
                <span class="block text-xs font-semibold">Pelanggan Umum</span>
                <span class="text-[10px] text-slate-500 font-normal">Berhak promo & poin</span>
              </div>
            </label>

            <label 
              class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition-all"
              :class="form.customer_type === 'mitra' ? 'bg-amber-50/60 border-amber-500 text-amber-900 shadow-2xs' : 'border-slate-200 hover:bg-slate-50 text-slate-700'"
            >
              <input type="radio" v-model="form.customer_type" value="mitra" class="hidden" />
              <div class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0" :class="form.customer_type === 'mitra' ? 'border-amber-600 bg-amber-600 text-white' : 'border-slate-300'">
                <Check v-if="form.customer_type === 'mitra'" class="w-3 h-3 stroke-[3]" />
              </div>
              <div>
                <span class="block text-xs font-semibold">Mitra B2B / Villa</span>
                <span class="text-[10px] text-slate-500 font-normal">Harga flat khusus</span>
              </div>
            </label>
          </div>
        </div>

        <!-- Alamat -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat / Catatan Lokasi</label>
          <div class="relative">
            <MapPin class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
            <textarea 
              v-model="form.address"
              rows="2"
              placeholder="Contoh: Jln. Darmasaba No. 12 (Dekat Indomaret)"
              class="w-full pl-9 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 transition-colors"
            ></textarea>
          </div>
        </div>

        <!-- Submit & Cancel -->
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
            <span>{{ isSubmitting ? 'Menyimpan...' : (form.id ? 'Simpan Perubahan' : 'Daftarkan Pelanggan') }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
