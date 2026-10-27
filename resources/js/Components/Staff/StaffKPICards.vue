<script setup>
import { Users, ShoppingBag, Building2, Shirt } from '@lucide/vue';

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
        <Users class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Karyawan</span>
        <span class="text-base font-bold text-slate-800 leading-tight">{{ summary.total }} Operator</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <ShoppingBag class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kasir POS</span>
        <span class="text-base font-bold text-emerald-600 leading-tight">{{ summary.kasir }} Orang</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
        <Building2 class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Admin Cabang</span>
        <span class="text-base font-bold text-sky-600 leading-tight">{{ summary.admin }} Outlet</span>
      </div>
    </div>

    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <Shirt class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Tim Produksi</span>
        <span class="text-base font-bold text-amber-600 leading-tight">{{ summary.produksi }} Petugas</span>
      </div>
    </div>
  </div>
</template>
