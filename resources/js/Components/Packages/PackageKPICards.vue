<script setup>
import { Tag, Scale, Shirt, Zap } from '@lucide/vue';

defineProps({
  summary: {
    type: Object,
    required: true,
  },
});
</script>

<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
        <Tag class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Paket</span>
        <span class="text-base font-bold text-slate-800 leading-tight">{{ summary.total }} Layanan</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <Scale class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Layanan Kiloan</span>
        <span class="text-base font-bold text-emerald-600 leading-tight">{{ summary.kiloan }} Item</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <Shirt class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Satuan Khusus</span>
        <span class="text-base font-bold text-amber-600 leading-tight">{{ summary.satuan }} Item</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
        <Zap class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Express (&le; 4 Jam)</span>
        <span class="text-base font-bold text-rose-600 leading-tight">{{ summary.express }} Layanan</span>
      </div>
    </div>
  </div>
</template>
