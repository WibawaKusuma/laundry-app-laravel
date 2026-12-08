<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { X, Tag, Check, AlertCircle } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  attributeData: Object,
  type: String, // 'category', 'service-type', 'unit'
  typeLabel: String, // 'Kategori Layanan', 'Jenis Proses', 'Satuan Hitung'
});

const emit = defineEmits(['close']);

const form = ref({
  id: null,
  name: '',
});

const errors = ref({});
const isSubmitting = ref(false);

watch(() => props.attributeData, (newVal) => {
  if (newVal) {
    form.value = { id: newVal.id, name: newVal.name || '' };
  } else {
    form.value = { id: null, name: '' };
  }
  errors.value = {};
}, { immediate: true });

const getEndpoints = () => {
  switch (props.type) {
    case 'category': return '/settings/categories';
    case 'service-type': return '/settings/service-types';
    case 'unit': return '/settings/units';
    case 'expense-category': return '/settings/expense-categories';
    default: return '/settings/categories';
  }
};

const submit = () => {
  isSubmitting.value = true;
  errors.value = {};

  const baseEndpoint = getEndpoints();
  const url = form.value.id ? `${baseEndpoint}/${form.value.id}` : baseEndpoint;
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
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Header -->
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
            <Tag class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">
              {{ form.id ? `Edit ${typeLabel}` : `Tambah ${typeLabel} Baru` }}
            </h3>
            <p class="text-xs text-slate-500">Kelola master atribut yang digunakan katalog paket</p>
          </div>
        </div>
        <button @click="$emit('close')" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-200/50 cursor-pointer">
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Form Body -->
      <form @submit.prevent="submit" class="p-6 space-y-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">
            Nama {{ typeLabel }} <span class="text-rose-500">*</span>
          </label>
          <input 
            v-model="form.name"
            type="text" 
            :placeholder="`Contoh nama ${typeLabel.toLowerCase()}...`"
            class="w-full px-4 py-2.5 bg-slate-50 border rounded-xl text-xs font-semibold text-slate-800 focus:bg-white min-h-[44px]"
            :class="errors.name ? 'border-rose-400' : 'border-slate-200 focus:border-indigo-500'"
            autofocus
          />
          <span v-if="errors.name" class="text-[11px] font-semibold text-rose-500 mt-1 flex items-center gap-1">
            <AlertCircle class="w-3 h-3" /> {{ errors.name }}
          </span>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
          <button 
            type="button" 
            @click="$emit('close')" 
            class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors min-h-[44px] cursor-pointer"
          >
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="isSubmitting"
            class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[44px] cursor-pointer disabled:opacity-50"
          >
            <Check class="w-4 h-4" />
            <span>{{ isSubmitting ? 'Menyimpan...' : (form.id ? 'Perbarui' : 'Simpan') }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
