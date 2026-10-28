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
  <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 scrollbar-none no-scrollbar touch-pan-x">
    <!-- Tab Semua Layanan -->
    <button
      type="button"
      @click="$emit('select', null)"
      class="h-8 px-2 w-[112px] sm:w-[120px] rounded-lg text-[11px] sm:text-xs font-medium whitespace-nowrap transition-all flex items-center justify-center text-center gap-1 border shrink-0 cursor-pointer select-none"
      :class="selectedCategoryId === null 
        ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' 
        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 hover:border-slate-300'"
    >
      <span class="truncate">Semua Layanan</span>
    </button>

    <!-- Tab Kategori Spesifik -->
    <button
      v-for="cat in categories"
      :key="cat.id"
      type="button"
      @click="$emit('select', cat.id)"
      class="h-8 px-2 w-[112px] sm:w-[120px] rounded-lg text-[11px] sm:text-xs font-medium whitespace-nowrap transition-all flex items-center justify-center text-center gap-1 border shrink-0 cursor-pointer select-none"
      :class="selectedCategoryId === cat.id 
        ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' 
        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 hover:border-slate-300'"
    >
      <span class="truncate">{{ cat.name }}</span>
    </button>
  </div>
</template>