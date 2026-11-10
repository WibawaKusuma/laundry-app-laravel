<script setup>
import { computed } from 'vue';

const props = defineProps({
  variant: { type: String, default: 'slate' }, // emerald, amber, rose, indigo, purple, sky, slate
  size: { type: String, default: 'md' }, // sm, md
  dot: { type: Boolean, default: true },
});

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'emerald':
    case 'success':
      return {
        container: 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        dot: 'bg-emerald-500',
      };
    case 'amber':
    case 'warning':
      return {
        container: 'bg-amber-50 text-amber-700 border-amber-200/80',
        dot: 'bg-amber-500',
      };
    case 'rose':
    case 'danger':
      return {
        container: 'bg-rose-50 text-rose-700 border-rose-200/80',
        dot: 'bg-rose-500',
      };
    case 'indigo':
    case 'primary':
      return {
        container: 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
        dot: 'bg-indigo-500',
      };
    case 'purple':
      return {
        container: 'bg-purple-50 text-purple-700 border-purple-200/80',
        dot: 'bg-purple-500',
      };
    case 'sky':
      return {
        container: 'bg-sky-50 text-sky-700 border-sky-200/80',
        dot: 'bg-sky-500',
      };
    case 'slate':
    default:
      return {
        container: 'bg-slate-50 text-slate-700 border-slate-200/80',
        dot: 'bg-slate-400',
      };
  }
});

const sizeClasses = computed(() => {
  return props.size === 'sm'
    ? 'px-2 py-0.5 text-[10px] sm:text-[11px]'
    : 'px-2.5 py-1 text-[11px] sm:text-xs';
});
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 font-semibold rounded-full border tracking-wide select-none transition-colors"
    :class="[variantClasses.container, sizeClasses]"
  >
    <span v-if="dot" class="w-1.5 h-1.5 rounded-full shrink-0" :class="variantClasses.dot" />
    <slot />
  </span>
</template>

