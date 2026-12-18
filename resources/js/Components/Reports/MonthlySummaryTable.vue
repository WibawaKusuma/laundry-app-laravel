<script setup>
import { computed } from 'vue';
import { CalendarDays } from '@lucide/vue';
import { AppDataTable } from '@/Components/UI';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
  monthlyTrend: { type: Array, default: () => [] },
});

const columns = [
  { key: 'fullLabel', label: 'Bulan' },
  { key: 'orders', label: 'Jumlah Order', align: 'center' },
  { key: 'omset', label: 'Total Omzet Bersih', align: 'right' },
  { key: 'expenses', label: 'Pengeluaran', align: 'right' },
  { key: 'net_profit', label: 'Laba Bersih', align: 'right' },
  { key: 'changePct', label: 'Perubahan', align: 'right' },
];

const formatFullMonth = (ym) => {
  if (!ym) return '';
  const [y, m] = ym.split('-');
  return new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(
    new Date(Number(y), Number(m) - 1, 1)
  );
};

const rows = computed(() => {
  const list = props.monthlyTrend || [];
  // Compute MoM change against chronological previous month, then reverse (newest first)
  const enriched = list.map((item, idx) => {
    const prev = idx > 0 ? list[idx - 1] : null;
    let changePct = null;
    if (prev && prev.omset > 0) {
      changePct = Math.round(((item.omset - prev.omset) / prev.omset) * 1000) / 10;
    } else if (prev && prev.omset === 0 && item.omset > 0) {
      changePct = 100;
    }

    return {
      ...item,
      fullLabel: formatFullMonth(item.ym),
      changePct,
    };
  });

  return enriched.reverse();
});
</script>

<template>
  <AppDataTable
    :columns="columns"
    :rows="rows"
    row-key="ym"
    empty-title="Belum ada ringkasan bulanan"
    empty-description="Data omzet bulanan akan muncul setelah ada transaksi."
  >
    <template #toolbar>
      <div>
        <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
          <CalendarDays class="w-4 h-4 text-indigo-600" />
          <span>Ringkasan Omzet Bersih Per Bulan</span>
        </h3>
        <p class="text-xs text-slate-500 mt-0.5">Rekap 12 bulan terakhir beserta pertumbuhan dibanding bulan sebelumnya</p>
      </div>
    </template>

    <template #cell-fullLabel="{ row }">
      <span class="font-semibold text-slate-800 whitespace-nowrap capitalize">{{ row.fullLabel }}</span>
    </template>

    <template #cell-orders="{ row }">
      <span class="text-slate-600 tabular-nums font-medium">{{ row.orders }}</span>
    </template>

    <template #cell-omset="{ row }">
      <span class="font-semibold text-slate-900 tabular-nums whitespace-nowrap">{{ formatCurrency(row.omset) }}</span>
    </template>

    <template #cell-expenses="{ row }">
      <span class="text-slate-500 tabular-nums whitespace-nowrap">{{ formatCurrency(row.expenses) }}</span>
    </template>

    <template #cell-net_profit="{ row }">
      <span class="font-semibold tabular-nums whitespace-nowrap" :class="row.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-600'">
        {{ formatCurrency(row.net_profit) }}
      </span>
    </template>

    <template #cell-changePct="{ row }">
      <span
        v-if="row.changePct !== null"
        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold tabular-nums whitespace-nowrap"
        :class="row.changePct >= 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-rose-600 text-white'"
      >
        <span>{{ row.changePct >= 0 ? '▲' : '▼' }}</span>
        <span>{{ Math.abs(row.changePct) }}%</span>
      </span>
      <span v-else class="text-xs text-slate-300">-</span>
    </template>
  </AppDataTable>
</template>
