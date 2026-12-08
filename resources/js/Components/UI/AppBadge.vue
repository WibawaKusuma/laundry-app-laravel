<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps({
  variant: {
    type: String,
    default: 'secondary', // default|primary|indigo, secondary|slate, success|emerald, warning|amber, destructive|danger|rose, info|sky, purple, cyan, outline
  },
  size: {
    type: String,
    default: 'sm', // sm | md | lg
  },
  dot: { type: Boolean, default: false },
  pulse: { type: Boolean, default: false },
  class: { type: String, default: '' },
});

const variantStyles = computed(() => {
  switch (props.variant) {
    case 'default':
    case 'primary':
    case 'indigo':
      return {
        container: 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
        dot: 'bg-indigo-600',
      };
    case 'success':
    case 'emerald':
      return {
        container: 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        dot: 'bg-emerald-500',
      };
    case 'warning':
    case 'amber':
      return {
        container: 'bg-amber-50 text-amber-800 border-amber-200/80',
        dot: 'bg-amber-500',
      };
    case 'destructive':
    case 'danger':
    case 'rose':
      return {
        container: 'bg-rose-50 text-rose-700 border-rose-200/80',
        dot: 'bg-rose-500',
      };
    case 'info':
    case 'sky':
      return {
        container: 'bg-sky-50 text-sky-700 border-sky-200/80',
        dot: 'bg-sky-500',
      };
    case 'purple':
      return {
        container: 'bg-purple-50 text-purple-700 border-purple-200/80',
        dot: 'bg-purple-500',
      };
    case 'cyan':
      return {
        container: 'bg-cyan-50 text-cyan-700 border-cyan-200/80',
        dot: 'bg-cyan-500',
      };
    case 'outline':
      return {
        container: 'bg-white text-slate-700 border-slate-200',
        dot: 'bg-slate-400',
      };
    case 'secondary':
    case 'slate':
    default:
      return {
        container: 'bg-slate-100/90 text-slate-700 border-slate-200/80',
        dot: 'bg-slate-400',
      };
  }
});

const sizeStyles = computed(() => {
  switch (props.size) {
    case 'lg':
      return 'px-3 py-1 text-xs gap-1.5';
    case 'md':
      return 'px-2.5 py-0.5 text-[11px] gap-1.5';
    case 'sm':
    default:
      return 'px-2 py-0.5 text-[10px] sm:text-[11px] gap-1';
  }
});
</script>

<template>
  <span
    :class="cn(
      'inline-flex items-center justify-center rounded-full border font-medium whitespace-nowrap shrink-0 select-none transition-colors',
      variantStyles.container,
      sizeStyles,
      props.class
    )"
  >
    <span
      v-if="dot"
      class="w-1.5 h-1.5 rounded-full shrink-0"
      :class="[variantStyles.dot, pulse && 'animate-pulse']"
    />
    <slot />
  </span>
</template>
