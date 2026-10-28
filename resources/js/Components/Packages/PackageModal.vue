<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { X, Tag, Clock, Check, AlertCircle } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  packageData: Object,
  categories: { type: Array, default: () => [] },
  serviceTypes: { type: Array, default: () => [] },
  units: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = ref({
  id: null,
  name: '',
  category_id: '',
  service_type_id: '',
  unit_id: '',
  price: '',
  duration_hours: 48,
  is_active: true,
});

const errors = ref({});
const isSubmitting = ref(false);

watch(() => props.packageData, (newVal) => {
  if (newVal) {
    form.value = {
      id: newVal.id,
      name: newVal.name || '',
      category_id: newVal.category_id || '',
      service_type_id: newVal.service_type_id || '',
      unit_id: newVal.unit_id || '',
      price: newVal.price || '',
      duration_hours: newVal.duration_hours || 48,
      is_active: newVal.is_active ?? true,
    };
  } else {
    form.value = {
      id: null,
      name: '',
      category_id: props.categories[0]?.id || '',
      service_type_id: props.serviceTypes[0]?.id || '',
      unit_id: props.units[0]?.id || '',
      price: '',
      duration_hours: 48,
      is_active: true,
    };
  }
  errors.value = {};
}, { immediate: true });

const formatRupiah = (val) => (!val && val !== 0 ? 'Rp 0' : 'Rp ' + Number(val).toLocaleString('id-ID'));

const submit = () => {
  isSubmitting.value = true;
  errors.value = {};
  const url = form.value.id ? `/packages/${form.value.id}` : '/packages';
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
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl overflow-hidden border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Header -->
      <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <Tag class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-semibold text-slate-800 text-base">{{ form.id ? 'Edit Paket Layanan' : 'Tambah Paket Baru' }}</h3>
            <p class="text-xs text-slate-500 font-normal mt-0.5">Konfigurasi harga, durasi pengerjaan, dan satuan hitung paket</p>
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
      <form @submit.prevent="submit" class="p-5 sm:p-6 space-y-4 max-h-[80vh] overflow-y-auto">
        <!-- Nama Paket -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Paket Layanan <span class="text-rose-500">*</span></label>
          <input 
            v-model="form.name"
            type="text" 
            placeholder="Contoh: Cuci Komplit Reguler, Bedcover King..."
            class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 transition-colors min-h-[44px]"
            :class="errors.name ? 'border-rose-400' : 'border-slate-200'"
          />
          <span v-if="errors.name" class="text-[11px] font-medium text-rose-500 mt-1 flex items-center gap-1">
            <AlertCircle class="w-3 h-3" /> {{ errors.name }}
          </span>
        </div>

        <!-- Kategori & Jenis Layanan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-500">*</span></label>
            <select v-model="form.category_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px]">
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
            <span v-if="errors.category_id" class="text-[11px] font-medium text-rose-500 mt-1 block">{{ errors.category_id }}</span>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Proses Layanan</label>
            <select v-model="form.service_type_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px]">
              <option :value="null">-- Tanpa Jenis Khusus --</option>
              <option v-for="st in serviceTypes" :key="st.id" :value="st.id">{{ st.name }}</option>
            </select>
          </div>
        </div>

        <!-- Harga & Satuan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
              Tarif / Harga <span class="text-rose-500">*</span>
              <span class="text-[10px] text-indigo-600 font-medium ml-1">({{ formatRupiah(form.price) }})</span>
            </label>
            <div class="relative">
              <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">Rp</span>
              <input 
                v-model="form.price"
                type="number" 
                min="0"
                step="500"
                placeholder="Contoh: 7000"
                class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px]"
                :class="errors.price ? 'border-rose-400' : 'border-slate-200'"
              />
            </div>
            <span v-if="errors.price" class="text-[11px] font-medium text-rose-500 mt-1 block">{{ errors.price }}</span>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan Hitung <span class="text-rose-500">*</span></label>
            <select v-model="form.unit_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px]">
              <option v-for="u in units" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
            <span v-if="errors.unit_id" class="text-[11px] font-medium text-rose-500 mt-1 block">{{ errors.unit_id }}</span>
          </div>
        </div>

        <!-- Durasi Jam & Presets -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="text-xs font-semibold text-slate-700">Durasi Pengerjaan (Jam) <span class="text-rose-500">*</span></label>
            <span class="text-[11px] font-medium text-indigo-600">
              {{ form.duration_hours }} Jam ({{ (form.duration_hours / 24).toFixed(form.duration_hours % 24 === 0 ? 0 : 1) }} Hari)
            </span>
          </div>
          <div class="relative">
            <Clock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="form.duration_hours"
              type="number" 
              min="1"
              max="1000"
              class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:bg-white focus:outline-hidden focus:border-indigo-500 min-h-[44px]"
              :class="errors.duration_hours ? 'border-rose-400' : 'border-slate-200'"
            />
          </div>
          <!-- Quick Presets -->
          <div class="flex flex-wrap gap-1.5 mt-2">
            <button 
              v-for="preset in [{ h: 3, label: '⚡ 3 Jam (Kilat)' }, { h: 24, label: '1 Hari (24 Jam)' }, { h: 48, label: '2 Hari (48 Jam)' }, { h: 72, label: '3 Hari (72 Jam)' }]"
              :key="preset.h"
              type="button" 
              @click="form.duration_hours = preset.h"
              class="px-2.5 py-1 rounded-lg text-xs font-medium border transition-colors cursor-pointer"
              :class="form.duration_hours == preset.h ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-slate-100/80 text-slate-600 border-slate-200/80 hover:bg-slate-200/60'"
            >
              {{ preset.label }}
            </button>
          </div>
          <span v-if="errors.duration_hours" class="text-[11px] font-medium text-rose-500 mt-1 block">{{ errors.duration_hours }}</span>
        </div>

        <!-- Status Aktif Toggle -->
        <div class="flex items-center justify-between p-3.5 bg-slate-50/80 rounded-2xl border border-slate-200/80">
          <div>
            <span class="text-xs font-semibold text-slate-800 block">Status Penjualan</span>
            <span class="text-[11px] text-slate-500 font-normal">Paket yang aktif dapat langsung dipilih oleh kasir di layar POS</span>
          </div>
          <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" v-model="form.is_active" class="sr-only peer">
            <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
          </label>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
          <button 
            type="button" 
            @click="$emit('close')" 
            class="h-11 px-4 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer"
          >
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="isSubmitting"
            class="h-11 px-5 bg-indigo-600 hover:bg-indigo-700 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs shadow-indigo-200 transition-all cursor-pointer disabled:opacity-50 inline-flex items-center justify-center gap-2"
          >
            <Check class="w-4 h-4" />
            <span>{{ isSubmitting ? 'Menyimpan...' : (form.id ? 'Perbarui Paket' : 'Simpan Paket') }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
