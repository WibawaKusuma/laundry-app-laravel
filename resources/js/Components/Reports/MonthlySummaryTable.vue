<script setup>
import { computed } from 'vue';
import { CalendarDays } from '@lucide/vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
  monthlyTrend: { type: Array, default: () => [] },
});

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
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
          <CalendarDays class="w-4 h-4 text-indigo-600" />
          <span>Ringkasan Omzet Bersih Per Bulan</span>
        </h3>
        <p class="text-xs text-slate-500 mt-0.5">Rekap 12 bulan terakhir beserta pertumbuhan dibanding bulan sebelumnya</p>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
            <th class="py-3 px-5">Bulan</th>
            <th class="py-3 px-4 text-center">Jumlah Order</th>
            <th class="py-3 px-4 text-right">Total Omzet Bersih</th>
            <th class="py-3 px-4 text-right">Pengeluaran</th>
            <th class="py-3 px-4 text-right">Laba Bersih</th>
            <th class="py-3 px-5 text-right">Perubahan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs sm:text-[13px]">
          <tr v-for="row in rows" :key="row.ym" class="hover:bg-slate-50/70 transition-colors">
            <td class="py-3.5 px-5 font-semibold text-slate-800 whitespace-nowrap capitalize">
              {{ row.fullLabel }}
            </td>
            <td class="py-3.5 px-4 text-center text-slate-600 tabular-nums font-medium">
              {{ row.orders }}
            </td>
            <td class="py-3.5 px-4 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">
              {{ formatCurrency(row.omset) }}
            </td>
            <td class="py-3.5 px-4 text-right text-slate-500 tabular-nums whitespace-nowrap">
              {{ formatCurrency(row.expenses) }}
            </td>
            <td class="py-3.5 px-4 text-right font-semibold tabular-nums whitespace-nowrap" :class="row.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-600'">
              {{ formatCurrency(row.net_profit) }}
            </td>
            <td class="py-3.5 px-5 text-right whitespace-nowrap">
              <span
                v-if="row.changePct !== null"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold tabular-nums"
                :class="row.changePct >= 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-rose-600 text-white'"
              >
                <span>{{ row.changePct >= 0 ? '▲' : '▼' }}</span>
                <span>{{ Math.abs(row.changePct) }}%</span>
              </span>
              <span v-else class="text-xs text-slate-300">—</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
