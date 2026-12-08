<script setup>
import { Sparkles, Plus, ArrowRight } from '@lucide/vue';

defineProps({
  canAdd: {
    type: Boolean,
    default: false,
  },
  remainingQuota: {
    type: Number,
    default: 0,
  },
});

defineEmits(['create', 'upgrade']);
</script>

<template>
  <!-- Quota full: Upgrade Card -->
  <div 
    v-if="!canAdd"
    @click="$emit('upgrade')"
    class="rounded-3xl border-2 border-dashed border-indigo-200 hover:border-indigo-400 bg-indigo-50/20 hover:bg-indigo-50/40 p-6 flex flex-col justify-between items-center text-center transition-all cursor-pointer group min-h-[250px]"
  >
    <div class="space-y-3 flex flex-col items-center">
      <div class="w-12 h-12 rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center group-hover:scale-110 transition-transform shadow-xs">
        <Sparkles class="w-6 h-6 text-indigo-600" />
      </div>
      <div>
        <h4 class="font-semibold text-slate-800 text-sm">Buka Cabang / Outlet Baru</h4>
        <p class="text-xs text-slate-500 mt-1 max-w-[240px] leading-relaxed">
          Ekspansi usaha laundry Anda dengan multi-outlet, laporan kasir terpisah, & hak akses staf.
        </p>
      </div>
      <div class="flex flex-wrap items-center justify-center gap-1.5 pt-1">
        <span class="text-[10px] font-semibold bg-white border border-slate-200 px-2 py-0.5 rounded-md text-slate-600">Multi-Kasir</span>
        <span class="text-[10px] font-semibold bg-white border border-slate-200 px-2 py-0.5 rounded-md text-slate-600">Hak Akses Cabang</span>
        <span class="text-[10px] font-semibold bg-white border border-slate-200 px-2 py-0.5 rounded-md text-slate-600">Laporan Terpisah</span>
      </div>
    </div>

    <div class="pt-4 w-full">
      <span class="w-full py-2.5 rounded-xl bg-white border border-indigo-200 group-hover:bg-indigo-600 group-hover:text-white text-indigo-600 text-xs font-bold transition-all flex items-center justify-center gap-1.5 shadow-2xs">
        <span>Tingkatkan Kuota Cabang</span>
        <ArrowRight class="w-3.5 h-3.5" />
      </span>
    </div>
  </div>

  <!-- Quota available: Quick Add Card -->
  <div 
    v-else
    @click="$emit('create')"
    class="rounded-3xl border-2 border-dashed border-slate-200 hover:border-indigo-400 bg-slate-50/40 hover:bg-indigo-50/30 p-6 flex flex-col justify-center items-center text-center transition-all cursor-pointer group min-h-[250px]"
  >
    <div class="w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-indigo-100 text-slate-400 group-hover:text-indigo-600 flex items-center justify-center transition-colors">
      <Plus class="w-6 h-6" />
    </div>
    <h4 class="font-bold text-slate-700 group-hover:text-indigo-600 text-sm mt-3">Tambah Outlet Cabang</h4>
    <p class="text-xs text-slate-400 mt-1">Sisa kuota: {{ remainingQuota }} cabang lagi</p>
  </div>
</template>
