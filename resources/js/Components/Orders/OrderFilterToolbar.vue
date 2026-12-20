<script setup>
import { AppDateRangePicker, AppSelect } from '@/Components/UI';
import { Search, Kanban, ListFilter, X } from '@lucide/vue';

const paymentOptions = [
  { value: '', label: 'Semua Tagihan' },
  { value: 'belum_lunas', label: 'Belum Lunas' },
  { value: 'dp', label: 'DP' },
  { value: 'lunas', label: 'Lunas' },
];

const props = defineProps({
  searchQuery: { type: String, default: '' },
  paymentStatus: { type: String, default: '' },
  startDate: { type: String, default: '' },
  endDate: { type: String, default: '' },
  viewMode: { type: String, default: 'table' },
});

const emit = defineEmits([
  'update:searchQuery',
  'update:paymentStatus',
  'update:startDate',
  'update:endDate',
  'update:viewMode',
  'apply',
  'resetDates',
]);
</script>

<template>
  <div class="bg-white p-3 sm:p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs flex flex-wrap gap-2.5 items-center justify-between">
    <!-- Search Bar -->
    <div class="relative flex-1 min-w-[220px]">
      <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
      <input
        :value="searchQuery"
        @input="emit('update:searchQuery', $event.target.value)"
        @keyup.enter="emit('apply')"
        type="text"
        placeholder="Cari nota, nama pelanggan, atau No. HP..."
        class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden"
      />
      <button
        v-if="searchQuery"
        type="button"
        title="Hapus pencarian"
        @click="emit('update:searchQuery', ''); emit('apply')"
        class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer"
      >
        <X class="w-3.5 h-3.5" />
      </button>
    </div>

    <div class="flex flex-wrap items-center gap-2 justify-end">
      <!-- Standardized shadcn-vue Date Range Picker -->
      <AppDateRangePicker
        :start-date="startDate"
        :end-date="endDate"
        @update:start-date="emit('update:startDate', $event)"
        @update:end-date="emit('update:endDate', $event)"
        @apply="emit('apply')"
        @reset="emit('resetDates')"
      />

      <!-- Payment Filter -->
      <AppSelect
        :model-value="paymentStatus"
        :options="paymentOptions"
        size="sm"
        trigger-class="h-10 min-w-[140px]"
        @update:model-value="emit('update:paymentStatus', $event)"
        @change="emit('apply')"
      />

      <!-- View Mode Toggle -->
      <div class="h-10 flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80">
        <button
          @click="emit('update:viewMode', 'kanban')"
          title="Tampilan Papan Antrian"
          class="h-8 px-2.5 rounded-lg text-xs font-medium transition-all flex items-center gap-1 cursor-pointer"
          :class="viewMode === 'kanban' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
        >
          <Kanban class="w-4 h-4" />
        </button>
        <button
          @click="emit('update:viewMode', 'table')"
          title="Tampilan Tabel"
          class="h-8 px-2.5 rounded-lg text-xs font-medium transition-all flex items-center gap-1 cursor-pointer"
          :class="viewMode === 'table' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
        >
          <ListFilter class="w-4 h-4" />
        </button>
      </div>
    </div>
  </div>
</template>
