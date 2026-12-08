<script setup>
import { PieChart, Tag } from '@lucide/vue';

defineProps({
  breakdown: {
    type: Array,
    default: () => [],
  },
  totalOmset: {
    type: Number,
    default: 0,
  },
});
</script>

<template>
  <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-sm space-y-4">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
          <PieChart class="w-4.5 h-4.5" />
        </div>
        <div>
          <h3 class="font-semibold text-slate-800 text-sm">Kontribusi Omzet Berdasarkan Kategori Layanan</h3>
          <p class="text-[11px] text-slate-400">Proporsi penjualan per kategori cucian</p>
        </div>
      </div>
    </div>

    <div class="divide-y divide-slate-100">
      <div 
        v-for="cat in breakdown" 
        :key="cat.category_name" 
        class="py-3 flex items-center justify-between hover:bg-slate-50/60 rounded-xl px-2 transition-colors"
      >
        <div class="space-y-1.5 flex-1 pr-4">
          <div class="flex items-center gap-2">
            <span class="font-semibold text-slate-800 text-xs">{{ cat.category_name }}</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200 tabular-nums">
              {{ cat.item_count }} order
            </span>
          </div>
          <!-- Mini Progress Bar -->
          <div class="w-full max-w-xs h-1.5 bg-slate-100 rounded-full overflow-hidden">
            <div 
              class="bg-indigo-600 h-full rounded-full transition-all"
              :style="{ width: `${totalOmset > 0 ? Math.min(100, Math.round((Number(cat.total_revenue) / totalOmset) * 100)) : 0}%` }"
            ></div>
          </div>
        </div>

        <div class="text-right shrink-0">
          <div class="font-semibold text-slate-800 text-sm tabular-nums">
            Rp {{ Number(cat.total_revenue).toLocaleString('id-ID') }}
          </div>
          <span class="text-[10px] text-indigo-600 font-medium tabular-nums">
            {{ totalOmset > 0 ? Math.round((Number(cat.total_revenue) / totalOmset) * 100) : 0 }}% dari Total Omzet
          </span>
        </div>
      </div>

      <div v-if="breakdown.length === 0" class="py-12 text-center text-slate-400">
        <Tag class="w-8 h-8 mx-auto text-slate-300 mb-2" />
        <p class="font-bold text-xs text-slate-700">Belum ada transaksi tercatat</p>
        <p class="text-[11px] text-slate-400 mt-0.5">Tidak ada order masuk pada periode yang dipilih.</p>
      </div>
    </div>
  </div>
</template>
