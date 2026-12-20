<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

defineProps({
  className: {
    type: String,
    default: 'w-10 h-10',
  },
});

const page = usePage();
const logoSrc = computed(() => page.props.configs?.brand_logo_url || '/images/logo-is-laundry.png');
const brandName = computed(() => page.props.tenant?.brand_name || 'Smart Laundry');
</script>

<template>
  <div 
    class="flex items-center justify-center shrink-0 select-none overflow-hidden"
    :class="className"
  >
    <img 
      :src="logoSrc" 
      :alt="`${brandName} Logo`" 
      class="w-full h-full object-contain"
    />
  </div>
</template>
