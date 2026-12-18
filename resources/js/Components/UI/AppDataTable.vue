<script setup>
import { Inbox } from '@lucide/vue';
import { cn } from '@/lib/utils';

const props = defineProps({
  columns: {
    type: Array,
    required: true, // [{ key, label, align?: 'left'|'center'|'right', class?: string }]
  },
  rows: { type: Array, default: () => [] },
  rowKey: { type: String, default: 'id' },
  emptyTitle: { type: String, default: 'Belum ada data' },
  emptyDescription: { type: String, default: 'Data akan muncul di sini setelah ditambahkan.' },
  wrapperClass: { type: String, default: '' },
  headerClass: { type: String, default: '' },
  bodyClass: { type: String, default: '' },
  rowClass: { type: String, default: '' },
});

const emit = defineEmits(['rowClick']);
</script>

<template>
  <div :class="cn('bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden', wrapperClass)">
    <!-- Optional Header / Toolbar Slot -->
    <div v-if="$slots.toolbar" class="px-4 sm:px-5 py-3.5 border-b border-slate-100">
      <slot name="toolbar" />
    </div>

    <!-- Table Container -->
    <div v-if="rows.length > 0" class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr :class="cn('bg-slate-50/80 border-b border-slate-100', headerClass)">
            <th
              v-for="col in columns"
              :key="col.key"
              :class="cn(
                'px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap',
                col.align === 'right' && 'text-right',
                col.align === 'center' && 'text-center',
                col.class
              )"
            >
              {{ col.label }}
            </th>
          </tr>
        </thead>
        <tbody :class="cn('divide-y divide-slate-100 text-xs', bodyClass)">
          <tr
            v-for="(row, index) in rows"
            :key="row[rowKey] ?? index"
            @click="emit('rowClick', row)"
            :class="cn('hover:bg-slate-50/70 transition-colors', rowClass)"
          >
            <slot name="row" :row="row" :index="index">
              <td
                v-for="col in columns"
                :key="col.key"
                :class="cn(
                  'px-4 py-3 text-slate-700',
                  col.align === 'right' && 'text-right tabular-nums',
                  col.align === 'center' && 'text-center',
                  col.cellClass
                )"
              >
                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]" :index="index">
                  {{ row[col.key] ?? '-' }}
                </slot>
              </td>
            </slot>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Empty State -->
    <div v-else class="py-12 px-4 text-center flex flex-col items-center justify-center">
      <slot name="empty">
        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
          <Inbox class="w-6 h-6" />
        </div>
        <p class="text-sm font-semibold text-slate-700">{{ emptyTitle }}</p>
        <p class="text-xs text-slate-400 mt-1 max-w-xs">{{ emptyDescription }}</p>
      </slot>
    </div>

    <!-- Optional Footer / Pagination Slot -->
    <div v-if="$slots.footer" class="px-4 sm:px-5 py-3 border-t border-slate-100 bg-slate-50/50">
      <slot name="footer" />
    </div>
  </div>
</template>
