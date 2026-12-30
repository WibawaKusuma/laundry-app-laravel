<script setup>
defineProps({
  categories: {
    type: Array,
    default: () => [],
  },
  selectedCategoryId: {
    type: [Number, String, null],
    default: null,
  },
});

defineEmits(['select']);
</script>

<template>
  <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none no-scrollbar touch-pan-x">
    <span class="text-[11px] font-medium text-slate-400 w-14 shrink-0 select-none">Layanan</span>

    <!-- Tab Semua -->
    <button
      type="button"
      @click="$emit('select', null)"
      class="h-8 px-3 rounded-lg text-[11px] sm:text-xs font-medium whitespace-nowrap transition-all flex items-center justify-center border shrink-0 cursor-pointer select-none"
      :class="selectedCategoryId === null
        ? 'bg-indigo-50 text-indigo-700 border-indigo-200 shadow-2xs'
        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 hover:border-slate-300'"
    >
      Semua
    </button>

    <!-- Tab Kategori Spesifik -->
    <button
      v-for="cat in categories"
      :key="cat.id"
      type="button"
      @click="$emit('select', cat.id)"
      class="h-8 px-3 rounded-lg text-[11px] sm:text-xs font-medium whitespace-nowrap transition-all flex items-center justify-center border shrink-0 cursor-pointer select-none"
      :class="selectedCategoryId === cat.id
        ? 'bg-indigo-50 text-indigo-700 border-indigo-200 shadow-2xs'
        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 hover:border-slate-300'"
    >
      {{ cat.name }}
    </button>
  </div>
</template>