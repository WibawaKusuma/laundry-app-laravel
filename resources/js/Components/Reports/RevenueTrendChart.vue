<script setup>
import { ref, computed } from 'vue';
import { TrendingUp, BarChart3 } from '@lucide/vue';
import { formatCurrency } from '@/utils/formatters';
import SmoothAreaChart from './SmoothAreaChart.vue';

const props = defineProps({
  trend: { type: Array, default: () => [] },
  monthlyTrend: { type: Array, default: () => [] },
});

const mode = ref('daily'); // 'daily' | 'monthly'
const chartType = ref('bar'); // 'bar' | 'area'
const activeIndex = ref(null);

const activeSeries = computed(() => (mode.value === 'monthly' ? props.monthlyTrend : props.trend));

const maxVal = computed(() => {
  const vals = activeSeries.value.map(d =>
    mode.value === 'monthly'
      ? Math.max(d.omset || 0, d.expenses || 0)
      : Math.max(d.omset || 0, d.cash_in || 0)
  );
  const max = Math.max(...vals, 0);
  return max > 0 ? max : 100000;
});

const totalPeriodOmset = computed(() => activeSeries.value.reduce((acc, d) => acc + (d.omset || 0), 0));

const peakPoint = computed(() => {
  if (!activeSeries.value.length) return null;
  return activeSeries.value.reduce((best, cur) => ((cur.omset || 0) > (best.omset || 0) ? cur : best), activeSeries.value[0]);
});

const activePoint = computed(() => {
  if (activeIndex.value !== null && activeSeries.value[activeIndex.value]) {
    return activeSeries.value[activeIndex.value];
  }
  return peakPoint.value;
});

const monthlyInsights = computed(() => {
  if (mode.value !== 'monthly' || props.monthlyTrend.length < 2) return null;
  const activeMonths = props.monthlyTrend.filter(m => (m.omset || 0) > 0);
  const avg = activeMonths.length > 0
    ? activeMonths.reduce((acc, m) => acc + m.omset, 0) / activeMonths.length
    : 0;
  const current = props.monthlyTrend[props.monthlyTrend.length - 1];
  const prev = props.monthlyTrend[props.monthlyTrend.length - 2];
  let momPct = null;
  if (prev && prev.omset > 0) {
    momPct = Math.round(((current.omset - prev.omset) / prev.omset) * 1000) / 10;
  }
  return { avg, momPct };
});

const switchMode = (newMode) => {
  mode.value = newMode;
  chartType.value = newMode === 'monthly' ? 'area' : 'bar';
  activeIndex.value = null;
};

const barHeight = (val) => {
  if (!val || val <= 0) return '4px';
  return `${Math.max(6, Math.round((val / maxVal.value) * 100))}%`;
};
</script>

