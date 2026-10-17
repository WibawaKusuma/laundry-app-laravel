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
  <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none no-scrollbar">
    <button
      @click="$emit('select', null)"
      class="px-4 py-2.5 rounded-xl font-bold text-sm whitespace-nowrap transition-all min-h-[48px] flex items-center gap-2 border shadow-xs"
      :class="selectedCategoryId === null 
        ? 'bg-indigo-600 text-white border-indigo-600 shadow-indigo-200' 
        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
    >
      <span>Semua Layanan</span>
    </button>

    <button
      v-for="cat in categories"
      :key="cat.id"
      @click="$emit('select', cat.id)"
      class="px-4 py-2.5 rounded-xl font-bold text-sm whitespace-nowrap transition-all min-h-[48px] flex items-center gap-2 border shadow-xs"
      :class="selectedCategoryId === cat.id 
        ? 'bg-indigo-600 text-white border-indigo-600 shadow-indigo-200' 
        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
    >
      <span>{{ cat.name }}</span>
    </button>
  </div>
</template>