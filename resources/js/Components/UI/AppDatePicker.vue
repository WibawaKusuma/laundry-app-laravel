<script setup>
import { ref, computed } from 'vue';
import {
  CalendarRoot, CalendarHeader, CalendarPrev, CalendarNext, CalendarHeading,
  CalendarGrid, CalendarGridHead, CalendarHeadCell, CalendarGridBody,
  CalendarGridRow, CalendarCell, CalendarCellTrigger,
} from 'reka-ui';
import { parseDate, today, getLocalTimeZone } from '@internationalized/date';
import { Calendar as CalendarIcon, ChevronLeft, ChevronRight, X } from '@lucide/vue';
import AppPopover from './AppPopover.vue';
import { cn } from '@/lib/utils';

const props = defineProps({
  modelValue: { type: String, default: '' }, // YYYY-MM-DD
  placeholder: { type: String, default: 'Pilih tanggal' },
  clearable: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  align: { type: String, default: 'start' },
  triggerClass: { type: String, default: '' },
  size: { type: String, default: 'md' }, // sm | md
});

const emit = defineEmits(['update:modelValue', 'change']);
const isOpen = ref(false);

const calendarValue = computed(() => {
  if (!props.modelValue || !/^\d{4}-\d{2}-\d{2}$/.test(props.modelValue)) return undefined;
  try {
    return parseDate(props.modelValue);
  } catch {
    return undefined;
  }
});

const formattedLabel = computed(() => {
  if (!props.modelValue || !/^\d{4}-\d{2}-\d{2}$/.test(props.modelValue)) return '';
  const [y, m, d] = props.modelValue.split('-').map(Number);
  const dateObj = new Date(y, m - 1, d);
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(dateObj);
});

const handleSelect = (val) => {
  const next = val ? val.toString() : '';
  emit('update:modelValue', next);
  emit('change', next);
  isOpen.value = false;
};

const selectToday = () => {
  handleSelect(today(getLocalTimeZone()));
};

const clearValue = (e) => {
  e.stopPropagation();
  emit('update:modelValue', '');
  emit('change', '');
  isOpen.value = false;
};
</script>

<template>
  <AppPopover v-model:open="isOpen" :align="align" content-class="w-auto p-3">
    <template #trigger>
      <button
        type="button"
        :disabled="disabled"
        :class="cn(
          'inline-flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 text-left transition-colors cursor-pointer',
          'hover:bg-white hover:border-slate-300 focus:outline-hidden focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100',
          'disabled:opacity-50 disabled:cursor-not-allowed',
          size === 'sm' ? 'min-h-[36px] px-2.5 py-1 text-[11px]' : 'min-h-[40px] px-3 py-1.5 text-xs',
          triggerClass
        )"
      >
        <span class="inline-flex items-center gap-1.5 min-w-0">
          <CalendarIcon class="w-3.5 h-3.5 text-slate-400 shrink-0" />
          <span v-if="formattedLabel" class="font-semibold text-slate-700 truncate tabular-nums">
            {{ formattedLabel }}
          </span>
          <span v-else class="font-medium text-slate-400 truncate">
            {{ placeholder }}
          </span>
        </span>
        <span
          v-if="clearable && modelValue"
          role="button"
          tabindex="-1"
          @click="clearValue"
          class="p-0.5 rounded-md text-slate-400 hover:text-rose-500 hover:bg-rose-50 transition-colors shrink-0"
          title="Hapus tanggal"
        >
          <X class="w-3 h-3" />
        </span>
      </button>
    </template>

    <CalendarRoot
      :model-value="calendarValue"
      @update:model-value="handleSelect"
      locale="id-ID"
      :week-starts-on="1"
      v-slot="{ grid, weekDays }"
      class="select-none"
    >
      <CalendarHeader class="flex items-center justify-between gap-2 pb-2.5">
        <CalendarPrev
          class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 inline-flex items-center justify-center transition-colors cursor-pointer"
        >
          <ChevronLeft class="w-4 h-4" />
        </CalendarPrev>
        <CalendarHeading class="text-xs font-semibold text-slate-800 capitalize" />
        <CalendarNext
          class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 inline-flex items-center justify-center transition-colors cursor-pointer"
        >
          <ChevronRight class="w-4 h-4" />
        </CalendarNext>
      </CalendarHeader>

      <div v-for="month in grid" :key="month.value.toString()">
        <CalendarGrid class="w-full border-collapse">
          <CalendarGridHead>
            <CalendarGridRow class="grid grid-cols-7 mb-1">
              <CalendarHeadCell
                v-for="day in weekDays"
                :key="day"
                class="w-9 h-7 text-[11px] font-medium text-slate-400 flex items-center justify-center"
              >
                {{ day }}
              </CalendarHeadCell>
            </CalendarGridRow>
          </CalendarGridHead>
          <CalendarGridBody class="space-y-1">
            <CalendarGridRow
              v-for="(weekDates, idx) in month.rows"
              :key="`week-${idx}`"
              class="grid grid-cols-7"
            >
              <CalendarCell
                v-for="weekDate in weekDates"
                :key="weekDate.toString()"
                :date="weekDate"
                class="p-0 text-center"
              >
                <CalendarCellTrigger
                  :day="weekDate"
                  :month="month.value"
                  class="w-9 h-9 rounded-lg text-xs font-medium tabular-nums inline-flex items-center justify-center transition-colors cursor-pointer text-slate-700 hover:bg-slate-100 data-[outside-view]:text-slate-300 data-[outside-view]:hover:bg-transparent data-[today]:bg-slate-100 data-[today]:font-semibold data-[selected]:bg-indigo-600 data-[selected]:text-white data-[selected]:font-semibold data-[selected]:hover:bg-indigo-700 data-[disabled]:opacity-40 data-[disabled]:pointer-events-none"
                />
              </CalendarCell>
            </CalendarGridRow>
          </CalendarGridBody>
        </CalendarGrid>
      </div>

      <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
        <button
          v-if="clearable && modelValue"
          type="button"
          @click="clearValue"
          class="text-[11px] font-medium text-slate-500 hover:text-rose-600 px-2 py-1 rounded-md hover:bg-rose-50 transition-colors cursor-pointer"
        >
          Hapus
        </button>
        <span v-else />
        <button
          type="button"
          @click="selectToday"
          class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 px-2.5 py-1 rounded-md hover:bg-indigo-50 transition-colors cursor-pointer"
        >
          Hari Ini
        </button>
      </div>
    </CalendarRoot>
  </AppPopover>
</template>
