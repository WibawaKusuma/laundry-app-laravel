<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import { AppBadge, AppDataTable, AppSelect } from '@/Components/UI';
import { History, Search } from '@lucide/vue';

const props = defineProps({
  logs: { type: Object, default: () => ({ data: [] }) },
  actions: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const searchQuery = ref(props.filters.q || '');
const selectedAction = ref(props.filters.action || '');
let timer = null;

const applyFilters = () => {
  clearTimeout(timer);
  router.get('/settings/audit-logs', {
    q: searchQuery.value || undefined,
    action: selectedAction.value || undefined,
  }, { preserveState: true, replace: true, preserveScroll: true });
};

watch(searchQuery, () => {
  clearTimeout(timer);
  timer = setTimeout(applyFilters, 300);
});

const columns = [
  { key: 'time', label: 'Waktu' },
  { key: 'user', label: 'Aktor / User' },
  { key: 'action', label: 'Aktivitas' },
  { key: 'description', label: 'Keterangan' },
  { key: 'ip', label: 'IP Address', align: 'right' },
];

const formatDateTime = (str) => {
  if (!str) return '-';
  return new Date(str).toLocaleString('id-ID', {
    day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
  });
};
</script>

<template>
  <TenantLayout>
    <Head title="Log Aktivitas Sistem" />

    <div class="w-full max-w-7xl mx-auto space-y-6">
      <div>
        <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
          <History class="w-5 h-5 text-indigo-600" />
          <span>Log Aktivitas &amp; Audit Keamanan</span>
        </h1>
        <p class="text-xs text-slate-500 mt-0.5">Rekam jejak login, pembatalan transaksi, void pengeluaran, dan perubahan pengaturan toko.</p>
      </div>

      <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center justify-between">
        <div class="relative flex-1">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari nama user atau keterangan aktivitas..."
            class="w-full h-10 pl-10 pr-4 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden"
          />
        </div>
        <AppSelect
          v-model="selectedAction"
          :options="[{ value: '', label: 'Semua Aktivitas' }, ...actions.map(a => ({ value: a, label: a }))]"
          size="sm"
          trigger-class="h-10 min-w-[180px]"
          @change="applyFilters"
        />
      </div>

      <AppDataTable
        :columns="columns"
        :rows="logs.data || []"
        empty-title="Belum ada log aktivitas"
        empty-description="Aktivitas operasional dan perubahan data akan tercatat otomatis di sini."
      >
        <template #cell-time="{ row }">
          <span class="text-xs text-slate-600 tabular-nums whitespace-nowrap">{{ formatDateTime(row.created_at) }}</span>
        </template>
        <template #cell-user="{ row }">
          <div>
            <div class="text-xs font-semibold text-slate-800">{{ row.user_name || 'System' }}</div>
            <div v-if="row.branch_name" class="text-[11px] text-slate-400">{{ row.branch_name }}</div>
          </div>
        </template>
        <template #cell-action="{ row }">
          <AppBadge variant="indigo" size="sm" class="font-mono">{{ row.action }}</AppBadge>
        </template>
        <template #cell-description="{ row }">
          <span class="text-xs text-slate-700">{{ row.description }}</span>
        </template>
        <template #cell-ip="{ row }">
          <span class="text-[11px] font-mono text-slate-400 tabular-nums">{{ row.ip_address || '-' }}</span>
        </template>
      </AppDataTable>
    </div>
  </TenantLayout>
</template>
