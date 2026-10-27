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
    class="flex items-center justify-center shrink-0 select-none"
    :class="className"
  >
    <img 
      src="/images/logo-is-laundry.png" 
      alt="IS Laundry Logo" 
      class="w-full h-full object-contain"
    />
  </div>
</template>
