<script setup>
import { computed } from 'vue';
import { Loader2 } from '@lucide/vue';

const props = defineProps({
  type: { type: String, default: 'button' },
  variant: { type: String, default: 'primary' }, // primary, secondary, success, danger, ghost, outline
  size: { type: String, default: 'md' }, // xs, sm, md, lg, icon
  disabled: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  icon: { type: Object, default: null },
  iconPosition: { type: String, default: 'left' }, // left, right
});

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'primary':
      return 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs focus:ring-indigo-300 disabled:bg-slate-200 disabled:text-slate-400';
    case 'secondary':
      return 'bg-white border border-slate-200/90 text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-2xs focus:ring-slate-200 disabled:bg-slate-50 disabled:text-slate-300';
    case 'success':
      return 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs focus:ring-emerald-300 disabled:bg-slate-200 disabled:text-slate-400';
    case 'danger':
      return 'bg-rose-600 hover:bg-rose-700 text-white shadow-xs focus:ring-rose-300 disabled:bg-slate-200 disabled:text-slate-400';
    case 'ghost':
      return 'bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus:ring-slate-200 disabled:text-slate-300';
    case 'outline':
      return 'bg-transparent border border-indigo-200 text-indigo-600 hover:bg-indigo-50 focus:ring-indigo-200 disabled:border-slate-200 disabled:text-slate-300';
    case 'dark':
      return 'bg-slate-900 hover:bg-slate-800 text-white shadow-xs focus:ring-slate-400 disabled:bg-slate-200 disabled:text-slate-400';
    default:
      return 'bg-indigo-600 text-white';
  }
});

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'icon':
      return 'w-8 h-8 sm:w-9 sm:h-9 rounded-xl p-0';
    case 'xs':
      return 'h-8 sm:h-9 px-3 text-xs rounded-xl gap-1.5';
    case 'sm':
      return 'h-9 px-3 text-xs rounded-xl gap-1.5 min-w-[70px]';
    case 'lg':
      return 'h-13 px-6 text-base rounded-2xl gap-2.5 min-w-[120px]';
    case 'md':
    default:
      return 'h-11 sm:h-12 px-4 sm:px-5 text-xs sm:text-sm rounded-2xl gap-2 min-w-[90px]';
  }
});
</script>

<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="relative inline-flex items-center justify-center font-semibold transition-all duration-150 cursor-pointer select-none active:scale-[0.98] focus:outline-hidden focus:ring-2 disabled:cursor-not-allowed disabled:transform-none whitespace-nowrap"
    :class="[variantClasses, sizeClasses]"
  >
    <!-- Spinner with fixed-width preservation -->
    <span v-if="loading" class="absolute inset-0 flex items-center justify-center">
      <Loader2 class="w-4 h-4 sm:w-5 sm:h-5 animate-spin text-current" />
    </span>

    <!-- Content Slot (Hidden gracefully when loading so width stays identical) -->
    <span class="inline-flex items-center gap-2" :class="{ 'opacity-0 invisible': loading }">
      <component :is="icon" v-if="icon && iconPosition === 'left'" class="w-4 h-4 shrink-0" />
      <slot />
      <component :is="icon" v-if="icon && iconPosition === 'right'" class="w-4 h-4 shrink-0" />
    </span>
  </button>
</template>

