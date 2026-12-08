<script setup>
import { ref, computed, watch } from 'vue';
import {
  RangeCalendarRoot, RangeCalendarHeader, RangeCalendarPrev, RangeCalendarNext,
  RangeCalendarHeading, RangeCalendarGrid, RangeCalendarGridHead, RangeCalendarHeadCell,
  RangeCalendarGridBody, RangeCalendarGridRow, RangeCalendarCell, RangeCalendarCellTrigger,
} from 'reka-ui';
import { parseDate } from '@internationalized/date';
import { Calendar as CalendarIcon, ChevronLeft, ChevronRight, X } from '@lucide/vue';
import AppPopover from './AppPopover.vue';
import { cn } from '@/lib/utils';

const props = defineProps({
  startDate: { type: String, default: '' }, // YYYY-MM-DD
  endDate: { type: String, default: '' },   // YYYY-MM-DD
  placeholder: { type: String, default: 'Tanggal' },
  align: { type: String, default: 'end' },
  showPresets: { type: Boolean, default: true },
  clearable: { type: Boolean, default: true },
  triggerClass: { type: String, default: '' },
});

const emit = defineEmits(['update:startDate', 'update:endDate', 'apply', 'reset']);
const isOpen = ref(false);

const toCalendarDate = (ymd) => {
  if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return undefined;
  try {
    return parseDate(ymd);
  } catch {
    return undefined;
  }
};

const draftRange = ref({
  start: toCalendarDate(props.startDate),
  end: toCalendarDate(props.endDate),
});

watch(isOpen, (open) => {
  if (open) {
    draftRange.value = {
      start: toCalendarDate(props.startDate),
      end: toCalendarDate(props.endDate),
    };
  }
});

const toYmd = (d) => {
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
};

const formatShortDate = (ymd) => {
  if (!ymd) return '';
  const [y, m, d] = ymd.split('-').map(Number);
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' }).format(new Date(y, m - 1, d));
};

const hasValue = computed(() => Boolean(props.startDate || props.endDate));

const buttonLabel = computed(() => {
  if (props.startDate && props.endDate) {
    return props.startDate === props.endDate
      ? formatShortDate(props.startDate)
      : `${formatShortDate(props.startDate)} – ${formatShortDate(props.endDate)}`;
  }
  if (props.startDate) return `Dari ${formatShortDate(props.startDate)}`;
  if (props.endDate) return `s/d ${formatShortDate(props.endDate)}`;
  return props.placeholder;
});

const applyPreset = (type) => {
  const now = new Date();
  let start = toYmd(now);
  const end = toYmd(now);

  if (type === '7days') {
    const d = new Date(now);
    d.setDate(d.getDate() - 6);
    start = toYmd(d);
  } else if (type === 'month') {
    start = toYmd(new Date(now.getFullYear(), now.getMonth(), 1));
  }

  emit('update:startDate', start);
  emit('update:endDate', end);
  emit('apply');
  isOpen.value = false;
};

const applyDraft = () => {
  const start = draftRange.value?.start ? draftRange.value.start.toString() : '';
  const end = draftRange.value?.end ? draftRange.value.end.toString() : start;
  emit('update:startDate', start);
  emit('update:endDate', end);
  emit('apply');
  isOpen.value = false;
};

const resetRange = () => {
  draftRange.value = { start: undefined, end: undefined };
  emit('update:startDate', '');
  emit('update:endDate', '');
  emit('reset');
  isOpen.value = false;
};
</script>

