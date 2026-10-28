<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import ReportKPICards from '@/Components/Reports/ReportKPICards.vue';
import PaymentCompositionCard from '@/Components/Reports/PaymentCompositionCard.vue';
import CategoryBreakdownCard from '@/Components/Reports/CategoryBreakdownCard.vue';
import { FileText, Printer, Calendar } from '@lucide/vue';

const props = defineProps({
  metrics: {
    type: Object,
    default: () => ({}),
  },
  service_breakdown: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');
const activePreset = ref('thisMonth');

const applyFilters = () => {
  router.get('/reports', {
    start_date: startDate.value || undefined,
    end_date: endDate.value || undefined,
  }, { preserveState: true, replace: true });
};

const setPreset = (type) => {
  activePreset.value = type;
  const today = new Date();
  const format = (d) => d.toISOString().slice(0, 10);

  if (type === 'today') {
    startDate.value = format(today);
    endDate.value = format(today);
  } else if (type === '7days') {
    const prior = new Date();
    prior.setDate(today.getDate() - 6);
    startDate.value = format(prior);
    endDate.value = format(today);
  } else if (type === 'thisMonth') {
    startDate.value = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-01`;
    endDate.value = format(today);
  } else if (type === 'lastMonth') {
    const lastM = new Date(today.getFullYear(), today.getMonth() - 1, 1);
    const lastMEnd = new Date(today.getFullYear(), today.getMonth(), 0);
    startDate.value = format(lastM);
    endDate.value = format(lastMEnd);
  }
  applyFilters();
};

const handlePrint = () => {
  window.print();
};
</script>

<template>
  <TenantLayout>
    <Head title="Laporan Keuangan & Laba/Rugi" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Print Action -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
            <FileText class="w-5 h-5 text-indigo-600" />
            <span>Laporan Keuangan & Laba/Rugi</span>
          </h1>
          <p class="text-xs text-slate-500 mt-1">Analisis omzet penjualan, biaya operasional, dan performa layanan cabang</p>
        </div>
        <div class="flex items-center gap-2">
          <button 
            @click="handlePrint"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 shadow-2xs transition-all min-h-[46px] cursor-pointer"
          >
            <Printer class="w-4 h-4 text-slate-500" />
            <span>Cetak / Simpan PDF</span>
          </button>
        </div>
      </div>

      <!-- Core Financial KPI Cards (Harmonized Compact Layout) -->
      <ReportKPICards :metrics="metrics" />

      <!-- Date Range Filter & Segmented Quick Presets -->
      <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
        <div class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center justify-between">
          <!-- Date Range Inputs -->
          <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-700">
            <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 min-h-[40px]">
              <Calendar class="w-3.5 h-3.5 text-slate-400 shrink-0" />
              <span class="text-slate-500 text-[11px]">Dari:</span>
              <input 
                v-model="startDate" 
                type="date" 
                class="text-xs font-bold text-slate-800 bg-transparent focus:outline-hidden cursor-pointer" 
              />
            </div>
            
            <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 min-h-[40px]">
              <span class="text-slate-500 text-[11px]">Hingga:</span>
              <input 
                v-model="endDate" 
                type="date" 
                class="text-xs font-bold text-slate-800 bg-transparent focus:outline-hidden cursor-pointer" 
              />
            </div>

            <button 
              @click="applyFilters"
              class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs shadow-xs min-h-[40px] transition-all cursor-pointer"
            >
              Terapkan
            </button>
          </div>

          <!-- Quick Presets Tabs -->
          <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0 scrollbar-none">
            <button 
              @click="setPreset('today')"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer whitespace-nowrap shrink-0"
              :class="activePreset === 'today' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
            >
              Hari Ini
            </button>
            <button 
              @click="setPreset('7days')"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer whitespace-nowrap shrink-0"
              :class="activePreset === '7days' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
            >
              7 Hari
            </button>
            <button 
              @click="setPreset('thisMonth')"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer whitespace-nowrap shrink-0"
              :class="activePreset === 'thisMonth' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
            >
              Bulan Ini
            </button>
            <button 
              @click="setPreset('lastMonth')"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer whitespace-nowrap shrink-0"
              :class="activePreset === 'lastMonth' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
            >
              Bulan Lalu
            </button>
          </div>
        </div>
      </div>

      <!-- Payment Composition & Category Breakdown Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <PaymentCompositionCard :metrics="metrics" />
        <CategoryBreakdownCard 
          :breakdown="service_breakdown" 
          :total-omset="Number(metrics.total_omset || 0)" 
        />
      </div>
    </div>
  </TenantLayout>
</template>