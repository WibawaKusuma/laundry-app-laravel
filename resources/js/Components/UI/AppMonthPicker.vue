<script setup>
import { ref, computed, watch } from 'vue';
import { Calendar as CalendarIcon, ChevronLeft, ChevronRight } from '@lucide/vue';
import AppPopover from './AppPopover.vue';
import { cn } from '@/lib/utils';

const props = defineProps({
  modelValue: { type: String, default: '' }, // YYYY-MM
  placeholder: { type: String, default: 'Pilih bulan' },
  disabled: { type: Boolean, default: false },
  align: { type: String, default: 'start' },
  triggerClass: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);
const isOpen = ref(false);

const MONTHS = [
  'Jan', 'Feb', 'Mar', 'Apr',
  'Mei', 'Jun', 'Jul', 'Agu',
  'Sep', 'Okt', 'Nov', 'Des',
];

const FULL_MONTHS = [
  'Januari', 'Februari', 'Maret', 'April',
  'Mei', 'Juni', 'Juli', 'Agustus',
  'September', 'Oktober', 'November', 'Desember',
];

const currentNow = new Date();
const parseYear = (val) => {
  if (val && /^\d{4}-\d{2}$/.test(val)) return Number(val.split('-')[0]);
  return currentNow.getFullYear();
};

const viewYear = ref(parseYear(props.modelValue));
watch(() => props.modelValue, (val) => {
  viewYear.value = parseYear(val);
});

const selectedParts = computed(() => {
  if (!props.modelValue || !/^\d{4}-\d{2}$/.test(props.modelValue)) return null;
  const [y, m] = props.modelValue.split('-').map(Number);
  return { year: y, month: m };
});

const formattedLabel = computed(() => {
  if (!selectedParts.value) return '';
  return `${FULL_MONTHS[selectedParts.value.month - 1]} ${selectedParts.value.year}`;
});

const selectMonth = (monthIndex) => {
  const mm = String(monthIndex + 1).padStart(2, '0');
  const next = `${viewYear.value}-${mm}`;
  emit('update:modelValue', next);
  emit('change', next);
  isOpen.value = false;
};

const selectCurrentMonth = () => {
  const now = new Date();
  const next = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
  viewYear.value = now.getFullYear();
  emit('update:modelValue', next);
  emit('change', next);
  isOpen.value = false;
};

const isSelected = (monthIndex) =>
  selectedParts.value?.year === viewYear.value && selectedParts.value?.month === monthIndex + 1;

const isCurrentMonth = (monthIndex) =>
  currentNow.getFullYear() === viewYear.value && currentNow.getMonth() === monthIndex;
</script>

<template>
  <AppPopover v-model:open="isOpen" :align="align" content-class="w-[260px] p-3">
    <template #trigger>
      <button
        type="button"
        :disabled="disabled"
        :class="cn(
          'inline-flex items-center gap-2 min-h-[40px] px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs transition-colors cursor-pointer',
          'hover:bg-white hover:border-slate-300 focus:outline-hidden focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100',
          'disabled:opacity-50 disabled:cursor-not-allowed',
          triggerClass
        )"
      >
        <CalendarIcon class="w-3.5 h-3.5 text-slate-400 shrink-0" />
        <span v-if="formattedLabel" class="font-semibold text-slate-700 tabular-nums">
          {{ formattedLabel }}
        </span>
        <span v-else class="font-medium text-slate-400">
          {{ placeholder }}
        </span>
      </button>
    </template>

    <div class="select-none">
      <!-- Year Navigation Header -->
      <div class="flex items-center justify-between pb-2.5">
        <button
          type="button"
          @click="viewYear--"
          class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 inline-flex items-center justify-center transition-colors cursor-pointer"
        >
          <ChevronLeft class="w-4 h-4" />
        </button>
        <span class="text-xs font-semibold text-slate-800 tabular-nums">{{ viewYear }}</span>
        <button
          type="button"
          @click="viewYear++"
          class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 inline-flex items-center justify-center transition-colors cursor-pointer"
        >
          <ChevronRight class="w-4 h-4" />
        </button>
      </div>

      <!-- 12-Month Grid -->
      <div class="grid grid-cols-4 gap-1.5">
        <button
          v-for="(label, idx) in MONTHS"
          :key="label"
          type="button"
          @click="selectMonth(idx)"
          :class="cn(
            'h-9 rounded-lg text-xs font-medium transition-colors cursor-pointer flex items-center justify-center',
            isSelected(idx)
              ? 'bg-indigo-600 text-white font-semibold hover:bg-indigo-700'
              : isCurrentMonth(idx)
                ? 'bg-slate-100 text-slate-900 font-semibold hover:bg-slate-200/80'
                : 'text-slate-700 hover:bg-slate-100'
          )"
        >
          {{ label }}
        </button>
      </div>

      <!-- Footer -->
      <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-end">
        <button
          type="button"
          @click="selectCurrentMonth"
          class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 px-2.5 py-1 rounded-md hover:bg-indigo-50 transition-colors cursor-pointer"
        >
          Bulan Ini
        </button>
      </div>
    </div>
  </AppPopover>
</template>
