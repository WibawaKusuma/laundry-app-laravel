<script setup>
import { Store, CheckCircle2, Sparkles, Users } from '@lucide/vue';

defineProps({
  branchesCount: {
    type: Number,
    default: 0,
  },
  planInfo: {
    type: Object,
    default: () => ({}),
  },
});
</script>

<template>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <!-- Card 1: Total Cabang -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
        <Store class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Total Cabang</span>
        <span class="text-lg font-semibold text-slate-800 leading-tight tabular-nums">{{ branchesCount }} Outlet</span>
      </div>
    </div>

    <!-- Card 2: Cabang Aktif -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <CheckCircle2 class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Cabang Aktif</span>
        <span class="text-lg font-semibold text-emerald-600 leading-tight tabular-nums">{{ planInfo.active_count || 0 }} Aktif</span>
      </div>
    </div>

    <!-- Card 3: Kuota Paket SaaS -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
        <Sparkles class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Kuota Paket SaaS</span>
        <span class="text-lg font-semibold text-sky-600 leading-tight tabular-nums">
          {{ planInfo.active_count || 0 }}/{{ planInfo.max_branches || 1 }} Cabang
        </span>
      </div>
    </div>

    <!-- Card 4: Total Karyawan -->
    <div class="bg-white px-4 py-3 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <Users class="w-4.5 h-4.5" />
      </div>
      <div>
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Total Karyawan</span>
        <span class="text-lg font-semibold text-amber-600 leading-tight tabular-nums">{{ planInfo.total_staff || 0 }} Orang</span>
      </div>
    </div>
  </div>
</template>