<template>
  <AppPopover v-model:open="isOpen" :align="align" content-class="w-auto p-3.5">
    <template #trigger>
      <div
        :class="cn(
          'h-10 rounded-xl border text-xs font-medium inline-flex items-center transition-colors',
          hasValue
            ? 'bg-indigo-50 border-indigo-200 text-indigo-700'
            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50',
          triggerClass
        )"
      >
        <button
          type="button"
          class="h-full px-3 flex items-center gap-2 cursor-pointer whitespace-nowrap focus:outline-hidden"
        >
          <CalendarIcon class="w-3.5 h-3.5 shrink-0" :class="hasValue ? 'text-indigo-600' : 'text-slate-400'" />
          <span class="tabular-nums">{{ buttonLabel }}</span>
        </button>
        <button
          v-if="clearable && hasValue"
          type="button"
          @click.stop="resetRange"
          title="Reset Filter Tanggal"
          class="h-full pr-2.5 pl-1 text-indigo-500 hover:text-rose-600 cursor-pointer flex items-center"
        >
          <X class="w-3.5 h-3.5" />
        </button>
      </div>
    </template>

    <div class="space-y-3 select-none">
      <!-- Quick Presets -->
      <div v-if="showPresets">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block mb-1.5">Pilihan Cepat</span>
        <div class="grid grid-cols-3 gap-1.5">
          <button
            type="button"
            @click="applyPreset('today')"
            class="py-1.5 px-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-xs font-medium text-slate-700 transition-colors cursor-pointer"
          >
            Hari Ini
          </button>
          <button
            type="button"
            @click="applyPreset('7days')"
            class="py-1.5 px-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-xs font-medium text-slate-700 transition-colors cursor-pointer"
          >
            7 Hari
          </button>
          <button
            type="button"
            @click="applyPreset('month')"
            class="py-1.5 px-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-xs font-medium text-slate-700 transition-colors cursor-pointer"
          >
            Bulan Ini
          </button>
        </div>
      </div>

      <!-- shadcn-vue Range Calendar -->
      <RangeCalendarRoot
        v-model="draftRange"
        locale="id-ID"
        :week-starts-on="1"
        v-slot="{ grid, weekDays }"
        :class="showPresets ? 'pt-2 border-t border-slate-100' : ''"
      >
        <RangeCalendarHeader class="flex items-center justify-between gap-2 pb-2.5">
          <RangeCalendarPrev
            class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 inline-flex items-center justify-center transition-colors cursor-pointer"
          >
            <ChevronLeft class="w-4 h-4" />
          </RangeCalendarPrev>
          <RangeCalendarHeading class="text-xs font-semibold text-slate-800 capitalize" />
          <RangeCalendarNext
            class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 inline-flex items-center justify-center transition-colors cursor-pointer"
          >
            <ChevronRight class="w-4 h-4" />
          </RangeCalendarNext>
        </RangeCalendarHeader>

        <div v-for="month in grid" :key="month.value.toString()">
          <RangeCalendarGrid class="w-full border-collapse">
            <RangeCalendarGridHead>
              <RangeCalendarGridRow class="grid grid-cols-7 mb-1">
                <RangeCalendarHeadCell
                  v-for="day in weekDays"
                  :key="day"
                  class="w-9 h-7 text-[11px] font-medium text-slate-400 flex items-center justify-center"
                >
                  {{ day }}
                </RangeCalendarHeadCell>
              </RangeCalendarGridRow>
            </RangeCalendarGridHead>
            <RangeCalendarGridBody class="space-y-1">
              <RangeCalendarGridRow
                v-for="(weekDates, idx) in month.rows"
                :key="`week-${idx}`"
                class="grid grid-cols-7"
              >
                <RangeCalendarCell
                  v-for="weekDate in weekDates"
                  :key="weekDate.toString()"
                  :date="weekDate"
                  class="p-0 text-center"
                >
                  <RangeCalendarCellTrigger
                    :day="weekDate"
                    :month="month.value"
                    class="w-9 h-9 rounded-lg text-xs font-medium tabular-nums inline-flex items-center justify-center transition-colors cursor-pointer text-slate-700 hover:bg-slate-100 data-[outside-view]:text-slate-300 data-[outside-view]:hover:bg-transparent data-[today]:font-semibold data-[today]:underline data-[selected]:bg-indigo-50 data-[selected]:text-indigo-700 data-[highlighted]:bg-indigo-50 data-[highlighted]:text-indigo-700 data-[selection-start]:bg-indigo-600 data-[selection-start]:text-white data-[selection-start]:font-semibold data-[selection-start]:hover:bg-indigo-700 data-[selection-end]:bg-indigo-600 data-[selection-end]:text-white data-[selection-end]:font-semibold data-[selection-end]:hover:bg-indigo-700"
                  />
                </RangeCalendarCell>
              </RangeCalendarGridRow>
            </RangeCalendarGridBody>
          </RangeCalendarGrid>
        </div>
      </RangeCalendarRoot>

      <!-- Footer -->
      <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-100">
        <button
          type="button"
          @click="resetRange"
          class="px-3 py-1.5 rounded-lg text-xs font-medium text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
        >
          Reset
        </button>
        <button
          type="button"
          @click="applyDraft"
          class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer"
        >
          Terapkan
        </button>
      </div>
    </div>
  </AppPopover>
</template>
