<script setup>
import { PopoverRoot, PopoverTrigger, PopoverPortal, PopoverContent } from 'reka-ui';
import { cn } from '@/lib/utils';

const props = defineProps({
  open: { type: Boolean, default: undefined },
  align: { type: String, default: 'start' }, // start, center, end
  sideOffset: { type: Number, default: 6 },
  contentClass: { type: String, default: '' },
});

const emit = defineEmits(['update:open']);
</script>

<template>
  <PopoverRoot :open="open" @update:open="emit('update:open', $event)">
    <PopoverTrigger as-child>
      <slot name="trigger" />
    </PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        :align="align"
        :side-offset="sideOffset"
        :collision-padding="12"
        :class="cn(
          'z-[80] rounded-xl border border-slate-200/90 bg-white p-3 text-slate-800 shadow-lg outline-hidden',
          'data-[state=open]:animate-in data-[state=closed]:animate-out',
          contentClass
        )"
      >
        <slot />
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>
