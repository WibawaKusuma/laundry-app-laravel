<script setup>
import { computed } from 'vue';
import { Tag } from '@lucide/vue';

const props = defineProps({
  packages: {
    type: Array,
    default: () => [],
  },
});

defineEmits(['select-package']);

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
};
</script>

<template>
  <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
    <div
      v-for="pkg in packages"
      :key="pkg.id"
      @click="$emit('select-package', pkg)"
      class="group bg-white rounded-2xl p-4 border border-slate-200 hover:border-indigo-400 hover:shadow-md transition-all cursor-pointer flex flex-col justify-between select-none relative overflow-hidden active:scale-97 min-h-[130px]"
    >
      <!-- Top info -->
      <div>
        <div class="flex items-center justify-between mb-1.5">
          <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 group-hover:bg-indigo-50 group-hover:text-indigo-600 transition-colors">
            {{ pkg.category?.name || pkg.category_name || 'Layanan' }}
          </span>
          <span class="text-xs font-semibold text-slate-400">
            /{{ pkg.unit?.symbol || pkg.unit_name || 'Item' }}
          </span>
        </div>
        <h4 class="font-bold text-slate-800 text-sm sm:text-base leading-snug group-hover:text-indigo-600 transition-colors line-clamp-2">
          {{ pkg.name }}
        </h4>
      </div>

      <!-- Bottom price -->
      <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between">
        <span class="font-extrabold text-indigo-600 text-base sm:text-lg">
          {{ formatCurrency(pkg.price) }}
        </span>
        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg group-hover:bg-indigo-600 group-hover:text-white transition-colors">
          +
        </div>
      </div>
    </div>
  </div>
</template>