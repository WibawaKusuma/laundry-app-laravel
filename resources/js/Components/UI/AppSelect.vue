<script setup>
import { computed } from 'vue';
import {
  SelectRoot,
  SelectTrigger,
  SelectValue,
  SelectPortal,
  SelectContent,
  SelectViewport,
  SelectItem,
  SelectItemText,
  SelectItemIndicator,
} from 'reka-ui';
import { ChevronDown, Check } from '@lucide/vue';
import { cn } from '@/lib/utils';

const EMPTY_SENTINEL = '__APP_SELECT_EMPTY__';
const NULL_SENTINEL = '__APP_SELECT_NULL__';

const props = defineProps({
  modelValue: { type: [String, Number, Boolean, null], default: '' },
  options: { type: Array, default: () => [] },
  optionValue: { type: String, default: '' },
  optionLabel: { type: String, default: '' },
  placeholder: { type: String, default: 'Pilih opsi...' },
  disabled: { type: Boolean, default: false },
  size: { type: String, default: 'md' }, // sm (40px) | md (44px)
  triggerClass: { type: String, default: '' },
  contentClass: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);

const toKey = (val) => {
  if (val === '') return EMPTY_SENTINEL;
  if (val === null || val === undefined) return NULL_SENTINEL;
  return String(val);
};

const normalizedOptions = computed(() =>
  props.options.map((opt) => {
    if (opt !== null && typeof opt === 'object') {
      const valKey = props.optionValue || ('value' in opt ? 'value' : 'id');
      const lblKey = props.optionLabel || ('label' in opt ? 'label' : 'name');
      const rawValue = opt[valKey];
      return {
        key: toKey(rawValue),
        rawValue,
        label: String(opt[lblKey] ?? rawValue ?? ''),
        disabled: Boolean(opt.disabled),
      };
    }
    return {
      key: toKey(opt),
      rawValue: opt,
      label: String(opt),
      disabled: false,
    };
  })
);

const selectedKey = computed(() => {
  const key = toKey(props.modelValue);
  const exists = normalizedOptions.value.some((o) => o.key === key);
  return exists ? key : undefined;
});

const selectedLabel = computed(() => {
  const match = normalizedOptions.value.find((o) => o.key === selectedKey.value);
  return match ? match.label : '';
});

const handleUpdate = (nextKey) => {
  const match = normalizedOptions.value.find((o) => o.key === nextKey);
  const nextVal = match ? match.rawValue : '';
  emit('update:modelValue', nextVal);
  emit('change', nextVal);
};
</script>

<template>
  <SelectRoot :model-value="selectedKey" :disabled="disabled" @update:model-value="handleUpdate">
    <SelectTrigger
      :class="cn(
        'inline-flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white text-left font-medium text-slate-800 transition-colors cursor-pointer select-none',
        'hover:border-slate-300 focus:outline-hidden focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100',
        'disabled:opacity-50 disabled:cursor-not-allowed',
        size === 'sm' ? 'min-h-[40px] px-3 py-1.5 text-xs' : 'min-h-[44px] px-3.5 py-2 text-xs sm:text-sm',
        triggerClass
      )"
    >
      <span class="inline-flex items-center gap-2 min-w-0 flex-1">
        <slot name="icon" />
        <SelectValue :placeholder="placeholder" class="truncate">
          <span v-if="selectedLabel" class="truncate text-slate-800">{{ selectedLabel }}</span>
          <span v-else class="truncate text-slate-400">{{ placeholder }}</span>
        </SelectValue>
      </span>
      <ChevronDown class="w-4 h-4 text-slate-400 shrink-0" />
    </SelectTrigger>

    <SelectPortal>
      <SelectContent
        position="popper"
        :side-offset="6"
        :collision-padding="12"
        :class="cn(
          'z-[95] min-w-[var(--reka-select-trigger-width)] max-h-64 overflow-hidden rounded-xl border border-slate-200/90 bg-white text-slate-800 shadow-xl',
          contentClass
        )"
      >
        <SelectViewport class="p-1.5 space-y-0.5">
          <SelectItem
            v-for="opt in normalizedOptions"
            :key="opt.key"
            :value="opt.key"
            :disabled="opt.disabled"
            class="relative flex items-center justify-between gap-2 min-h-[40px] px-3 py-2 rounded-lg text-xs sm:text-sm font-medium text-slate-700 cursor-pointer select-none outline-hidden transition-colors data-[highlighted]:bg-indigo-50 data-[highlighted]:text-indigo-700 data-[state=checked]:bg-indigo-50/70 data-[state=checked]:text-indigo-700 data-[state=checked]:font-semibold data-[disabled]:opacity-40 data-[disabled]:pointer-events-none"
          >
            <SelectItemText class="truncate">{{ opt.label }}</SelectItemText>
            <SelectItemIndicator class="shrink-0 text-indigo-600">
              <Check class="w-4 h-4" />
            </SelectItemIndicator>
          </SelectItem>
        </SelectViewport>
      </SelectContent>
    </SelectPortal>
  </SelectRoot>
</template>
