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
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3.5 hover:border-slate-300 transition-all">
      <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
        <Users class="w-5 h-5" />
      </div>
      <div class="min-w-0">
        <span class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block truncate">Total Karyawan</span>
        <span class="text-base sm:text-lg font-semibold text-slate-800 leading-tight block truncate">{{ summary.total }} Operator</span>
      </div>
    </div>

    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3.5 hover:border-slate-300 transition-all">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <ShoppingBag class="w-5 h-5" />
      </div>
      <div class="min-w-0">
        <span class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block truncate">Kasir POS</span>
        <span class="text-base sm:text-lg font-semibold text-emerald-700 leading-tight block truncate">{{ summary.kasir }} Orang</span>
      </div>
    </div>

    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3.5 hover:border-slate-300 transition-all">
      <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
        <Building2 class="w-5 h-5" />
      </div>
      <div class="min-w-0">
        <span class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block truncate">Admin Cabang</span>
        <span class="text-base sm:text-lg font-semibold text-sky-700 leading-tight block truncate">{{ summary.admin }} Outlet</span>
      </div>
    </div>

    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3.5 hover:border-slate-300 transition-all">
      <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <Shirt class="w-5 h-5" />
      </div>
      <div class="min-w-0">
        <span class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block truncate">Tim Produksi</span>
        <span class="text-base sm:text-lg font-semibold text-amber-700 leading-tight block truncate">{{ summary.produksi }} Petugas</span>
      </div>
    </div>
  </div>
</template>
