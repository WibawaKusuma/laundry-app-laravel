<script setup>
defineProps({
  className: {
    type: String,
    default: 'w-10 h-10',
  },
});
</script>

<template>
  <div 
    class="rounded-2xl bg-white border border-slate-200/90 flex items-center justify-center shrink-0 shadow-xs relative overflow-hidden select-none p-1"
    :class="className"
  >
    <img 
      src="/images/logo-is-laundry.png" 
      alt="IS Laundry Logo" 
      class="w-full h-full object-contain"
    />
  </div>
</template>