<template>
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
          <TrendingUp class="w-4 h-4 text-indigo-600" />
          <span>{{ mode === 'monthly' ? 'Tren Omzet Order Bersih (12 Bulan Terakhir)' : 'Tren Pendapatan Harian' }}</span>
        </h3>
        <p class="text-xs text-slate-500 mt-0.5">
          {{ mode === 'monthly' ? 'Performa omzet order bersih vs biaya pengeluaran per bulan' : 'Perbandingan omzet tagihan dan kas masuk riil per hari' }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <!-- Legend -->
        <div class="flex items-center gap-3 text-xs">
          <span class="flex items-center gap-1.5 text-slate-600 font-medium">
            <span class="w-2.5 h-2.5 rounded-xs bg-indigo-500 inline-block"></span>
            {{ mode === 'monthly' ? 'Omzet Bersih' : 'Omzet Tagihan' }}
          </span>
          <span v-if="mode === 'daily'" class="flex items-center gap-1.5 text-slate-600 font-medium">
            <span class="w-2.5 h-2.5 rounded-xs bg-emerald-500 inline-block"></span>
            Kas Masuk
          </span>
          <span v-else class="flex items-center gap-1.5 text-slate-600 font-medium">
            <span class="w-2.5 h-2.5 rounded-xs bg-rose-400 inline-block"></span>
            Pengeluaran
          </span>
        </div>

        <!-- Chart Type Toggle (Bar vs Smooth Area/Line) -->
        <div class="bg-slate-100 p-1 rounded-xl flex items-center gap-1 border border-slate-200/80">
          <button
            type="button"
            @click="chartType = 'bar'"
            title="Tampilan Bar Chart"
            class="px-2 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer flex items-center gap-1"
            :class="chartType === 'bar' ? 'bg-white text-indigo-600 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800'"
          >
            <BarChart3 class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">Bar</span>
          </button>
          <button
            type="button"
            @click="chartType = 'area'"
            title="Tampilan Garis / Area Chart"
            class="px-2 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer flex items-center gap-1"
            :class="chartType === 'area' ? 'bg-white text-indigo-600 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800'"
          >
            <TrendingUp class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">Tren</span>
          </button>
        </div>

        <!-- Mode Toggle -->
        <div class="bg-slate-100 p-1 rounded-xl flex items-center gap-1 border border-slate-200/80">
          <button
            type="button"
            @click="switchMode('daily')"
            class="px-2.5 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer"
            :class="mode === 'daily' ? 'bg-white text-indigo-600 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800'"
          >
            Harian
          </button>
          <button
            type="button"
            @click="switchMode('monthly')"
            class="px-2.5 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer"
            :class="mode === 'monthly' ? 'bg-white text-indigo-600 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800'"
          >
            12 Bulan
          </button>
        </div>
      </div>
    </div>

    <!-- Active / Peak Summary Strip -->
    <div v-if="activePoint && totalPeriodOmset > 0" class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-3 text-xs">
      <div class="flex flex-wrap items-center gap-2">
        <span class="font-semibold text-slate-700">
          {{ activeIndex !== null ? activePoint.label : `Puncak: ${activePoint.label}` }}
          <span class="text-slate-400 font-normal ml-1">({{ activePoint.orders }} order)</span>
        </span>
        <span v-if="monthlyInsights && monthlyInsights.momPct !== null" class="px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums" :class="monthlyInsights.momPct >= 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'">
          MoM: {{ monthlyInsights.momPct >= 0 ? '+' : '' }}{{ monthlyInsights.momPct }}%
        </span>
        <span v-if="monthlyInsights && monthlyInsights.avg > 0" class="text-slate-500 tabular-nums">
          • Rata-rata/bln: <strong class="text-slate-700 font-semibold">{{ formatCurrency(monthlyInsights.avg) }}</strong>
        </span>
      </div>

      <div class="flex flex-wrap items-center gap-4 tabular-nums">
        <span class="text-slate-600">
          Omzet: <strong class="text-indigo-700 font-semibold">{{ formatCurrency(activePoint.omset) }}</strong>
        </span>
        <span v-if="mode === 'daily'" class="text-slate-600">
          Kas Masuk: <strong class="text-emerald-700 font-semibold">{{ formatCurrency(activePoint.cash_in) }}</strong>
        </span>
        <template v-else>
          <span class="text-slate-600">
            Beban: <strong class="text-rose-600 font-semibold">{{ formatCurrency(activePoint.expenses) }}</strong>
          </span>
          <span class="text-slate-600">
            Laba: <strong class="text-emerald-700 font-semibold">{{ formatCurrency(activePoint.net_profit) }}</strong>
          </span>
        </template>
      </div>
    </div>

    <!-- Chart Canvas (Bar vs Smooth Area/Line) -->
    <div v-if="activeSeries.length > 0 && totalPeriodOmset > 0" class="pt-2">
      <SmoothAreaChart
        v-if="chartType === 'area'"
        :series="activeSeries"
        :secondary-key="mode === 'daily' ? 'cash_in' : 'expenses'"
        :secondary-color="mode === 'daily' ? '#10b981' : '#f43f5e'"
        v-model:active-index="activeIndex"
      />
      <div v-else class="h-48 flex items-end gap-1 sm:gap-1.5 overflow-x-auto pb-1">
        <div
          v-for="(item, idx) in activeSeries"
          :key="item.date || item.ym"
          @mouseenter="activeIndex = idx"
          @mouseleave="activeIndex = null"
          @click="activeIndex = idx"
          class="flex-1 min-w-[20px] h-full flex flex-col justify-end items-center group cursor-pointer"
        >
          <div class="w-full h-[85%] flex items-end justify-center gap-0.5 px-0.5 rounded-lg transition-colors" :class="activeIndex === idx ? 'bg-slate-100/80' : 'group-hover:bg-slate-50'">
            <div
              class="w-1/2 max-w-[14px] rounded-t-md bg-indigo-500 group-hover:bg-indigo-600 transition-all"
              :style="{ height: barHeight(item.omset) }"
              :title="`${item.label} - Omzet: ${formatCurrency(item.omset)}`"
            ></div>
            <div
              v-if="mode === 'daily'"
              class="w-1/2 max-w-[14px] rounded-t-md bg-emerald-400 group-hover:bg-emerald-500 transition-all"
              :style="{ height: barHeight(item.cash_in) }"
              :title="`${item.label} - Kas Masuk: ${formatCurrency(item.cash_in)}`"
            ></div>
            <div
              v-else
              class="w-1/2 max-w-[14px] rounded-t-md bg-rose-300 group-hover:bg-rose-400 transition-all"
              :style="{ height: barHeight(item.expenses) }"
              :title="`${item.label} - Pengeluaran: ${formatCurrency(item.expenses)}`"
            ></div>
          </div>
          <span
            v-if="activeSeries.length <= 14 || idx % Math.ceil(activeSeries.length / 8) === 0 || idx === activeSeries.length - 1"
            class="text-[10px] text-slate-400 mt-1.5 whitespace-nowrap tabular-nums"
          >
            {{ item.label }}
          </span>
          <span v-else class="text-[10px] text-transparent mt-1.5 select-none">.</span>
        </div>
      </div>
    </div>

    <div v-else class="py-12 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl bg-slate-50/50">
      Belum ada data transaksi pada periode ini.
    </div>
  </div>
</template>
